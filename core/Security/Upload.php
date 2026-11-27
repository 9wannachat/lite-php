<?php

declare(strict_types=1);

namespace LitePHP\Security;

use InvalidArgumentException;
use RuntimeException;

final class Upload
{
    public static function validate(array $file, int $maximumBytes, array $allowedTypes): string
    {
        if ($maximumBytes < 1 || $allowedTypes === []) {
            throw new InvalidArgumentException('An upload policy requires a positive size and MIME types.');
        }
        $path = $file['tmp_name'] ?? null;
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path)) {
            throw new InvalidArgumentException('Invalid HTTP upload.');
        }
        $size = filesize($path);
        if ($size === false || $size > $maximumBytes) {
            throw new InvalidArgumentException('Invalid upload size.');
        }
        if (!class_exists(\finfo::class)) {
            throw new RuntimeException('Fileinfo is required for upload validation.');
        }
        $type = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!in_array($type, $allowedTypes, true)) {
            throw new InvalidArgumentException('File type is not allowed.');
        }
        return $type;
    }
}
