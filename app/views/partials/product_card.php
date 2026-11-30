<?php
defined('KOPII_APP') or exit('Direct access denied.');
/** @var array $p a row from ProductModel::search() or forProvider() */
[$stockLabel, $stockClass] = stock_badge((string) $p['stock_status']);
$showSeller = !isset($hideSeller) || !$hideSeller;
$eager = !empty($eager);
?>
<article class="product-card">
    <div class="product-media">
        <?php if (!empty($p['cover_path'])): ?>
            <img src="<?= e(thumb_url($p['cover_path'])) ?>" alt="" width="640" height="480" <?= $eager ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
        <?php else: ?>
            <?php /* No photo yet: the category's picture and the product's name, never an empty grey box. */ ?>
            <div class="product-media-empty is-illustrated" aria-hidden="true">
                <span class="product-media-icon"><?= svg_icon((string) ($p['category_icon'] ?? 'image'), 24) ?></span>
                <span class="product-media-name"><?= e(text_excerpt((string) $p['name'], 48)) ?></span>
                <span class="product-media-cat"><?= e($p['category_name'] ?? '') ?></span>
            </div>
        <?php endif; ?>
        <?php if ($p['stock_status'] !== 'in_stock'): ?>
            <span class="badge <?= e($stockClass) ?>"><?= e($stockLabel) ?></span>
        <?php endif; ?>
        <button type="button" class="card-heart needs-js" data-save-kind="product" data-save-id="<?= (int) $p['id'] ?>" aria-pressed="false" aria-label="Save <?= e($p['name']) ?>">
            <svg class="heart" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
        </button>
    </div>
    <div class="product-card-body">
        <h3 class="product-card-title">
            <a class="card-link" href="<?= e(route_url('/product/' . $p['slug'])) ?>"><?= e($p['name']) ?></a>
        </h3>
        <div class="product-price tnum">
            <?= e(product_price($p['price_ugx'])) ?>
            <?php if ((int) $p['price_ugx'] > 0 && $p['price_unit'] !== 'each'): ?>
                <small><?= e($p['price_unit']) ?></small>
            <?php endif; ?>
        </div>
        <?php if ($showSeller && !empty($p['business_name'])): ?>
            <div class="product-seller">
                <span><?= e($p['business_name']) ?></span>
                <?php if (!empty($p['is_verified'])): ?>
                    <span class="verified-expert-line" style="margin:0;"><?= svg_icon('verified', 16) ?> Verified</span>
                <?php endif; ?>
                <?php if (!empty($p['city'])): ?>
                    <span><?= svg_icon('map-pin', 16) ?> <?= e($p['city']) ?></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</article>
