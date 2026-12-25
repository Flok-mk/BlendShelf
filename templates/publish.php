<div class="publish-panel">
    <a class="back" href="<?= $asset ? e(asset_url($asset->slug)) : '/' ?>">← Назад</a>
    <h1 id="publish-title"><?= e($title) ?></h1>
    <?php if ($asset): ?><p class="editing-name"><?= e($asset->title) ?></p><?php endif ?>
    <?php if ($error !== null): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endif ?>
    <form class="panel stack publish-form" data-type="<?= e($type) ?>" data-edit="<?= (int) $editing ?>" method="post" enctype="multipart/form-data">
        <input type="hidden" name="_token" value="<?= e($token) ?>">
        <?php if ($asset === null || $editing): ?>

                <label class="field-label">Название<input name="title" minlength="<?= $editing && $type === 'collections' ? 1 : 3 ?>" maxlength="100" required
                    value="<?= e(input_value($input, 'title')) ?>"></label>
                <label class="field-label">Описание<textarea name="description" rows="4" maxlength="3500" <?= $editing && $type === 'collections' ? '' : 'minlength="5" required' ?>><?= e(input_value($input, 'description')) ?></textarea></label>
                <div class="form-pair">
                    <?php if (!$editing): ?>
                    <label class="field-label">Категория<select name="category" required>
                        <option value="">Выбери категорию</option>
                        <?php foreach ($categories as $category): ?>
                            <option data-slug="<?= e($category->slug) ?>" value="<?= e($category->id) ?>" <?= (input_value($input, 'category') === (string) $category->id || (!isset($input['category']) && $category->slug === (isset($_GET['collection']) ? 'collections' : ($_GET['type'] ?? '')))) ? 'selected' : '' ?>><?= e($category->name) ?></option>
                        <?php endforeach ?>
                    </select></label>
                    <?php endif ?>
                    <div class="field-label" id="license-field" data-except="collections">
                        <label for="license">Лицензия</label>
                        <select id="license" name="license" <?= $editing && $type === 'collections' ? '' : 'required' ?>>
                        <option value="">Выбери лицензию</option>
                        <?php foreach ($licenses as $license): ?>
                            <option value="<?= e($license->id) ?>" <?= input_value($input, 'license') === (string) $license->id ? 'selected' : '' ?>><?= e($license->name) ?></option>
                        <?php endforeach ?>
                        </select>
                        <details hidden id="license-picker">
                            <summary aria-label="Выбери лицензию"></summary>
                            <div class="popover">
                                <?php foreach ($licenses as $license): ?>
                                    <div class="license-row">
                                        <button type="button" data-license="<?= $license->id ?>"><?= e($license->name) ?></button>
                                        <button type="button" class="help" aria-label="Об условиях <?= e($license->name) ?>"
                                            aria-controls="hint-<?= $license->id ?>" aria-expanded="false">?</button>
                                        <aside class="license-help" id="hint-<?= $license->id ?>" hidden>
                                            <?php $cc0 = $license->name === 'CC0'; ?>
                                            <strong><?= $cc0 ? 'CC0 1.0' : 'CC BY 4.0' ?></strong>
                                            <p>Можно использовать, изменять и распространять работу, в том числе в коммерческих проектах.</p>
                                            <p><?= $cc0 ? 'Указывать автора не обязательно. Могут действовать другие права, например на товарные знаки.'
                                                : 'Укажи автора, добавь ссылку на лицензию и отметь внесённые изменения.' ?></p>
                                            <a target="_blank" rel="noopener noreferrer" href="<?= $cc0
                                                ? 'https://creativecommons.org/publicdomain/zero/1.0/legalcode.en'
                                                : 'https://creativecommons.org/licenses/by/4.0/legalcode.ru' ?>">Полный текст лицензии ↗</a>
                                        </aside>
                                    </div>
                                <?php endforeach ?>
                            </div>
                        </details>
                    </div>
                </div>
                <label class="field-label" data-for="collections">Доступ к коллекции
                    <select name="visibility">
                        <?php foreach (\BlendShelf\Service\PublishingService::ACCESS as $key => $label): ?>
                            <option value="<?= $key ?>" <?= input_value($input,'visibility','private') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
                <label class="field-label">Теги через запятую
                    <input name="tags" maxlength="280" placeholder="Например, лес, природа, low-poly" value="<?= e(input_value($input, 'tags')) ?>">
                </label>
                <label class="field-label" data-for="nodes">Назначение нод
                    <select name="node_type"><?php foreach (\BlendShelf\Service\PublishingService::NODE_TYPES as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= input_value($input,'node_type') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach ?></select>
                </label>
                <label class="file-zone cover-zone">
                    <input type="file" name="cover" accept="image/png,image/jpeg,image/webp" <?= $editing ? "" : "required" ?>>
                    <img alt="" <?= $currentCover ? 'src="/preview/'.e($currentCover).'"' : 'hidden' ?>>
                    <?= icon('image',26) ?>
                    <span><strong><?= $editing ? 'Заменить обложку' : 'Добавить обложку' ?></strong>
                        <small>PNG, JPEG или WebP до 8 МБ</small>
                    </span>
                </label>
        <?php endif ?>
        <?php if (!$editing): ?>
        <section class="stack" data-for="collections">
            <?php if ($asset && $type === 'collections'): ?><input type="hidden" name="base" value="<?= e($base) ?>"><?php endif ?>
            <h2>Состав коллекции <span id="picked-count"></span></h2>
            <p>Выбери от 1 до 60 ассетов. У каждого сохраняется выбранная версия. Обложку можно пропустить.</p>
            <div id="picked"></div>
            <label class="field-label">Поиск по каталогу<input type="search" id="lookup" placeholder="Название ассета"></label>
            <div id="choices"></div>
            <template id="initial-members"><?php foreach ($members as $member): ?>
                <span data-item="<?= e(json_encode($member)) ?>"></span>
            <?php endforeach ?></template>
        </section>

            <div class="form-pair" data-except="collections">
                <label class="field-label">Версия ассета<input name="version" placeholder="1.0" required
                    value="<?= e(input_value($input, 'version', $asset ? '' : '1.0')) ?>"></label>
                <label class="field-label">Версия Blender
                    <select name="blender" required>
                        <option value="">Выбери версию</option>
                        <?php foreach ($blenderVersions as $number): ?>
                            <option value="<?= e($number) ?>" <?= input_value($input, 'blender') === $number ? 'selected' : '' ?>><?= e($number) ?>+</option>
                        <?php endforeach ?>
                    </select>
                </label>
            </div>
            <label class="field-label" data-for="addons">Страница расширения<input type="url" required name="addon_url" placeholder="https://" value="<?= e(input_value($input,'addon_url')) ?>"></label>
            <label class="file-zone" data-except="collections addons">
                <input type="file" name="blend" accept=".blend" required>
                <?= icon('upload',25) ?>
                <span><strong>Перетащи файл .blend или выбери на устройстве</strong>
                    <small>Без сжатия, до 80 МБ</small></span>
            </label>
        <?php endif ?>
        <div class="list-controls">
        <button type="submit" class="button button-primary"><?= $editing ? 'Сохранить изменения' : ($asset === null ? 'Опубликовать ассет' : 'Опубликовать версию') ?></button>
        <a class="button button-quiet" href="<?= $asset ? e(asset_url($asset->slug)) : '/' ?>">Отмена</a>
        </div>
    </form>
</div>
