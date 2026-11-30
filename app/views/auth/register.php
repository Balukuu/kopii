<?php
defined('KOPII_APP') or exit('Direct access denied.');
/** @var string $journey business | customer */
$isBusiness   = ($journey ?? 'business') === 'business';
$selectedType = old('provider_type', 'business');
?>
<section class="section-pad auth-body">
    <div class="container">
        <div class="auth-split">
            <div class="auth-card" style="max-inline-size:none; margin:0;">
                <div style="margin-block-end:1.75rem;">
                    <p class="auth-step"><a href="<?= e(route_url('/register')) ?>">&larr; Account types</a></p>
                    <h1 style="margin:0 0 0.45rem; color:var(--graphite-800); font-size:clamp(1.65rem, 2.5vw, 2.15rem); font-weight:600; line-height:1.2;">
                        <?= $isBusiness ? 'List your business on Kopii' : 'Create a customer account' ?>
                    </h1>
                    <p style="margin:0; font-size:0.95rem; color:var(--graphite-700);">
                        <?php if ($isBusiness): ?>
                            Free at launch. Tell customers what you offer, where you are and what it costs. The Kopii team checks each new listing before it goes live.
                        <?php else: ?>
                            Free. Keep track of the businesses you contact, post what you need and leave reviews. You do not need an account just to browse or send a request.
                        <?php endif; ?>
                    </p>
                </div>

                <form method="POST" action="<?= e(route_url('/register')) ?>" class="stack-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="account_role" value="<?= $isBusiness ? 'provider' : 'client' ?>">
                    <div class="visually-hidden" aria-hidden="true">
                        <label for="company_fax_hp">Leave empty</label>
                        <input type="text" id="company_fax_hp" name="company_fax_hp" tabindex="-1" autocomplete="off">
                    </div>

                    <fieldset class="form-fieldset">
                        <legend><?= $isBusiness ? 'Your contact details and sign-in' : 'Your details' ?></legend>
                        <div class="form-row-2">
                            <div class="field">
                                <label for="reg-name">Full Name *</label>
                                <input
                                    type="text"
                                    id="reg-name"
                                    name="full_name"
                                    value="<?= e(old('full_name')) ?>"
                                    placeholder="e.g. Joshua Kato"
                                    autocomplete="name"
                                    enterkeyhint="next"
                                    data-error="reg-name-err"
                                    required
                                >
                                <div id="reg-name-err" class="error-msg">Please enter your full name.</div>
                            </div>
                            <div class="field">
                                <label for="reg-phone">Phone / WhatsApp (+256)<?= $isBusiness ? '&nbsp;*' : ' (optional)' ?></label>
                                <input
                                    type="tel"
                                    id="reg-phone"
                                    name="phone"
                                    value="<?= e(old('phone')) ?>"
                                    placeholder="+256 772 000 000"
                                    autocomplete="tel"
                                    enterkeyhint="next"
                                    data-error="reg-phone-err"
                                    <?= $isBusiness ? 'required' : '' ?>
                                >
                                <div id="reg-phone-err" class="error-msg">Enter a valid Ugandan phone or WhatsApp number.</div>
                            </div>
                        </div>

                        <div class="field">
                            <label for="reg-email">Email *</label>
                            <span id="reg-email-hint" class="hint"><?= $isBusiness ? 'You sign in with it, and customer enquiries are emailed to it' : 'You sign in with it. We never show it publicly' ?></span>
                            <input
                                type="email"
                                id="reg-email"
                                name="email"
                                value="<?= e(old('email')) ?>"
                                placeholder="<?= $isBusiness ? 'hello@yourbusiness.ug' : 'you@example.com' ?>"
                                autocomplete="username"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                aria-describedby="reg-email-hint"
                                data-error="reg-email-err"
                                enterkeyhint="next"
                                required
                            >
                            <div id="reg-email-err" class="error-msg">Please enter a valid email address (e.g. studio@example.com).</div>
                        </div>

                        <div class="field">
                            <label for="reg-password">Create Password *</label>
                            <span id="reg-pass-hint" class="hint">Minimum 8 characters (password manager paste is supported)</span>
                            <div class="password-wrap">
                                <input
                                    type="password"
                                    id="reg-password"
                                    name="new_password"
                                    autocomplete="new-password"
                                    minlength="8"
                                    aria-describedby="reg-pass-hint"
                                    data-error="reg-pass-err"
                                    enterkeyhint="next"
                                    required
                                >
                                <button
                                    type="button"
                                    class="password-toggle"
                                    data-toggle-password="reg-password"
                                    aria-pressed="false"
                                    aria-label="Show password"
                                    aria-describedby="reg-toggle-warn"
                                >
                                    <?= svg_icon('eye', 20, 'icon-eye') ?>
                                    <?= svg_icon('eye-off', 20, 'icon-eye-off') ?>
                                </button>
                            </div>
                            <div id="reg-pass-err" class="error-msg">Password must be at least 8 characters long.</div>
                            <span id="reg-toggle-warn" class="visually-hidden">Warning: displays your password on screen.</span>
                        </div>
                    </fieldset>

                    <?php if ($isBusiness): ?>
                    <fieldset id="provider-onboarding-fields" class="form-fieldset">
                        <legend>About your business</legend>

                        <div class="choice-grid">
                            <label class="choice-card">
                                <input type="radio" name="provider_type" value="business"<?= $selectedType !== 'freelancer' ? ' checked' : '' ?>>
                                <div>
                                    <strong class="label-strong">A business</strong>
                                    <span class="hint">Shop, company, supplier, studio, agency, restaurant, school...</span>
                                </div>
                            </label>
                            <label class="choice-card">
                                <input type="radio" name="provider_type" value="freelancer"<?= $selectedType === 'freelancer' ? ' checked' : '' ?>>
                                <div>
                                    <strong class="label-strong">Self-employed / freelancer</strong>
                                    <span class="hint">An individual offering a service: technician, designer, tutor, photographer...</span>
                                </div>
                            </label>
                        </div>

                        <div class="form-row-2">
                            <div class="field">
                                <label for="reg-biz">Business name *</label>
                                <input
                                    type="text"
                                    id="reg-biz"
                                    name="business_name"
                                    value="<?= e(old('business_name')) ?>"
                                    placeholder="e.g. Kato Hardware &amp; Supplies"
                                    autocomplete="organization"
                                    data-provider-required
                                    data-error="reg-biz-err"
                                    required
                                >
                                <div id="reg-biz-err" class="error-msg">Enter the name customers will see.</div>
                            </div>
                            <div class="field">
                                <label for="reg-cat">Main category *</label>
                                <select id="reg-cat" name="category_id" data-provider-required data-error="reg-cat-err" required>
                                    <option value="">Choose a category...</option>
                                    <?php View::partial('category_options', ['categories' => $categories, 'valueKey' => 'id', 'selected' => old('category_id')]); ?>
                                </select>
                                <div id="reg-cat-err" class="error-msg">Choose the category that fits your business best.</div>
                            </div>
                        </div>

                        <div class="form-row-2">
                            <div class="field">
                                <label for="reg-city">Town or city *</label>
                                <select id="reg-city" name="city">
                                    <?php foreach ($cities as $c): ?>
                                        <option value="<?= e($c) ?>"<?= old('city', 'Kampala') === $c ? ' selected' : '' ?>><?= e($c) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label for="reg-area">Area or neighbourhood (optional)</label>
                                <input type="text" id="reg-area" name="neighborhood" value="<?= e(old('neighborhood')) ?>" placeholder="e.g. Kololo, Ntinda, Nakawa">
                            </div>
                        </div>

                        <div class="field">
                            <label for="reg-serves">Other places you serve (optional)</label>
                            <input type="text" id="reg-serves" name="service_areas" value="<?= e(old('service_areas')) ?>" maxlength="200" placeholder="e.g. Wakiso, Mukono, Entebbe Road">
                            <span class="hint">Customers often want someone close by. Separate places with commas.</span>
                        </div>

                        <div class="form-row-2">
                            <div class="field">
                                <label for="reg-price">Starting price in UGX (optional)</label>
                                <input type="text" inputmode="numeric" id="reg-price" name="starting_price_ugx" value="<?= e(old('starting_price_ugx')) ?>" placeholder="e.g. 50000">
                            </div>
                            <div class="field">
                                <label for="reg-spec">What you offer (comma-separated, optional)</label>
                                <input type="text" id="reg-spec" name="specialties" value="<?= e(old('specialties')) ?>" placeholder="e.g. Plumbing, Water tanks, Repairs">
                            </div>
                        </div>

                        <div class="field">
                            <label for="reg-headline">One-line summary *</label>
                            <input
                                type="text"
                                id="reg-headline"
                                name="headline"
                                value="<?= e(old('headline')) ?>"
                                placeholder="e.g. Hardware, plumbing supplies and fitting in Ntinda"
                                maxlength="160"
                                data-provider-required
                                required
                            >
                        </div>

                        <div class="field">
                            <label for="reg-bio">About your business *</label>
                            <textarea
                                id="reg-bio"
                                name="bio"
                                placeholder="What you sell or do, who your customers are, how long you have been in business and what customers can expect..."
                                data-provider-required
                                enterkeyhint="done"
                                required
                            ><?= e(old('bio')) ?></textarea>
                            <span class="hint">You can add photos, products, prices and opening hours from your dashboard straight after this.</span>
                        </div>
                    </fieldset>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary btn-lg btn-block">
                        <?= $isBusiness ? 'Create my account and send my listing for approval' : 'Create my account' ?>
                    </button>

                    <p class="hint form-privacy" style="text-align:center;">By creating an account you agree to the <a href="<?= e(route_url('/terms')) ?>">Terms of Use</a><?= $isBusiness ? ', the <a href="' . e(route_url('/listing-rules')) . '">Listing Rules</a>' : '' ?> and the <a href="<?= e(route_url('/privacy')) ?>">Privacy Policy</a>.</p>

                    <p style="text-align:center; margin:0; font-size:0.875rem; color:var(--graphite-700);">
                        Already have an account? <a href="<?= e(route_url('/login')) ?>"><strong>Log in</strong></a>
                        &middot;
                        <?php if ($isBusiness): ?>
                            Not a business? <a href="<?= e(route_url('/register/customer')) ?>">Create a customer account</a>
                        <?php else: ?>
                            Run a business? <a href="<?= e(route_url('/register/business')) ?>">List it on Kopii</a>
                        <?php endif; ?>
                    </p>
                </form>
            </div>

            <?php if ($isBusiness): ?>
            <aside class="auth-aside" aria-label="Why list on Kopii">
                <h2 style="margin:0 0 0.85rem; color:#fff; font-size:1.45rem; font-weight:400; line-height:1.25;">
                    What you get as a listed business
                </h2>
                <p style="margin:0 0 1.65rem; font-size:0.9rem; color:#d5defa; line-height:1.6;">
                    Your services, products, photos, prices and contact details on one page customers can find, compare and share.
                </p>

                <ul class="deliverables-list" style="color:#fff; gap:1rem; margin:0 0 1.85rem;">
                    <li>
                        <?= svg_icon('check', 16) ?>
                        <div>
                            <strong class="label-strong on-dark">Free to list at launch</strong>
                            <span class="on-dark-sm">Customers pay you directly. If we ever add a fee, we will tell you in advance.</span>
                        </div>
                    </li>
                    <li>
                        <?= svg_icon('check', 16) ?>
                        <div>
                            <strong class="label-strong on-dark">Enquiries straight to you</strong>
                            <span class="on-dark-sm">Quote requests and product enquiries arrive in your dashboard and by email, with WhatsApp one tap away.</span>
                        </div>
                    </li>
                    <li>
                        <?= svg_icon('check', 16) ?>
                        <div>
                            <strong class="label-strong on-dark">Checked before it goes live</strong>
                            <span class="on-dark-sm">The Kopii team approves every new listing, usually within one working day, so customers can trust what they find.</span>
                        </div>
                    </li>
                    <li>
                        <?= svg_icon('check', 16) ?>
                        <div>
                            <strong class="label-strong on-dark">Earn the Verified badge</strong>
                            <span class="on-dark-sm">Added by hand to businesses with a working Ugandan phone number, photos of their own work and clear UGX prices.</span>
                        </div>
                    </li>
                </ul>

                <div style="padding-block-start:1.35rem; border-block-start:1px solid rgba(255,255,255,0.16);">
                    <p style="margin:0; font-size:0.86rem; font-weight:300; color:#ebeced; line-height:1.6;">
                        Read the <a href="<?= e(route_url('/listing-rules')) ?>" style="color:#fff;">listing rules</a> to see what we check.
                    </p>
                </div>
            </aside>
            <?php else: ?>
            <aside class="auth-aside" aria-label="Why create a customer account">
                <h2 style="margin:0 0 0.85rem; color:#fff; font-size:1.45rem; font-weight:400; line-height:1.25;">
                    What a customer account adds
                </h2>
                <p style="margin:0 0 1.65rem; font-size:0.9rem; color:#d5defa; line-height:1.6;">
                    Browsing and contacting businesses is free and needs no account. An account helps when you use Kopii often.
                </p>
                <ul class="deliverables-list" style="color:#fff; gap:1rem; margin:0 0 1.85rem;">
                    <li>
                        <?= svg_icon('check', 16) ?>
                        <div>
                            <strong class="label-strong on-dark">All your requests in one place</strong>
                            <span class="on-dark-sm">See every quote request and enquiry you have sent, and to whom.</span>
                        </div>
                    </li>
                    <li>
                        <?= svg_icon('check', 16) ?>
                        <div>
                            <strong class="label-strong on-dark">Post what you need</strong>
                            <span class="on-dark-sm">Describe a job, a supply need or a tender, and let businesses send you proposals.</span>
                        </div>
                    </li>
                    <li>
                        <?= svg_icon('check', 16) ?>
                        <div>
                            <strong class="label-strong on-dark">Reviews that count</strong>
                            <span class="on-dark-sm">Reviews from customers who contacted a business through Kopii are published straight away.</span>
                        </div>
                    </li>
                </ul>
            </aside>
            <?php endif; ?>
        </div>
    </div>
</section>
