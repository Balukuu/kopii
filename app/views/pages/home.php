<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * The home page. Phones get a short page in this order: search, popular categories, featured
 * businesses, how it works, one swipe row each for the shop, customer requests and recent work, the
 * Verified badge in three lines, and a last call to action. Wider screens show the same sections
 * with more room (grids instead of swipe rows) plus "Popular searches".
 */

// Organisations for the logo bar under the hero. Only shown when app/config/clients.php lists
// clients who have agreed to be named (it ships empty).
$trustedClients = require KOPII_ROOT . '/app/config/clients.php';

// Live counts are only worth showing once they impress; below this the hero leans on its promises.
$showHeroStats = (int) ($stats['providers'] ?? 0) >= 50;

// "I'm looking for ..." choices and what the search box asks for with each. app.js swaps the wording;
// without JavaScript /search still sends the form to the right page.
$heroModes = [
    'all'      => ['label' => 'Services', 'q' => 'e.g. plumber, cake, wedding photos', 'where' => 'e.g. Ntinda, Gulu', 'where_list' => 'hero-places'],
    'products' => ['label' => 'Products', 'q' => 'e.g. kitenge, honey, phone', 'where' => 'e.g. Kampala', 'where_list' => 'hero-towns'],
    'talent'   => ['label' => 'Freelancers', 'q' => 'e.g. logo, tailor, photographer', 'where' => 'e.g. Ntinda, Gulu', 'where_list' => 'hero-places'],
];
$heroDefaultMode = 'all';

/** A section heading with its "See all" link (the link names the section for screen readers). */
$sectionHead = static function (string $id, string $title, ?string $lead, string $href, string $linkText): void { ?>
    <div class="section-head">
        <div>
            <h2 id="<?= e($id) ?>"><?= e($title) ?></h2>
            <?php if ($lead !== null): ?><p><?= e($lead) ?></p><?php endif; ?>
        </div>
        <a href="<?= e($href) ?>" class="see-all"><?= e($linkText) ?><span class="visually-hidden">: <?= e($title) ?></span> <?= svg_icon('arrow-right', 16) ?></a>
    </div>
<?php };
?>
<!-- 1. Hero: say what Kopii is and search straight away -->
<section class="home-hero" aria-labelledby="home-hero-title">
    <div class="container home-hero-grid<?= empty($heroWork) ? ' is-text-only' : '' ?>">
        <div class="home-hero-copy">
            <p class="home-hero-eyebrow">Where Customers Meet Businesses</p>
            <h1 id="home-hero-title">Discover more. Connect better. <span class="home-hero-nowrap">Grow together.</span></h1>
            <p class="home-hero-lead">Find trusted businesses in Uganda. See their work and prices, then call or WhatsApp them.</p>

            <form class="hero-search-form" action="<?= e(route_url('/search')) ?>" method="get" role="search" aria-label="Search Kopii" data-hero-search>
                <fieldset class="hero-intent">
                    <legend class="visually-hidden">I&rsquo;m looking for</legend>
                    <div class="segmented">
                        <?php foreach ($heroModes as $modeKey => $mode): ?>
                            <label class="segmented-option">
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
                </fieldset>

                <div class="hero-search">
                    <div class="hero-search-field is-what">
                        <label for="hero-q" class="hero-field-label">What do you need?</label>
                        <?= svg_icon('search', 20, 'hero-search-icon') ?>
                        <input type="search" id="hero-q" name="q" maxlength="80" autocomplete="off" enterkeyhint="search"
                               placeholder="<?= e($heroModes[$heroDefaultMode]['q']) ?>" data-hero-q>
                    </div>
                    <div class="hero-search-field is-where">
                        <label for="hero-where" class="hero-field-label">Where?</label>
                        <?= svg_icon('map-pin', 20, 'hero-search-icon') ?>
                        <input type="search" id="hero-where" name="where" maxlength="60" autocomplete="off" spellcheck="false" enterkeyhint="search"
                               list="hero-places" placeholder="<?= e($heroModes[$heroDefaultMode]['where']) ?>" data-hero-where>
                    </div>
                    <button type="submit" class="btn btn-primary hero-search-submit">Search</button>
                </div>

                <datalist id="hero-places">
                    <?php foreach (array_unique(array_merge($cities, $areaSuggestions)) as $place): ?>
                        <option value="<?= e($place) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
                <datalist id="hero-towns">
                    <?php foreach ($cities as $town): ?>
                        <option value="<?= e($town) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </form>

            <ul class="hero-promises desktop-only" role="list">
                <?php if ($showHeroStats): ?>
                    <li class="tnum"><?= svg_icon('layers', 16) ?> <?= number_format((int) $stats['providers']) ?> businesses in <?= number_format((int) $stats['cities']) ?> towns</li>
                <?php endif; ?>
                <li><?= svg_icon('image', 16) ?> See real work and prices before you call</li>
                <li><?= svg_icon('verified', 16) ?> <a href="#verified">Verified businesses are checked by hand</a></li>
                <li><?= svg_icon('whatsapp', 16) ?> Talk directly by WhatsApp or phone</li>
                <li><?= svg_icon('check', 16) ?> Free to search and contact</li>
            </ul>

            <div class="hero-ctas desktop-only">
                <a class="btn btn-primary" href="<?= e(route_url('/explore')) ?>">Find a business</a>
                <a class="btn btn-outline btn-gold" href="<?= e(route_url('/register/business')) ?>">List my business free <?= svg_icon('arrow-right', 16) ?></a>
            </div>
        </div>

        <?php if (!empty($heroWork)): ?>
            <div class="hero-work desktop-only" aria-label="Recent work from businesses on Kopii" role="group">
                <?php foreach ($heroWork as $i => $w): ?>
                    <?php
                    $full  = asset_url($w['image_path']);
                    $thumb = thumb_url($w['image_path']);
                    $price = (int) ($w['starting_price_ugx'] ?? 0);
                    ?>
                    <a class="hero-work-tile<?= $i === 0 ? ' is-lead' : '' ?>" href="<?= e(route_url('/provider/' . $w['provider_slug'])) ?>">
                        <img
                            src="<?= e($thumb) ?>"
                            <?php if ($thumb !== $full): ?>srcset="<?= e($thumb) ?> 640w, <?= e($full) ?> 1600w" sizes="<?= $i === 0 ? '30rem' : '15rem' ?>"<?php endif; ?>
                            alt="<?= e(work_alt($w)) ?>"
                            width="640" height="480"
                            loading="lazy"
                        >
                        <span class="hero-work-caption">
                            <span class="hero-work-name">
                                <?= e($w['business_name']) ?>
                                <?php if (!empty($w['is_verified'])): ?>
                                    <span class="hero-work-verified"><?= svg_icon('verified', 16) ?><span class="visually-hidden"> (Verified)</span></span>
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
<div class="trust-sector-bar">
    <div class="container trust-sector-inner">
        <span class="trust-label">Trusted by</span>
        <ul class="trust-wordmarks" role="list">
            <?php foreach ($trustedClients as $client): ?>
                <li class="trust-brand-item">
                    <img class="trust-logo" src="<?= e(asset_url($client['logo'])) ?>" alt="<?= e($client['name']) ?>"
                         width="<?= (int) ($client['width'] ?? 240) ?>" height="<?= (int) ($client['height'] ?? 64) ?>" loading="lazy">
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
<?php endif; ?>

<!-- 2. Popular categories: only categories with live listings, busiest first -->
<?php if (!empty($popularCategories)): ?>
<section class="home-section surface-white" aria-labelledby="h-cats">
    <div class="container">
        <?php $sectionHead('h-cats', 'Popular categories', null, route_url('/categories'), 'All categories'); ?>
        <ul class="cat-tiles" role="list">
            <?php foreach ($popularCategories as $cat): ?>
                <li>
                    <a class="cat-tile" href="<?= e(route_url(category_path($cat['slug']))) ?>">
                        <span class="cat-tile-icon"><?= svg_icon((string) $cat['icon'], 24) ?></span>
                        <span class="cat-tile-name"><?= e($cat['name']) ?></span>
                        <span class="cat-tile-count tnum"><?= e(count_noun((int) $cat['provider_count'], 'business', 'businesses')) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<!-- 3. Featured businesses -->
<?php if (!empty($featuredProviders)): ?>
<section class="home-section surface-grey" aria-labelledby="h-featured">
    <div class="container">
        <?php $sectionHead('h-featured', 'Featured businesses', 'Featured and verified businesses first. Save the ones you like.', route_url('/explore'), 'See all'); ?>
        <ul class="swipe-row is-wide" role="list">
            <?php foreach ($featuredProviders as $p): ?>
                <li><?php View::partial('provider_card', ['p' => $p]); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<!-- 4. How Kopii works: two short tabs (both lists show without JavaScript) -->
<section class="home-section surface-white" aria-labelledby="h-how">
    <div class="container">
        <div class="section-head">
            <div><h2 id="h-how">How Kopii works</h2></div>
        </div>
        <div class="how-tabs" data-tabs>
            <div class="segmented how-tablist needs-js" role="tablist" aria-label="How Kopii works for">
                <button type="button" role="tab" id="how-tab-need" aria-controls="how-need" aria-selected="true" class="segmented-option">I need something</button>
                <button type="button" role="tab" id="how-tab-biz" aria-controls="how-biz" aria-selected="false" tabindex="-1" class="segmented-option">I run a business</button>
            </div>
            <div class="how-panels">
                <div id="how-need" role="tabpanel" aria-labelledby="how-tab-need" tabindex="0">
                    <h3 class="how-audience">If you need something</h3>
                    <ol class="how-steps">
                        <li><strong>Search</strong> for what you need and your town.</li>
                        <li><strong>Compare</strong> photos of real work, prices and reviews.</li>
                        <li><strong>Call or WhatsApp</strong> them, or send a request. It&rsquo;s free.</li>
                    </ol>
                    <a class="btn btn-primary" href="<?= e(route_url('/explore')) ?>">Find a business</a>
                </div>
                <div id="how-biz" role="tabpanel" aria-labelledby="how-tab-biz" tabindex="0">
                    <h3 class="how-audience">If you run a business</h3>
                    <ol class="how-steps">
                        <li><strong>List your business</strong> free. It takes about 5 minutes.</li>
                        <li><strong>We check it</strong>, usually within one working day.</li>
                        <li><strong>Customers contact you</strong> by phone, WhatsApp or request.</li>
                    </ol>
                    <a class="btn btn-outline btn-gold" href="<?= e(route_url('/register/business')) ?>">List my business free</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 5. Shop, customer requests and recent work: one short swipe row each -->
<?php if (!empty($latestProducts)): ?>
<section class="home-section surface-grey" aria-labelledby="h-shop">
    <div class="container">
        <?php $sectionHead('h-shop', 'Shop', 'Products from Ugandan businesses, with prices in UGX.', route_url('/shop'), 'See all'); ?>
        <ul class="swipe-row" role="list">
            <?php foreach ($latestProducts as $p): ?>
                <li><?php View::partial('product_card', ['p' => $p]); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($latestOpportunities)): ?>
<section class="home-section surface-white" aria-labelledby="h-opps">
    <div class="container">
        <?php $sectionHead('h-opps', 'What customers need', 'Jobs, projects and tenders. Businesses: send an offer.', route_url('/opportunities'), 'See all'); ?>
        <ul class="swipe-row is-wide" role="list">
            <?php foreach ($latestOpportunities as $o): ?>
                <li><?php View::partial('opportunity_card', ['o' => $o, 'kinds' => $opportunityKinds, 'compact' => true]); ?></li>
            <?php endforeach; ?>
        </ul>
        <p class="home-inline-cta">
            Need something done? <a href="<?= e(route_url('/opportunities/new')) ?>">Post a request</a> and let businesses come to you.
        </p>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($showcaseWork)): ?>
<section class="home-section surface-grey" aria-labelledby="h-work">
    <div class="container">
        <?php $sectionHead('h-work', 'Recent work', 'Tap a photo to see it, then contact the business that did it.', route_url('/explore', ['tab' => 'work']), 'See all'); ?>
        <ul class="swipe-row" role="list">
            <?php foreach ($showcaseWork as $w): ?>
                <li><?php View::partial('work_card', ['w' => $w]); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<!-- 6. The Verified badge in three lines -->
<section class="home-section surface-navy" id="verified" aria-labelledby="h-verified">
    <div class="container verified-explainer">
        <h2 id="h-verified"><?= svg_icon('verified', 24) ?> What &ldquo;Verified&rdquo; means</h2>
        <ul role="list">
            <li><?= svg_icon('check', 20) ?> We called their phone and it works.</li>
            <li><?= svg_icon('check', 20) ?> We checked their photos are their own work.</li>
            <li><?= svg_icon('check', 20) ?> Their prices are clear, in UGX.</li>
        </ul>
        <p>It is not a guarantee. Always agree the price in writing. <a href="<?= e(route_url('/about')) ?>#verified">How we check</a></p>
    </div>
</section>

<!-- Popular searches: wider screens only (also in the footer). Built from real listings. -->
<?php if (!empty($popularSearches)): ?>
<section class="home-section surface-white desktop-only" aria-labelledby="h-searches">
    <div class="container">
        <div class="section-head"><div><h2 id="h-searches">Popular searches</h2></div></div>
        <ul class="popular-searches" role="list">
            <?php foreach ($popularSearches as $ps): ?>
                <li><a href="<?= e(route_url(category_path($ps['slug']), ['city' => $ps['city']])) ?>"><?= e($ps['name']) ?> in <?= e($ps['city']) ?></a> <span class="tnum text-muted">(<?= (int) $ps['n'] ?>)</span></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<!-- 7. Last call to action -->
<section class="home-section surface-light-grey">
    <div class="container cta-band">
        <h2>Run a business? Let customers find you.</h2>
        <div class="cta-band-actions">
            <a href="<?= e(route_url('/register/business')) ?>" class="btn btn-primary btn-lg">List my business free</a>
            <a href="<?= e(route_url('/explore')) ?>" class="btn btn-outline btn-lg">Find a business</a>
        </div>
    </div>
</section>
