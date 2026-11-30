<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * Language choice (a cookie, so it works without JavaScript). Only languages with a file in /lang
 * are offered; a language whose file is still empty falls back to English word by word.
 *
 * @var string $returnPath
 */
$languages = available_languages();
if (count($languages) < 2) {
    return;
}
?>
<form method="POST" action="<?= e(route_url('/settings/language')) ?>" class="footer-setting">
    <?= csrf_field() ?>
    <input type="hidden" name="return" value="<?= e($returnPath) ?>">
    <label for="lang-select"><?= e(__('footer.language')) ?></label>
    <select id="lang-select" name="lang">
        <?php foreach ($languages as $code => $name): ?>
            <option value="<?= e($code) ?>"<?= $code === current_language() ? ' selected' : '' ?>><?= e($name) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-outline btn-sm"><?= e(__('footer.language_apply')) ?></button>
</form>
