<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * The one-line safety reminder shown wherever money is discussed (listings, products, quote forms,
 * requests and offers). Kopii does not take payments yet, so this must never say otherwise.
 */
?>
<p class="safety-line">
    <?= svg_icon('shield', 20) ?>
    <span><?= e(__('safety.line')) ?> <a href="<?= e(route_url('/safety')) ?>"><?= e(__('safety.link')) ?></a></span>
</p>
