<?php

declare(strict_types=1);

namespace BlendShelf\Model;

final readonly class Category
{
    public function __construct(
        public int $id,
        public string $slug,
        public string $name,
    ) {
    }
}
