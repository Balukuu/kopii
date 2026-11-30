<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * @var array $sent    what was just sent (MarketplaceController::confirmSent)
 * @var array $similar other businesses in the same category
 */
$names = $sent['names'];
$one   = count($names) === 1;
$to    = $one ? $names[0] : count($names) . ' businesses';
$what  = $sent['kind'] === 'product' ? 'Message' : 'Request';
$wa    = $sent['product'] !== '' ? wa_text_product($names[0], $sent['product']) : wa_text_business($names[0]);
?>
<section class="section-pad-sm">
    <div class="container sent-wrap">
        <div class="content-panel sent-card" role="status">
            <span class="done-icon" aria-hidden="true"><?= svg_icon('check', 24) ?></span>
            <h1 class="page-title"><?= e($what) ?> sent to <?= e($to) ?></h1>
            <?php if (!$one): ?>
                <p class="sent-names"><?= e(implode(', ', $names)) ?></p>
            <?php endif; ?>
            <p class="sent-lead">
                <?php if ($sent['response_time'] !== ''): ?>
                    <?= $one ? 'They usually reply' : 'The first one usually replies' ?> <strong><?= e(lcfirst($sent['response_time'])) ?></strong>, by phone or WhatsApp.
                <?php else: ?>
                    They will reply by phone or WhatsApp.
                <?php endif; ?>
            </p>
            <?php if ($sent['texted'] || $sent['emailed']): ?>
                <p class="hint">We sent you a copy<?= $sent['texted'] ? ' by SMS' : '' ?><?= $sent['texted'] && $sent['emailed'] ? ' and' : '' ?><?= $sent['emailed'] ? ' by email' : '' ?>.</p>
            <?php endif; ?>

            <div class="sent-actions">
                <?php if ($one && $sent['whatsapp'] !== ''): ?>
                    <a class="btn btn-whatsapp btn-lg btn-block" href="<?= e(whatsapp_url($sent['whatsapp'], $wa)) ?>" target="_blank" rel="noopener">
                        <?= svg_icon('whatsapp', 20) ?> Also message them on WhatsApp
                    </a>
                <?php endif; ?>
                <?php if ($sent['category_slug'] !== ''): ?>
                    <a class="btn btn-outline btn-lg btn-block" href="<?= e(route_url(category_path($sent['category_slug']), query_with(['city' => $sent['city']]))) ?>">See similar businesses</a>
                <?php endif; ?>
                <?php if (is_logged_in()): ?>
                    <a class="btn btn-ghost btn-block" href="<?= e(route_url('/dashboard')) ?>">See my requests</a>
                <?php else: ?>
                    <a class="btn btn-ghost btn-block" href="<?= e(route_url('/register/customer')) ?>">Create a free account to follow your requests</a>
                <?php endif; ?>
            </div>

            <?php View::partial('safety_line'); ?>
        </div>

        <?php if (!empty($similar)): ?>
            <section class="sent-similar" aria-labelledby="sent-similar-title">
                <h2 id="sent-similar-title">Ask another business too</h2>
                <ul class="swipe-row is-wide" role="list">
                    <?php foreach ($similar as $p): ?>
                        <li><?php View::partial('provider_card', ['p' => $p, 'compact' => true]); ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
    </div>
</section>
