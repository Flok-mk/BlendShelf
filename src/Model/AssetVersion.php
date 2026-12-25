<?php

declare(strict_types=1);

namespace BlendShelf\Model;

final readonly class AssetVersion
{
    public function __construct(
        public int $id,
        public int $asset_id,
        public string $version,
        public ?string $blender_version,
        public string $notes,
        public string $created_at,
        public ?int $rig_version_id = null,
    ) {
    }
}
