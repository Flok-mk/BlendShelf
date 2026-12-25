<?php

declare(strict_types=1);

namespace BlendShelf\Model;

final readonly class AnimationPreview
{
    public function __construct(
        public int $id,
        public int $version_id,
        public int $rig_version_id,
        public string $title,
        public string $path,
    ) {
    }
}
