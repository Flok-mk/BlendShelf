<?php
$owner = $user?->id === $asset->author_id;
$latest = $selected->id === $versions[0]->id;
$poster = $cover ?? $members[0]['cover'] ?? null;
$visibility = \BlendShelf\Service\PublishingService::ACCESS[$asset->visibility];
?>
<div class="playlist">
    <aside class="playlist-info">
        <?php if ($poster): ?>
            <img class="playlist-cover" src="/preview/<?= $poster ?><?= $cover && $asset->visibility === 'unlisted' ? '?key='.e($asset->slug) : '' ?>" alt="">
        <?php endif ?>
        <div class="playlist-summary">
            <p class="muted">Коллекция · <?= e($visibility) ?></p>
            <h1><?= e($asset->title) ?></h1>
            <a class="category-link" href="/?author=<?= $asset->author_id ?>"><?= avatar($asset->author_id, $author_name) ?></a>
            <?php if ($asset->description !== ''): ?><p class="preserve-lines"><?= e($asset->description) ?></p><?php endif ?>
            <?php if (!$latest): ?><a class="category-link" href="<?= e(asset_url($asset->slug)) ?>">Открыть актуальный состав →</a><?php endif ?>
            <div class="list-controls">
                <?php if ($asset->visibility !== 'private'): ?>
                    <button class="button button-primary" data-share="<?= e($overview) ?>">Поделиться</button>
                <?php endif ?>
                <?php if ($owner): ?>
                    <a class="button button-secondary" href="<?= e(asset_url($asset->slug)) ?>/edit">Редактировать</a>
                <?php else: ?>
                    <?php $item = $asset; $saved = $favorite; $releaseId = $selected->id; require __DIR__.'/save.php' ?>
                <?php endif ?>
            </div>
            <a class="version-link" href="<?= e($timeline) ?>"><span>История версий</span><strong><?= e($selected->version) ?> →</strong></a>
        </div>
    </aside>
    <form method="post" class="playlist-body" id="members" action="<?= e(asset_url($asset->slug)) ?>/order">
        <input type="hidden" name="_token" value="<?= e($token) ?>">
        <input type="hidden" name="base" value="<?= $selected->id ?>">
        <header>
            <h2>Ассеты <span><?= count($members) ?></span></h2>
            <?php if ($owner && $latest): ?>
                <a class="category-link" href="<?= e(asset_url($asset->slug)) ?>/releases/new">＋ Добавить ассеты</a>
            <?php endif ?>
        </header>
        <?php if (!$members): ?><p>В этой версии нет доступных ассетов.</p><?php endif ?>
        <ol>
            <?php foreach ($members as $member): ?>
                <li>
                    <input type="hidden" name="order[]" value="<?= $member['release'] ?>">
                    <a class="track" href="<?= e(asset_url($member['slug'],$member['release'])) ?>">
                        <?php if ($member['cover']): ?><img src="/preview/<?= $member['cover'] ?>" alt="" loading="lazy"><?php endif ?>
                        <span><strong><?= e($member['title']) ?></strong>
                        <small><?= avatar($member['author_id'], $member['creator']) ?> <?= e($member['category']) ?> · v<?= e($member['version']) ?></small></span>
                    </a>
                    <?php if ($owner && $latest && count($members)>1): ?>
                        <div class="track-actions">
                            <button type="button" data-move="up" aria-label="Выше">↑</button>
                            <button type="button" data-move="down" aria-label="Ниже">↓</button>
                            <button type="button" data-move="remove" aria-label="Убрать из коллекции">×</button>
                        </div>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ol>
        <div class="list-controls" id="order-actions" hidden>
            <button type="submit" class="button button-primary">Сохранить список</button>
            <a class="button button-secondary" href="<?= e($overview) ?>">Отмена</a>
        </div>
    </form>
</div>
