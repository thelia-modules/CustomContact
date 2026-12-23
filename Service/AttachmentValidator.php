<?php

declare(strict_types=1);

namespace CustomContact\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * The `accept` attribute only guides the browser: the files of a submission are judged again here.
 */
final readonly class AttachmentValidator
{
    public const MAX_SIZE = 5 * 1024 * 1024;

    public const MAX_FILES = 10;

    /** What a mail server usually takes, once every file is in the same message. */
    public const MAX_TOTAL_SIZE = 10 * 1024 * 1024;

    public const TYPE = 'type';

    public const SIZE = 'size';

    public const UPLOAD = 'upload';

    public const COUNT = 'count';

    public const TOTAL = 'total';

    private const EXTENSIONS_BY_MIME_TYPE = [
        'application/pdf' => ['pdf'],
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
    ];

    /**
     * @param array<array-key, mixed> $files the files of the request: by field, one file or a list
     *
     * @return self::TYPE|self::SIZE|self::UPLOAD|self::COUNT|self::TOTAL|null the first reason to refuse the submission
     */
    public function validate(array $files): ?string
    {
        $uploads = [];
        array_walk_recursive($files, static function (mixed $file) use (&$uploads): void {
            if ($file instanceof UploadedFile) {
                $uploads[] = $file;
            }
        });

        if (\count($uploads) > self::MAX_FILES) {
            return self::COUNT;
        }

        $total = 0;

        foreach ($uploads as $upload) {
            if (null !== $reason = $this->validateFile($upload)) {
                return $reason;
            }

            $total += (int) $upload->getSize();
        }

        return $total > self::MAX_TOTAL_SIZE ? self::TOTAL : null;
    }

    /** @return self::TYPE|self::SIZE|self::UPLOAD|null */
    private function validateFile(UploadedFile $file): ?string
    {
        if (\in_array($file->getError(), [\UPLOAD_ERR_INI_SIZE, \UPLOAD_ERR_FORM_SIZE], true)) {
            return self::SIZE;
        }

        if (!$file->isValid()) {
            return self::UPLOAD;
        }

        if ($file->getSize() > self::MAX_SIZE) {
            return self::SIZE;
        }

        $extensions = self::EXTENSIONS_BY_MIME_TYPE[(string) $file->getMimeType()] ?? [];

        return \in_array(strtolower($file->getClientOriginalExtension()), $extensions, true) ? null : self::TYPE;
    }
}
