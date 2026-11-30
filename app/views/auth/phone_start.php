<?php
defined('KOPII_APP') or exit('Direct access denied.');
/** @var string $title @var string $lede @var string $action @var string $button */
?>
<section class="section-pad-sm auth-body">
    <div class="container">
        <div class="auth-card auth-card-narrow">
            <div class="auth-head">
                <h1 class="auth-title"><?= e($title) ?></h1>
                <p class="auth-lede"><?= e($lede) ?></p>
            </div>
            <form method="POST" action="<?= e(route_url($action)) ?>" class="stack-form">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="ps-phone">Mobile number *</label>
                    <input type="tel" id="ps-phone" name="phone" value="<?= e(old('phone')) ?>" inputmode="tel" autocomplete="tel" maxlength="20"
                           pattern="[0-9+ ()\-]{9,20}" aria-describedby="ps-phone-hint" data-error="ps-phone-err" required autofocus>
                    <span class="hint" id="ps-phone-hint">e.g. 0772 123 456</span>
                    <div id="ps-phone-err" class="error-msg">Enter a phone number like 0772 123 456.</div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg btn-block"><?= e($button) ?></button>
            </form>
            <p class="auth-switch"><a href="<?= e(route_url('/login')) ?>">Log in with a password instead</a></p>
        </div>
    </div>
</section>
