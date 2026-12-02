<?php
defined('KOPII_APP') or exit('Direct access denied.');
/** @var ?array $provider @var bool $smsAvailable */
?>
<section class="section-pad-sm auth-body login-page" data-draft-clear="signup-">
    <div class="container">
        <div class="login-shell is-signup">
            <?php View::partial('auth_panel', [
                'headline' => 'Let customers find you.',
                'sub'      => 'Show your work and prices to people searching in your town.',
                'points'   => [['check', 'Free to list'], ['verified', 'Checked, usually within 1 working day'], ['whatsapp', 'Customers call or WhatsApp you directly']],
            ]); ?>

        <div class="login-form-side done-card">
            <span class="done-icon" aria-hidden="true"><?= svg_icon('check', 24) ?></span>
            <h1 class="auth-title">Your listing is with us</h1>
            <p class="auth-lede">
                We&rsquo;ll check your listing within 1 working day.
                <?= $smsAvailable ? 'We&rsquo;ll SMS you when it&rsquo;s live.' : 'We&rsquo;ll let you know on your dashboard when it&rsquo;s live.' ?>
            </p>

            <h2 class="done-subtitle">While you wait</h2>
            <ol class="done-steps">
                <li><a href="<?= e(route_url('/dashboard', ['tab' => 'portfolio'])) ?>"><strong>Add 3 photos of your work</strong></a><span class="hint">Customers choose with their eyes.</span></li>
                <li><a href="<?= e(route_url('/dashboard', ['tab' => 'packages'])) ?>"><strong>Add your prices</strong></a><span class="hint">Clear prices save you calls that go nowhere.</span></li>
                <li><a href="<?= e(route_url('/dashboard', ['tab' => 'profile'])) ?>#hours"><strong>Add your opening hours and location</strong></a><span class="hint">So people know when to call and where to find you.</span></li>
            </ol>

            <div class="done-actions">
                <a class="btn btn-primary btn-lg btn-block" href="<?= e(route_url('/dashboard')) ?>">Go to my dashboard</a>
                <?php if ($provider !== null): ?>
                    <a class="btn btn-outline btn-block" href="<?= e(route_url('/provider/' . $provider['slug'])) ?>">Preview my listing</a>
                <?php endif; ?>
            </div>
        </div>
        </div>
    </div>
</section>
