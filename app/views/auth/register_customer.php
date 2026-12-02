<?php
defined('KOPII_APP') or exit('Direct access denied.');
/** @var bool $smsAvailable */
?>
<section class="section-pad-sm auth-body login-page">
    <div class="container">
        <div class="login-shell is-signup">
            <?php View::partial('auth_panel', [
                'headline' => 'Discover more. Connect better. Grow together.',
                'sub'      => 'Find trusted businesses in Uganda, see their work and prices, and talk to them directly.',
                'points'   => [['star', 'Save the businesses you like'], ['inbox', 'Post what you need and get offers'], ['check', 'Free to use']],
            ]); ?>

        <div class="login-form-side">
            <div class="auth-head">
                <h1 class="auth-title">Create a free account</h1>
                <p class="auth-lede">Save businesses, see your requests and post what you need.</p>
            </div>

            <form method="POST" action="<?= e(route_url('/register/customer')) ?>" class="stack-form" data-draft="signup-customer">
                <?= csrf_field() ?>
                <div class="visually-hidden" aria-hidden="true">
                    <label for="company_fax_hp">Leave empty</label>
                    <input type="text" id="company_fax_hp" name="company_fax_hp" tabindex="-1" autocomplete="off">
                </div>

                <?php View::partial('signup_you_fields', ['smsAvailable' => $smsAvailable]); ?>

                <button type="submit" class="btn btn-primary btn-lg btn-block"><?= $smsAvailable ? 'Send me the code' : 'Create my account' ?></button>
                <p class="hint form-privacy">By creating an account you agree to our <a href="<?= e(route_url('/terms')) ?>">Terms</a> and <a href="<?= e(route_url('/privacy')) ?>">Privacy Policy</a>.</p>
            </form>

            <p class="auth-switch">Already have an account? <a href="<?= e(route_url('/login')) ?>">Log in</a></p>
            <p class="auth-switch">Run a business? <a href="<?= e(route_url('/register/business')) ?>">List it free instead</a></p>
        </div>
        </div>
    </div>
</section>
