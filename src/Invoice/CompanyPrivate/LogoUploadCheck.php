<?php

declare(strict_types=1);

namespace App\Invoice\CompanyPrivate;

use Psr\Http\Message\UploadedFileInterface;
use Yiisoft\Validator\Rule\File;
use Yiisoft\Validator\ValidatorInterface;

/**
 * Whitelists a company logo upload: extension, MIME type (sniffed from the
 * real contents, so the server needs PHP's fileinfo extension and its magic
 * database) and size. It says why a file was refused, not only that it was.
 */
final readonly class LogoUploadCheck
{
    public const array ALLOWED_EXTENSIONS = [
        'gif', 'jpg', 'jpeg', 'png', 'bmp', 'tiff', 'webp',
    ];

    public const array ALLOWED_MIME_TYPES = [
        'image/gif', 'image/jpeg', 'image/png', 'image/bmp', 'image/tiff',
        'image/webp',
    ];

    public const int MAX_BYTES = 5 * 1024 * 1024;

    public function __construct(private ValidatorInterface $validator)
    {
    }

    /**
     * @return list<string> why the file was refused; empty when it is fine
     */
    public function problems(UploadedFileInterface $file): array
    {
        $result = $this->validator->validate($file, [
            new File(
                extensions: self::ALLOWED_EXTENSIONS,
                mimeTypes: self::ALLOWED_MIME_TYPES,
                maxSize: self::MAX_BYTES,
            ),
        ]);
        return $result->getErrorMessages();
    }
}
