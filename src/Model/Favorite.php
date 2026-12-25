<?php

declare(strict_types=1);

namespace BlendShelf\Model;

final readonly class Favorite
{
    public function __construct(
        public int $user_id,
        public int $asset_id,
    ) {
    }
}
