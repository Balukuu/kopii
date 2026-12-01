<?php
defined('KOPII_APP') or exit('Direct access denied.');
$authUser = current_user();
$timelines = [
    'Immediate / This Week',
    'Within 2 weeks',
    'Within a month',
    'Flexible / Planning ahead',
];
?>
<nav class="breadcrumb-bar" aria-label="Breadcrumb">
    <div class="container">
        <ol class="breadcrumb-list">
            <li><a href="<?= e(route_url('/')) ?>">Kopii</a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page">Get matched</li>
        </ol>
    </div>
</nav>

<section class="section-pad-sm" style="background:var(--hero-slate); border-block-end:1px solid var(--slate-200);">
    <div class="container">
        <div class="section-head-center" style="margin-block-end: 1.75rem;">
            <h1 style="margin:0; font-size:clamp(1.85rem, 1.3rem + 1.9vw, 2.6rem); font-weight:400; color:var(--graphite-800); letter-spacing:-0.015em;">
                <?= $isMatched ? 'Your best matches in Uganda' : 'Tell us what you need and get matched' ?>
            </h1>
            <p>
                <?= $isMatched
                    ? 'These businesses fit what you told us best. Pick a few and send them one request.'
                    : 'Answer two quick questions. We show the businesses that fit, and you can send one request to several of them.' ?>
            </p>
            <?php View::partial('how_it_works', ['for' => 'customer']); ?>
        </div>

        <div class="wizard-shell">
            <div class="wizard-progress-head">
                <span id="wizard-progress-label">Get matched</span>
                <span id="wizard-step-status" role="status" aria-live="polite">
                    <?= $isMatched ? 'Step 2 of 2: done' : 'Step 1 of 2: What do you need?' ?>
                </span>
            </div>
            <progress
                id="hire-progress"
                aria-labelledby="wizard-progress-label"
                value="<?= $isMatched ? 100 : 50 ?>"
                max="100"
            ></progress>

            <form action="<?= e(route_url('/hire')) ?>#match-results" method="GET" class="stack-form" data-hire-wizard style="margin-block-start:1.5rem;">
                <input type="hidden" name="matched" value="1">

                <!-- Step 1: what kind of business -->
                <div data-wizard-step="1"<?= $isMatched ? ' hidden' : '' ?>>
                    <div class="stack-form">
                        <fieldset class="form-fieldset">
                            <legend>1. What kind of business do you need?</legend>
                            <div class="wizard-role-grid">
                                <label class="choice-card">
                                    <input type="radio" name="category" value=""<?= $criteria['category'] === '' ? ' checked' : '' ?>>
                                    <div>
                                        <strong class="label-strong">Any kind</strong>
                                        <span class="hint">Show me the best matches in every category</span>
                                    </div>
                                </label>
                                <?php
                                // Categories nobody has joined yet would only lead to "no matches": they wait
                                // behind "Show all categories" (a native toggle, no JavaScript needed).
                                $withListings = array_filter($categories, static fn(array $c): bool => (int) $c['provider_count'] > 0);
                                $noListings   = array_filter($categories, static fn(array $c): bool => (int) $c['provider_count'] === 0);
                                $catCard = static function (array $cat) use ($criteria): void { ?>
                                    <label class="choice-card">
                                        <input type="radio" name="category" value="<?= e($cat['slug']) ?>"<?= $criteria['category'] === $cat['slug'] ? ' checked' : '' ?>>
                                        <div>
                                            <strong class="label-strong"><?= e($cat['name']) ?></strong>
                                            <span class="hint"><?= (int) $cat['provider_count'] > 0 ? e(count_noun((int) $cat['provider_count'], 'business', 'businesses')) : 'Nobody listed yet' ?></span>
                                        </div>
                                    </label>
                                <?php };
                                foreach ($withListings as $cat) {
                                    $catCard($cat);
                                }
                                ?>
                            </div>
                            <?php if (!empty($noListings)): ?>
                                <?php $pickedEmpty = in_array($criteria['category'], array_column($noListings, 'slug'), true); ?>
                                <details class="more-cats"<?= $pickedEmpty ? ' open' : '' ?>>
                                    <summary>Show all categories (<?= count($noListings) ?> more, nobody listed yet)</summary>
                                    <div class="wizard-role-grid">
                                        <?php foreach ($noListings as $cat) { $catCard($cat); } ?>
                                    </div>
                                </details>
                            <?php endif; ?>
                        </fieldset>

                        <fieldset class="form-fieldset">
                            <legend>2. Who would you like to work with?</legend>
                            <div class="choice-grid">
                                <label class="choice-card">
                                    <input type="radio" name="type" value=""<?= $criteria['type'] === '' ? ' checked' : '' ?>>
                                    <div>
                                        <strong class="label-strong">Either is fine</strong>
                                        <span class="hint">Freelancers and businesses</span>
                                    </div>
                                </label>
                                <label class="choice-card">
                                    <input type="radio" name="type" value="freelancer"<?= $criteria['type'] === 'freelancer' ? ' checked' : '' ?>>
                                    <div>
                                        <strong class="label-strong">A freelancer</strong>
                                        <span class="hint">One person working alone</span>
                                    </div>
                                </label>
                                <label class="choice-card">
                                    <input type="radio" name="type" value="business"<?= $criteria['type'] === 'business' ? ' checked' : '' ?>>
                                    <div>
                                        <strong class="label-strong">A business with a team</strong>
                                        <span class="hint">Better for bigger jobs</span>
                                    </div>
                                </label>
                            </div>
                        </fieldset>

                        <div style="display:flex; justify-content:flex-end; gap:0.75rem;">
                            <button type="button" class="btn btn-primary btn-lg" data-wizard-next enterkeyhint="next">
                                Next: where and how much <?= svg_icon('arrow-right', 20) ?>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Step 2: where, when, budget -->
                <div data-wizard-step="2"<?= !$isMatched ? ' hidden' : '' ?>>
                    <div class="stack-form">
                        <h2 id="wizard-step2-heading" tabindex="-1" style="margin:0; font-size:1.2rem; color:var(--slate-950);">
                            Where, when and how much?
                        </h2>

                        <div class="form-row-2">
                            <div class="field">
                                <label for="w-city">Town</label>
                                <select id="w-city" name="city">
                                    <option value="">Anywhere in Uganda</option>
                                    <?php foreach ($cities as $c): ?>
                                        <option value="<?= e($c) ?>"<?= strcasecmp((string) $criteria['city'], $c) === 0 ? ' selected' : '' ?>><?= e($c) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field">
                                <label for="w-price">Your budget</label>
                                <select id="w-price" name="max_price">
                                    <option value="0">Not sure yet</option>
                                    <?php foreach ([350000 => 'Up to UGX 350,000', 600000 => 'Up to UGX 600,000', 1200000 => 'Up to UGX 1,200,000', 2500000 => 'Up to UGX 2,500,000'] as $val => $lbl): ?>
                                        <option value="<?= $val ?>"<?= (int) $criteria['max_price'] === $val ? ' selected' : '' ?>><?= e($lbl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <fieldset class="form-fieldset">
                            <legend>When do you need it?</legend>
                            <div class="choice-grid">
                                <?php foreach ($timelines as $tl): ?>
                                    <label class="choice-card">
                                        <input type="radio" name="timeline" value="<?= e($tl) ?>"<?= $criteria['timeline'] === $tl ? ' checked' : '' ?>>
                                        <span style="font-weight:600; color:var(--slate-900);"><?= e($tl) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>

                        <div class="field">
                            <label for="w-q">Anything special? (optional)</label>
                            <input
                                type="search"
                                id="w-q"
                                name="q"
                                value="<?= e($criteria['q']) ?>"
                                aria-describedby="w-q-hint"
                                spellcheck="false"
                                autocorrect="off"
                            >
                            <span class="hint" id="w-q-hint">e.g. drone video, Kwanjula, 3-piece suit</span>
                        </div>

                        <div style="display:flex; flex-wrap:wrap; justify-content:space-between; gap:0.75rem;">
                            <button type="button" class="btn btn-outline" data-wizard-prev enterkeyhint="previous">
                                <?= svg_icon('chevron-left', 16) ?> Back
                            </button>
                            <button type="submit" class="btn btn-primary btn-lg">
                                <?= svg_icon('sparkles', 20) ?> Show my matches
                            </button>
                        </div>
                    </div>
                </div>
            </form>
            <p class="text-muted" style="margin:1.25rem 0 0; font-size:0.9rem;">
                Rather have businesses come to you? <a href="<?= e(route_url('/opportunities/new')) ?>">Post a request</a> and compare their offers.
            </p>
        </div>
    </div>
</section>

<!-- Matches, and one request to several of them -->
<section id="match-results" class="section-pad">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>
                    <?= $selectedCat ? 'Best ' . e($selectedCat['name']) . ' matches' : 'Your best matches' ?>
                </h2>
                <p>Sorted by: Verified first, then town, budget and how much work they show.</p>
            </div>
            <a href="<?= e(route_url('/explore', array_filter(['category' => $criteria['category'], 'city' => $criteria['city']]))) ?>" class="btn btn-outline btn-sm">
                See all businesses
            </a>
        </div>

        <div class="match-layout">
            <div class="provider-grid">
                <?php foreach ($matches as $p): ?>
                    <?php View::partial('provider_card', ['p' => $p]); ?>
                <?php endforeach; ?>
            </div>

            <aside class="sticky-hire-card" aria-labelledby="brief-dispatch-heading">
                <h3 id="brief-dispatch-heading" style="margin:0 0 0.4rem; font-size:1.25rem; color:var(--slate-950);">
                    Send one request to several
                </h3>
                <p class="text-muted" style="margin:0 0 1.1rem; font-size:0.88rem;">
                    Tick up to 5 businesses. Each gets your request and can reply by phone or WhatsApp.
                </p>

                <form method="POST" action="<?= e(route_url('/hire/brief')) ?>" class="stack-form" aria-labelledby="brief-dispatch-heading">
                    <?= csrf_field() ?>
                    <input type="hidden" name="category" value="<?= e($criteria['category']) ?>">
                    <input type="hidden" name="city" value="<?= e($criteria['city']) ?>">
                    <input type="hidden" name="max_price" value="<?= (int) $criteria['max_price'] ?>">
                    <input type="hidden" name="timeline" value="<?= e($criteria['timeline']) ?>">

                    <div class="visually-hidden" aria-hidden="true">
                        <label for="brief_confirm_hp">Leave blank</label>
                        <input type="text" id="brief_confirm_hp" name="brief_confirm_hp" tabindex="-1" autocomplete="off">
                    </div>

                    <fieldset class="form-fieldset" style="padding:0.95rem;">
                        <legend>Send to (1 to 5) *</legend>
                        <div style="display:grid; grid-template-columns:minmax(0, 1fr); gap:0.5rem;">
                            <?php foreach (array_slice($matches, 0, 5) as $idx => $m): ?>
                                <label class="match-select-row">
                                    <input
                                        type="checkbox"
                                        name="provider_ids[]"
                                        value="<?= (int) $m['id'] ?>"<?= $idx < 3 ? ' checked' : '' ?>
                                    >
                                    <span style="flex:1; min-inline-size:0;">
                                        <strong style="display:block; color:var(--slate-950); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                            <?= e($m['business_name']) ?>
                                        </strong>
                                        <span class="text-muted" style="font-size:0.78rem;">
                                            <?= (int) ($m['match_score'] ?? 90) ?>% match &middot; <?= e($m['city']) ?> &middot; <?= e(format_ugx($m['starting_price_ugx'])) ?>
                                        </span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <div class="field">
                        <label for="b-name">Your name *</label>
                        <input
                            type="text"
                            id="b-name"
                            name="client_name"
                            value="<?= e(old('client_name', $authUser['full_name'] ?? '')) ?>"
                            autocomplete="name"
                            data-error="b-name-err"
                            required
                        >
                        <div id="b-name-err" class="error-msg">Enter your name.</div>
                    </div>

                    <div class="form-row-2">
                        <div class="field">
                            <label for="b-phone">Phone or WhatsApp *</label>
                            <input
                                type="tel"
                                id="b-phone"
                                name="client_phone"
                                value="<?= e(old('client_phone')) ?>"
                                inputmode="tel"
                                autocomplete="tel"
                                aria-describedby="b-phone-hint"
                                data-error="b-phone-err"
                                required
                            >
                            <span class="hint" id="b-phone-hint">e.g. 0772 123 456</span>
                            <div id="b-phone-err" class="error-msg">Enter a phone number like 0772 123 456.</div>
                        </div>

                        <div class="field">
                            <label for="b-email">Email (optional)</label>
                            <input
                                type="email"
                                id="b-email"
                                name="client_email"
                                value="<?= e(old('client_email', $authUser['email'] ?? '')) ?>"
                                autocomplete="email"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                data-error="b-email-err"
                            >
                            <div id="b-email-err" class="error-msg">Check the email address, or leave it empty.</div>
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="field">
                            <label for="b-date">When? (optional)</label>
                            <input type="date" id="b-date" name="event_date" value="<?= e(old('event_date')) ?>">
                        </div>
                        <div class="field">
                            <label for="b-budget">Budget in UGX (optional)</label>
                            <input
                                type="text"
                                inputmode="numeric"
                                id="b-budget"
                                name="budget_ugx"
                                value="<?= e(old('budget_ugx', $criteria['max_price'] > 0 ? (string) $criteria['max_price'] : '')) ?>"
                                placeholder="e.g. 900k"
                            >
                        </div>
                    </div>

                    <div class="field">
                        <label for="b-loc">Where? (optional)</label>
                        <input
                            type="text"
                            id="b-loc"
                            name="event_location"
                            value="<?= e(old('event_location', $criteria['city'])) ?>"
                            placeholder="e.g. Kololo, Kampala or Entebbe"
                        >
                    </div>

                    <div class="field">
                        <label for="b-details">What do you need? *</label>
                        <textarea
                            id="b-details"
                            name="project_details"
                            minlength="8"
                            data-error="b-details-err"
                            required
                            aria-describedby="b-details-hint"
                        ><?= e(old('project_details')) ?></textarea>
                        <span class="hint" id="b-details-hint">e.g. &ldquo;Photos for a Kwanjula in Mukono on 3 May, about 200 guests&rdquo;</span>
                        <div id="b-details-err" class="error-msg">Write a few words about what you need (at least 8 letters).</div>
                    </div>

                    <p class="hint form-privacy">Your name, phone and message go to the businesses you ticked so they can reply. See our <a href="<?= e(route_url('/privacy')) ?>">Privacy Policy</a>.</p>

                    <button type="submit" class="btn btn-primary btn-lg btn-block">
                        <?= svg_icon('mail', 20) ?> Send request
                    </button>

                    <div class="risk-free-box" style="margin-block-start:0.25rem;">
                        <?= svg_icon('shield', 20) ?>
                        <span><strong>Free to ask.</strong> Kopii doesn&rsquo;t take payments yet. Agree the price in writing and don&rsquo;t pay everything upfront. <a href="<?= e(route_url('/safety')) ?>">Safety tips</a></span>
                    </div>
                </form>
            </aside>
        </div>
    </div>
</section>
