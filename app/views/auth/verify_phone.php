<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * Enter the 6-digit SMS code (sign-up, log in with a code, password reset by phone).
 *
 * @var string   $phone     +2567XXXXXXXX
 * @var string   $action    where the code is sent
 * @var string   $resend    where "Send a new code" posts
 * @var string   $change    a link to change the number
 * @var ?int     $progress  wizard step to show, or null
 * @var array    $extraFields  name => [label, type, attrs] for extra inputs (a new password)
 * @var string   $submitLabel
 */
$extraFields = $extraFields ?? [];
?>
<section class="section-pad-sm auth-body login-page">
    <div class="container">
        <div class="login-shell is-signup">
            <?php if ($progress !== null): ?>
            <?php View::partial('auth_panel', [
                'headline' => 'Let customers find you.',
                'sub'      => 'Show your work and prices to people searching in your town.',
                'points'   => [['check', 'Free to list'], ['verified', 'Checked, usually within 1 working day'], ['whatsapp', 'Customers call or WhatsApp you directly']],
            ]); ?>
            <?php else: ?>
            <?php View::partial('auth_panel', ['headline' => 'Discover more. Connect better. Grow together.', 'sub' => 'Find trusted businesses in Uganda, see their work and prices, and talk to them directly.']); ?>
            <?php endif; ?>

        <div class="login-form-side">
            <?php if ($progress !== null): ?>
                <?php View::partial('wizard_progress', ['step' => (int) $progress, 'titles' => [1 => 'You', 2 => 'Your business', 3 => 'Show customers']]); ?>
            <?php endif; ?>
            <div class="auth-head">
                <h1 class="auth-title">Enter the code we sent</h1>
                <p class="auth-lede">We sent a 6-digit code by SMS to <strong class="tnum"><?= e(format_ug_mobile($phone)) ?></strong>. It can take a minute to arrive.</p>
            </div>

            <form method="POST" action="<?= e(route_url($action)) ?>" class="stack-form">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="sms-code">6-digit code *</label>
                    <input type="text" id="sms-code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7"
                           class="code-input tnum" aria-describedby="sms-code-hint" data-error="sms-code-err" required autofocus>
                    <span class="hint" id="sms-code-hint">e.g. 482 913. Kopii will never phone you to ask for this code.</span>
                    <div id="sms-code-err" class="error-msg">Enter the 6 numbers from the SMS.</div>
                </div>
                <?php foreach ($extraFields as $name => [$label, $type, $attrs]): ?>
                    <div class="field">
                        <label for="sms-<?= e($name) ?>"><?= e($label) ?></label>
                        <input type="<?= e($type) ?>" id="sms-<?= e($name) ?>" name="<?= e($name) ?>" <?= $attrs ?>>
                    </div>
                <?php endforeach; ?>
                <button type="submit" class="btn btn-primary btn-lg btn-block"><?= e($submitLabel ?? 'Confirm') ?></button>
            </form>

            <div class="code-help">
                <form method="POST" action="<?= e(route_url($resend)) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost">No SMS? Send a new code</button>
                </form>
                <a class="btn btn-ghost" href="<?= e($change) ?>">Change the number</a>
            </div>
        </div>
        </div>
    </div>
</section>
