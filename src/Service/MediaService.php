<?php

declare(strict_types=1);

namespace BlendShelf\Service;

use BlendShelf\Data\AccountRepository;
use BlendShelf\Data\CatalogRepository;
use BlendShelf\Data\LocalFiles;
use BlendShelf\Model\AnimationPreview;
use BlendShelf\Model\Asset;
use BlendShelf\Model\AssetFile;
use BlendShelf\Model\Preview;
use BlendShelf\Model\User;

final class MediaService
{
    public function __construct(
        private CatalogRepository $catalog,
        private AccountRepository $accounts,
        private LocalFiles $storage,
    ) {
    }

    public function download(Asset $asset, int $release, int $file): ?AssetFile
    {
        return $this->catalog->fileForRelease($asset->id, $release, $file);
    }

    public function track(AssetFile $file, ?User $user): void
    {
        $this->accounts->logDownload($file->id, $user?->id);
    }

    public function image(int $id, string $key): ?Preview
    {
        return $this->catalog->preview($id, $key);
    }

    public function video(int $id): ?AnimationPreview
    {
        return $this->catalog->animation($id);
    }

    public function appearance(int $id, string $field): ?string
    {
        $user = $this->accounts->user($id);
        if (!$user) {
            return null;
        }
        $value = $field === 'avatar' ? $user->avatar : $user->banner;
        if ($field === 'banner' && (!$value || in_array($value, AccountService::BANNERS, true))) {
            return '/static/art-' . ($value ?: 'the-end') . '.webp';
        }
        return $this->localPath($value);
    }

    public function localPath(?string $key): ?string
    {
        return $key === null ? null : $this->storage->path($key);
    }
}
