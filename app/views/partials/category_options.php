<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * <option>s for a service-category <select>, subcategories indented under their parent.
 *
 * @var array  $categories from CategoryModel::allWithCounts() (tree order, with depth)
 * @var string $valueKey   'id' (forms that save a category) or 'slug' (search filters)
 * @var string $selected   the current value
 * @var bool   $showCounts add "(n)" live listings after each name
 */
$valueKey   = $valueKey ?? 'id';
$selected   = (string) ($selected ?? '');
$showCounts = !empty($showCounts);
foreach ($categories as $cat):
    $value = (string) $cat[$valueKey];
    $depth = (int) ($cat['depth'] ?? 0);
?>
    <option value="<?= e($value) ?>"<?= $selected !== '' && $selected === $value ? ' selected' : '' ?>><?= $depth > 0 ? '&nbsp;&nbsp;&nbsp;&ndash; ' : '' ?><?= e($cat['name']) ?><?= $showCounts ? ' (' . (int) $cat['provider_count'] . ')' : '' ?></option>
<?php endforeach; ?>
