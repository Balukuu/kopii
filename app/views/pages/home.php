<?php
defined('KOPII_APP') or exit('Direct access denied.');

// Organisations for the logo bar under the hero. The bar is only shown when app/config/clients.php
// lists clients who have agreed to be named (it ships empty).
$trustedClients = require KOPII_ROOT . '/app/config/clients.php';

// Live counts are only worth showing once they impress; below this the hero leans on its promises.
$showHeroStats = (int) ($stats['providers'] ?? 0) >= 50;

// "I'm looking for ..." choices and what the search box asks for with each. app.js swaps the wording
// when the visitor picks one; without JavaScript the first wording stays and /search still sends the
// form to the right page (Talent and Business & Services are /explore filtered by provider type).
$heroModes = [
    'talent' => [
        'label'       => 'Talent',
        'q'           => 'What do you need done?',
        'where'       => 'Area or town',
        'where_list'  => 'hero-places',
    ],
    'business' => [
        'label'       => 'Business & Services',
        'q'           => 'What service do you need?',
        'where'       => 'Area or town',
        'where_list'  => 'hero-places',
    ],
    'products' => [
        'label'       => 'Products',
        'q'           => 'What are you looking for?',
        'where'       => 'Town',
        'where_list'  => 'hero-towns',
    ],
];
$heroDefaultMode = 'talent';
?>
<!-- 1. Hero: say what Kopii is, search straight away, show real work -->
<section class="home-hero" aria-labelledby="home-hero-title">
    <div class="container home-hero-grid<?= empty($heroWork) ? ' is-text-only' : '' ?>">
        <div class="home-hero-copy">
            <p class="home-hero-eyebrow">One Marketplace. Endless Possibilities.</p>
            <h1 id="home-hero-title">Find trusted photographers, caterers, electricians <span class="home-hero-nowrap">&amp; more</span> across Uganda</h1>
            <p class="home-hero-lead">Kopii is where people, businesses, products and services come together.<span class="home-hero-lead-more"> Discover trusted businesses, find what you need, and connect with opportunities that move you forward, whether you&rsquo;re looking for something or building something of your own.</span></p>

            <form class="hero-search-form" action="<?= e(route_url('/search')) ?>" method="get" role="search" aria-label="Search Kopii" data-hero-search>
                <div class="hero-intent">
                    <span class="hero-intent-label" id="hero-intent-label">I&rsquo;m looking for</span>
                    <div class="hero-modes" role="radiogroup" aria-labelledby="hero-intent-label">
                        <?php foreach ($heroModes as $modeKey => $mode): ?>
                            <label class="hero-mode">
                                <input
                                    type="radio"
                                    name="find"
                                    value="<?= e($modeKey) ?>"
                                    data-q-placeholder="<?= e($mode['q']) ?>"
                                    data-where-placeholder="<?= e($mode['where']) ?>"
                                    data-where-list="<?= e($mode['where_list']) ?>"
                                    <?= $modeKey === $heroDefaultMode ? 'checked' : '' ?>
                                >
                                <span><?= e($mode['label']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="hero-search">
                    <div class="hero-search-field is-what">
                        <label for="hero-q" class="visually-hidden">What you are looking for</label>
                        <?= svg_icon('search', 20, 'hero-search-icon') ?>
                        <input type="search" id="hero-q" name="q" maxlength="80" autocomplete="off" enterkeyhint="search"
                               placeholder="<?= e($heroModes[$heroDefaultMode]['q']) ?>" data-hero-q>
                    </div>
                    <div class="hero-search-field is-where">
                        <label for="hero-where" class="visually-hidden">Where</label>
                        <?= svg_icon('map-pin', 20, 'hero-search-icon') ?>
                        <input type="search" id="hero-where" name="where" maxlength="60" autocomplete="off" spellcheck="false" enterkeyhint="search"
                               list="hero-places" placeholder="<?= e($heroModes[$heroDefaultMode]['where']) ?>" data-hero-where>
                    </div>
                    <button type="submit" class="btn btn-primary hero-search-submit">Search</button>
                </div>

                <datalist id="hero-places">
                    <?php foreach (array_unique(array_merge($areaSuggestions, $cities)) as $place): ?>
                        <option value="<?= e($place) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
                <datalist id="hero-towns">
                    <?php foreach ($cities as $town): ?>
                        <option value="<?= e($town) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </form>

            <?php if (!empty($heroCategories)): ?>
                <div class="hero-popular">
                    <span class="hero-popular-label" id="hero-popular-label">Popular:</span>
                    <ul class="hero-popular-list" role="list" aria-labelledby="hero-popular-label">
                        <?php foreach ($heroCategories as $cat): ?>
                            <li>
                                <a class="hero-chip" href="<?= e(route_url('/explore', ['category' => $cat['slug']])) ?>">
                                    <?= svg_icon($cat['icon'] ?: 'sparkles', 16) ?>
                                    <?= e($cat['name']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <ul class="hero-promises" role="list">
                <?php if ($showHeroStats): ?>
                    <li class="tnum"><?= svg_icon('layers', 16) ?> <?= number_format((int) $stats['providers']) ?> providers in <?= number_format((int) $stats['cities']) ?> towns</li>
                <?php endif; ?>
                <li><?= svg_icon('image', 16) ?> See past work and UGX prices before you call</li>
                <li><?= svg_icon('verified', 16) ?> <a href="#verified">Verified providers are checked by hand</a></li>
                <li><?= svg_icon('whatsapp', 16) ?> Talk directly by WhatsApp or phone</li>
                <li><?= svg_icon('check', 16) ?> Free to browse and contact</li>
            </ul>

            <p class="hero-list-cta">
                Offer a service or sell products?
                <a href="<?= e(route_url('/register')) ?>">List your business, free at launch <?= svg_icon('arrow-right', 16) ?></a>
            </p>
        </div>

        <?php if (!empty($heroWork)): ?>
            <div class="hero-work" aria-label="Recent work from providers on Kopii" role="group">
                <?php foreach ($heroWork as $i => $w): ?>
                    <?php
                    $full  = asset_url($w['image_path']);
                    $thumb = thumb_url($w['image_path']);
                    $price = (int) ($w['starting_price_ugx'] ?? 0);
                    ?>
                    <a class="hero-work-tile<?= $i === 0 ? ' is-lead' : '' ?>" href="<?= e(route_url('/provider/' . $w['provider_slug'])) ?>">
                        <img
                            src="<?= e($i === 0 ? $full : $thumb) ?>"
                            <?php if ($thumb !== $full): ?>srcset="<?= e($thumb) ?> 640w, <?= e($full) ?> 1600w" sizes="<?= $i === 0 ? '(min-width: 64rem) 30rem, 100vw' : '(min-width: 64rem) 15rem, 50vw' ?>"<?php endif; ?>
                            alt="<?= e($w['title']) ?>"
                            width="640" height="480"
                            <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>
                        >
                        <span class="hero-work-caption">
                            <span class="hero-work-name">
                                <?= e($w['business_name']) ?>
                                <?php if (!empty($w['is_verified'])): ?>
                                    <span class="hero-work-verified" title="Verified"><?= svg_icon('verified', 16) ?><span class="visually-hidden"> (Verified)</span></span>
                                <?php endif; ?>
                            </span>
                            <span class="hero-work-meta tnum">
                                <?= e($w['provider_city'] ?? 'Uganda') ?><?php if ($price > 0): ?> · From <?= e(format_ugx($price)) ?><?php endif; ?>
                            </span>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if (!empty($trustedClients)): ?>
<!-- 2. Client logo bar: only clients who have agreed to be shown (app/config/clients.php) -->
<div class="trust-sector-bar">
    <div class="container trust-sector-inner">
        <span class="trust-label">Trusted By Leading<br>Brands and Startups</span>
        <ul class="trust-wordmarks" role="list">
            <?php foreach ($trustedClients as $client): ?>
                <li class="trust-brand-item">
                    <img
                        class="trust-logo"
                        src="<?= e(asset_url($client['logo'])) ?>"
                        alt="<?= e($client['name']) ?>"
                        width="<?= (int) ($client['width'] ?? 240) ?>"
                        height="<?= (int) ($client['height'] ?? 64) ?>"
                        loading="lazy"
                    >
                    <?php if (!empty($client['case_study'])): ?>
                        <a class="trust-case-link" href="<?= e(route_url('/explore', ['tab' => 'work', 'q' => $client['query'] ?? $client['name']])) ?>">
                            Watch the Case Study<span class="visually-hidden"> for <?= e($client['name']) ?></span>
                        </a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
<?php endif; ?>
<?php $topCategories = array_slice($categories, 0, 6); ?>

<section class="section-pad surface-white">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Browse by type of work</h2>
                <p>Every listing shows real portfolio work and a starting price in UGX.</p>
            </div>
        </div>

        <div class="category-grid">
            <?php foreach ($topCategories as $cat): ?>
                <a class="category-tile" href="<?= e(route_url('/explore', ['category' => $cat['slug']])) ?>">
                    <span class="category-icon"><?= svg_icon($cat['icon'], 24) ?></span>
                    <h3><?= e($cat['name']) ?></h3>
                    <p><?= e($cat['description']) ?></p>
                    <?php if ((int) ($cat['provider_count'] ?? 0) > 0): ?>
                        <span class="category-count tnum"><?= (int) $cat['provider_count'] ?> <?= (int) $cat['provider_count'] === 1 ? 'provider' : 'providers' ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section-pad surface-grey">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Providers on Kopii</h2>
                <p>Switch category to compare starting prices, or save providers to a shortlist.</p>
            </div>
        </div>

        <div class="vertical-tabs-shell" data-vertical-tabs>
            <div class="vertical-tablist" focusgroup="tablist nomemory" aria-label="Provider categories">
                <?php foreach ($verticalTabs as $i => $vt): ?>
                    <button
                        type="button"
                        id="tab-<?= e($vt['id']) ?>"
                        class="vertical-tab"
                        data-panel-id="panel-<?= e($vt['id']) ?>"
                        aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"<?= $i === 0 ? ' focusgroupstart' : '' ?>
                    >
                        <?= svg_icon($vt['icon'], 20) ?>
                        <span><?= e($vt['label']) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="vertical-panels-stage">
                <?php foreach ($verticalTabs as $i => $vt): ?>
                    <div
                        id="panel-<?= e($vt['id']) ?>"
                        role="tabpanel"
                        aria-labelledby="tab-<?= e($vt['id']) ?>"<?= $i > 0 ? ' hidden="until-found"' : '' ?>
                    >
                        <div class="tabpanel-inner">
                            <div class="provider-grid">
                                <?php foreach ($vt['providers'] as $p): ?>
                                    <?php View::partial('provider_card', ['p' => $p]); ?>
                                <?php endforeach; ?>
                            </div>

                            <div class="panel-actions">
                                <a href="<?= e(route_url('/explore', $vt['slug'] !== '' ? ['category' => $vt['slug']] : [])) ?>" class="btn btn-outline">
                                    See all <?= e(strtolower($vt['label'])) ?> <?= svg_icon('arrow-right', 16) ?>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($latestProducts)): ?>
<section class="section-pad surface-white">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Shop from Ugandan businesses</h2>
                <p>New products with prices in UGX. Message the seller to ask questions and arrange delivery.</p>
            </div>
            <a href="<?= e(route_url('/shop')) ?>" class="btn btn-outline">Browse the shop <?= svg_icon('arrow-right', 16) ?></a>
        </div>
        <div class="product-grid">
            <?php foreach ($latestProducts as $p): ?>
                <?php View::partial('product_card', ['p' => $p]); ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($latestOpportunities)): ?>
<section class="section-pad surface-grey">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Open opportunities</h2>
                <p>Projects, jobs, tenders and supply requests. Send a proposal with your price and timeline.</p>
            </div>
            <a href="<?= e(route_url('/opportunities')) ?>" class="btn btn-outline">See all opportunities <?= svg_icon('arrow-right', 16) ?></a>
        </div>
        <div class="opp-list">
            <?php foreach ($latestOpportunities as $o): ?>
                <?php View::partial('opportunity_card', ['o' => $o, 'kinds' => $opportunityKinds]); ?>
            <?php endforeach; ?>
        </div>
        <div class="board-cta" style="margin-block-start:var(--space-5);">
            <div>
                <h3>Need something done?</h3>
                <p>Post what you need and let providers come to you.</p>
            </div>
            <a href="<?= e(route_url('/opportunities/new')) ?>" class="btn btn-primary">Post an opportunity</a>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($showcaseWork)): ?>
<section class="section-pad surface-white">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Recent work from providers</h2>
                <p>Open any photo to see the project, then request a quote from the person who made it.</p>
            </div>
            <a href="<?= e(route_url('/explore', ['tab' => 'work'])) ?>" class="btn btn-outline">
                See all work <?= svg_icon('arrow-right', 16) ?>
            </a>
        </div>

        <div class="work-grid">
            <?php foreach ($showcaseWork as $w): ?>
                <?php View::partial('work_card', ['w' => $w]); ?>
            <?php endforeach; ?>
        </div>

        <?php $testimonials = require KOPII_ROOT . '/app/config/testimonials.php'; ?>
        <?php if (!empty($testimonials)): ?>
            <div class="testimonial-grid">
                <?php foreach ($testimonials as $t): ?>
                    <article class="testimonial-card">
                        <blockquote>&ldquo;<?= e($t['quote']) ?>&rdquo;</blockquote>
                        <div class="testimonial-author">
                            <strong><?= e($t['name']) ?></strong>
                            <span><?= e($t['detail'] ?? '') ?></span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<section class="section-pad surface-grey">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>From brief to booked in three steps</h2>
            </div>
        </div>

        <ol class="how-steps">
            <li class="how-step">
                <span class="how-step-num tnum" aria-hidden="true">1</span>
                <h3>Describe the job</h3>
                <p>Tell the <a href="<?= e(route_url('/hire')) ?>">matching wizard</a> what you need, where, by when, and your budget in UGX.</p>
            </li>
            <li class="how-step">
                <span class="how-step-num tnum" aria-hidden="true">2</span>
                <h3>Compare providers</h3>
                <p>See ranked matches with portfolio samples, itemized UGX packages, and client reviews.</p>
            </li>
            <li class="how-step">
                <span class="how-step-num tnum" aria-hidden="true">3</span>
                <h3>Contact them directly</h3>
                <p>Send one brief to up to five providers, or open WhatsApp. You agree the price with them directly.</p>
            </li>
        </ol>
    </div>
</section>

<section class="section-pad surface-navy" id="verified">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>How a provider earns the Verified badge</h2>
                <p>Anyone can list for free. Our team adds the badge by hand after checking the three things below. A listing without it simply has not been checked yet.</p>
            </div>
            <a href="<?= e(route_url('/about')) ?>" class="btn btn-transparent">How verification works</a>
        </div>

        <div class="vetting-grid">
            <div class="vetting-stage">
                <span class="vetting-num tnum" aria-hidden="true">1</span>
                <h3>Reachable in Uganda</h3>
                <p>We confirm the provider&rsquo;s Ugandan phone or WhatsApp number works.</p>
            </div>
            <div class="vetting-stage">
                <span class="vetting-num tnum" aria-hidden="true">2</span>
                <h3>Original portfolio</h3>
                <p>We look for genuine work by the provider, with no stock images or other people&rsquo;s photos.</p>
            </div>
            <div class="vetting-stage">
                <span class="vetting-num tnum" aria-hidden="true">3</span>
                <h3>Clear UGX pricing</h3>
                <p>A starting rate or itemized packages, with deliverables and a realistic turnaround.</p>
            </div>
        </div>

        <p class="vetting-note">
            Verification is not a guarantee of quality. Agree scope, price, and deadlines in writing before you pay.
        </p>
    </div>
</section>

<section class="section-pad surface-white">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Popular searches</h2>
            </div>
        </div>

        <div class="skills-directory-grid">
            <div class="skills-col">
                <h3>Visual &amp; creative</h3>
                <ul>
                    <li><a href="<?= e(route_url('/explore', ['category' => 'photography-video'])) ?>">Wedding photographers in Kampala</a></li>
                    <li><a href="<?= e(route_url('/explore', ['q' => 'Drone'])) ?>">Aerial &amp; drone cinematographers</a></li>
                    <li><a href="<?= e(route_url('/explore', ['category' => 'graphic-web-design'])) ?>">Brand identity &amp; packaging designers</a></li>
                    <li><a href="<?= e(route_url('/explore', ['q' => 'Portrait'])) ?>">Executive &amp; studio portrait photographers</a></li>
                    <li><a href="<?= e(route_url('/explore', ['category' => 'beauty-makeup'])) ?>">Bridal makeup &amp; editorial stylists</a></li>
                </ul>
            </div>
            <div class="skills-col">
                <h3>Events, fashion &amp; hospitality</h3>
                <ul>
                    <li><a href="<?= e(route_url('/explore', ['category' => 'events-catering'])) ?>">Kwanjula &amp; reception caterers</a></li>
                    <li><a href="<?= e(route_url('/explore', ['category' => 'fashion-tailoring'])) ?>">Bespoke suits &amp; gomesi couture</a></li>
                    <li><a href="<?= e(route_url('/explore', ['category' => 'interior-decor'])) ?>">Interior design, timber &amp; space styling</a></li>
                    <li><a href="<?= e(route_url('/explore', ['category' => 'music-entertainment'])) ?>">Live bands, DJs &amp; bilingual MCs</a></li>
                    <li><a href="<?= e(route_url('/explore', ['q' => 'Corporate'])) ?>">Conference &amp; NGO event production</a></li>
                </ul>
            </div>
            <div class="skills-col">
                <h3>Digital, tech &amp; commercial</h3>
                <ul>
                    <li><a href="<?= e(route_url('/explore', ['category' => 'software-it'])) ?>">Web &amp; mobile app developers</a></li>
                    <li><a href="<?= e(route_url('/explore', ['category' => 'construction-architecture'])) ?>">Architectural plans &amp; solar builders</a></li>
                    <li><a href="<?= e(route_url('/explore', ['category' => 'transport-logistics'])) ?>">Bridal cars &amp; executive transport</a></li>
                    <li><a href="<?= e(route_url('/explore', ['q' => 'UI'])) ?>">UI/UX &amp; digital product designers</a></li>
                    <li><a href="<?= e(route_url('/explore', ['tab' => 'work'])) ?>">Browse all work</a></li>
                </ul>
            </div>
            <div class="skills-col">
                <h3>By city</h3>
                <ul>
                    <?php foreach (array_slice($cities, 0, 5) as $hubCity): ?>
                        <li><a href="<?= e(route_url('/explore', ['city' => $hubCity])) ?>">Providers in <?= e($hubCity) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="section-pad-sm surface-light-grey">
    <div class="container cta-band">
        <h2>Tell us what you need and get matched</h2>
        <div class="cta-band-actions">
            <a href="<?= e(route_url('/hire')) ?>" class="btn btn-primary btn-lg">Get matched</a>
            <a href="<?= e(route_url('/register')) ?>" class="btn btn-ghost btn-lg">List your business</a>
        </div>
    </div>
</section>
