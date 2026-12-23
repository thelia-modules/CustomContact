<?php

declare(strict_types=1);

namespace CustomContact\Tests;

use CustomContact\Service\SubmissionSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * What the custom contact form does with a posted submission, before the mail is built: spam detection and the
 * shape of the fields the mail lists.
 */
final class SubmissionSanitizerTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, mixed>, bool}>
     */
    public static function submissions(): iterable
    {
        yield 'honeypot filled by a bot' => [['Nom' => 'Jean', '_customer_email' => 'spam@example.com'], true];
        yield 'honeypot left empty' => [['Nom' => 'Jean', '_customer_email' => ''], false];
        yield 'honeypot absent' => [['Nom' => 'Jean'], false];
        yield 'honeypot filled with any text' => [['_customer_email' => 'x'], true];
    }

    /**
     * @param array<string, mixed> $postedFields
     */
    #[DataProvider('submissions')]
    public function testAFilledHoneypotMarksTheSubmissionAsSpam(array $postedFields, bool $isBot): void
    {
        self::assertSame($isBot, (new SubmissionSanitizer())->isBot($postedFields));
    }

    public function testAListFieldIsFlattenedOnOneLine(): void
    {
        $serialised = (new SubmissionSanitizer())->serialise(['Sujets' => ['Partitions', 'Livraison'], 'Choix' => ['A']]);

        self::assertSame(['Sujets' => 'Partitions, Livraison', 'Choix' => 'A'], $serialised);
    }

    public function testUnderscoresOfFieldNamesBecomeSpaces(): void
    {
        $serialised = (new SubmissionSanitizer())->serialise(['Nom_complet' => 'Jean Dupont', 'Message' => 'Bonjour']);

        self::assertSame(['Nom complet' => 'Jean Dupont', 'Message' => 'Bonjour'], $serialised);
    }

    public function testTheHoneypotIsNotListedAmongTheFields(): void
    {
        $serialised = (new SubmissionSanitizer())->serialise(['Nom' => 'Jean', '_customer_email' => '']);

        self::assertSame(['Nom' => 'Jean'], $serialised);
    }

    private const FIELDS = [
        ['label' => 'N. de tel.'],
        ['label' => 'Service_client', 'required' => true],
        ['label' => 'Weight [kg]'],
        ['label' => 'Accord', 'type' => 'checkbox', 'required' => true, 'Labels cases a cocher' => ['Oui']],
        ['label' => 'CV', 'type' => 'file', 'required' => true],
    ];

    public function testTheFieldsKeepTheLabelsOfTheForm(): void
    {
        $posted = ['Service_client' => 'Sales', 'N__de_tel_' => '0102', 'Weight_(kg)' => '3', 'Extra_field' => 'x'];

        self::assertSame(
            ['N. de tel.' => '0102', 'Service_client' => 'Sales', 'Weight [kg]' => '3', 'Extra field' => 'x'],
            (new SubmissionSanitizer())->serialise($posted, self::FIELDS),
        );
    }

    public function testANestedListIsFlattened(): void
    {
        $serialised = (new SubmissionSanitizer())->serialise(['Nom' => ['a' => ['b' => 'x', 'c' => 'y']]]);

        self::assertSame(['Nom' => 'x, y'], $serialised);
    }

    public function testTheRequiredFieldsLeftEmpty(): void
    {
        self::assertSame(
            ['Service_client', 'Accord', 'CV'],
            (new SubmissionSanitizer())->missing(self::FIELDS, ['Service_client' => '  '], ['CV' => []]),
        );
    }

    public function testTheRequiredFieldsFilledIn(): void
    {
        $file = new UploadedFile(__FILE__, 'cv.pdf', null, null, true);

        self::assertSame(
            [],
            (new SubmissionSanitizer())->missing(self::FIELDS, ['Service_client' => '0', 'Accord' => ['Oui']], ['CV' => [$file]]),
        );
    }

    public function testAQuoteInALabelIsPostedEncoded(): void
    {
        $fields = [['label' => 'Screen 24"', 'required' => true]];
        $posted = ['Screen_24%22' => 'yes'];

        self::assertSame([], (new SubmissionSanitizer())->missing($fields, $posted, []));
        self::assertSame(['Screen 24"' => 'yes'], (new SubmissionSanitizer())->serialise($posted, $fields));
    }

    public function testARequiredFieldWithNothingToFillIsNotAskedFor(): void
    {
        $fields = [
            ['label' => 'Consent', 'type' => 'checkbox', 'required' => true],
            ['label' => 'Title', 'type' => 'radio', 'required' => true, 'Labels boutons radio' => []],
            ['label' => 'Topic', 'type' => 'select', 'required' => true],
            ['label' => 'Contact', 'type' => 'select-contact', 'required' => true],
            ['label' => '', 'required' => true],
        ];

        self::assertSame([], (new SubmissionSanitizer())->missing($fields, [], []));
    }

    public function testWhatWasTypedInAFieldIsReadBack(): void
    {
        $sanitizer = new SubmissionSanitizer();
        $posted = ['N__de_tel_' => '0102', 'Topics' => ['a' => ['Sales'], 'b' => 'Support']];

        self::assertSame(['0102'], $sanitizer->values(['label' => 'N. de tel.'], $posted));
        self::assertSame(['Sales', 'Support'], $sanitizer->values(['label' => 'Topics'], $posted));
        self::assertSame([], $sanitizer->values(['label' => 'Absent'], $posted));
    }
}
