<?php
defined('KOPII_APP') or exit('Direct access denied.');
$authUser = current_user();
$flashes  = get_flashes();
$curRoute = $currentRoute ?? '/';

// Page title, description and picture, as shown in search results and in WhatsApp / Facebook previews.
$seoTitle       = (string) ($pageTitle ?? 'Kopii — Where Customers Meet Businesses');
$seoDescription = (string) ($metaDescription ?? 'Kopii is a marketplace for Uganda: discover trusted businesses, products and services, compare photos and UGX prices, and contact them directly. Free to browse and contact.');
$seoImagePath   = (string) ($ogImage ?? 'assets/images/og-default.jpg');
$seoImage       = site_origin() . asset_url($seoImagePath);
$seoCanonical   = (string) ($canonicalUrl ?? canonical_url());
$seoNoindex     = !empty($noindex) || request_is_private_area();
$analytics      = analytics_active() ? analytics_config() : null;
$gscToken       = trim((string) app_config('search_console', ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($seoTitle) ?></title>
    <meta name="description" content="<?= e($seoDescription) ?>">
    <link rel="canonical" href="<?= e($seoCanonical) ?>">
<?php if ($seoNoindex): ?>
    <meta name="robots" content="noindex, nofollow">
<?php endif; ?>
    <meta property="og:site_name" content="Kopii">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="en_UG">
    <meta property="og:title" content="<?= e($seoTitle) ?>">
    <meta property="og:description" content="<?= e($seoDescription) ?>">
    <meta property="og:url" content="<?= e($seoCanonical) ?>">
    <meta property="og:image" content="<?= e($seoImage) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($seoTitle) ?>">
    <meta name="twitter:description" content="<?= e($seoDescription) ?>">
    <meta name="twitter:image" content="<?= e($seoImage) ?>">
    <link rel="icon" href="<?= e(asset_url('assets/images/favicon.png')) ?>" type="image/png">
    <?php /* The page font is self-hosted (assets/fonts). Preloading the Latin file starts it with the CSS
             instead of after it; the Latin Extended file only loads if a page uses those letters. */ ?>
    <link rel="preload" href="<?= e(asset_url('assets/fonts/dm-sans-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(versioned_asset_url('assets/css/app.css')) ?>">
<?php if ($gscToken !== '' && preg_match('/^[A-Za-z0-9_-]{10,100}$/', $gscToken)): ?>
    <meta name="google-site-verification" content="<?= e($gscToken) ?>">
<?php endif; ?>
<?php foreach ($structuredData ?? [] as $sd): ?>
    <script type="application/ld+json"><?= structured_data_json($sd) ?></script>
<?php endforeach; ?>
<?php if ($analytics !== null && $analytics['provider'] === 'plausible'): ?>
    <script defer data-domain="<?= e($analytics['domain']) ?>" src="<?= e($analytics['script']) ?>"></script>
<?php endif; ?>
</head>
<body class="<?= $curRoute === '/' ? 'is-home' : '' ?>">
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <?php
    // Which primary link is "this page". Explore's work tab is the gallery; everything else on /explore is services.
    $exploreTab = $curRoute === '/explore' ? (($_GET['tab'] ?? '') === 'work' ? 'work' : 'services') : '';
    $navCurrent = static fn(bool $isCurrent): string => $isCurrent ? ' aria-current="page"' : '';
    ?>
    <header class="site-header">
        <div class="container header-inner">
            <a class="site-logo" href="<?= e(route_url('/')) ?>">
                <img src="<?= e(versioned_asset_url('assets/images/logo-wordmark.png')) ?>" alt="Kopii home" width="433" height="144">
            </a>

            <nav class="site-nav" aria-label="Primary">
                <button
                    class="menu-button"
                    type="button"
                    popovertarget="site-menu"
                    popovertargetaction="toggle"
                    aria-controls="site-menu"
                >
                    <?= svg_icon('menu', 20) ?>
                    <span>Menu</span>
                </button>

                <ul id="site-menu" class="site-menu" popover="auto">
                    <li><a class="nav-link" href="<?= e(route_url('/explore')) ?>"<?= $navCurrent($exploreTab === 'services' || str_starts_with($curRoute, '/provider/')) ?>><span class="nav-label">Explore businesses</span><span class="nav-hint">Services and businesses near you</span></a></li>
                    <li><a class="nav-link" href="<?= e(route_url('/shop')) ?>"<?= $navCurrent($curRoute === '/shop' || str_starts_with($curRoute, '/product/')) ?>><span class="nav-label">Shop</span><span class="nav-hint">Products from Ugandan businesses</span></a></li>
                    <li><a class="nav-link" href="<?= e(route_url('/explore', ['tab' => 'work'])) ?>"<?= $navCurrent($exploreTab === 'work') ?>><span class="nav-label">Work gallery</span><span class="nav-hint">Real photos of past work</span></a></li>
                    <li><a class="nav-link" href="<?= e(route_url('/opportunities')) ?>"<?= $navCurrent($curRoute === '/opportunities' || str_starts_with($curRoute, '/opportunities/')) ?>><span class="nav-label">Opportunities</span><span class="nav-hint">Jobs, projects and tenders</span></a></li>
                    <li><a class="nav-link" href="<?= e(route_url('/hire')) ?>"<?= $navCurrent($curRoute === '/hire') ?>><span class="nav-label">Get matched</span><span class="nav-hint">Answer a few questions, see who fits</span></a></li>

                    <li class="nav-divider" aria-hidden="true"></li>

                    <?php if ($authUser): ?>
                        <?php if (is_staff()): ?>
                            <?php $adminTodo = admin_attention_total(); ?>
                            <li>
                                <a class="nav-link" href="<?= e(route_url('/admin')) ?>"<?= $navCurrent(str_starts_with($curRoute, '/admin')) ?>>
                                    Admin<?php if ($adminTodo > 0): ?><span class="nav-badge tnum" role="img" aria-label="<?= (int) $adminTodo ?> items need attention"><?= $adminTodo > 99 ? '99+' : (int) $adminTodo ?></span><?php endif; ?>
                                </a>
                            </li>
                        <?php endif; ?>
                        <li><a class="nav-link" href="<?= e(route_url('/dashboard')) ?>"<?= $navCurrent(str_starts_with($curRoute, '/dashboard')) ?>>Dashboard</a></li>
                        <li><a class="nav-link" href="<?= e(route_url('/account')) ?>"<?= $navCurrent($curRoute === '/account') ?>>Account</a></li>
                        <li class="nav-cta-item">
                            <form method="POST" action="<?= e(route_url('/logout')) ?>" class="inline-logout-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline btn-nav">Log out</button>
                            </form>
                        </li>
                    <?php else: ?>
                        <li><a class="nav-link" href="<?= e(route_url('/login')) ?>"<?= $navCurrent($curRoute === '/login') ?>>Log in</a></li>
                        <li class="nav-cta-item">
                            <a class="btn btn-outline btn-nav btn-nav-cta" href="<?= e(route_url('/register/business')) ?>"<?= $navCurrent($curRoute === '/register') ?>>List your business</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <?php if (!empty($flashes)): ?>
        <div class="container" style="margin-block-start: 1.25rem;">
            <?php foreach ($flashes as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>">
                    <?= e($f['message']) ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <main id="main-content" tabindex="-1">
        <?= $content ?>
    </main>

    <div class="container">
        <aside id="shortlist-tray" class="shortlist-tray" aria-label="Comparison shortlist" hidden>
            <div>
                <strong><span id="shortlist-count">0</span> specialist(s) saved to compare</strong>
                <span style="color:#d5defa; margin-inline-start:0.5rem; font-size:0.875rem;">Compare portfolios &amp; UGX rates side-by-side</span>
            </div>
            <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
                <a id="shortlist-compare-link" data-explore-url="<?= e(route_url('/explore')) ?>" href="<?= e(route_url('/explore')) ?>" class="btn btn-on-dark btn-sm">
                    Compare Shortlist
                </a>
                <button type="button" id="shortlist-clear-btn" class="btn btn-transparent btn-sm">
                    Clear
                </button>
            </div>
        </aside>
    </div>

    <!-- Shared Native Lightbox Modal (<dialog closedby="any">) -->
    <dialog id="portfolio-lightbox" class="modal-box lightbox-modal" closedby="any" aria-labelledby="lightbox-title">
        <div class="modal-head">
            <div>
                <span data-lb-tag class="badge badge-featured" style="margin-inline-end:0.5rem;"></span>
                <h2 id="lightbox-title" data-lb-title style="display:inline;">Portfolio Case Study</h2>
            </div>
            <button type="button" class="btn btn-sm btn-transparent" data-close-modal aria-label="Close portfolio viewer">
                <?= svg_icon('close', 20) ?> Close
            </button>
        </div>
        <div class="modal-body">
            <div class="lightbox-stage">
                <div>
                    <img data-lb-img src="" alt="" width="1080" height="806">
                    <div style="display:flex; justify-content:space-between; gap:0.75rem; margin-block-start:0.85rem;">
                        <button type="button" class="btn btn-sm btn-transparent" data-lb-prev>
                            <?= svg_icon('chevron-left', 20) ?> Previous
                        </button>
                        <button type="button" class="btn btn-sm btn-transparent" data-lb-next>
                            Next <?= svg_icon('chevron-right', 20) ?>
                        </button>
                    </div>
                </div>
                <div style="display:flex; flex-direction:column; gap:1rem;">
                    <p data-lb-desc style="margin:0; color:#ebeced; font-size:0.95rem;"></p>
                    <p data-lb-location style="margin:0; color:#00cc83; font-size:0.875rem; font-weight:600;"></p>
                    <div style="padding-block-start:0.75rem; border-block-start:1px solid rgba(255,255,255,0.16); display:grid; gap:0.65rem;">
                        <a data-lb-creator href="#" class="btn btn-transparent">View Talent Profile</a>
                        <?php if (!empty($provider)): ?>
                            <button type="button" data-lb-quote class="btn btn-on-dark">Hire for Similar Work</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </dialog>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <h3>Popular categories</h3>
                    <ul class="footer-links">
                        <li><a href="<?= e(route_url(category_path('home-repairs'))) ?>">Home Repairs &amp; Maintenance</a></li>
                        <li><a href="<?= e(route_url(category_path('solar-electrical'))) ?>">Solar &amp; Electrical</a></li>
                        <li><a href="<?= e(route_url(category_path('cleaning-home-services'))) ?>">Cleaning &amp; Home Services</a></li>
                        <li><a href="<?= e(route_url(category_path('events-catering'))) ?>">Events &amp; Catering</a></li>
                        <li><a href="<?= e(route_url(category_path('construction-architecture'))) ?>">Construction &amp; Architecture</a></li>
                        <li><a href="<?= e(route_url('/explore')) ?>">All categories</a></li>
                    </ul>
                </div>
                <div>
                    <h3>Businesses by town</h3>
                    <ul class="footer-links">
                        <li><a href="<?= e(route_url('/explore', ['city' => 'Kampala'])) ?>">Businesses in Kampala</a></li>
                        <li><a href="<?= e(route_url('/explore', ['city' => 'Entebbe'])) ?>">Businesses in Entebbe</a></li>
                        <li><a href="<?= e(route_url('/explore', ['city' => 'Jinja'])) ?>">Businesses in Jinja</a></li>
                        <li><a href="<?= e(route_url('/explore', ['city' => 'Mbarara'])) ?>">Businesses in Mbarara</a></li>
                        <li><a href="<?= e(route_url('/explore', ['city' => 'Gulu'])) ?>">Businesses in Gulu</a></li>
                    </ul>
                </div>
                <div>
                    <h3>For customers</h3>
                    <ul class="footer-links">
                        <li><a href="<?= e(route_url('/explore')) ?>">Explore businesses</a></li>
                        <li><a href="<?= e(route_url('/shop')) ?>">Shop products</a></li>
                        <li><a href="<?= e(route_url('/hire')) ?>">Get matched</a></li>
                        <li><a href="<?= e(route_url('/opportunities/new')) ?>">Post what you need</a></li>
                        <li><a href="<?= e(route_url('/safety')) ?>">Safety tips</a></li>
                        <li><a href="<?= e(route_url('/register/customer')) ?>">Create a customer account</a></li>
                    </ul>
                </div>
                <div>
                    <h3>For businesses</h3>
                    <ul class="footer-links">
                        <li><a href="<?= e(route_url('/register/business')) ?>">List your business</a></li>
                        <li><a href="<?= e(route_url('/listing-rules')) ?>">Listing rules</a></li>
                        <li><a href="<?= e(route_url('/opportunities')) ?>">Opportunities board</a></li>
                        <li><a href="<?= e(route_url('/about')) ?>">About Kopii &amp; the Verified badge</a></li>
                        <li><a href="<?= e(route_url('/help')) ?>">Help &amp; FAQs</a></li>
                        <li><a href="<?= e(route_url('/login')) ?>">Log in</a></li>
                    </ul>
                </div>
            </div>

            <div class="footer-brand-bar">
                <div class="footer-brand-lockup">
                    <span class="footer-wordmark">Kopii</span>
                    <span class="footer-divider-pipe" aria-hidden="true"></span>
                    <span class="footer-tagline">Where Customers Meet Businesses</span>
                </div>
                <div class="footer-legal">
                    <span>&copy; Copyright 2010 &ndash; <?= date('Y') ?> Kopii Online Uganda</span>
                    <span>&middot;</span>
                    <span>Free to browse &middot; Prices in UGX</span>
                    <span>&middot;</span>
                    <a href="<?= e(route_url('/help')) ?>">Help</a>
                    <a href="<?= e(route_url('/safety')) ?>">Safety tips</a>
                    <a href="<?= e(route_url('/terms')) ?>">Terms</a>
                    <a href="<?= e(route_url('/privacy')) ?>">Privacy</a>
                    <a href="<?= e(route_url('/listing-rules')) ?>">Listing rules</a>
                    <a href="<?= e(route_url('/contact')) ?>">Contact</a>
                    <?php if ($analytics !== null && $analytics['provider'] === 'ga4'): ?>
                        <button type="button" class="footer-link-button" data-consent-reopen>Cookie settings</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </footer>

    <?php if ($analytics !== null && $analytics['provider'] === 'ga4'): ?>
        <?php /* Google Analytics sets cookies, so it loads only after the visitor says yes (app.js remembers the answer). */ ?>
        <div class="consent-banner" data-consent data-ga-id="<?= e($analytics['id']) ?>" role="region" aria-label="Cookie choice" hidden>
            <p>
                May we use Google Analytics cookies to count visits and see which pages help people? We use the numbers only to improve Kopii.
                <a href="<?= e(route_url('/privacy')) ?>#cookies">Privacy Policy</a>
            </p>
            <div class="consent-actions">
                <button type="button" class="btn btn-primary btn-sm" data-consent-accept>Allow analytics</button>
                <button type="button" class="btn btn-outline btn-sm" data-consent-decline>No, thanks</button>
            </div>
        </div>
    <?php endif; ?>

    <script src="<?= e(versioned_asset_url('assets/js/app.js')) ?>" defer></script>
</body>
</html>
