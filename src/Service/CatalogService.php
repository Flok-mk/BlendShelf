<?php

declare(strict_types=1);

namespace BlendShelf\Service;

use BlendShelf\Data\BlenderVersions;
use BlendShelf\Data\CatalogRepository;
use BlendShelf\Model\Asset;
use BlendShelf\Model\AssetVersion;
use BlendShelf\Model\User;

final class CatalogService
{
    public function __construct(
        private CatalogRepository $catalog,
    ) {
    }

    public function browse(array $query, ?int $favoriteUser = null, ?array $history = null, ?int $viewer = null): array
    {
        $category = UserInput::text($query, 'category');
        $versions = BlenderVersions::list();
        $version = UserInput::text($query, 'blender');
        $filters = [
            'blender' => in_array($version, [...$versions, 'unknown'], true) ? $version : '',
            'kind' => $category === 'nodes' ? UserInput::text($query, 'kind') : '',
            'rigged' => $category === 'models' && !empty($query['rigged']) ? '1' : '',
            'author' => UserInput::id($query['author'] ?? null),
            'history' => $history === null ? null : array_map('intval', $history),
            'q' => mb_substr(UserInput::text($query, 'q'), 0, 100),
            'category' => UserInput::text($query, 'category'),
            'rig' => UserInput::id($query['rig'] ?? null),
            'sort' => UserInput::text($query, 'sort'),
        ];
        $page = UserInput::id($query['page'] ?? null) ?? 1;
        $result = $this->catalog->browse($filters, $page, 24, $favoriteUser);
        foreach ($result['cards'] as &$row) {
            $row['saved'] = $viewer && $this->catalog->saved($viewer, $row['asset']->id);
            if ($row['category_slug'] === 'collections') {
                $latest = $this->catalog->versions($row['asset']->id)[0];
                $row['members'] = $this->catalog->members($latest->id);
            }
        }
        unset($row);
        unset($filters['history']);
        return [
            ...$result,
            ...$this->catalog->options(),
            'blenderVersions' => $versions,
            'historyMode' => $history !== null,
            'author' => $filters['author'] ? $this->catalog->author($filters['author']) : null,
            'filters' => $filters,
            'bookmarks' => $favoriteUser !== null,
        ];
    }

    public function choices(string $search): array
    {
        return $this->catalog->choices(mb_substr($search, 0, 100));
    }

    public function find(string $slug): ?Asset
    {
        return $this->catalog->find($slug)['asset'] ?? null;
    }

    public function detail(string $slug, ?int $requestedVersion, ?int $requestedRig, ?User $user): ?array
    {
        $card = $this->catalog->find($slug);
        if ($card === null) {
            return null;
        }
        $asset = $card['asset'];
        $versions = $this->catalog->versions($asset->id);
        $selected = $versions[0] ?? null;
        if ($requestedVersion !== null) {
            $selected = null;
            foreach ($versions as $version) {
                if ($version->id === $requestedVersion) {
                    $selected = $version;
                    break;
                }
            }
        } elseif ($requestedRig !== null) {
            foreach ($versions as $version) {
                if ($version->rig_version_id === $requestedRig) {
                    $selected = $version;
                    break;
                }
            }
        }
        if (!$selected instanceof AssetVersion) {
            return null;
        }
        $releaseFiles = $this->catalog->releaseFiles($asset->id);
        return [
            ...$card,
            'releaseFiles' => $releaseFiles,
            'versions' => $versions,
            'selected' => $selected,
            'files' => $releaseFiles[$selected->id] ?? [],
            'clips' => $this->catalog->animations($selected->id),
            'license' => $this->catalog->license($asset->license_id),
            'tags' => $this->catalog->tags($asset->id),
            'members' => $this->catalog->members($selected->id),
            'rigLabel' => $selected->rig_version_id ? $this->catalog->rigLabel($selected->rig_version_id) : null,
            'favorite' => $user !== null && $this->catalog->saved($user->id, $asset->id),
        ];
    }
}
