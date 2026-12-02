<?php
defined('KOPII_APP') or exit('Direct access denied.');
$smsAvailable = Sms::available();
?>
<section class="section-pad-sm auth-body login-page">
    <div class="container">
        <div class="login-shell">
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
                <?php if (!empty($panelWork) && $businessCount > 0): ?>
                    <p class="login-proof">
                        <span class="login-proof-photos" aria-hidden="true"><?php foreach ($panelWork as $w): ?><?= picture($w['image_path'], '', '2.25rem', 72, 72, ['maxWidth' => 320]) ?><?php endforeach; ?></span>
                        <span>Real work from <?= e(count_noun($businessCount, 'business', 'businesses')) ?></span>
                    </p>
                <?php endif; ?>
                <p class="login-headline">Discover more. Connect better. Grow together.</p>
                <p class="login-sub">Find trusted businesses in Uganda, see their work and prices, and talk to them directly.</p>
            </div>
        </div>

        <div class="login-form-side">
            <div class="auth-head">
                <h1 class="auth-title">Log in</h1>
                <p class="auth-lede">Manage your listing, or see your saved businesses and requests.</p>
            </div>

            <form method="POST" action="<?= e(route_url('/login')) ?>" class="stack-form">
                <?= csrf_field() ?>

                <div class="field">
                    <label for="login-email">Mobile number or email *</label>
                    <input
                        type="text"
                        id="login-email"
                        name="login"
                        value="<?= e(old('login', old('email'))) ?>"
                        autocomplete="username"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        enterkeyhint="next"
                        aria-describedby="login-email-hint"
                        data-error="login-email-err"
                        required
                        autofocus
                    >
                    <span class="hint" id="login-email-hint">e.g. 0772 123 456, or the email you signed up with</span>
                    <div id="login-email-err" class="error-msg">Enter your mobile number or email.</div>
                </div>

                <div class="field">
                    <label for="login-password">Password *</label>
                    <div class="password-wrap">
                        <input
                            type="password"
                            id="login-password"
                            name="current_password"
                            autocomplete="current-password"
                            enterkeyhint="done"
                            data-error="login-pass-err"
                            required
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            data-toggle-password="login-password"
                            aria-pressed="false"
                            aria-label="Show password"
                        >
                            <?= svg_icon('eye', 20, 'icon-eye') ?>
                            <?= svg_icon('eye-off', 20, 'icon-eye-off') ?>
                        </button>
                    </div>
                    <div id="login-pass-err" class="error-msg">Enter your password.</div>
                    <p class="login-forgot"><a href="<?= e(route_url('/forgot-password')) ?>">Forgot password?</a></p>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block">Log in</button>
            </form>

            <?php if ($smsAvailable): ?>
                <div class="auth-or" role="separator"><span>or</span></div>
                <a class="btn btn-outline btn-lg btn-block" href="<?= e(route_url('/login/code')) ?>"><?= svg_icon('phone', 20) ?> Log in with an SMS code</a>
            <?php endif; ?>

            <p class="auth-switch">New to Kopii? <a href="<?= e(route_url('/register/customer')) ?>"><strong>Create a free account</strong></a></p>
            <p class="auth-switch">Run a business? <a href="<?= e(route_url('/register/business')) ?>"><strong>List it free</strong></a></p>

            <div class="login-facts">
                <p>Why people use Kopii</p>
                <ul role="list">
                    <li><?= svg_icon('verified', 20) ?> Hand-checked Verified badge</li>
                    <li><?= svg_icon('whatsapp', 20) ?> Direct contact</li>
                    <li><?= svg_icon('check', 20) ?> Free to search</li>
                </ul>
            </div>
        </div>
        </div>

            <?php if (app_is_local()): ?>
            <!-- Local development only (app_env = local): these accounts exist only in the throw-away SQLite demo database. -->
            <div class="demo-logins">
                <p class="demo-logins-title">Demo accounts (this computer only)</p>
                <div class="demo-logins-buttons">
                    <button type="button" class="btn btn-outline btn-sm" data-demo-email="pearl@kopii.online" data-demo-pass="KopiiDemo2026!">Business (photographer)</button>
                    <button type="button" class="btn btn-outline btn-sm" data-demo-email="client@kopii.online" data-demo-pass="KopiiDemo2026!">Customer</button>
                    <button type="button" class="btn btn-outline btn-sm" data-demo-email="admin@kopii.online" data-demo-pass="KopiiAdmin2026!">Kopii admin</button>
                </div>
            </div>
            <?php endif; ?>
    </div>
</section>
