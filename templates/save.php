<?php if ($user): ?>
<button class="save" type="button" aria-expanded="false" aria-controls="save-menu"
        aria-label="Избранное · <?= e($item->title) ?>" aria-pressed="<?= $saved ? 'true' : 'false' ?>"
        data-saves="<?= e(asset_url($item->slug)) ?>/saves" data-version="<?= $releaseId ?>">
<?php else: ?>
<a class="save" href="/login" aria-label="Войти для добавления в избранное">
<?php endif ?>
    <svg width="19" height="19" viewBox="0 0 24 24" aria-hidden="true" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linejoin="round">
        <path d="M12 21 3.8 13a5.9 5.9 0 0 1 8.2-8.5A5.9 5.9 0 0 1 20.2 13Z"/>
    </svg>
    <span><?= $saved ? 'Сохранено' : 'Сохранить' ?></span>
<?= $user ? '</button>' : '</a>' ?>
