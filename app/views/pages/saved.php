<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * @var array $providers saved businesses
 * @var array $products  saved products
 * @var array $recentProviders
 * @var array $recentProducts
 * @var bool  $signedIn
 */
$compareIds = array_map(static fn(array $p): int => (int) $p['id'], $providers);
?>
<nav class="breadcrumb-bar" aria-label="Breadcrumb">
    <div class="container">
        <ol class="breadcrumb-list">
            <li><a href="<?= e(route_url('/')) ?>">Kopii</a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page">Saved</li>
        </ol>
    </div>
</nav>

<section class="section-pad-sm">
    <div class="container" data-live="saved" data-saved-page>
        <h1 class="page-title">Saved</h1>
        <p class="text-muted">
            Tap the heart on a business or product to keep it here.
            <?php if ($signedIn): ?>
                Your saved items are kept on your account, so you see them on any phone.
            <?php else: ?>
                They are kept on this phone. <a href="<?= e(route_url('/login')) ?>">Log in</a> to keep them on any phone.
            <?php endif; ?>
        </p>
        <noscript>
            <p class="alert alert-info">Saving needs JavaScript on this phone. <?= $signedIn ? '' : 'You can still log in to see items saved to your account.' ?></p>
        </noscript>

        <section class="saved-group" aria-labelledby="saved-biz">
            <div class="section-head">
                <h2 id="saved-biz">Businesses <span class="tnum text-muted">(<?= count($providers) ?>)</span></h2>
                <?php if (count($compareIds) >= 2): ?>
                    <a class="btn btn-outline" href="<?= e(route_url('/explore', ['shortlist' => implode(',', $compareIds)])) ?>">Compare these</a>
                <?php endif; ?>
            </div>
            <?php if (empty($providers)): ?>
                <p class="saved-empty">No saved businesses yet. <a href="<?= e(route_url('/explore')) ?>">Find a business</a></p>
            <?php else: ?>
                <div class="provider-grid">
                    <?php foreach ($providers as $p): ?>
                        <?php View::partial('provider_card', ['p' => $p]); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="saved-group" aria-labelledby="saved-prod">
            <div class="section-head">
                <h2 id="saved-prod">Products <span class="tnum text-muted">(<?= count($products) ?>)</span></h2>
            </div>
            <?php if (empty($products)): ?>
                <p class="saved-empty">No saved products yet. <a href="<?= e(route_url('/shop')) ?>">Go to the shop</a></p>
            <?php else: ?>
                <div class="product-grid">
                    <?php foreach ($products as $p): ?>
                        <?php View::partial('product_card', ['p' => $p, 'saveButton' => true]); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <?php if (!empty($recentProviders) || !empty($recentProducts)): ?>
            <section class="saved-group" aria-labelledby="saved-recent">
                <div class="section-head">
                    <h2 id="saved-recent">Recently viewed</h2>
                    <button type="button" class="btn btn-ghost needs-js" data-clear-recent>Clear</button>
                </div>
                <ul class="swipe-row" role="list">
                    <?php foreach ($recentProviders as $p): ?>
                        <li><?php View::partial('provider_card', ['p' => $p]); ?></li>
                    <?php endforeach; ?>
                    <?php foreach ($recentProducts as $p): ?>
                        <li><?php View::partial('product_card', ['p' => $p]); ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
    </div>
</section>
