<?php

declare(strict_types=1);

namespace BlendShelf\Model;

final readonly class RigVersion
{
    public function __construct(
        public int $id,
        public int $rig_id,
        public string $version,
    ) {
    }
}
