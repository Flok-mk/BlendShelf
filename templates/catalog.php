<?php
$base = $bookmarks ? '/favorites' : ($historyMode ? '/history' : '/');
$heading = $author ?? ($bookmarks ? 'Избранное' : ($historyMode ? 'История просмотров' : 'Каталог'));
$models = $filters['category'] === 'models';
$nodes = $filters['category'] === 'nodes';
?>
<div class="library">
    <section class="listing">
        <?php if ($author): ?><img class="banner" src="/users/<?= $filters['author'] ?>/banner" alt=""><?php endif ?>
        <div class="gallery-head">
            <div class="list-head">
                <h1><?php if ($author): ?>
                    <?= avatar($filters['author'], $author) ?>
                    <?= $filters['category'] === 'collections' ? ($filters['author'] === $user?->id ? 'Мои коллекции' : 'Коллекции') : 'Публикации' ?>
                <?php elseif (!$bookmarks && !$historyMode): ?><span class="gallery-title">Ассеты для<br> Blender</span><?php else: ?><?= e($heading) ?><?php endif ?></h1>
                <?php if ($author && $filters['author'] === $user?->id && $filters['category'] !== 'collections'): ?>
                    <a class="button button-secondary" href="/profile/edit"><?= icon('edit',16) ?> Редактировать профиль</a>
                <?php endif ?>
                <?php if ($filters['category']==='collections'): ?><a href="/publish?collection=1" class="button button-primary">＋ Создать коллекцию</a><?php endif ?>
            </div>
            <form id="filters" action="<?= e($base) ?>" method="get">
                <?php if ($filters['author']): ?><input type="hidden" name="author" value="<?= $filters['author'] ?>"><?php endif ?>
                <label class="field-label">Категория
                    <select name="category">
                        <option value="">Все категории</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat->slug) ?>" <?= $filters['category'] === $cat->slug ? 'selected' : '' ?>><?= e($cat->name) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
                <fieldset id="model" <?= $models ? '' : 'hidden disabled' ?>>
                    <label class="check"><input type="checkbox" name="rigged" value="1" <?= $filters['rigged']?'checked':'' ?>>С готовым ригом</label>
                    <select name="rig" aria-label="Риг">
                        <option value="">Любой риг</option>
                        <?php foreach ($rigs as $entry): ?>
                            <option value="<?= $entry['version']->id ?>" <?= $filters['rig']===$entry['version']->id?'selected':'' ?>><?= e($entry['rig']->name.' v'.$entry['version']->version) ?></option>
                        <?php endforeach ?>
                    </select>
                </fieldset>
                <fieldset id="nodes" <?= $nodes ? '' : 'hidden disabled' ?>>
                    <select name="kind" aria-label="Назначение нод">
                        <option value="">Любые ноды</option>
                        <?php foreach (\BlendShelf\Service\PublishingService::NODE_TYPES as $key=>$name): ?>
                            <option value="<?= $key ?>" <?= $filters['kind']===$key?'selected':'' ?>><?= e($name) ?></option>
                        <?php endforeach ?>
                    </select>
                </fieldset>
                <label class="field-label">Версия Blender
                    <select name="blender">
                        <option value="">Любая версия</option>
                        <?php foreach ($blenderVersions as $number): ?>
                            <option value="<?= e($number) ?>" <?= $filters['blender'] === $number ? 'selected' : '' ?>><?= e($number) ?>+</option>
                        <?php endforeach ?>
                        <option value="unknown" <?= $filters['blender'] === 'unknown' ? 'selected' : '' ?>>Версия не указана</option>
                    </select>
                </label>
                <noscript><button class="button button-primary">Найти</button></noscript>
            </form>
        </div>
        <?php if ($bookmarks || $historyMode): ?>
        <nav class="tabs library-tabs" aria-label="Библиотека">
            <a href="/favorites" <?= $bookmarks ? 'aria-current="page"' : '' ?>>Избранное</a>
            <?php if ($user): ?><a href="/?category=collections&amp;author=<?= $user->id ?>">Коллекции</a><?php endif ?>
            <a href="/history" <?= $historyMode ? 'aria-current="page"' : '' ?>>История</a>
        </nav>
        <?php endif ?>
        <div class="tools">
            <span id="total" role="status">Найдено <?= $total ?></span>
            <select form="filters" name="sort" aria-label="Сортировка">
                <?php if ($historyMode): ?><option value="">Недавно просмотренные</option><?php endif ?>
                <option value="popular" <?= $filters['sort']==='popular'?'selected':'' ?>>По популярности</option>
                <option value="recent" <?= $filters['sort']==='recent'?'selected':'' ?>>Сначала новые</option>
                <option value="title" <?= $filters['sort']==='title'?'selected':'' ?>>По названию</option>
            </select>
        </div>
        <div id="results">
            <?php if (!$cards): ?>
                <?php
                $filtered = $filters['q'] || $filters['blender'] || $filters['kind'] || $filters['rig'] || $filters['rigged'];
                $isCollection = $filters['category'] === 'collections';
                [$symbol, $message, $hint] = match (true) {
                    (bool) $filtered => ['search', 'Ничего не найдено', 'Измени запрос или выбери другую версию Blender.'],
                    $bookmarks => ['heart', 'В избранном пока пусто', 'Нажми на сердечко на обложке, чтобы сохранить ассет или добавить его в коллекцию.'],
                    $historyMode => ['time', 'Нет просмотров', 'Здесь появятся недавно открытые ассеты.'],
                    $isCollection => ['collections', 'Пока нет коллекций', 'Собери подходящие ассеты для одного проекта.'],
                    $author !== null => ['profile', 'Пока нет публикаций', 'В этом разделе ещё нет доступных работ.'],
                    default => [$filters['category'] ?: 'all', 'Здесь пока нет ассетов', 'Загрузи свою первую работу в этот раздел.'],
                };
                ?>
                <section class="empty">
                    <?= icon($symbol, 38) ?><h3><?= e($message) ?></h3><p><?= e($hint) ?></p>
                    <?php if (!$filtered && !$bookmarks && !$historyMode && !$isCollection && (!$author || $filters['author'] === $user?->id)): ?>
                        <a class="button button-secondary" href="/publish<?= $filters['category'] ? '?type='.e(rawurlencode($filters['category'])) : '' ?>">Опубликовать первый ассет</a>
                    <?php endif ?>
                </section>
            <?php else: ?>
                <div class="assets <?= $filters['category'] === 'collections' ? 'collection-grid' : '' ?>">
                <?php foreach ($cards as $card): $item=$card['asset']; ?>
                    <article class="card <?= isset($card['members']) ? 'playlist-card' : '' ?>">
                        <a class="card-link" href="<?= e(asset_url($item->slug, $card['matchedVersion'] ?? null, $filters['rig'])) ?>">
                            <div class="card-image">
                                <?php $poster = $card['cover'] ?? $card['members'][0]['cover'] ?? null; ?>
                                <?php if ($poster): ?><img src="/preview/<?= $poster ?><?= $card['cover'] && $item->visibility === 'unlisted' ? '?key='.e($item->slug) : '' ?>" loading="lazy" alt=""><?php endif ?>
                                <?php if (!isset($card['members'])): ?>
                            <span class="downloads" title="Скачивания через BlendShelf">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-label="Скачивания">
                                    <path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/>
                                </svg><?= number_format($card['download_count'], 0, ',', ' ') ?>
                            </span>
                                <?php else: ?><span class="bundle-count"><?= icon('collections',16) ?> <?= count($card['members']) ?></span><?php endif ?>
                            </div>
                            <div class="card-body"><h3><?= e($item->title) ?></h3>
                            </div>
                        </a>
                        <div class="card-meta">
                            <a class="byline" href="/?author=<?= $item->author_id ?>"><?= avatar($item->author_id, $card['author_name']) ?></a>
                            <?= e($card['category_name']) ?><?php if (isset($card['members'])): ?><span><?= e(\BlendShelf\Service\PublishingService::ACCESS[$item->visibility]) ?></span><?php elseif ($card['minimum']): ?><span><?= e($card['minimum']) ?>+</span><?php endif ?>
                        </div>
                        <?php $saved = $card['saved']; $releaseId = $card['matchedVersion']; require __DIR__.'/save.php' ?>
                    </article>
                <?php endforeach ?>
                </div>
                <?php if ($pages > 1): ?>
                    <nav class="pagination" aria-label="Страницы каталога">
                        <?php if ($page > 1): ?>
                            <a class="button button-secondary" href="<?= e(filter_url($base, $filters, ['page' => $page - 1])) ?>">Назад</a>
                        <?php endif ?>
                        <div class="page-numbers">
                        <?php $start = max(1, min($page - 4, $pages - 9)); ?>
                        <?php for ($i = $start; $i <= min($pages, $start + 9); ++$i): ?>
                            <a <?= $i === $page ? 'aria-current="page"' : '' ?> href="<?= e(filter_url($base, $filters, ['page' => $i])) ?>"><?= $i ?></a>
                        <?php endfor ?>
                        </div>
                        <?php if ($page < $pages): ?>
                            <a class="button button-secondary" href="<?= e(filter_url($base, $filters, ['page' => $page + 1])) ?>">Далее</a>
                        <?php endif ?>
                    </nav>
                <?php endif ?>
            <?php endif ?>
        </div>
    </section>
</div>
