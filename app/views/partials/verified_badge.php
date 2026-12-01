<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * The Verified badge with a short explanation that opens on tap, keyboard or hover. It is a native
 * popover, so it opens without JavaScript too.
 *
 * @var ?string $verifiedAt when the Kopii team verified the listing
 * @var bool    $compact    smaller badge for cards
 */
static $badgeCount = 0;
$badgeCount++;
$tipId = 'verified-tip-' . $badgeCount;
$when  = !empty($verifiedAt) ? date('j M Y', (int) strtotime((string) $verifiedAt)) : '';
?>
<span class="verified-wrap">
    <button type="button" class="verified-badge<?= !empty($compact) ? ' is-compact' : '' ?>" popovertarget="<?= e($tipId) ?>" aria-describedby="<?= e($tipId) ?>" data-hover-popover>
        <?= svg_icon('verified', 16) ?> Verified
    </button>
    <span id="<?= e($tipId) ?>" class="verified-tip" popover="auto" role="tooltip">
        Kopii checked this business&rsquo;s phone, photos and prices<?= $when !== '' ? ' on ' . e($when) : '' ?>.
        <a href="<?= e(route_url('/about')) ?>#verified"><?= e(__('verified.how')) ?></a>
    </span>
</span>
