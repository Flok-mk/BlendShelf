<section class="profile-editor">
    <a class="back" href="/?author=<?= $user->id ?>">← Назад</a>
    <?php if ($error): ?><p role="alert" class="notice notice-error"><?= e($error) ?></p><?php endif ?>
    <form id="appearance" method="post" enctype="multipart/form-data">
        <input type="hidden" name="_token" value="<?= e($token) ?>">
        <div class="editor-heading">
            <h1>Оформление профиля</h1>
            <div class="list-controls">
                <a class="button button-quiet" href="/?author=<?= $user->id ?>">Отмена</a>
                <button class="button button-primary" type="submit" disabled>Сохранить</button>
            </div>
        </div>
        <div class="look">
        <?php foreach (['banner' => 'Изменить баннер', 'avatar' => 'Изменить аватар'] as $name => $label): ?>
            <input type="hidden" name="<?= $name ?>_choice" value="keep">
            <input type="file" name="<?= $name ?>" hidden accept="image/png,image/jpeg,image/webp">
            <button type="button" class="edit-<?= $name ?>" data-picture="<?= $name ?>" aria-label="<?= $label ?>">
                <img id="<?= $name ?>-sample" src="/users/<?= $user->id ?>/<?= $name ?>" alt="">
                <span class="camera">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 7h5l2-3h6l2 3h5v13H2Z"/><circle cx="12" cy="13" r="4"/>
                    </svg>
                    <?php if ($name === 'banner'): ?><?= $label ?><?php endif ?>
                </span>
            </button>
        <?php endforeach ?>
            <span class="edit-identity"><?= e($user->nickname ?? $user->name) ?></span>
        </div>
    </form>
    <dialog id="picture-editor" aria-labelledby="picture-title">
        <header><h2 id="picture-title"></h2><button class="button button-quiet" data-close aria-label="Закрыть">×</button></header>
        <div class="picture-body">
            <div id="crop-box">
                <canvas width="1600" height="400" tabindex="0" aria-label="Область кадрирования. Перемещай изображение мышью или стрелками."></canvas>
            </div>
            <label class="zoom-row">Масштаб<input id="zoom" type="range" min="1" max="4" value="1" step="0.01"><output>100%</output></label>
            <div class="picture-buttons">
                <button type="button" class="button button-secondary" id="upload-picture">Загрузить изображение</button>
                <button type="button" class="button button-quiet" id="reset-picture">Сбросить</button>
            </div>
            <p class="muted">Перетащи файл сюда или выбери на устройстве. PNG, JPEG, WebP до 8 МБ.</p>
            <p id="picture-error" role="alert"></p>
            <div id="preset-banners">
                <h3>Баннеры</h3>
                <div class="banner-options">
                <?php foreach ($banners as $key): ?>
                    <button type="button" data-art="<?= e($key) ?>" aria-label="Выбрать баннер <?= e($key) ?>">
                        <img src="/static/thumb-<?= e($key) ?>.webp" alt="">
                    </button>
                <?php endforeach ?>
                </div>
            </div>
        </div>
        <footer><button class="button button-quiet" data-close>Отмена</button><button class="button button-primary" id="apply-picture">Готово</button></footer>
    </dialog>
    <script defer src="/static/profile.js?v=1"></script>
</section>
