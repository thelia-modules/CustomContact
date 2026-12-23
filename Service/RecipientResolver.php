<?php

declare(strict_types=1);

namespace CustomContact\Service;

use Egulias\EmailValidator\EmailValidator;
use Egulias\EmailValidator\Validation\RFCValidation;

/**
 * Who receives a submission: the addresses of the form, or the contact the visitor picked in a
 * "select-contact" field. A picked address counts only when it is one the merchant listed in that field.
 */
final readonly class RecipientResolver
{
    /**
     * @param list<array<string, mixed>> $fields       the configuration of the form
     * @param array<string, mixed>       $postedFields the values of the visitor, by label
     *
     * @return list<string> empty when neither the form nor the visitor names a recipient
     */
    public function resolve(array $fields, array $postedFields, string $formEmails): array
    {
        foreach ($fields as $field) {
            if ('select-contact' !== ($field['type'] ?? null)) {
                continue;
            }

            $picked = $postedFields[trim((string) ($field['name'] ?? $field['label'] ?? ''))] ?? null;
            $listed = array_map(trim(...), array_column($field['Liste email contact'] ?? [], 'email'));

            if (\is_string($picked) && self::isAddress($picked) && \in_array($picked, $listed, true)) {
                return [$picked];
            }

            break;
        }

        return array_values(array_filter(self::split($formEmails), self::isAddress(...)));
    }

    /** @return list<string> */
    public static function split(string $emails): array
    {
        return array_values(array_filter(array_map(trim(...), explode(',', $emails))));
    }

    public static function isAddress(string $email): bool
    {
        return (new EmailValidator())->isValid($email, new RFCValidation());
    }
}
