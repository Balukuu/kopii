<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * Save (heart) and Share buttons for a listing or a product.
 *
 * Saving keeps the item on this phone (localStorage) and, for a signed-in person, in their account,
 * so it shows on the Saved page. Saving needs JavaScript, so the button only appears when it runs.
 * Share uses the phone's own share sheet where there is one; otherwise a small panel offers
 * "Share on WhatsApp" (a plain link, so it works without JavaScript) and "Copy link".
 *
 * @var int    $saveId
 * @var string $saveKind  business | product
 * @var string $saveName
 * @var string $shareUrl  absolute URL
 * @var string $shareText
 */
static $shareCount = 0;
$shareCount++;
$panelId = 'share-panel-' . $shareCount;
?>
<div class="save-share">
    <button type="button" class="btn btn-outline save-btn needs-js" data-save-kind="<?= e($saveKind) ?>" data-save-id="<?= (int) $saveId ?>" aria-pressed="false"
            aria-label="Save <?= e($saveName) ?>">
        <svg class="heart" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
        <span data-save-label data-on="<?= e(__('action.saved')) ?>" data-off="<?= e(__('action.save')) ?>"><?= e(__('action.save')) ?></span>
    </button>
    <button type="button" class="btn btn-outline share-btn" popovertarget="<?= e($panelId) ?>" data-share data-share-url="<?= e($shareUrl) ?>" data-share-title="<?= e($shareText) ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
        <span><?= e(__('action.share')) ?></span>
    </button>
    <div id="<?= e($panelId) ?>" class="share-panel" popover="auto" aria-label="Share">
        <a class="btn btn-whatsapp btn-block" href="https://wa.me/?text=<?= e(rawurlencode($shareText . ' ' . $shareUrl)) ?>" target="_blank" rel="noopener">
            <?= svg_icon('whatsapp', 20) ?> Share on WhatsApp
        </a>
        <label class="visually-hidden" for="<?= e($panelId) ?>-url">Link to this page</label>
        <input type="text" id="<?= e($panelId) ?>-url" value="<?= e($shareUrl) ?>" readonly data-share-input>
        <button type="button" class="btn btn-outline btn-block needs-js" data-copy-link="<?= e($shareUrl) ?>">Copy link</button>
        <p class="hint" data-copy-status role="status"></p>
    </div>
</div>
