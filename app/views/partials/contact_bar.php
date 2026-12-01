<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * The contact bar fixed to the bottom of a phone screen on listing and product pages: three equal
 * buttons, always in reach of a thumb. Hidden on wider screens (the sidebar has the same actions),
 * while a dialog is open and while the keyboard is up (app.js).
 *
 * @var string $label      e.g. "Contact Pearl Lens Studios"
 * @var string $phone
 * @var string $whatsapp
 * @var string $waText     the WhatsApp message to start with
 * @var string $thirdLabel "Get a quote" / "Message seller"
 * @var string $thirdHref  works without JavaScript (opens the form in place)
 * @var string $modalId    the dialog app.js opens instead
 */
?>
<nav class="contact-bar" aria-label="<?= e($label) ?>">
    <a class="contact-bar-btn" href="<?= e(tel_url($phone)) ?>">
        <?= svg_icon('phone', 20) ?><span><?= e(__('action.call')) ?></span>
    </a>
    <a class="contact-bar-btn is-whatsapp" href="<?= e(whatsapp_url($whatsapp, $waText)) ?>" target="_blank" rel="noopener">
        <?= svg_icon('whatsapp', 20) ?><span><?= e(__('action.whatsapp')) ?></span>
    </a>
    <a class="contact-bar-btn is-primary" href="<?= e($thirdHref) ?>" data-open-modal="<?= e($modalId) ?>">
        <?= svg_icon('mail', 20) ?><span><?= e($thirdLabel) ?></span>
    </a>
</nav>
