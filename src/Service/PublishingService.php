<?php

declare(strict_types=1);

namespace BlendShelf\Service;

use BlendShelf\Data\AccountRepository;
use BlendShelf\Data\BlenderVersions;
use BlendShelf\Data\CatalogRepository;
use BlendShelf\Data\LocalFiles;
use BlendShelf\Data\PublishingRepository;
use BlendShelf\Model\Asset;
use BlendShelf\Model\User;
use DomainException;
use Throwable;

final class PublishingService
{
    public const ACCESS = ['private' => 'Личная', 'unlisted' => 'По ссылке', 'public' => 'Публичная'];
    public const NODE_TYPES = ['geometry' => 'Геоноды', 'shader' => 'Для материала',
        'compositing' => 'Композитинг', 'world' => 'Для окружения', 'other' => 'Другое'];

    public function __construct(
        private PublishingRepository $data,
        private CatalogRepository $catalog,
        private LocalFiles $storage,
        private AccountRepository $accounts,
    ) {
    }

    public function saves(User $user, Asset $asset, ?array $input): array
    {
        $bundle = $this->catalog->categorySlug($asset->category_id) === 'collections';
        if ($input !== null) {
            if (($input['target'] ?? '') === 'private') {
                $this->accounts->saveFavorite($user->id, $asset->id, ($input['set'] ?? '') === '1');
            } else {
                $item = $this->catalog->member(UserInput::id($input['version'] ?? null) ?? 0);
                if (!$item || $item['id'] !== $asset->id) {
                    throw new DomainException('Выбери версию отдельного ассета.');
                }
                if (($input['target'] ?? '') === 'create') {
                    $this->data->quickCollection($user->id, UserInput::requireText($input, 'title', 'Название', 100, 1),
                        $this->access($input), $item['release']);
                } else {
                    $this->updateCollection($user, $item, $input);
                }
            }
        }
        return [
            'private' => $this->accounts->favorite($user->id, $asset->id) !== null,
            'access' => self::ACCESS,
            'collections' => $bundle ? null : $this->catalog->collections($user->id, $asset->id),
        ];
    }

    private function updateCollection(User $user, array $item, array $input): void
    {
        $this->data->transaction(function () use ($user, $item, $input): void {
            $card = $this->catalog->find(UserInput::text($input, 'target'));
            if (!$card || $card['category_slug'] !== 'collections' || $card['asset']->author_id !== $user->id) {
                throw new DomainException('Выбери свою коллекцию.');
            }
            if ($card['matchedVersion'] !== UserInput::id($input['base'] ?? null)) {
                throw new DomainException('Коллекция изменилась. Открой список заново.');
            }
            $members = array_column($this->catalog->members($card['matchedVersion']), 'release', 'id');
            if (($input['set'] ?? '') === '1') {
                $members[$item['id']] = $item['release'];
            } else {
                unset($members[$item['id']]);
            }
            if (!$members || count($members) > 60) {
                throw new DomainException('В опубликованной коллекции должно остаться от 1 до 60 ассетов.');
            }
            $notes = (isset($members[$item['id']]) ? 'Добавлено: ' : 'Убрано: ') . $item['title'];
            $this->snapshot($card['asset']->id, array_values($members), $notes);
        });
    }

    private function snapshot(int $id, array $members, string $notes): void
    {
        $numbers = array_column($this->catalog->versions($id), 'version');
        $major = (int) $numbers[0];
        $minor = (int) (explode('.', $numbers[0])[1] ?? 0);
        do {
            $number = $major . '.' . (++$minor);
        } while (in_array($number, $numbers, true));
        $release = $this->data->release($id, $number, null, $notes);
        if (!$release) {
            throw new DomainException('Открой список заново.');
        }
        $this->data->collection($release, array_values($members));
    }

    public function reorder(User $user, Asset $asset, array $input): void
    {
        if ($asset->author_id !== $user->id || $this->catalog->categorySlug($asset->category_id) !== 'collections') {
            throw new DomainException('Изменять коллекцию может только автор.');
        }
        $this->data->transaction(function () use ($asset, $input): void {
            $latest = $this->catalog->versions($asset->id)[0]->id;
            $original = array_column($this->catalog->members($latest), 'release');
            $items = $input['order'] ?? [];
            if ($latest !== UserInput::id($input['base'] ?? null) || !is_array($items) || !$items || count($items) > 60) {
                throw new DomainException('Проверь состав коллекции и обнови страницу.');
            }
            $items = array_values(array_map(UserInput::id(...), $items));
            if (array_diff($items, $original) || count(array_unique($items)) !== count($items)) {
                throw new DomainException('Проверь порядок ассетов.');
            }
            if ($items !== $original) {
                $this->snapshot($asset->id, $items, 'Изменён состав или порядок ассетов.');
            }
        });
    }

    private function access(array $input): string
    {
        $value = UserInput::text($input, 'visibility');
        if (!isset(self::ACCESS[$value])) {
            throw new DomainException('Выбери доступ к коллекции.');
        }
        return $value;
    }

    public function form(?Asset $asset, array $input): array
    {
        $type = $asset ? $this->catalog->categorySlug($asset->category_id) : '';
        $members = [];
        if ($type === 'collections' && !$input) {
            $members = $this->catalog->members($this->catalog->versions($asset->id)[0]->id);
        } else {
            $ids = $input['members'] ?? [];
            foreach (is_array($ids) ? array_slice($ids, 0, 60) : [] as $id) {
                $member = $this->catalog->member(UserInput::id($id) ?? 0);
                if ($member) {
                    $members[$member['id']] = $member;
                }
            }
        }
        $card = $asset ? $this->catalog->find($asset->slug) : null;
        return ['base' => $card['matchedVersion'] ?? null, 'currentCover' => $card['cover'] ?? null,
            ...$this->catalog->options(), 'licenses' => $this->catalog->licenses(),
            'blenderVersions' => BlenderVersions::list(), 'type' => $type, 'members' => array_values($members)];
    }

    public function publish(User $user, array $input, array $uploads, ?Asset $asset = null): string
    {
        if ($asset !== null && $asset->author_id !== $user->id) {
            throw new DomainException('Добавлять версии может автор ассета.');
        }
        $type = $this->catalog->categorySlug($asset?->category_id ?? UserInput::id($input['category'] ?? null) ?? 0);
        $bundle = $type === 'collections';
        $version = $bundle ? '1.0' : $this->version($input, 'version', 'Версия ассета');
        $access = $bundle && !$asset ? $this->access($input) : null;
        $nodeType = null;
        if ($type === 'nodes' && !$asset) {
            $nodeType = UserInput::text($input, 'node_type');
            if (!isset(self::NODE_TYPES[$nodeType])) {
                throw new DomainException('Укажи назначение нод.');
            }
        }
        $members = [];
        $blend = $url = null;
        if ($bundle) {
            $ids = $input['members'] ?? null;
            if (!is_array($ids) || count($ids) < 1 || count($ids) > 60) {
                throw new DomainException('Выбери от 1 до 60 разных ассетов.');
            }
            foreach ($ids as $id) {
                $member = $this->catalog->member(UserInput::id($id) ?? 0);
                if (!$member || isset($members[$member['id']])) {
                    throw new DomainException('Выбери одну версию каждого ассета.');
                }
                $members[$member['id']] = $member['release'];
            }
            if ($asset) {
                $this->data->transaction(function () use ($asset, $members, $input): void {
                    $latest = $this->catalog->versions($asset->id)[0]->id;
                    if ($latest !== UserInput::id($input['base'] ?? null)) {
                        throw new DomainException('Состав коллекции изменился. Открой её заново.');
                    }
                    $this->snapshot($asset->id, array_values($members), 'Обновлён состав коллекции.');
                });
                return $asset->slug;
            }
        } elseif ($type === 'addons') {
            $url = UserInput::text($input, 'addon_url');
            if (!filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https') {
                throw new DomainException('Укажи ссылку HTTPS на страницу расширения.');
            }
        } else {
            $blend = $this->upload($uploads, 'blend', 80, true);
            $header = file_get_contents($blend['tmp_name'], false, null, 0, 7);
            if (strtolower(pathinfo($blend['name'], PATHINFO_EXTENSION)) !== 'blend' || $header !== 'BLENDER') {
                throw new DomainException('Загрузи несжатый .blend. В Blender при сохранении отключи Compress.');
            }
        }
        $blender = $bundle ? null : $this->version($input, 'blender', 'Версия Blender');
        if (!$bundle && !in_array($blender, BlenderVersions::list(), true)) {
            throw new DomainException('Выбери минимальную версию Blender из списка.');
        }
        $notes = UserInput::requireText($input, 'notes', 'Описание изменений', 1600, 0);
        $cover = $asset === null ? $this->upload($uploads, 'cover', 8, !$bundle) : null;
        $imageType = $cover ? ImageUpload::extension($cover) : null;
        $clips = in_array($type, ['models', 'animations'], true) ? $this->clips($input, $uploads) : [];
        $rigName = $rigVersion = null;
        if ($clips || ($type === 'models' && UserInput::text($input, 'rig_name') !== '')) {
            $rigName = UserInput::requireText($input, 'rig_name', 'Название рига', 70);
            $rigVersion = $this->version($input, 'rig_version', 'Версия рига');
        } elseif (UserInput::text($input, 'rig_name') !== '' || UserInput::text($input, 'rig_version') !== '') {
            throw new DomainException('Проверь название рига и тип ассета.');
        }
        $category = $license = $title = $description = null;
        $tags = [];
        if ($asset === null) {
            $title = UserInput::requireText($input, 'title', 'Название', 100, $bundle ? 1 : 3);
            $description = UserInput::requireText($input, 'description', 'Описание', 3500, $bundle ? 0 : 5);
            $category = UserInput::id($input['category'] ?? null);
            $license = UserInput::id($input['license'] ?? null);
            $categoryIds = array_column($this->catalog->options()['categories'], 'id');
            if (!in_array($category, $categoryIds, true) || (!$bundle && !in_array($license, array_column($this->catalog->licenses(), 'id'), true))) {
                throw new DomainException('Выбери категорию и лицензию.');
            }
            $tags = $this->tagNames($input);
        }

        $keys = [];
        $slug = $asset?->slug ?? 'asset-' . bin2hex(random_bytes(6));
        try {
            if ($blend) {
                $keys['blend'] = $this->storage->store($blend, 'files', 'blend');
            }
            if ($cover !== null && $imageType !== null) {
                $keys['cover'] = $this->storage->store($cover, 'previews', $imageType);
            }
            foreach ($clips as $index => $clip) {
                $keys['video-' . $index] = $this->storage->store($clip['upload'], 'videos', 'mp4');
            }
            $this->data->transaction(function () use ($asset, $user, $category, $license, $slug, $title, $description, $tags,
                $version, $blender, $notes, $keys, $blend, $rigName, $rigVersion, $clips, $members, $url, $nodeType, $access): void {
                if ($access !== null) {
                    $license = $this->data->collectionLicense();
                }
                $assetId = $asset?->id ?? $this->data->localAsset($user->id, $category, $license, $slug, $title, $description);
                if ($access !== null) {
                    $this->data->visibility($assetId, $access);
                }
                $release = $this->data->release($assetId, $version, $blender, $notes);
                if ($release === null) {
                    throw new DomainException('Такая версия уже опубликована.');
                }
                if ($members) {
                    $this->data->collection($release, array_values($members));
                } elseif ($url) {
                    $this->data->file($release, 'Страница расширения', 'extension', null, $url, null);
                } else {
                    $name = preg_replace('/[\x00-\x1F\x7F\/\\\\]/u', '_', $blend['name']) ?: 'asset.blend';
                    $this->data->file($release, 'Blender', mb_substr($name, 0, 220), $keys['blend'], null, (int) $blend['size']);
                }
                if ($nodeType) {
                    $this->data->nodeType($assetId, $nodeType);
                }
                if (isset($keys['cover'])) {
                    $this->data->preview($assetId, $keys['cover'], null);
                }
                if ($asset === null) {
                    $this->data->setTags($assetId, $tags);
                }
                if ($rigName !== null) {
                    $rig = $this->data->rigVersion($rigName, $rigVersion);
                    $this->data->linkRig($release, $rig);
                    foreach ($clips as $index => $clip) {
                        $this->data->clip($release, $rig, $clip['title'], $keys['video-' . $index]);
                    }
                }
            });
        } catch (Throwable $failure) {
            foreach ($keys as $key) {
                $this->storage->remove($key);
            }
            throw $failure;
        }

        return $slug;
    }

    private function tagNames(array $input): array
    {
        $tagText = UserInput::requireText($input, 'tags', 'Теги', 280, 0);
        $tags = array_values(array_unique(array_filter(array_map(
            static fn (string $tag): string => mb_strtolower(trim($tag)),
            explode(',', $tagText)
        ))));
        if (count($tags) > 10 || array_filter($tags, static fn (string $tag): bool => mb_strlen($tag) > 35)) {
            throw new DomainException('Допустимо до 10 тегов по 35 символов, через запятую.');
        }
        return $tags;
    }

    public function editForm(Asset $asset): array
    {
        return [
            'title' => $asset->title, 'description' => $asset->description,
            'license' => (string) $asset->license_id, 'visibility' => $asset->visibility,
            'node_type' => $asset->node_type,
            'tags' => implode(', ', array_column($this->catalog->tags($asset->id), 'name')),
        ];
    }

    public function edit(User $user, Asset $asset, array $input, array $uploads): void
    {
        if ($asset->author_id !== $user->id) {
            throw new DomainException('Редактировать публикацию может только автор.');
        }
        $type = $this->catalog->categorySlug($asset->category_id);
        $bundle = $type === 'collections';
        $access = $bundle ? $this->access($input) : 'public';
        $title = UserInput::requireText($input, 'title', 'Название', 100, $bundle ? 1 : 3);
        $description = UserInput::requireText($input, 'description', 'Описание', 3500, $bundle ? 0 : 5);
        $license = UserInput::id($input['license'] ?? null);
        if ($bundle) {
            $license = $asset->license_id;
        } elseif (!in_array($license, array_column($this->catalog->licenses(), 'id'), true)) {
            throw new DomainException('Выбери лицензию.');
        }
        $tags = $this->tagNames($input);
        $node = $type === 'nodes' ? UserInput::text($input, 'node_type') : null;
        if ($node !== null && !isset(self::NODE_TYPES[$node])) {
            throw new DomainException('Укажи назначение нод.');
        }
        $cover = $this->upload($uploads, 'cover', 8, false);
        $path = $cover ? $this->storage->store($cover, 'previews', ImageUpload::extension($cover)) : null;
        try {
            $this->data->transaction(function () use ($asset, $user, $title, $description, $license, $tags, $node, $access, $path): void {
                $this->data->edit($asset->id, $user->id, $title, $description, $license);
                $this->data->setTags($asset->id, $tags);
                $this->data->visibility($asset->id, $access);
                if ($node) {
                    $this->data->nodeType($asset->id, $node);
                }
                if ($path) {
                    $this->data->preview($asset->id, $path, null);
                }
            });
        } catch (Throwable $failure) {
            if ($path) {
                $this->storage->remove($path);
            }
            throw $failure;
        }
    }

    private function clips(array $input, array $uploads): array
    {
        $titles = is_array($input['clip_title'] ?? null) ? $input['clip_title'] : [];
        $group = $uploads['video'] ?? [];
        $names = is_array($group['name'] ?? null) ? $group['name'] : [];
        if (count($titles) > 3 || count($names) > 3) {
            throw new DomainException('Для одного релиза можно добавить до трёх видео.');
        }
        $result = [];
        $seen = [];
        foreach (array_unique([...array_keys($titles), ...array_keys($names)]) as $index) {
            $title = UserInput::text($titles, (string) $index);
            $file = [];
            foreach (['name', 'tmp_name', 'error', 'size'] as $field) {
                $file[$field] = $group[$field][$index] ?? null;
            }
            $video = $file['error'] === null ? null : $this->upload(['video' => $file], 'video', 50, false);
            if ($title === '' && $video === null) {
                continue;
            }
            if ($title === '' || mb_strlen($title) > 80 || $video === null
                || (new \finfo(FILEINFO_MIME_TYPE))->file($video['tmp_name']) !== 'video/mp4') {
                throw new DomainException('Для каждого движения добавь название до 80 символов и видео MP4.');
            }
            $name = mb_strtolower($title);
            if (isset($seen[$name])) {
                throw new DomainException('Названия движений в одном релизе должны быть разными.');
            }
            $seen[$name] = true;
            $result[] = ['title' => $title, 'upload' => $video];
        }

        return $result;
    }

    private function version(array $data, string $key, string $label): string
    {
        $version = UserInput::text($data, $key);
        if (!preg_match('/^[0-9]{1,4}(?:\.[0-9]{1,4}){0,3}(?:-[a-zA-Z0-9.-]{1,12})?$/D', $version)) {
            throw new DomainException($label . '. Укажи номер, например 1.2.0.');
        }
        return $version;
    }

    private function upload(array $uploads, string $key, int $limit, bool $required): ?array
    {
        $file = $uploads[$key] ?? null;
        if ($file === null || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
            if ($required) {
                throw new DomainException($key === 'blend' ? 'Приложи файл .blend.' : 'Добавь изображение обложки.');
            }
            return null;
        }
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
            || !is_uploaded_file($file['tmp_name']) || $file['size'] < 1 || $file['size'] > $limit * 1024 * 1024) {
            throw new DomainException('Не удалось принять файл. Для этого поля допустимо до ' . $limit . ' МБ.');
        }
        return $file;
    }
}
