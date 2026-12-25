<?php

declare(strict_types=1);

namespace BlendShelf\Model;

final readonly class Download
{
    public function __construct(
        public int $id,
        public int $file_id,
        public ?int $user_id,
        public string $created_at,
    ) {
    }
}
