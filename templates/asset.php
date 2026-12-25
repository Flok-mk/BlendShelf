<?php
$isPlaylist = $category_slug === 'collections';
$showVersions = ($_GET['tab'] ?? '') === 'versions';
$overview = asset_url($asset->slug, $selected->id);
$timeline = $overview . '&tab=versions';
// Provide a local destination even before the script restores the tab's navigation.
$from = parse_url($_SERVER['HTTP_REFERER'] ?? '');
$path = $from['path'] ?? '';
$fromList = in_array($path, ['/', '/favorites', '/history'], true);
$fromPlaylist = !$isPlaylist && $path !== asset_url($asset->slug) && preg_match('~^/assets/[a-z0-9_-]+$~D', $path);
$back = $fromList || $fromPlaylist ? $path . (isset($from['query']) ? '?' . $from['query'] : '') : '/';
?>
<article class="asset-page <?= $showVersions ? 'show-versions' : '' ?>">
    <a class="back" data-back="<?= $isPlaylist ? 'collection' : 'asset' ?>" href="<?= e($back) ?>">← Назад</a>
    <?php if ($isPlaylist && !$showVersions): ?>
        <?php require __DIR__.'/playlist.php' ?>
    <?php else: ?>
    <div class="detail-heading">
        <div class="asset-identity">
            <a class="byline" href="/?author=<?= $asset->author_id ?>"><?= avatar($asset->author_id, $author_name) ?></a>
            <div>
                <a class="category-link" href="<?= e(filter_url('/', ['category' => $category_slug])) ?>"><?= e($category_name) ?></a>
                <h1><?= e($asset->title) ?></h1>
            </div>
        </div>
        <div class="list-controls">
            <?php if ($user?->id === $asset->author_id): ?>
                <a class="button button-secondary" href="<?= e(asset_url($asset->slug)) ?>/edit"><?= icon('edit',16) ?> Редактировать</a>
            <?php endif ?>
            <?php $item = $asset; $saved = $favorite; $releaseId = $selected->id; require __DIR__.'/save.php' ?>
        </div>
    </div>
    <nav class="tabs" aria-label="Разделы ассета">
        <a href="<?= e($overview) ?>" <?= !$showVersions ? 'aria-current="page"' : '' ?>>Обзор</a>
        <a href="<?= e($timeline) ?>" <?= $showVersions ? 'aria-current="page"' : '' ?>>Версии <span><?= count($versions) ?></span></a>
    </nav>
<div class="detail-grid">
    <div class="detail-content">
    <?php if ($showVersions): ?>
        <div class="timeline">
        <?php foreach ($versions as $index => $release): ?>
            <section class="version-entry <?= $release->id === $selected->id ? 'selected' : '' ?>">
                <header>
                    <h2><?= icon('versions') ?><a href="<?= e(asset_url($asset->slug, $release->id)) ?>"><?= e($release->version) ?></a></h2>
                    <?php if (!$index): ?><span class="latest">Последняя</span><?php endif ?>
                    <time datetime="<?= e(substr($release->created_at, 0, 10)) ?>"><?= date('d.m.Y', strtotime($release->created_at)) ?></time>
                </header>
                <?php if ($release->blender_version): ?><p>Blender <?= e($release->blender_version) ?> и новее</p><?php endif ?>
                <?php if ($release->notes !== ''): ?><p class="preserve-lines"><?= e($release->notes) ?></p><?php endif ?>
                <a class="version-action" href="<?= e(asset_url($asset->slug, $release->id)) ?>">Открыть версию →</a>
                <?php foreach ($releaseFiles[$release->id] ?? [] as $file): ?>
                    <a class="version-action release-file" href="<?= e(asset_url($asset->slug).'/download/'.$release->id.'/'.$file->id) ?>">
                        <?= icon('download',16) ?> <?= $file->path !== null ? 'Скачать .blend' : e($file->label) ?> <?= e(display_size($file->bytes)) ?>
                    </a>
                <?php endforeach ?>
            </section>
        <?php endforeach ?>
        </div>
    <?php else: ?>
        <?php if ($cover !== null): ?>
            <a class="cover-link" href="/preview/<?= e($cover) ?>" target="_blank" rel="noopener" aria-label="Открыть обложку в полном размере">
                <img class="detail-cover" src="/preview/<?= e($cover) ?>" alt="<?= e($asset->title) ?>" fetchpriority="high">
                <span>↗</span>
            </a>
        <?php endif ?>
        <?php if ($clips !== []): ?>
            <section class="panel clip-panel" aria-labelledby="clip-title">
                <h2 id="clip-title">Предпросмотр анимации</h2>
                <?php foreach ($clips as $entry): ?>
                    <figure>
                        <video controls loop playsinline preload="metadata" aria-label="<?= e($entry['clip']->title) ?>">
                            <source src="/video/<?= e($entry['clip']->id) ?>" type="video/mp4">
                        </video>
                        <figcaption><strong><?= e($entry['clip']->title) ?></strong><span><?= e($entry['rig']) ?> · ассет v<?= e($selected->version) ?></span></figcaption>
                    </figure>
                <?php endforeach ?>
            </section>
        <?php endif ?>
        <section class="panel description-panel">
            <h2>Описание</h2>
            <p class="preserve-lines"><?= e($asset->description) ?></p>
            <?php if ($tags !== []): ?>
                <div class="tags">
                    <?php foreach ($tags as $tag): ?>
                        <a class="tag" href="<?= e(filter_url('/', ['q' => $tag->name])) ?>"><?= e($tag->name) ?></a>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </section>
    <?php endif ?>
    </div>
    <aside class="detail-sidebar" id="files" aria-label="Выбранная версия">
        <section class="panel download-panel">
            <?php if ($showVersions): ?><h2>Сведения</h2><?php endif ?>
            <a class="version-link" href="<?= e($showVersions ? $overview : $timeline) ?>">
                <span>Версия</span><strong><?= e($selected->version) ?> →</strong>
            </a>
            <?php if ($members && $asset->visibility !== "private"): ?>
                <button class="button button-primary" data-share="<?= e($overview) ?>">Поделиться ссылкой</button>
                <p>Лицензии отдельных файлов указаны в их карточках.</p>
            <?php endif ?>
            <dl class="facts">
                <?php if ($category_slug !== 'collections'): ?><div><dt>Скачиваний</dt><dd><?= number_format($download_count, 0, ',', ' ') ?></dd></div><?php endif ?>
                <?php if ($rigLabel): ?><div><dt>Риг</dt><dd><?= e($rigLabel) ?></dd></div><?php endif ?>
                <?php if ($asset->node_type): ?><div><dt>Ноды</dt><dd><?= e(\BlendShelf\Service\PublishingService::NODE_TYPES[$asset->node_type]) ?></dd></div><?php endif ?>
                <?php if ($selected->blender_version !== null): ?><div><dt>Blender</dt><dd><?= e($selected->blender_version) ?>+</dd></div><?php endif ?>
                <?php if ($category_slug !== 'collections'): ?>
                    <div><dt>Лицензия</dt><dd><a href="<?= e($license->url) ?>" target="_blank" rel="noopener"><?= e($license->name) ?> ↗</a></dd></div>
                <?php else: ?><div><dt>Доступ</dt><dd><?= e(\BlendShelf\Service\PublishingService::ACCESS[$asset->visibility]) ?></dd></div><?php endif ?>
                <div><dt>Обновлено</dt><dd><?= date('d.m.Y', strtotime($selected->created_at)) ?></dd></div>
            </dl>
            <?php foreach ($showVersions ? [] : $files as $index => $file): ?>
                <?php $downloadUrl = asset_url($asset->slug) . '/download/' . $selected->id . '/' . $file->id; ?>
                <a class="button <?= $index === 0 ? 'button-primary' : 'button-secondary' ?> download-button" href="<?= e($downloadUrl) ?>">
                    <span><?= icon('download',18) ?> <?= $file->path !== null ? 'Скачать .blend' : e($file->label) ?></span><span><?= e(display_size($file->bytes)) ?></span>
                </a>
            <?php endforeach ?>
            <?php if ($user !== null && $user->id === $asset->author_id): ?>
                <a class="button button-secondary download-button" href="<?= e(asset_url($asset->slug)) ?>/releases/new">＋ <?= $category_slug === 'collections' ? 'Изменить состав' : 'Добавить версию' ?></a>
            <?php endif ?>
        </section>
    </aside>
</div>
    <?php endif ?>
</article>
