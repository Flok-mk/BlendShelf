<?php

declare(strict_types=1);

namespace BlendShelf\Model;

final readonly class Preview
{
    public function __construct(
        public int $id,
        public int $asset_id,
        public ?string $path,
        public ?string $url,
        public int $position,
    ) {
    }
}
