<div class="auth-layout">
    <div class="auth-visual"><img src="/static/art-underwater.webp" alt=""></div>
<section class="panel account-panel">
    <h1><?= e($title) ?></h1>
    <?php if ($error !== null): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endif ?>
    <form class="stack" method="post" action="<?= $register ? '/register' : '/login' ?>">
        <input type="hidden" name="_token" value="<?= e($token) ?>">
        <?php if ($register): ?>
            <label class="field-label">Электронная почта
                <input id="email" type="email" name="email" autocomplete="email" maxlength="254" required
                    value="<?= e(input_value($input, 'email')) ?>">
            </label>
        <?php endif ?>
        <label class="field-label"><?= $register ? 'Ник' : 'Ник или почта' ?>
            <input id="nickname" type="text" name="nickname" autocomplete="username" autocapitalize="none" spellcheck="false"
                <?= $register ? 'minlength="2" maxlength="45"' : 'maxlength="254"' ?> required
                value="<?= e(input_value($input, 'nickname')) ?>">
        </label>
        <label class="field-label">Пароль
            <span class="password-field">
            <input id="<?= $register ? 'new-password' : 'current-password' ?>" type="password" name="password"
                autocomplete="<?= $register ? 'new-password' : 'current-password' ?>"
                <?= $register ? 'minlength="8"' : '' ?> required>
            <button type="button" class="reveal">Показать</button></span>
            <?php if ($register): ?><small class="muted">От 8 символов</small><?php endif ?>
        </label>
        <button class="button button-primary" type="submit"><?= $register ? 'Зарегистрироваться' : 'Войти' ?></button>
    </form>
    <p><?= $register ? 'Уже есть аккаунт?' : 'Первый раз здесь?' ?>
        <a href="<?= $register ? '/login' : '/register' ?>"><?= $register ? 'Войти' : 'Зарегистрироваться' ?></a>
    </p>
</section>
</div>
