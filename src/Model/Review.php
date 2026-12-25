<?php

declare(strict_types=1);

namespace BlendShelf\Model;

final readonly class Review
{
    public function __construct(
        public int $id,
        public int $user_id,
        public int $asset_id,
        public int $rating,
        public string $body,
        public string $updated_at,
    ) {
    }
}
