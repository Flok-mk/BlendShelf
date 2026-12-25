<?php

declare(strict_types=1);

namespace BlendShelf\Model;

final readonly class AssetTag
{
    public function __construct(
        public int $asset_id,
        public int $tag_id,
    ) {
    }
}
