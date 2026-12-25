<?php

declare(strict_types=1);

namespace BlendShelf\Model;

final readonly class Source
{
    public function __construct(
        public int $id,
        public string $slug,
        public string $name,
        public string $url,
    ) {
    }
}
