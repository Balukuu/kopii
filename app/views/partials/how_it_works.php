<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * "How does this work?": three short steps that open in place (a native toggle, no JavaScript needed).
 *
 * @var string $for customer | business | requests
 */
$steps = match ($for ?? 'customer') {
    'business' => [
        ['Tell us about you and your business', 'It takes about 5 minutes. Listing is free.'],
        ['We check your listing', 'Usually within 1 working day. We SMS you when it is live.'],
        ['Customers contact you', 'By phone, WhatsApp or a request in your dashboard.'],
    ],
    'requests' => [
        ['Post what you need', 'Say what, where, when and your budget. Your phone number is never shown.'],
        ['Businesses send offers', 'With their price and how long it takes. You get each one by SMS and email.'],
        ['Choose one and agree in writing', 'Kopii does not take payments. Do not pay everything upfront.'],
    ],
    default => [
        ['Search', 'Type what you need and your town.'],
        ['Compare', 'Look at photos of real work, prices in UGX and reviews.'],
        ['Contact them directly', 'Call, WhatsApp or send a request. It is free.'],
    ],
};
?>
<details class="how-explainer">
    <summary><?= svg_icon('sparkles', 16) ?> How does this work?</summary>
    <ol>
        <?php foreach ($steps as [$title, $text]): ?>
            <li><strong><?= e($title) ?></strong> <span><?= e($text) ?></span></li>
        <?php endforeach; ?>
    </ol>
</details>
