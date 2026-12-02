<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * The dark glowing panel beside the log-in and sign-up forms, with real work photos and the real number
 * of businesses. On phones only the headline shows, as a slim band.
 *
 * @var string $headline
 * @var string $sub
 * @var array  $points optional short facts, each [icon, text]
 */
$panel = AuthController::panelData();
?>
<div class="login-panel">
    <div class="login-panel-top">
        <span class="login-wordmark">Kopii</span>
        <nav class="login-panel-links" aria-label="About Kopii">
            <a href="<?= e(route_url('/help')) ?>">How it works</a>
            <a href="<?= e(route_url('/safety')) ?>">Safety</a>
            <a href="<?= e(route_url('/about')) ?>">About</a>
        </nav>
    </div>
    <div class="login-panel-copy">
        <?php if ($panel['work'] !== [] && $panel['count'] > 0): ?>
            <p class="login-proof">
                <span class="login-proof-photos" aria-hidden="true"><?php foreach ($panel['work'] as $w): ?><?= picture($w['image_path'], '', '2.25rem', 72, 72, ['maxWidth' => 320]) ?><?php endforeach; ?></span>
                <span>Real work from <?= e(count_noun($panel['count'], 'business', 'businesses')) ?></span>
            </p>
        <?php endif; ?>
        <p class="login-headline"><?= e($headline) ?></p>
        <p class="login-sub"><?= e($sub) ?></p>
        <?php if (!empty($points)): ?>
            <ul class="login-points" role="list">
                <?php foreach ($points as [$icon, $text]): ?><li><?= svg_icon($icon, 20) ?> <?= e($text) ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
