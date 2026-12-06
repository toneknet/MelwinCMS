<?php
$iconLang = $GLOBALS['LANG']['MODULE']['menumaker']['icons'];
$fieldLang = $GLOBALS['LANG']['page']['menu_icon'];
$metadataFile = __DIR__ . '/../config/tabler-search.json';
$metadata = is_file($metadataFile) ? json_decode(file_get_contents($metadataFile), true) : [];
$escape = static function ($value) {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
};
?>
<div class="menumaker-icon-picker" hidden>
    <p><strong><?= $escape($fieldLang[0]) ?></strong> <?= $escape($fieldLang[1]) ?></p>
    <button type="button" class="button" data-open><?= $escape($iconLang['choose']) ?></button>
    <img alt="" width="24" height="24" data-preview hidden>
    <span data-name></span>
    <button type="button" class="button" data-clear><?= $escape($iconLang['clear']) ?></button>
    <dialog aria-label="<?= $escape($iconLang['choose']) ?>">
        <div class="menumaker-icon-controls">
            <label>
                <?= $escape($iconLang['search']) ?>
                <input type="search" data-search autofocus>
            </label>
            <label>
                <?= $escape($iconLang['sort']) ?>
                <select data-sort>
                    <option value="relevance"><?= $escape($iconLang['relevance']) ?></option>
                    <option value="asc"><?= $escape($iconLang['asc']) ?></option>
                    <option value="desc"><?= $escape($iconLang['desc']) ?></option>
                </select>
            </label>
            <button type="button" class="button" data-close><?= $escape($iconLang['close']) ?></button>
        </div>
        <div class="menumaker-icon-grid" data-grid></div>
        <p data-empty hidden><?= $escape($iconLang['empty']) ?></p>
        <button type="button" class="button" data-more hidden><?= $escape($iconLang['more']) ?></button>
    </dialog>
    <script type="application/json"><?= json_encode([
        'catalog' => $iconCatalog,
        'keywords' => $metadata['keywords'] ?? [],
        'aliases' => $iconLang['search_aliases'],
    ], JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
</div>
