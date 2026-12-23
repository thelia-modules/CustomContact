<?php

declare(strict_types=1);

namespace CustomContact\Tests;

use CustomContact\Service\AttachmentValidator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class AttachmentValidatorTest extends TestCase
{
    private const PDF = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n";

    /** @var list<string> */
    private array $paths = [];

    protected function tearDown(): void
    {
        array_map(unlink(...), array_filter($this->paths, is_file(...)));
    }

    public function testAcceptedFilesAndEmptyInputs(): void
    {
        $files = ['cv' => [$this->upload('cv.pdf', self::PDF), null], 'other' => null];

        self::assertNull((new AttachmentValidator())->validate($files));
    }

    public function testAnExtensionNobodyAccepts(): void
    {
        $files = ['cv' => [$this->upload('cv.php', self::PDF)]];

        self::assertSame(AttachmentValidator::TYPE, (new AttachmentValidator())->validate($files));
    }

    public function testAContentThatIsNotWhatTheNameSays(): void
    {
        $files = ['cv' => [$this->upload('cv.pdf', "<?php echo 1;\n")]];

        self::assertSame(AttachmentValidator::TYPE, (new AttachmentValidator())->validate($files));
    }

    public function testATooLargeFile(): void
    {
        $files = ['cv' => [$this->upload('cv.pdf', self::PDF.str_repeat(' ', AttachmentValidator::MAX_SIZE))]];

        self::assertSame(AttachmentValidator::SIZE, (new AttachmentValidator())->validate($files));
    }

    public function testAFileTheServerRefused(): void
    {
        $files = ['cv' => [$this->upload('cv.pdf', self::PDF, \UPLOAD_ERR_PARTIAL)]];

        self::assertSame(AttachmentValidator::UPLOAD, (new AttachmentValidator())->validate($files));
    }

    public function testAFileOverTheServerLimit(): void
    {
        $files = ['cv' => $this->upload('cv.pdf', self::PDF, \UPLOAD_ERR_INI_SIZE)];

        self::assertSame(AttachmentValidator::SIZE, (new AttachmentValidator())->validate($files));
    }

    public function testTooManyFiles(): void
    {
        $files = ['cv' => array_map(
            fn (): UploadedFile => $this->upload('cv.pdf', self::PDF),
            range(0, AttachmentValidator::MAX_FILES),
        )];

        self::assertSame(AttachmentValidator::COUNT, (new AttachmentValidator())->validate($files));
    }

    public function testFilesTooLargeTogether(): void
    {
        $content = self::PDF.str_repeat(' ', AttachmentValidator::MAX_SIZE - \strlen(self::PDF));
        $files = [
            'cv' => [$this->upload('cv.pdf', $content), $this->upload('letter.pdf', $content)],
            'other' => $this->upload('other.pdf', self::PDF),
        ];

        self::assertSame(AttachmentValidator::TOTAL, (new AttachmentValidator())->validate($files));
    }

    private function upload(string $name, string $content, int $error = \UPLOAD_ERR_OK): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'cc');
        file_put_contents($path, $content);
        $this->paths[] = $path;

        return new UploadedFile($path, $name, null, $error, true);
    }
}
