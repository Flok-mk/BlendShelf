<?php

declare(strict_types=1);

namespace BlendShelf\Model;

final readonly class AssetFile
{
    public function __construct(
        public int $id,
        public int $version_id,
        public string $label,
        public string $name,
        public ?string $path,
        public ?string $url,
        public ?int $bytes,
    ) {
    }
}
