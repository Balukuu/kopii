<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * @var int   $step        1, 2 or 3
 * @var array $data        the wizard's answers so far (session)
 * @var array $categories  CategoryModel::allWithCounts()
 * @var array $cities
 * @var bool  $smsAvailable
 */
$titles = [1 => 'You', 2 => 'Your business', 3 => 'Show customers'];
$biz = $data['biz'] ?? [];
$val = static fn(string $key): string => old($key, (string) ($biz[$key] ?? ''));
?>
<section class="section-pad-sm auth-body login-page">
    <div class="container">
        <div class="login-shell is-signup">
            <?php View::partial('auth_panel', [
                'headline' => 'Let customers find you.',
                'sub'      => 'Show your work and prices to people searching in your town.',
                'points'   => [['check', 'Free to list'], ['verified', 'Checked, usually within 1 working day'], ['whatsapp', 'Customers call or WhatsApp you directly']],
            ]); ?>

        <div class="login-form-side">
            <div class="auth-head">
                <h1 class="auth-title">List your business free</h1>
                <p class="auth-lede">Three short steps. You can add prices, hours and more photos later.</p>
                <?php View::partial('how_it_works', ['for' => 'business']); ?>
            </div>

            <?php View::partial('wizard_progress', ['step' => $step, 'titles' => $titles]); ?>

            <form method="POST" action="<?= e(route_url('/register/business')) ?>" class="stack-form" enctype="multipart/form-data" data-draft="signup-business-<?= (int) $step ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="step" value="<?= (int) $step ?>">
                <div class="visually-hidden" aria-hidden="true">
                    <label for="company_fax_hp">Leave empty</label>
                    <input type="text" id="company_fax_hp" name="company_fax_hp" tabindex="-1" autocomplete="off">
                </div>

                <?php if ($step === 1): ?>
                    <h2 class="wizard-step-title" id="wizard-step-title">Step 1: You</h2>
                    <?php View::partial('signup_you_fields', ['smsAvailable' => $smsAvailable, 'values' => $data['you'] ?? []]); ?>
                    <button type="submit" class="btn btn-primary btn-lg btn-block"><?= $smsAvailable && empty($data['phone_ok']) ? 'Next: confirm my number' : 'Next' ?> <?= svg_icon('arrow-right', 20) ?></button>

                <?php elseif ($step === 2): ?>
                    <h2 class="wizard-step-title" id="wizard-step-title">Step 2: Your business</h2>

                    <fieldset class="form-fieldset">
                        <legend>Do you work alone or with a team? *</legend>
                        <div class="big-choice">
                            <label class="big-choice-card">
                                <input type="radio" name="provider_type" value="freelancer"<?= $val('provider_type') === 'freelancer' ? ' checked' : '' ?> required>
                                <span class="big-choice-icon" aria-hidden="true"><?= svg_icon('user', 24) ?></span>
                                <strong>Freelancer</strong>
                                <span class="hint">I work alone</span>
                            </label>
                            <label class="big-choice-card">
                                <input type="radio" name="provider_type" value="business"<?= $val('provider_type') === 'business' ? ' checked' : '' ?> required>
                                <span class="big-choice-icon" aria-hidden="true"><?= svg_icon('layers', 24) ?></span>
                                <strong>Business</strong>
                                <span class="hint">A shop, company or team</span>
                            </label>
                        </div>
                    </fieldset>

                    <div class="field">
                        <label for="wz-name">Business name *</label>
                        <input type="text" id="wz-name" name="business_name" value="<?= e($val('business_name')) ?>" maxlength="120" aria-describedby="wz-name-hint" data-error="wz-name-err" required>
                        <span class="hint" id="wz-name-hint">The name customers know you by, e.g. &ldquo;Nakato Tailoring&rdquo;.</span>
                        <div class="error-msg" id="wz-name-err">Enter the name customers know you by.</div>
                    </div>

                    <fieldset class="form-fieldset cat-picker">
                        <legend>What kind of work do you do? *</legend>
                        <div class="field needs-js">
                            <label for="wz-cat-filter">Find your kind of work</label>
                            <input type="search" id="wz-cat-filter" data-filter-choices="#wz-cats" aria-describedby="wz-cat-hint" autocomplete="off">
                            <span class="hint" id="wz-cat-hint">e.g. plumber, salon, photographer</span>
                        </div>
                        <div class="cat-choices" id="wz-cats">
                            <?php foreach ($categories as $cat): ?>
                                <label class="cat-choice" data-choice-text="<?= e(strtolower($cat['name'] . ' ' . ($cat['parent_name'] ?? '') . ' ' . ($cat['keywords'] ?? ''))) ?>">
                                    <input type="radio" name="category_id" value="<?= (int) $cat['id'] ?>"<?= (int) $val('category_id') === (int) $cat['id'] ? ' checked' : '' ?> required>
                                    <span class="cat-choice-icon" aria-hidden="true"><?= svg_icon((string) $cat['icon'], 20) ?></span>
                                    <span><?= (int) ($cat['depth'] ?? 0) > 0 ? e($cat['parent_name']) . ': ' : '' ?><?= e($cat['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="hint cat-none" hidden data-filter-empty>Nothing matches. Clear the search and choose the closest kind.</p>
                    </fieldset>

                    <div class="field">
                        <label for="wz-city">Town *</label>
                        <select id="wz-city" name="city" required data-error="wz-city-err">
                            <option value="">Choose your town</option>
                            <?php foreach ($cities as $c): ?>
                                <option value="<?= e($c) ?>"<?= $val('city') === $c ? ' selected' : '' ?>><?= e($c) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="error-msg" id="wz-city-err">Choose your town.</div>
                    </div>

                    <div class="wizard-actions">
                        <a class="btn btn-outline" href="<?= e(route_url('/register/business', ['step' => 1])) ?>"><?= svg_icon('chevron-left', 20) ?> Back</a>
                        <button type="submit" class="btn btn-primary btn-lg">Next <?= svg_icon('arrow-right', 20) ?></button>
                    </div>

                <?php else: ?>
                    <h2 class="wizard-step-title" id="wizard-step-title">Step 3: Show customers</h2>

                    <div class="field">
                        <label for="wz-headline">In one line, what do you do? *</label>
                        <input type="text" id="wz-headline" name="headline" value="<?= e(old('headline')) ?>" minlength="10" maxlength="160" aria-describedby="wz-headline-hint" data-error="wz-headline-err" required>
                        <span class="hint" id="wz-headline-hint">e.g. &ldquo;Wedding photography in Kampala&rdquo; or &ldquo;Plumbing and water tanks in Gulu&rdquo;.</span>
                        <div class="error-msg" id="wz-headline-err">Write one line about what you do (at least 10 letters).</div>
                    </div>

                    <div class="field photo-field">
                        <label for="wz-photo">A photo of your work (optional)</label>
                        <input type="file" id="wz-photo" name="work_photo" accept="image/jpeg,image/png,image/webp" aria-describedby="wz-photo-hint">
                        <span class="hint" id="wz-photo-hint">Take one now with your phone camera, or choose one. Real work gets more customers than a logo. JPG, PNG or WebP, up to 6 MB.</span>
                    </div>

                    <p class="hint">Prices, opening hours, your location and more photos can be added from your dashboard afterwards.</p>

                    <div class="wizard-actions">
                        <a class="btn btn-outline" href="<?= e(route_url('/register/business', ['step' => 2])) ?>"><?= svg_icon('chevron-left', 20) ?> Back</a>
                        <button type="submit" class="btn btn-primary btn-lg">Create my listing</button>
                    </div>
                    <p class="hint form-privacy">By listing your business you agree to our <a href="<?= e(route_url('/terms')) ?>">Terms</a>, <a href="<?= e(route_url('/listing-rules')) ?>">Listing rules</a> and <a href="<?= e(route_url('/privacy')) ?>">Privacy Policy</a>.</p>
                <?php endif; ?>
            </form>

            <p class="auth-switch">Already listed? <a href="<?= e(route_url('/login')) ?>">Log in</a></p>
        </div>
        </div>
    </div>
</section>
