<?php
defined('KOPII_APP') or exit('Direct access denied.');
$smsAvailable = Sms::available();
?>
<section class="section-pad-sm auth-body">
    <div class="container">
        <div class="auth-card auth-card-narrow">
            <div class="auth-head">
                <h1 class="auth-title">Forgot your password?</h1>
                <p class="auth-lede">Choose how you want to get back in.</p>
            </div>

            <?php if ($smsAvailable): ?>
                <h2 class="auth-subtitle">By SMS</h2>
                <form method="POST" action="<?= e(route_url('/forgot-password/phone')) ?>" class="stack-form">
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="forgot-phone">Mobile number</label>
                        <input type="tel" id="forgot-phone" name="phone" value="<?= e(old('phone')) ?>" inputmode="tel" autocomplete="tel" maxlength="20"
                               pattern="[0-9+ ()\-]{9,20}" aria-describedby="forgot-phone-hint" data-error="forgot-phone-err" required>
                        <span class="hint" id="forgot-phone-hint">e.g. 0772 123 456. We send a 6-digit code.</span>
                        <div id="forgot-phone-err" class="error-msg">Enter a phone number like 0772 123 456.</div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg btn-block">Send me a code</button>
                </form>
                <div class="auth-or" role="separator"><span>or</span></div>
                <h2 class="auth-subtitle">By email</h2>
            <?php endif; ?>

            <form method="POST" action="<?= e(route_url('/forgot-password')) ?>" class="stack-form">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="forgot-email">Email</label>
                    <input
                        type="email"
                        id="forgot-email"
                        name="email"
                        value="<?= e(old('email')) ?>"
                        autocomplete="username"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        enterkeyhint="send"
                        aria-describedby="forgot-email-hint"
                        data-error="forgot-email-err"
                        required
                    >
                    <span class="hint" id="forgot-email-hint">The email you signed up with. We send a link to choose a new password.</span>
                    <div id="forgot-email-err" class="error-msg">Enter the email you signed up with.</div>
                </div>
                <button type="submit" class="btn <?= $smsAvailable ? 'btn-outline' : 'btn-primary' ?> btn-lg btn-block">Email me a link</button>
            </form>

            <p class="auth-switch">Remembered it? <a href="<?= e(route_url('/login')) ?>"><strong>Back to log in</strong></a></p>
        </div>
    </div>
</section>
