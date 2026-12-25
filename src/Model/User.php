<?php

declare(strict_types=1);

namespace BlendShelf\Model;

final readonly class User
{
    public function __construct(
        public int $id,
        public int $role_id,
        public string $name,
        public string $email,
        public string $password_hash,
        public ?string $nickname = null,
        public ?string $nickname_key = null,
        public ?string $avatar = null,
        public ?string $banner = null,
    ) {
    }
}
