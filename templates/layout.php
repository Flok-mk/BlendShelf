<!doctype html>
<html lang="ru" class="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Ассеты для Blender и витрина Minecraft-арта">
    <title><?= e($title) ?> · BlendShelf</title>
    <link rel="icon" href="/static/mark.png?v=2" type="image/png">
    <script src="/static/theme.js?v=25"></script>
    <link rel="stylesheet" href="/static/app.css?v=25">
    <script defer src="/static/app.js?v=25"></script>
</head>
<body>
<a class="skip" href="#main">К содержанию</a>
<header class="topbar">
    <div class="shell topbar-inner">
        <a class="brand" href="/" aria-label="BlendShelf, открыть каталог"><span class="mark" aria-hidden="true"></span>Blend<span>Shelf</span></a>
        <?php if ($template !== 'catalog'): ?><form method="get" action="/" id="site-search" hidden></form><?php endif ?>
        <label class="lib-search">
            <?= icon('search',20) ?>
            <input type="search" form="<?= $template === 'catalog' ? 'filters' : 'site-search' ?>" name="q"
                placeholder="Название или теги" aria-label="Поиск" title="Разделяй слова пробелом или запятой. Минус перед словом исключит его из поиска." maxlength="100" value="<?= e($filters['q'] ?? '') ?>">
            <kbd aria-hidden="true">/</kbd>
        </label>
        <div class="topbar-actions">
            <button type="button" class="theme" aria-label="Сменить тему">
                <svg viewBox="0 0 24 24" aria-hidden="true" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <g class="sun"><circle cx="12" cy="12" r="4.3"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></g>
                    <path class="moon" d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10Z"/>
                </svg>
            </button>
            <?php if ($user !== null): ?>
                <details id="profile">
                    <summary aria-label="Меню профиля"><?= avatar($user->id, $user->nickname ?? $user->name) ?></summary>
                    <nav class="popover" aria-label="Личный кабинет">
                        <a href="/?author=<?= $user->id ?>"><?= icon('profile', 17) ?> Мои публикации</a>
                        <a href="/profile/edit"><?= icon('edit', 17) ?> Редактировать профиль</a>
                        <a href="/favorites"><?= icon('heart', 17) ?> Избранное</a>
                        <a href="/history"><?= icon('time', 17) ?> История просмотров</a>
                        <a href="/?category=collections&amp;author=<?= $user->id ?>"><?= icon('collections', 17) ?> Мои коллекции</a>
                        <form method="post" action="/logout">
                            <input type="hidden" name="_token" value="<?= e($token) ?>">
                            <button type="submit"><?= icon('exit', 17) ?> Выйти</button>
                        </form>
                    </nav>
                </details>
            <?php else: ?>
                <a class="button button-quiet" href="/login">Войти</a>
            <?php endif ?>
            <a aria-label="Опубликовать" class="button button-primary top-publish" href="/publish"><span aria-hidden="true">+</span> Опубликовать</a>
        </div>
    </div>
</header>
<main class="shell main" id="main">
    <?php if ($notice !== null): ?>
        <div class="notice <?= $notice['error'] ? 'notice-error' : '' ?>" role="<?= $notice['error'] ? 'alert' : 'status' ?>">
            <?= e($notice['message']) ?>
        </div>
    <?php endif ?>
    <?php require __DIR__ . '/' . $template . '.php' ?>
</main>
<?php if ($user): ?>
    <div id="save-menu" class="popover" data-token="<?= e($token) ?>" hidden aria-label="Сохранить в коллекцию" role="group"></div>
<?php endif ?>
<footer class="footer">
    <div class="shell footer-inner">
        <a class="brand footer-brand" href="/"><span class="mark" aria-hidden="true"></span>Blend<span>Shelf</span></a>
        <a class="to-top" href="#main">Наверх ↑</a>
    </div>
</footer>
</body>
</html>
