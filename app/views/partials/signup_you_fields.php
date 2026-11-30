<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * Name, phone, password and optional email: the "You" part of every sign-up.
 *
 * @var bool  $smsAvailable whether a code will be sent to the phone
 * @var array $values       earlier answers (the wizard's step 1), used when there is no old input
 */
$values = $values ?? [];
$val = static fn(string $key): string => old($key, (string) ($values[$key] ?? ''));
$phoneShown = $val('phone') !== '' && str_starts_with($val('phone'), '+256') ? format_ug_mobile($val('phone')) : $val('phone');
?>
<div class="field">
    <label for="su-name">Your name *</label>
    <input type="text" id="su-name" name="full_name" value="<?= e($val('full_name')) ?>" autocomplete="name" maxlength="120" data-error="su-name-err" required>
    <div id="su-name-err" class="error-msg">Enter your name.</div>
</div>

<div class="field">
    <label for="su-phone">Mobile number *</label>
    <input type="tel" id="su-phone" name="phone" value="<?= e($phoneShown) ?>" inputmode="tel" autocomplete="tel" maxlength="20"
           pattern="[0-9+ ()\-]{9,20}" aria-describedby="su-phone-hint" data-error="su-phone-err" required>
    <span class="hint" id="su-phone-hint">e.g. 0772 123 456.<?= $smsAvailable ? ' We will send a 6-digit code to check it.' : '' ?></span>
    <div id="su-phone-err" class="error-msg">Enter a phone number like 0772 123 456.</div>
</div>

<div class="field">
    <label for="su-pass">Choose a password *</label>
    <div class="password-wrap">
        <input type="password" id="su-pass" name="new_password" autocomplete="new-password" minlength="8" maxlength="200"
               aria-describedby="su-pass-hint" data-error="su-pass-err" required>
        <button type="button" class="password-toggle" data-toggle-password="su-pass" aria-pressed="false" aria-label="Show password">
            <?= svg_icon('eye', 20, 'icon-eye') ?>
            <?= svg_icon('eye-off', 20, 'icon-eye-off') ?>
        </button>
    </div>
    <span class="hint" id="su-pass-hint">At least 8 letters or numbers.</span>
    <div id="su-pass-err" class="error-msg">Choose a password of at least 8 letters or numbers.</div>
</div>

<div class="field">
    <label for="su-email">Email (optional)</label>
    <input type="email" id="su-email" name="email" value="<?= e(is_real_email($val('email')) ? $val('email') : '') ?>" autocomplete="email"
           autocapitalize="none" spellcheck="false" maxlength="190" aria-describedby="su-email-hint" data-error="su-email-err">
    <span class="hint" id="su-email-hint">Only if you want copies of messages by email. You can log in with your phone.</span>
    <div id="su-email-err" class="error-msg">Check the email address, or leave it empty.</div>
</div>
