<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * @var string $kind    service | product
 * @var array  $rows    from CategoryModel::adminList()
 * @var array  $icons   allowed icon names
 * @var ?array $editing the category being edited, if any
 */
View::partial('admin_header', ['adminTab' => $adminTab]);

$isProduct = $kind === 'product';
$listUrl   = route_url('/admin/categories', ['kind' => $kind]);
$e         = $editing;
?>
<section class="section-pad-sm">
    <div class="container">
        <p class="text-muted">
            Categories are the lists people choose from. <strong>Service categories</strong> are what providers are listed under;
            <strong>shop categories</strong> are what products are filed under. A service category can sit under another as a <strong>subcategory</strong>
            (one level). Each category has a public page with its description at the top. A category's web address is made from its first name and never changes,
            so renaming is always safe.
        </p>

        <nav class="filter-tabs" aria-label="Category list">
            <a class="filter-tab" href="<?= e(route_url('/admin/categories', ['kind' => 'service'])) ?>"<?= !$isProduct ? ' aria-current="page"' : '' ?>>Service categories</a>
            <a class="filter-tab" href="<?= e(route_url('/admin/categories', ['kind' => 'product'])) ?>"<?= $isProduct ? ' aria-current="page"' : '' ?>>Shop categories</a>
        </nav>

        <div class="admin-card" id="category-form">
            <h2><?= $e !== null ? 'Edit "' . e($e['name']) . '"' : 'Add a ' . ($isProduct ? 'shop' : 'service') . ' category' ?></h2>
            <form method="POST" action="<?= e(route_url('/admin/categories/save')) ?>" class="stack-form">
                <?= csrf_field() ?>
                <input type="hidden" name="kind" value="<?= e($kind) ?>">
                <?php if ($e !== null): ?>
                    <input type="hidden" name="category_id" value="<?= (int) $e['id'] ?>">
                <?php endif; ?>

                <div class="form-row-2">
                    <div class="field">
                        <label for="cat-name">Name *</label>
                        <input type="text" id="cat-name" name="name" value="<?= e($e['name'] ?? '') ?>" maxlength="60" required>
                    </div>
                    <div class="field">
                        <label for="cat-icon">Icon</label>
                        <select id="cat-icon" name="icon">
                            <?php foreach ($icons as $icon): ?>
                                <option value="<?= e($icon) ?>"<?= ($e['icon'] ?? 'briefcase') === $icon ? ' selected' : '' ?>><?= e(ucfirst($icon)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="field">
                    <label for="cat-desc">Description</label>
                    <textarea id="cat-desc" name="description" rows="2" maxlength="255" placeholder="One or two sentences about what belongs here"><?= e($e['description'] ?? '') ?></textarea>
                    <span class="hint">Shown to visitors at the top of the category's public page, and to search engines. Up to 255 characters.</span>
                </div>
                <?php if (!$isProduct): ?>
                    <div class="field">
                        <label for="cat-keywords">Search keywords</label>
                        <textarea id="cat-keywords" name="keywords" rows="2" maxlength="500" aria-describedby="cat-keywords-hint"><?= e($e['keywords'] ?? '') ?></textarea>
                        <span class="hint" id="cat-keywords-hint">Words people search for that should find this category, separated by commas. Include everyday words and common misspellings, e.g. <em>plumber, fundi, leaking pipe</em> or <em>salon, saloon, braids</em>. A subcategory also matches its parent's keywords.</span>
                    </div>
                <?php endif; ?>
                <?php if (!$isProduct): ?>
                    <?php $parents = array_values(array_filter($rows, static fn(array $r): bool => (int) ($r['depth'] ?? 0) === 0 && (int) $r['id'] !== (int) ($e['id'] ?? 0))); ?>
                    <div class="field">
                        <label for="cat-parent">Parent category</label>
                        <select id="cat-parent" name="parent_id">
                            <option value="0">None: this is a top-level category</option>
                            <?php foreach ($parents as $p): ?>
                                <option value="<?= (int) $p['id'] ?>"<?= (int) ($e['parent_id'] ?? 0) === (int) $p['id'] ? ' selected' : '' ?>><?= e($p['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="hint">Pick one to make this a subcategory (for example "Plumbing" under "Home Repairs"). A top-level category's page also lists its subcategories' businesses.</span>
                    </div>
                <?php endif; ?>
                <div class="field" style="max-inline-size:12rem;">
                    <label for="cat-sort">Order</label>
                    <input type="text" inputmode="numeric" id="cat-sort" name="sort_order" value="<?= (int) ($e['sort_order'] ?? (count($rows) + 1)) ?>" maxlength="3">
                    <span class="hint">Smaller numbers come first.</span>
                </div>
                <div class="cell-actions">
                    <button type="submit" class="btn btn-primary btn-sm"><?= $e !== null ? 'Save changes' : 'Add category' ?></button>
                    <?php if ($e !== null): ?>
                        <a class="btn btn-outline btn-sm" href="<?= e($listUrl) ?>">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <?php if (empty($rows)): ?>
            <p class="empty-state">There are no <?= $isProduct ? 'shop' : 'service' ?> categories yet. Add the first one above.</p>
        <?php else: ?>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Order</th>
                            <th scope="col">Category</th>
                            <th scope="col"><?= $isProduct ? 'Products' : 'Listings' ?></th>
                            <?php if (!$isProduct): ?><th scope="col">Opportunities</th><?php endif; ?>
                            <th scope="col">Manage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <?php $uses = (int) $row['uses']; ?>
                            <tr>
                                <td class="tnum"><?= (int) $row['sort_order'] ?></td>
                                <?php $isSub = (int) ($row['depth'] ?? 0) > 0; ?>
                                <td<?= $isSub ? ' class="is-subcategory"' : '' ?>>
                                    <span style="display:inline-flex; align-items:center; gap:0.5rem;">
                                        <?php if ($isSub): ?><span aria-hidden="true">&ndash;</span><?php endif; ?>
                                        <?= svg_icon((string) $row['icon'], 16) ?>
                                        <strong><?= e($row['name']) ?></strong>
                                    </span>
                                    <?php if ($isSub): ?>
                                        <span class="cell-sub">Subcategory of <?= e($row['parent_name']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!$isProduct): ?>
                                        <a class="cell-sub" href="<?= e(route_url(category_path((string) $row['slug']))) ?>"><?= e(category_path((string) $row['slug'])) ?></a>
                                    <?php else: ?>
                                        <span class="cell-sub">/<?= e($row['slug']) ?></span>
                                    <?php endif; ?>
                                    <?php if (trim((string) ($row['description'] ?? '')) === ''): ?>
                                        <span class="cell-sub">No description yet</span>
                                    <?php endif; ?>
                                    <?php if (!$isProduct): ?>
                                        <span class="cell-sub"><?= trim((string) ($row['keywords'] ?? '')) !== '' ? 'Keywords: ' . e(text_excerpt((string) $row['keywords'], 80)) : 'No search keywords yet' ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="tnum"><?= $uses ?></td>
                                <?php if (!$isProduct): ?><td class="tnum"><?= (int) $row['opportunity_uses'] ?></td><?php endif; ?>
                                <td>
                                    <div class="cell-actions">
                                        <a class="btn btn-outline btn-sm" href="<?= e(route_url('/admin/categories', ['kind' => $kind, 'edit' => (string) (int) $row['id']])) ?>#category-form">Edit</a>
                                        <?php if ($uses === 0 && (int) ($row['child_count'] ?? 0) === 0): ?>
                                            <form method="POST" action="<?= e(route_url('/admin/categories/delete')) ?>" data-confirm="Yes, delete">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="kind" value="<?= e($kind) ?>">
                                                <input type="hidden" name="category_id" value="<?= (int) $row['id'] ?>">
                                                <button type="submit" class="btn btn-danger-outline btn-sm">Delete</button>
                                            </form>
                                        <?php elseif ($uses === 0): ?>
                                            <span class="cell-sub">Has subcategories: cannot delete</span>
                                        <?php else: ?>
                                            <span class="cell-sub">In use: cannot delete</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
