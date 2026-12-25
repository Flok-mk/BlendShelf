<?php
$artworks = [
    [
        'key' => 'christmas-2025',
        'title' => 'Рождество 2025',
        'alt' => 'Кубический персонаж в праздничном интерьере с тёплым светом',
        'width' => 1680,
        'height' => 709,
    ],
    [
        'key' => 'the-end',
        'title' => 'Край',
        'alt' => 'Кубические персонажи среди островов Края в фиолетовом свете',
        'width' => 1680,
        'height' => 709,
    ],
    [
        'key' => 'underwater',
        'title' => 'Морские глубины',
        'alt' => 'Затопленные каменные руины в зелёно-синей воде',
        'width' => 1680,
        'height' => 630,
    ],
];
?>
<section class="showcase" id="showcase" aria-labelledby="showcase-title" data-art-showcase>
    <div class="showcase-stage">
        <div class="showcase-copy">
            <p class="hero-kicker">Для Minecraft-арта</p>
            <h1 id="showcase-title">Блочные<br> миры<span>.</span></h1>
            <p class="hero-description">Модели, сцены и анимации для Blender.</p>
            <div class="showcase-actions">
                <a class="button button-primary" href="#catalog">Открыть каталог</a>
                <a class="button button-secondary" href="/?category=animations#catalog">Анимации</a>
            </div>
        </div>
        <div class="showcase-visual">
            <div class="showcase-images">
                <?php foreach ($artworks as $index => $art): ?>
                    <figure class="showcase-frame" id="frame-<?= e($art['key']) ?>" data-art-frame="<?= e($art['key']) ?>"
                        <?= $index === 0 ? '' : 'hidden' ?>>
                        <img src="/static/art-<?= e($art['key']) ?>.webp" width="<?= e($art['width']) ?>" height="<?= e($art['height']) ?>"
                            alt="<?= e($art['alt']) ?>" <?= $index === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
                    </figure>
                <?php endforeach ?>
            </div>
            <div class="showcase-caption" aria-live="polite">
                <span>Витрина 3D-артов</span>
                <strong data-art-title><?= e($artworks[0]['title']) ?></strong>
            </div>
        </div>
    </div>
    <div class="showcase-reel" role="group" aria-label="Выбрать 3D-арт" data-art-buttons hidden>
        <?php foreach ($artworks as $index => $art): ?>
            <button type="button" class="reel-button" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"
                aria-controls="frame-<?= e($art['key']) ?>" data-art-select="<?= e($art['key']) ?>" data-art-name="<?= e($art['title']) ?>">
                <img src="/static/thumb-<?= e($art['key']) ?>.webp" alt="" width="184" height="90">
                <span><?= e($art['title']) ?></span>
            </button>
        <?php endforeach ?>
    </div>
</section>
