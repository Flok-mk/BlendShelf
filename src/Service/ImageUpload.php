<?php

declare(strict_types=1);

namespace BlendShelf\Service;

use DomainException;

final class ImageUpload
{
    public static function extension(array $cover): string
    {
        $imageType = match ((new \finfo(FILEINFO_MIME_TYPE))->file($cover['tmp_name'])) {
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            default => null,
        };
        $dimensions = @getimagesize($cover['tmp_name']);
        if ($imageType === null || $dimensions === false || max($dimensions[0], $dimensions[1]) > 4096) {
            throw new DomainException('Выбери PNG, JPEG или WebP до 4096 × 4096.');
        }
        return $imageType;
    }

}
