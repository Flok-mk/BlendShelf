<?php

declare(strict_types=1);

namespace BlendShelf\Model;

final readonly class Rig
{
    public function __construct(
        public int $id,
        public string $name,
    ) {
    }
}
