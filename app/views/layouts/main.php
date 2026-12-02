<?php
defined('KOPII_APP') or exit('Direct access denied.');
$authUser = current_user();
$flashes  = get_flashes();
$curRoute = $currentRoute ?? '/';

// Page title, description and picture, as shown in search results and in WhatsApp / Facebook previews.
$seoTitle       = (string) ($pageTitle ?? 'Kopii — Where Customers Meet Businesses');
$seoDescription = (string) ($metaDescription ?? 'Kopii is a marketplace for Uganda: find trusted businesses, products and services, see photos and UGX prices, and contact them directly. Free to search and contact.');
$seoImagePath   = (string) ($ogImage ?? 'assets/images/og-default.jpg');
$seoImage       = site_origin() . asset_url($seoImagePath);
$seoCanonical   = (string) ($canonicalUrl ?? canonical_url());
$seoNoindex     = !empty($noindex) || request_is_private_area();
$analytics      = analytics_active() ? analytics_config() : null;
$gscToken       = trim((string) app_config('search_console', ''));
$dataSaver      = data_saver_on();

// Who is signed in decides the last bottom-bar item: a business sees Dashboard (with a dot for new
// requests), anyone else signed in sees Account, a visitor sees Log in.
$isBusiness  = $authUser !== null && ($authUser['role'] ?? '') === 'provider';
$newRequests = $isBusiness ? new_request_count() : 0;

// Lists in the footer come from live listings, so they never point at an empty page.
try {
    $footerCats     = CategoryModel::popular(5);
    $footerSearches = ProviderModel::popularSearches(5);
} catch (Throwable $e) {
    report_exception($e);
    $footerCats = $footerSearches = [];
}
$supportWa    = support_whatsapp();
$supportEmail = support_email();

$exploreTab = $curRoute === '/explore' ? (($_GET['tab'] ?? '') === 'work' ? 'work' : 'services') : '';
$navCurrent = static fn(bool $isCurrent): string => $isCurrent ? ' aria-current="page"' : '';
$returnPath = request_path() . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
?>
<!DOCTYPE html>
<html lang="<?= e(current_language()) ?>"<?= $dataSaver ? ' class="data-saver"' : '' ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= e($seoTitle) ?></title>
    <meta name="description" content="<?= e($seoDescription) ?>">
    <link rel="canonical" href="<?= e($seoCanonical) ?>">
<?php if ($seoNoindex): ?>
    <meta name="robots" content="noindex, nofollow">
<?php endif; ?>
    <meta name="theme-color" content="#0f256e">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-path" content="<?= e(base_path()) ?>">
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
    <?php /* The font (assets/fonts) is not preloaded: on a slow connection it would compete with the CSS, and
             text already shows at once in a fallback font sized to match (see app.css), so nothing moves. */ ?>
    <link rel="stylesheet" href="<?= e(versioned_asset_url(css_asset_path())) ?>">
<?php if ($gscToken !== '' && preg_match('/^[A-Za-z0-9_-]{10,100}$/', $gscToken)): ?>
    <meta name="google-site-verification" content="<?= e($gscToken) ?>">
<?php endif; ?>
<?php
    // BreadcrumbList on every public page: pages with a deeper trail pass their own; the rest get Kopii > this page.
    $structuredData = $structuredData ?? [];
    if ($curRoute !== '/' && !$seoNoindex && !in_array('BreadcrumbList', array_column($structuredData, '@type'), true)) {
        $crumbName = trim((string) preg_replace('/\s*[—|].*$/u', '', $seoTitle));
        $structuredData[] = structured_breadcrumbs([['Kopii', '/'], [$crumbName !== '' ? $crumbName : 'Kopii', request_path()]]);
    }
    ?>
<?php foreach ($structuredData as $sd): ?>
    <script type="application/ld+json"><?= structured_data_json($sd) ?></script>
<?php endforeach; ?>
<?php if ($analytics !== null && $analytics['provider'] === 'plausible'): ?>
    <script defer data-domain="<?= e($analytics['domain']) ?>" src="<?= e($analytics['script']) ?>"></script>
<?php endif; ?>
</head>
<body class="<?= $curRoute === '/' ? 'is-home' : '' ?>"<?= $authUser ? ' data-signed-in' : '' ?>>
    <a class="skip-link" href="#main-content"><?= e(__('nav.skip')) ?></a>

    <header class="site-header">
        <div class="container header-inner">
            <a class="site-logo" href="<?= e(route_url('/')) ?>">
                <img src="<?= e(versioned_asset_url(logo_asset_path())) ?>" alt="Kopii home" width="433" height="144">
            </a>

            <nav class="site-nav" aria-label="<?= e(__('nav.main')) ?>">
                <button class="menu-button" type="button" popovertarget="site-menu" popovertargetaction="toggle" aria-controls="site-menu">
                    <?= svg_icon('menu', 20) ?>
                    <span><?= e(__('nav.menu')) ?></span>
                </button>

                <ul id="site-menu" class="site-menu" popover="auto">
                    <li><a class="nav-link" href="<?= e(route_url('/explore')) ?>"<?= $navCurrent($exploreTab !== '' || str_starts_with($curRoute, '/provider')) ?>><?= e(__('nav.explore')) ?></a></li>
                    <li><a class="nav-link" href="<?= e(route_url('/categories')) ?>"<?= $navCurrent($curRoute === '/categories') ?>><?= e(__('nav.categories')) ?></a></li>
                    <li><a class="nav-link" href="<?= e(route_url('/shop')) ?>"<?= $navCurrent($curRoute === '/shop' || str_starts_with($curRoute, '/product/')) ?>><?= e(__('nav.shop')) ?></a></li>
                    <li><a class="nav-link has-flag" href="<?= e(route_url('/opportunities/new')) ?>"><?= e(__('nav.post_request')) ?> <span class="nav-flag"><?= e(__('nav.free')) ?></span></a></li>
                    <li class="nav-secondary"><a class="nav-link" href="<?= e(route_url('/help')) ?>"<?= $navCurrent($curRoute === '/help') ?>><?= e(__('nav.help')) ?></a></li>

                    <?php /* Secondary links: in the phone menu as a list; on wide screens behind "More". */ ?>
                    <li class="nav-more-item">
                        <button type="button" class="nav-link nav-more-btn" popovertarget="more-menu"><?= e(__('nav.more')) ?> <?= svg_icon('chevron-right', 16) ?></button>
                        <ul id="more-menu" class="more-menu" popover="auto">
                            <li><a href="<?= e(route_url('/explore', ['tab' => 'work'])) ?>"><?= e(__('nav.work_photos')) ?></a></li>
                            <li><a href="<?= e(route_url('/opportunities')) ?>"><?= e(__('nav.customer_needs')) ?></a></li>
                            <li><a href="<?= e(route_url('/hire')) ?>"><?= e(__('nav.get_matched')) ?></a></li>
                            <li><a href="<?= e(route_url('/saved')) ?>"><?= e(__('nav.saved')) ?></a></li>
                            <li><a href="<?= e(route_url('/safety')) ?>"><?= e(__('nav.safety')) ?></a></li>
                            <li><a href="<?= e(route_url('/about')) ?>"><?= e(__('nav.about')) ?></a></li>
                            <li><a href="<?= e(route_url('/help')) ?>"><?= e(__('nav.help')) ?></a></li>
                        </ul>
                    </li>
                    <li class="nav-secondary"><a class="nav-link" href="<?= e(route_url('/explore', ['tab' => 'work'])) ?>"><?= e(__('nav.work_photos')) ?></a></li>
                    <li class="nav-secondary"><a class="nav-link" href="<?= e(route_url('/opportunities')) ?>"<?= $navCurrent(str_starts_with($curRoute, '/opportunities')) ?>><?= e(__('nav.customer_needs')) ?></a></li>
                    <li class="nav-secondary"><a class="nav-link" href="<?= e(route_url('/hire')) ?>"<?= $navCurrent($curRoute === '/hire') ?>><?= e(__('nav.get_matched')) ?></a></li>
                    <li class="nav-secondary"><a class="nav-link" href="<?= e(route_url('/safety')) ?>"><?= e(__('nav.safety')) ?></a></li>
                    <?php if ($supportWa !== ''): ?>
                        <li class="nav-secondary"><a class="nav-link" href="<?= e(whatsapp_url($supportWa, __('help.wa_greeting'))) ?>" target="_blank" rel="noopener"><?= e(__('nav.chat_wa')) ?></a></li>
                    <?php endif; ?>

                    <li class="nav-divider" aria-hidden="true"></li>

                    <?php if ($authUser): ?>
                        <?php if (is_staff()): ?>
                            <?php $adminTodo = admin_attention_total(); ?>
                            <li>
                                <a class="nav-link" href="<?= e(route_url('/admin')) ?>"<?= $navCurrent(str_starts_with($curRoute, '/admin')) ?>>
                                    <?= e(__('nav.admin')) ?><?php if ($adminTodo > 0): ?><span class="nav-badge tnum" role="img" aria-label="<?= (int) $adminTodo ?> items need attention"><?= $adminTodo > 99 ? '99+' : (int) $adminTodo ?></span><?php endif; ?>
                                </a>
                            </li>
                        <?php endif; ?>
                        <?php View::partial('notification_bell'); ?>
                        <li>
                            <a class="nav-link" href="<?= e(route_url('/dashboard')) ?>"<?= $navCurrent(str_starts_with($curRoute, '/dashboard')) ?>>
                                <?= e($isBusiness ? __('nav.dashboard') : __('nav.my_requests')) ?><?php if ($newRequests > 0): ?><span class="nav-badge tnum" role="img" aria-label="<?= $newRequests ?> new customer requests"><?= $newRequests > 99 ? '99+' : $newRequests ?></span><?php endif; ?>
                            </a>
                        </li>
                        <li><a class="nav-link" href="<?= e(route_url('/account')) ?>"<?= $navCurrent($curRoute === '/account') ?>><?= e(__('nav.account')) ?></a></li>
                        <li class="nav-cta-item">
                            <form method="POST" action="<?= e(route_url('/logout')) ?>" class="inline-logout-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline btn-nav"><?= e(__('nav.logout')) ?></button>
                            </form>
                        </li>
                    <?php else: ?>
                        <li><a class="nav-link" href="<?= e(route_url('/login')) ?>"<?= $navCurrent($curRoute === '/login') ?>><?= e(__('nav.login')) ?></a></li>
                        <li class="nav-cta-item">
                            <a class="btn btn-primary btn-nav btn-nav-cta" href="<?= e(route_url('/register/business')) ?>"<?= $navCurrent($curRoute === '/register') ?>><?= e(__('nav.list_business')) ?></a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <?php if (!empty($flashes)): ?>
        <div class="container flash-stack">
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
        <aside id="shortlist-tray" class="shortlist-tray" aria-label="<?= e(__('tray.label')) ?>" hidden>
            <div>
                <strong><?= str_replace(':n', '<span id="shortlist-count">0</span>', e(__('tray.count'))) ?></strong>
                <span class="shortlist-tray-hint"><?= e(__('tray.hint')) ?></span>
            </div>
            <div class="shortlist-tray-actions">
                <a id="shortlist-compare-link" data-explore-url="<?= e(route_url('/explore')) ?>" href="<?= e(route_url('/explore')) ?>" class="btn btn-on-dark btn-sm">
                    <?= e(__('tray.compare')) ?>
                </a>
                <button type="button" id="shortlist-clear-btn" class="btn btn-transparent btn-sm">
                    <?= e(__('tray.clear')) ?>
                </button>
            </div>
        </aside>
    </div>

    <!-- Photo viewer, shared by every page with work photos -->
    <dialog id="portfolio-lightbox" class="modal-box lightbox-modal" closedby="any" aria-labelledby="lightbox-title">
        <div class="modal-head">
            <div>
                <span data-lb-tag class="badge badge-featured lightbox-tag"></span>
                <h2 id="lightbox-title" data-lb-title class="lightbox-title">Photo</h2>
            </div>
            <button type="button" class="btn btn-transparent" data-close-modal aria-label="Close photo">
                <?= svg_icon('close', 20) ?> Close
            </button>
        </div>
        <div class="modal-body">
            <div class="lightbox-stage">
                <div>
                    <img data-lb-img src="data:," alt="" width="1080" height="806">
                    <div class="lightbox-nav">
                        <button type="button" class="btn btn-transparent" data-lb-prev>
                            <?= svg_icon('chevron-left', 20) ?> Previous
                        </button>
                        <button type="button" class="btn btn-transparent" data-lb-next>
                            Next <?= svg_icon('chevron-right', 20) ?>
                        </button>
                    </div>
                </div>
                <div class="lightbox-side">
                    <p data-lb-desc class="lightbox-desc"></p>
                    <p data-lb-location class="lightbox-location"></p>
                    <div class="lightbox-actions">
                        <a data-lb-creator href="#" class="btn btn-transparent">See this business</a>
                        <?php if (!empty($provider)): ?>
                            <button type="button" data-lb-quote class="btn btn-on-dark">Ask for something similar</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </dialog>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-top">
                <div>
                    <p class="footer-wordmark">Kopii</p>
                    <p class="footer-tagline"><?= e(__('footer.tagline')) ?></p>
                </div>
                <div class="footer-ctas">
                    <a class="btn footer-cta-main" href="<?= e(route_url('/register/business')) ?>"><?= e(__('footer.list_business')) ?> <?= svg_icon('arrow-right', 16) ?></a>
                    <a class="btn footer-cta" href="<?= e(route_url('/opportunities/new')) ?>"><?= e(__('nav.post_request')) ?></a>
                </div>
            </div>

            <div class="footer-grid">
                <?php if (!empty($footerCats)): ?>
                    <details class="footer-col" open>
                        <summary><h2><?= e(__('footer.popular_categories')) ?></h2></summary>
                        <ul class="footer-links">
                            <?php foreach ($footerCats as $fc): ?>
                                <li><a href="<?= e(route_url(category_path((string) $fc['slug']))) ?>"><?= e($fc['name']) ?></a></li>
                            <?php endforeach; ?>
                            <li><a href="<?= e(route_url('/categories')) ?>"><?= e(__('footer.all_categories')) ?></a></li>
                        </ul>
                    </details>
                <?php endif; ?>
                <details class="footer-col" open>
                    <summary><h2><?= e(__('footer.customers')) ?></h2></summary>
                    <ul class="footer-links">
                        <li><a href="<?= e(route_url('/explore')) ?>"><?= e(__('footer.find_business')) ?></a></li>
                        <li><a href="<?= e(route_url('/shop')) ?>"><?= e(__('nav.shop')) ?></a></li>
                        <li><a href="<?= e(route_url('/opportunities/new')) ?>"><?= e(__('nav.post_request')) ?></a></li>
                        <li><a href="<?= e(route_url('/hire')) ?>"><?= e(__('nav.get_matched')) ?></a></li>
                        <li><a href="<?= e(route_url('/saved')) ?>"><?= e(__('nav.saved')) ?></a></li>
                        <li><a href="<?= e(route_url('/safety')) ?>"><?= e(__('nav.safety')) ?></a></li>
                    </ul>
                </details>
                <details class="footer-col" open>
                    <summary><h2><?= e(__('footer.businesses')) ?></h2></summary>
                    <ul class="footer-links">
                        <li><a href="<?= e(route_url('/register/business')) ?>"><?= e(__('footer.list_business')) ?></a></li>
                        <li><a href="<?= e(route_url('/opportunities')) ?>"><?= e(__('nav.customer_needs')) ?></a></li>
                        <li><a href="<?= e(route_url('/listing-rules')) ?>"><?= e(__('footer.listing_rules')) ?></a></li>
                        <li><a href="<?= e(route_url('/about')) ?>"><?= e(__('footer.about_verified')) ?></a></li>
                        <li><a href="<?= e(route_url('/login')) ?>"><?= e(__('nav.login')) ?></a></li>
                    </ul>
                </details>
                <details class="footer-col" open>
                    <summary><h2><?= e(__('footer.help')) ?></h2></summary>
                    <ul class="footer-links">
                        <li><a href="<?= e(route_url('/help')) ?>"><?= e(__('footer.help_faq')) ?></a></li>
                        <?php if ($supportWa !== ''): ?>
                            <li><a href="<?= e(whatsapp_url($supportWa, __('help.wa_greeting'))) ?>" target="_blank" rel="noopener"><?= e(__('nav.chat_wa')) ?></a></li>
                        <?php endif; ?>
                        <li><a href="<?= e(route_url('/contact')) ?>"><?= e(__('footer.contact')) ?></a></li>
                        <li><a href="<?= e(route_url('/contact', ['topic' => 'problem'])) ?>"><?= e(__('footer.report')) ?></a></li>
                    </ul>
                </details>
            </div>

            <?php if (!empty($footerSearches)): ?>
                <details class="footer-col footer-searches" open>
                    <summary><h2><?= e(__('footer.popular_searches')) ?></h2></summary>
                    <ul class="footer-chips" role="list">
                        <?php foreach ($footerSearches as $fs): ?>
                            <li><a href="<?= e(route_url(category_path($fs['slug']), ['city' => $fs['city']])) ?>"><?= e(__('footer.in', ['what' => $fs['name'], 'town' => $fs['city']])) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            <?php endif; ?>

            <div class="footer-settings">
                <form method="POST" action="<?= e(route_url('/settings/data-saver')) ?>" class="footer-setting">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return" value="<?= e($returnPath) ?>">
                    <input type="hidden" name="on" value="<?= $dataSaver ? '0' : '1' ?>">
                    <button type="submit" class="footer-toggle" aria-pressed="<?= $dataSaver ? 'true' : 'false' ?>">
                        <span class="footer-toggle-track" aria-hidden="true"></span>
                        <?= e(__('footer.data_saver')) ?>: <?= e($dataSaver ? __('footer.on') : __('footer.off')) ?>
                    </button>
                    <span class="hint"><?= e(__('footer.data_saver_hint')) ?></span>
                </form>
                <?php View::partial('language_switcher', ['returnPath' => $returnPath]); ?>
            </div>

            <div class="footer-brand-bar">
                <div class="footer-legal">
                    <span><?= e(__('footer.copyright', ['year' => date('Y')])) ?></span>
                    <a href="<?= e(route_url('/terms')) ?>"><?= e(__('footer.terms')) ?></a>
                    <a href="<?= e(route_url('/privacy')) ?>"><?= e(__('footer.privacy')) ?></a>
                    <?php if ($analytics !== null && $analytics['provider'] === 'ga4'): ?>
                        <button type="button" class="footer-link-button" data-consent-reopen>Cookie settings</button>
                    <?php endif; ?>
                </div>
                <p class="footer-credit"><?= e(__('footer.developed_by')) ?> <a href="https://blactec.ug" target="_blank" rel="noopener">Blactec<span class="visually-hidden"> (opens in a new tab)</span></a></p>
            </div>
        </div>
    </footer>

    <?php /* Help: a floating button on wider screens (on phones the same links are in the menu and footer). */ ?>
    <div class="help-fab-wrap desktop-only">
        <button type="button" class="help-fab" popovertarget="help-panel" aria-label="<?= e(__('help.button')) ?>">
            <span aria-hidden="true">?</span> <?= e(__('help.button')) ?>
        </button>
        <div id="help-panel" class="help-panel" popover="auto" aria-label="Help">
            <p class="help-panel-title"><?= e(__('help.title')) ?></p>
            <?php if ($supportWa !== ''): ?>
                <a class="btn btn-whatsapp btn-block" href="<?= e(whatsapp_url($supportWa, __('help.wa_greeting'))) ?>" target="_blank" rel="noopener"><?= svg_icon('whatsapp', 20) ?> Chat with Kopii on WhatsApp</a>
            <?php endif; ?>
            <a class="btn btn-outline btn-block" href="<?= e(route_url('/help')) ?>"><?= e(__('help.faq')) ?></a>
            <a class="btn btn-ghost btn-block" href="<?= e(route_url('/contact', ['topic' => 'problem'])) ?>"><?= e(__('help.report')) ?></a>
        </div>
    </div>

    <?php /* Bottom navigation on phones, for everyone (signed in or not). */ ?>
    <nav class="bottom-nav" aria-label="<?= e(__('bottom.label')) ?>">
        <a href="<?= e(route_url('/')) ?>"<?= $navCurrent($curRoute === '/') ?>><?= svg_icon('home', 24) ?><span><?= e(__('bottom.home')) ?></span></a>
        <a href="<?= e(route_url('/explore')) ?>"<?= $navCurrent(in_array($curRoute, ['/explore', '/shop', '/categories'], true)) ?>><?= svg_icon('search', 24) ?><span><?= e(__('bottom.search')) ?></span></a>
        <a href="<?= e(route_url('/saved')) ?>"<?= $navCurrent($curRoute === '/saved') ?>>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
            <span><?= e(__('bottom.saved')) ?></span><span class="bottom-nav-count tnum" data-saved-count hidden></span>
        </a>
        <?php if ($isBusiness): ?>
            <a href="<?= e(route_url('/dashboard')) ?>"<?= $navCurrent(str_starts_with($curRoute, '/dashboard')) ?>>
                <?= svg_icon('layers', 24) ?><span><?= e(__('bottom.dashboard')) ?></span>
                <?php if ($newRequests > 0): ?><span class="bottom-nav-dot"><span class="visually-hidden">(<?= e(__('bottom.new', ['n' => $newRequests])) ?>)</span></span><?php endif; ?>
            </a>
        <?php elseif ($authUser): ?>
            <a href="<?= e(route_url('/account')) ?>"<?= $navCurrent($curRoute === '/account' || str_starts_with($curRoute, '/dashboard')) ?>><?= svg_icon('user', 24) ?><span><?= e(__('bottom.account')) ?></span></a>
        <?php else: ?>
            <a href="<?= e(route_url('/login')) ?>"<?= $navCurrent($curRoute === '/login') ?>><?= svg_icon('user', 24) ?><span><?= e(__('bottom.account')) ?></span></a>
        <?php endif; ?>
    </nav>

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

    <script src="<?= e(versioned_asset_url(js_asset_path())) ?>" defer></script>
</body>
</html>
