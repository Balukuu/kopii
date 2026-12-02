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
    'all'      => ['label' => 'Services', 'q' => 'e.g. plumber, cake', 'where' => 'e.g. Ntinda', 'where_list' => 'hero-places'],
    'products' => ['label' => 'Products', 'q' => 'e.g. kitenge, honey', 'where' => 'e.g. Kampala', 'where_list' => 'hero-towns'],
    'talent'   => ['label' => 'Freelancers', 'q' => 'e.g. logo, tailor', 'where' => 'e.g. Ntinda', 'where_list' => 'hero-places'],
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
<!-- 1. Hero: say what Kopii is and search straight away; on wider screens real work sits on a map below -->
<?php
$heroFeature = $heroWork[0] ?? null;
$heroInline  = $heroFeature; // the small photo inside the headline (decorative); app.js keeps it in step with the card
?>
<section class="home-hero is-map" aria-labelledby="home-hero-title">
    <div class="container hero-center">
        <p class="hero-pill"><span class="hero-pill-icon"><?= svg_icon('verified', 16) ?></span> Where Customers Meet Businesses</p>
        <h1 id="home-hero-title">Discover more. Connect better.
            <span class="home-hero-nowrap">Grow<?php if ($heroInline): ?>
                <span class="hero-h1-photo" aria-hidden="true"><?= picture($heroInline['image_path'], '', '6rem', 640, 480, ['eager' => true, 'maxWidth' => 320]) ?></span><?php endif; ?>
                together.</span></h1>
        <p class="home-hero-lead">Find trusted businesses in Uganda. See their work and prices, then call or WhatsApp them.</p>

        <form class="hero-search-form" action="<?= e(route_url('/search')) ?>" method="get" role="search" aria-label="Search Kopii" data-hero-search>
            <div class="hero-bar">
                <div class="hero-bar-field is-what">
                    <label for="hero-q">What do you need?</label>
                    <input type="search" id="hero-q" name="q" maxlength="80" autocomplete="off" enterkeyhint="search"
                           placeholder="<?= e($heroModes[$heroDefaultMode]['q']) ?>" data-hero-q>
                </div>
                <div class="hero-bar-field is-find">
                    <label for="hero-find">Looking for</label>
                    <select id="hero-find" name="find" data-hero-find>
                        <?php foreach ($heroModes as $modeKey => $mode): ?>
                            <option value="<?= e($modeKey) ?>"
                                    data-q-placeholder="<?= e($mode['q']) ?>"
                                    data-where-placeholder="<?= e($mode['where']) ?>"
                                    data-where-list="<?= e($mode['where_list']) ?>"
                                    <?= $modeKey === $heroDefaultMode ? 'selected' : '' ?>><?= e($mode['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="hero-bar-field is-where">
                    <label for="hero-where">Where?</label>
                    <input type="search" id="hero-where" name="where" maxlength="60" autocomplete="off" spellcheck="false" enterkeyhint="search"
                           list="hero-places" placeholder="<?= e($heroModes[$heroDefaultMode]['where']) ?>" data-hero-where>
                </div>
                <button type="submit" class="hero-bar-submit">
                    <?= svg_icon('search', 20) ?><span class="hero-bar-submit-text">Search</span>
                </button>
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

        <?php $proof = array_slice($heroWork, 1, 3); ?>
        <?php if (count($proof) >= 2 && (int) ($stats['providers'] ?? 0) > 0): ?>
            <a class="hero-proof" href="<?= e(route_url('/explore')) ?>">
                <span class="hero-proof-faces" aria-hidden="true">
                    <?php foreach ($proof as $p): ?><?= picture($p['image_path'], '', '2.5rem', 640, 480, ['maxWidth' => 320]) ?><?php endforeach; ?>
                </span>
                <span class="hero-proof-text">Real work from <strong class="tnum"><?= e(count_noun((int) $stats['providers'], 'business', 'businesses')) ?></strong></span>
                <?= svg_icon('arrow-right', 16) ?>
            </a>
        <?php endif; ?>

        <p class="hero-owner-line">Own a business? <a href="<?= e(route_url('/register/business')) ?>">List it free <?= svg_icon('arrow-right', 16) ?></a></p>
    </div>

    <?php if ($heroFeature): ?>
        <?php
        // Every business on the map is a pin; the card shows one of them. app.js moves the card from pin to
        // pin (and on a tap), so each pin carries what the card needs. Without JavaScript the card shows
        // the first business and the pins are plain links.
        $heroCardData = static function (array $w): array {
            $price = (int) ($w['starting_price_ugx'] ?? 0);
            return [
                'name'     => (string) $w['business_name'],
                'town'     => (string) ($w['provider_city'] ?? 'Uganda'),
                'cat'      => (string) ($w['category_name'] ?? ''),
                'price'    => $price > 0 ? format_ugx_short($price) : '',
                'desc'     => (string) ($w['title'] ?? ''),
                'verified' => !empty($w['is_verified']),
                'href'     => route_url('/provider/' . $w['provider_slug']),
                'tint'     => image_tint($w['image_path']),
                'alt'      => work_alt($w),
                'photo'    => picture_sources($w['image_path'], 640),
                'small'    => picture_sources($w['image_path'], 320),
            ];
        };
        $f = $heroCardData($heroFeature);
        ?>
        <div class="hero-map desktop-only" role="group" aria-label="Recent work from businesses on Kopii" data-hero-rotator>
            <div class="hero-map-stage">
            <?php foreach ($heroWork as $i => $pin): ?>
                <a class="hero-pin is-p<?= $i + 1 ?><?= $i === 0 ? ' is-active' : '' ?>" href="<?= e(route_url('/provider/' . $pin['provider_slug'])) ?>"
                   data-feature="<?= e(json_encode($heroCardData($pin), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>>
                    <?= picture($pin['image_path'], '', '3.5rem', 640, 480, ['maxWidth' => 320]) ?>
                    <span class="hero-pin-label"><?= e($pin['business_name']) ?><small><?= e($pin['provider_city'] ?? 'Uganda') ?></small></span>
                </a>
            <?php endforeach; ?>
            </div>

            <article class="listing-card is-hero" style="--tint: <?= e($f['tint']) ?>" data-hero-card>
                <div class="lc-media">
                    <a class="lc-slide" href="<?= e($f['href']) ?>" tabindex="-1" aria-hidden="true" data-hc-link>
                        <?php // Two photo layers: the next business's photo loads in the hidden one, then they cross-fade. ?>
                        <picture class="hc-layer is-front">
                            <source type="image/webp" srcset="<?= e($f['photo']['webp'] !== '' ? $f['photo']['webp'] : $f['photo']['src']) ?>" sizes="18.5rem">
                            <img src="<?= e($f['photo']['src']) ?>"<?= $f['photo']['jpg'] !== '' ? ' srcset="' . e($f['photo']['jpg']) . '" sizes="18.5rem"' : '' ?>
                                 alt="<?= e($f['alt']) ?>" width="640" height="480" loading="lazy" decoding="async">
                        </picture>
                        <picture class="hc-layer">
                            <source type="image/webp" srcset="<?= e($f['photo']['webp'] !== '' ? $f['photo']['webp'] : $f['photo']['src']) ?>" sizes="18.5rem">
                            <img src="<?= e($f['photo']['src']) ?>"<?= $f['photo']['jpg'] !== '' ? ' srcset="' . e($f['photo']['jpg']) . '" sizes="18.5rem"' : '' ?>
                                 alt="" width="640" height="480" loading="lazy" decoding="async">
                        </picture>
                    </a>
                    <div class="lc-flags">
                        <span class="lc-flag is-verified" data-hc-verified<?= $f['verified'] ? '' : ' hidden' ?>><?= svg_icon('verified', 16) ?> Verified</span>
                    </div>
                    <button type="button" class="hc-toggle needs-js" aria-pressed="false" data-hc-toggle>
                        <span class="hc-icon-pause"><?= svg_icon('pause', 16) ?></span><span class="hc-icon-play"><?= svg_icon('play', 16) ?></span>
                        <span class="visually-hidden">Pause the moving card</span>
                    </button>
                </div>
                <div class="lc-body">
                    <div class="lc-title-row">
                        <p class="lc-name"><a href="<?= e($f['href']) ?>" data-hc-link data-hc-name><?= e($f['name']) ?></a></p>
                        <span class="lc-price tnum" data-hc-price<?= $f['price'] === '' ? ' hidden' : '' ?>><span class="visually-hidden">From </span><span data-hc-price-text><?= e($f['price']) ?></span></span>
                    </div>
                    <p class="lc-meta">
                        <span data-hc-cat><?= e($f['cat']) ?></span>
                        <span><?= svg_icon('map-pin', 16) ?> <span data-hc-town><?= e($f['town']) ?></span></span>
                    </p>
                    <p class="lc-desc" data-hc-desc><?= e($f['desc']) ?></p>
                    <div class="lc-actions">
                        <a class="lc-primary" href="<?= e($f['href']) ?>" data-hc-link>See their work</a>
                    </div>
                </div>
                <span class="hc-tail" aria-hidden="true"></span>
            </article>

            <?php if ((int) ($stats['providers'] ?? 0) > 0): ?>
                <a class="hero-cluster" href="<?= e(route_url('/explore')) ?>"><span class="hero-cluster-count tnum"><?= number_format((int) $stats['providers']) ?></span> <?= (int) $stats['providers'] === 1 ? 'business' : 'businesses' ?> on Kopii <?= svg_icon('arrow-right', 16) ?></a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="hero-facts desktop-only">
        <ul class="container hero-facts-list has-icons" role="list">
            <?php if ($showHeroStats): ?>
                <li><?= svg_icon('layers', 24) ?><div><strong class="tnum"><?= number_format((int) $stats['providers']) ?></strong><span>businesses listed</span></div></li>
                <li><?= svg_icon('map-pin', 24) ?><div><strong class="tnum"><?= number_format((int) $stats['cities']) ?></strong><span>towns in Uganda</span></div></li>
            <?php else: ?>
                <li><?= svg_icon('image', 24) ?><div><strong>Real work</strong><span>Photos and prices before you call</span></div></li>
                <li><?= svg_icon('whatsapp', 24) ?><div><strong>Direct</strong><span>Talk by WhatsApp or phone</span></div></li>
            <?php endif; ?>
            <li><?= svg_icon('verified', 24) ?><div><strong>Checked</strong><span><a href="#verified">What Verified means</a></span></div></li>
            <li><?= svg_icon('check', 24) ?><div><strong>Free</strong><span>To search and contact</span></div></li>
        </ul>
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
        <?php
        // Columns that leave no empty slot on a wide screen: up to five in one row, six as 3 + 3, eight as 4 + 4
        // (seven get an "All categories" tile).
        $catCount = count($popularCategories);
        $catCols  = $catCount <= 5 ? max(3, $catCount) : ($catCount === 6 ? 3 : 4);
        ?>
        <ul class="cat-photos" role="list" style="--cols: <?= $catCols ?>">
            <?php foreach ($popularCategories as $cat): ?>
                <li>
                    <a class="cat-photo" href="<?= e(route_url(category_path($cat['slug']))) ?>">
                        <?php if (!empty($categoryPhotos[$cat['slug']])): ?><?= picture($categoryPhotos[$cat['slug']], '', '(min-width: 64rem) 18rem, 10rem', 640, 480, ['maxWidth' => 640]) ?><?php endif; ?>
                        <span class="cat-photo-icon"><?= svg_icon((string) $cat['icon'], 20) ?></span>
                        <span class="cat-photo-text"><strong><?= e($cat['name']) ?></strong> <span class="tnum"><?= e(count_noun((int) $cat['provider_count'], 'business', 'businesses')) ?></span></span>
                    </a>
                </li>
            <?php endforeach; ?>
            <?php if ($catCount === 7): ?>
                <li><a class="cat-photo" href="<?= e(route_url('/categories')) ?>"><span class="cat-photo-icon"><?= svg_icon('arrow-right', 20) ?></span><span class="cat-photo-text"><strong>All categories</strong></span></a></li>
            <?php endif; ?>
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
                <li><?php View::partial('provider_card', ['p' => $p, 'compact' => true]); ?></li>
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
                <div id="how-need" role="tabpanel" aria-labelledby="how-tab-need" tabindex="0" class="how-card is-customer">
                    <div class="how-card-head">
                        <p class="how-card-kicker">For customers</p>
                        <h3 class="how-audience">If you need something</h3>
                    </div>
                    <ol class="how-flow" role="list">
                        <li><span class="how-flow-icon"><?= svg_icon('search', 20) ?></span><span class="how-flow-text"><strong>Search</strong> Type what you need and your town.</span></li>
                        <li><span class="how-flow-icon"><?= svg_icon('image', 20) ?></span><span class="how-flow-text"><strong>Compare</strong> Photos of real work, prices in UGX and reviews.</span></li>
                        <li><span class="how-flow-icon"><?= svg_icon('whatsapp', 20) ?></span><span class="how-flow-text"><strong>Call or WhatsApp</strong> Talk to them directly, or send a request.</span></li>
                    </ol>
                    <div class="how-card-foot">
                        <a class="btn btn-primary" href="<?= e(route_url('/explore')) ?>">Find a business <?= svg_icon('arrow-right', 16) ?></a>
                        <span class="how-note"><?= svg_icon('check', 16) ?> Free to search and contact</span>
                    </div>
                </div>
                <div id="how-biz" role="tabpanel" aria-labelledby="how-tab-biz" tabindex="0" class="how-card is-business">
                    <div class="how-card-head">
                        <p class="how-card-kicker">For businesses</p>
                        <h3 class="how-audience">If you run a business</h3>
                    </div>
                    <ol class="how-flow" role="list">
                        <li><span class="how-flow-icon"><?= svg_icon('plus', 20) ?></span><span class="how-flow-text"><strong>List your business</strong> Add your work, prices and hours. About 5 minutes.</span></li>
                        <li><span class="how-flow-icon"><?= svg_icon('verified', 20) ?></span><span class="how-flow-text"><strong>We check it</strong> Usually within one working day.</span></li>
                        <li><span class="how-flow-icon"><?= svg_icon('inbox', 20) ?></span><span class="how-flow-text"><strong>Customers contact you</strong> By phone, WhatsApp or a request.</span></li>
                    </ol>
                    <div class="how-card-foot">
                        <a class="btn how-btn-gold" href="<?= e(route_url('/register/business')) ?>">List my business free <?= svg_icon('arrow-right', 16) ?></a>
                        <span class="how-note"><?= svg_icon('check', 16) ?> Listing is free</span>
                    </div>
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
        <ul class="swipe-row is-wide req-row" role="list">
            <?php foreach (array_slice($latestOpportunities, 0, 5) as $o): ?>
                <li><?php View::partial('opportunity_card', ['o' => $o, 'kinds' => $opportunityKinds, 'compact' => true]); ?></li>
            <?php endforeach; ?>
            <li>
                <a class="req-post-card" href="<?= e(route_url('/opportunities/new')) ?>">
                    <span class="req-post-icon"><?= svg_icon('plus', 24) ?></span>
                    <strong>Need something done?</strong>
                    <span>Post a request with your budget and let businesses come to you with offers. It&rsquo;s free.</span>
                    <span class="req-post-btn">Post a request <?= svg_icon('arrow-right', 16) ?></span>
                </a>
            </li>
        </ul>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($showcaseWork)): ?>
<section class="home-section surface-grey" aria-labelledby="h-work">
    <div class="container">
        <?php $sectionHead('h-work', 'Recent work', 'Tap a photo to see it, then contact the business that did it.', route_url('/explore', ['tab' => 'work']), 'See all'); ?>
        <ul class="swipe-row work-mosaic<?= count($showcaseWork) === 6 ? ' is-six' : '' ?>" role="list">
            <?php foreach ($showcaseWork as $i => $w): ?>
                <li><?php View::partial('work_card', ['w' => $w, 'wide' => count($showcaseWork) === 6 && ($i === 0 || $i === 5)]); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<!-- 6. The Verified badge in three lines -->
<section class="home-section surface-white" id="verified" aria-labelledby="h-verified">
    <div class="container">
        <div class="login-panel verified-panel">
            <div>
                <span class="verified-seal"><?= svg_icon('verified', 24) ?></span>
                <h2 id="h-verified">What &ldquo;Verified&rdquo; means</h2>
                <p>Someone on the Kopii team checks three things by hand. It is not a guarantee, so always agree the price in writing.</p>
                <a class="btn btn-on-dark" href="<?= e(route_url('/about')) ?>#verified">How we check <?= svg_icon('arrow-right', 16) ?></a>
            </div>
            <ul class="verified-list" role="list">
                <li><?= svg_icon('phone', 20) ?><span><strong>Their phone works</strong> We called it.</span></li>
                <li><?= svg_icon('image', 20) ?><span><strong>The photos are theirs</strong> We checked it is their own work.</span></li>
                <li><?= svg_icon('check', 20) ?><span><strong>The prices are clear</strong> Shown in UGX.</span></li>
            </ul>
        </div>
    </div>
</section>

<!-- Popular searches: wider screens only (also in the footer). Built from real listings. -->
<?php if (!empty($popularSearches)): ?>
<section class="home-section surface-white desktop-only home-searches" aria-labelledby="h-searches">
    <div class="container">
        <?php $sectionHead('h-searches', 'Popular searches', 'What people can find near them today.', route_url('/explore'), 'See all businesses'); ?>
        <ul class="search-tiles" role="list">
            <?php foreach ($popularSearches as $ps): ?>
                <li>
                    <a href="<?= e(route_url(category_path($ps['slug']), ['city' => $ps['city']])) ?>">
                        <span class="search-tile-icon"><?= svg_icon($ps['icon'], 20) ?></span>
                        <span class="search-tile-text"><strong><?= e($ps['name']) ?></strong> <span>in <?= e($ps['city']) ?>, <?= e(count_noun((int) $ps['n'], 'business', 'businesses')) ?></span></span>
                        <?= svg_icon('arrow-right', 16) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<!-- 7. Last call to action: one card for each kind of visitor -->
<section class="home-section surface-light-grey" aria-label="Get started">
    <div class="container end-cards">
        <div class="end-card is-business">
            <h2>Run a business? Let customers find you.</h2>
            <ul role="list">
                <li><?= svg_icon('check', 16) ?> Show your work and prices</li>
                <li><?= svg_icon('check', 16) ?> Customers call or WhatsApp you directly</li>
            </ul>
            <a href="<?= e(route_url('/register/business')) ?>" class="btn btn-lg end-btn-dark">List my business free <?= svg_icon('arrow-right', 16) ?></a>
        </div>
        <div class="end-card">
            <h2>Need something done?</h2>
            <ul role="list">
                <li><?= svg_icon('check', 16) ?> Compare real work and prices in UGX</li>
                <li><?= svg_icon('check', 16) ?> Or post what you need and get offers</li>
            </ul>
            <div class="end-card-actions">
                <a href="<?= e(route_url('/explore')) ?>" class="btn btn-primary btn-lg">Find a business <?= svg_icon('arrow-right', 16) ?></a>
                <a href="<?= e(route_url('/opportunities/new')) ?>" class="btn btn-outline btn-lg">Post a request</a>
            </div>
        </div>
    </div>
</section>
