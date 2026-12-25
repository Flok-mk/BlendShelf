<?php

declare(strict_types=1);

namespace BlendShelf\Model;

final readonly class Asset
{
    public function __construct(
        public int $id,
        public int $source_id,
        public ?int $author_id,
        public int $category_id,
        public int $license_id,
        public string $slug,
        public string $title,
        public string $description,
        public ?string $external_key,
        public ?string $external_url,
        public ?string $external_author,
        public int $featured,
        public string $created_at,
        public ?int $external_files_checked_at = null,
        public ?string $node_type = null,
        public string $visibility = 'public',
    ) {
    }
}
