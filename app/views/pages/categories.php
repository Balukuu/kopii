<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * @var array $all          every category (for subcategories)
 * @var array $withListings top-level categories with live listings, busiest first
 * @var array $empty        top-level categories nobody has joined yet
 */
?>
<nav class="breadcrumb-bar" aria-label="Breadcrumb">
    <div class="container">
        <ol class="breadcrumb-list">
            <li><a href="<?= e(route_url('/')) ?>">Kopii</a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page">Categories</li>
        </ol>
    </div>
</nav>

<section class="section-pad-sm">
    <div class="container">
        <h1 class="page-title">All categories</h1>
        <p class="text-muted">Choose what you need. The number shows how many businesses you can contact today.</p>

        <?php if (!empty($withListings)): ?>
            <ul class="cat-tiles cat-tiles-full" role="list">
                <?php foreach ($withListings as $cat): ?>
                    <?php $subs = CategoryModel::childrenOf($all, (int) $cat['id']); ?>
                    <li>
                        <a class="cat-tile" href="<?= e(route_url(category_path((string) $cat['slug']))) ?>">
                            <span class="cat-tile-icon"><?= svg_icon((string) $cat['icon'], 24) ?></span>
                            <span class="cat-tile-name"><?= e($cat['name']) ?></span>
                            <span class="cat-tile-count tnum"><?= e(count_noun((int) $cat['provider_count'], 'business', 'businesses')) ?></span>
                            <?php if (!empty($cat['description'])): ?>
                                <span class="cat-tile-desc"><?= e(text_excerpt((string) $cat['description'], 110)) ?></span>
                            <?php endif; ?>
                        </a>
                        <?php if (!empty($subs)): ?>
                            <ul class="cat-subs" role="list" aria-label="<?= e($cat['name']) ?>: kinds">
                                <?php foreach ($subs as $sub): ?>
                                    <li><a href="<?= e(route_url(category_path((string) $sub['slug']))) ?>"><?= e($sub['name']) ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if (!empty($empty)): ?>
            <h2 class="cat-empty-title">Nobody listed yet</h2>
            <p class="text-muted">Do this kind of work? <a href="<?= e(route_url('/register/business')) ?>">List your business free</a> and be the first customers find. Need it? <a href="<?= e(route_url('/opportunities/new')) ?>">Post a request</a>.</p>
            <ul class="cat-empty-list" role="list">
                <?php foreach ($empty as $cat): ?>
                    <li><a class="chip" href="<?= e(route_url(category_path((string) $cat['slug']))) ?>"><?= svg_icon((string) $cat['icon'], 16) ?> <?= e($cat['name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
