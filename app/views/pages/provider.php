<?php
defined('KOPII_APP') or exit('Direct access denied.');
/** @var array $provider */
$portfolio = $provider['portfolio'] ?? [];
$packages  = $provider['packages'] ?? [];
$reviews   = $provider['reviews'] ?? [];
$tags      = array_filter(array_map('trim', explode(',', (string) ($provider['specialties'] ?? ''))));
$waMessage = wa_text_business((string) $provider['business_name']);
$authUser  = current_user();
$hours     = opening_hours($provider['opening_hours'] ?? null);
$openLabel = open_now_label($hours);
$address   = trim((string) ($provider['address'] ?? ''));
$isActive  = $provider['status'] === 'active';

// "Get a quote" works without JavaScript: the link reloads the page with the form shown in place.
$profilePath = '/provider/' . $provider['slug'];
$quoteHref   = static fn(array $extra = []): string => route_url($profilePath, ['quote' => 'open'] + $extra) . '#quote-modal';
$quoteOpen   = ($_GET['quote'] ?? '') === 'open';
$pickedPackage = (int) ($_GET['package'] ?? 0);

// The jump menu lists only the sections this listing has.
$jumpLinks = [['work', 'Work']];
if (!empty($packages)) {
    $jumpLinks[] = ['prices', 'Prices'];
}
if (!empty($products)) {
    $jumpLinks[] = ['shop', 'Shop'];
}
$jumpLinks[] = ['about', 'About'];
$jumpLinks[] = ['reviews', 'Reviews'];
if (!empty($hours) || $address !== '') {
    $jumpLinks[] = ['location', 'Location'];
}
?>
<?php if ($provider['status'] !== 'active'): ?>
    <div class="container" style="margin-block-start:1rem;">
        <div class="alert alert-warning" role="status">
            <strong>Only you<?= is_staff() ? ' (the Kopii team) and the owner' : ' and the Kopii team' ?> can see this page.</strong>
            Status: <?= e(ProviderModel::STATUS_LABELS[(string) $provider['status']] ?? (string) $provider['status']) ?>.
            <?php if ($provider['status'] === 'pending'): ?>It becomes public once the Kopii team approves it.<?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<nav class="breadcrumb-bar" aria-label="Breadcrumb">
    <div class="container">
        <ol class="breadcrumb-list">
            <li><a href="<?= e(route_url('/')) ?>">Kopii</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="<?= e(route_url(category_path($provider['category_slug']))) ?>"><?= e($provider['category_name']) ?></a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page"><?= e($provider['business_name']) ?></li>
        </ol>
    </div>
</nav>

<div class="profile-banner">
    <?php if (!empty($provider['cover_path'])): ?>
        <?php /* Decorative banner (dimmed behind the header card), so it has no alt text. */ ?>
        <?php /* It is shown dimmed and short, so a copy half the screen wide looks the same and loads twice as fast. */ ?>
        <?= picture($provider['cover_path'], '', '(min-width: 48rem) 50vw, 25vw', 1280, 420, ['class' => 'profile-cover-media', 'eager' => true, 'useThumb' => false]) ?>
    <?php else: ?>
        <div style="block-size: 9rem;"></div>
    <?php endif; ?>
</div>

<div class="container">
    <div class="profile-header-card">
        <div class="profile-identity">
            <div style="display:flex; flex-wrap:wrap; gap:1.25rem; align-items:flex-start; flex:1; min-inline-size:260px;">
                <div class="avatar-status-wrap" aria-hidden="true">
                    <div class="profile-avatar-lg">
                        <?php if (!empty($provider['avatar_path'])): ?>
                            <img src="<?= e(asset_url($provider['avatar_path'])) ?>" alt="" width="84" height="84">
                        <?php else: ?>
                            <?= e(initials($provider['business_name'])) ?>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($provider['is_available'])): ?>
                        <span class="status-dot" style="inline-size:0.95rem; block-size:0.95rem; inset-block-end:4px; inset-inline-end:4px;" title="Available for bookings"></span>
                    <?php endif; ?>
                </div>
                <div style="flex:1; min-inline-size:220px;">
                    <h1 class="profile-name">
                        <?= e($provider['business_name']) ?>
                    </h1>

                    <p class="profile-kind">
                        <a href="<?= e(route_url(category_path($provider['category_slug']))) ?>"><?= e($provider['category_name']) ?></a>
                        <span><?= $provider['provider_type'] === 'business' ? 'Business' : 'Freelancer' ?></span>
                        <?php if (!empty($provider['is_verified'])): ?>
                            <?php View::partial('verified_badge', ['verifiedAt' => $provider['verified_at'] ?? null]); ?>
                        <?php endif; ?>
                    </p>

                    <?php /* The facts a customer decides on, in one line that fits above the fold on a phone. */ ?>
                    <ul class="profile-quickfacts" role="list">
                        <li><?= svg_icon('map-pin', 16) ?> <?= e($provider['city']) ?><?= !empty($provider['neighborhood']) ? ', ' . e($provider['neighborhood']) : '' ?></li>
                        <?php if ((int) $provider['review_count'] > 0): ?>
                            <li class="rating-pill"><?= svg_icon('star', 16) ?> <?= e(number_format((float) $provider['avg_rating'], 1)) ?> <span class="text-muted">(<?= (int) $provider['review_count'] ?>)</span></li>
                        <?php endif; ?>
                        <li class="tnum"><strong><?= (int) $provider['starting_price_ugx'] > 0 ? 'From ' . e(format_ugx($provider['starting_price_ugx'])) : 'Price on request' ?></strong></li>
                        <?php if ($openLabel !== null): ?>
                            <li><span class="open-now <?= $openLabel === 'Open now' ? 'is-open' : 'is-closed' ?>"><?= e($openLabel) ?></span></li>
                        <?php endif; ?>
                    </ul>

                    <p class="profile-headline">
                        <?= e($provider['headline']) ?>
                    </p>

                    <div class="card-meta-line profile-meta">
                        <span><?= svg_icon('clock', 16) ?> <span>Usually replies <?= e(lcfirst((string) $provider['response_time'])) ?></span></span>
                        <span><span><strong class="tnum"><?= (int) $provider['years_experience'] ?>+ years</strong> working</span></span>
                        <?php if (!empty($provider['service_areas'])): ?>
                            <span><span>Also serves <?= e(text_excerpt((string) $provider['service_areas'], 60)) ?></span></span>
                        <?php endif; ?>
                        <?php if (!empty($provider['is_available'])): ?>
                            <span class="profile-flag is-available">Taking new work</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="profile-actions">
                <?php View::partial('save_share', [
                    'saveId'    => (int) $provider['id'],
                    'saveKind'  => 'business',
                    'saveName'  => (string) $provider['business_name'],
                    'shareUrl'  => absolute_url($profilePath),
                    'shareText' => $provider['business_name'] . ' on Kopii',
                ]); ?>
                <a class="btn btn-primary btn-lg" href="<?= e($quoteHref()) ?>" data-open-modal="quote-modal">
                    Get a quote
                </a>
            </div>
        </div>
    </div>

    <?php if ($isActive): ?><span hidden data-recent-kind="business" data-recent-id="<?= (int) $provider['id'] ?>"></span><?php endif; ?>
    <nav class="jump-nav" aria-label="On this page">
        <ul role="list">
            <?php foreach ($jumpLinks as [$anchor, $text]): ?>
                <li><a href="#<?= e($anchor) ?>"><?= e($text) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <div class="profile-layout">
        <!-- Main column: work photos, prices, shop, about, reviews -->
        <div>
            <!-- 1. Work photos -->
            <section class="content-panel" id="work" aria-labelledby="portfolio-heading">
                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:0.75rem; margin-block-end:1.1rem;">
                    <h2 id="portfolio-heading" class="m-0">Photos of their work (<?= count($portfolio) ?>)</h2>
                    <span class="text-muted" style="font-size:0.86rem;">Tap a photo to see it bigger</span>
                </div>

                <?php if (empty($portfolio)): ?>
                    <p class="text-muted m-0"><?= e($provider['business_name']) ?> has not added photos of their work yet. Ask them for photos of past work before you agree anything.</p>
                <?php else: ?>
                    <div class="work-grid">
                        <?php foreach ($portfolio as $item): ?>
                            <?php View::partial('work_card', ['w' => $item]); ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- 2. Service Packages & Transparent UGX Rates -->
            <?php if (!empty($packages)): ?>
                <section class="content-panel" id="prices" aria-labelledby="packages-heading">
                    <h2 id="packages-heading">Prices</h2>
                    <div class="package-grid">
                        <?php foreach ($packages as $pkg): ?>
                            <?php
                            $delivLines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($pkg['deliverables'] ?? '')) ?: []));
                            ?>
                            <div class="package-card<?= !empty($pkg['is_popular']) ? ' is-popular' : '' ?>">
                                <div>
                                    <?php if (!empty($pkg['is_popular'])): ?>
                                        <span class="badge badge-verified" style="margin-block-end:0.5rem;">Most popular</span>
                                    <?php endif; ?>
                                    <h3 style="margin:0 0 0.35rem; font-size:1.1rem; color:var(--navy-900);"><?= e($pkg['name']) ?></h3>
                                    <div style="margin-block-end:0.5rem;">
                                        <strong class="tnum" style="font-size:1.35rem; color:var(--cobalt-700);"><?= e(format_ugx($pkg['price_ugx'])) ?></strong>
                                        <span class="text-muted" style="font-size:0.84rem;"> / <?= e($pkg['price_unit']) ?></span>
                                    </div>
                                    <?php if (!empty($pkg['turnaround'])): ?>
                                        <div class="package-turnaround">
                                            <?= svg_icon('clock', 16) ?> <span>Delivery: <?= e($pkg['turnaround']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($pkg['description'])): ?>
                                        <p class="text-muted" style="margin:0; font-size:0.9rem;"><?= e($pkg['description']) ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($delivLines)): ?>
                                        <ul class="deliverables-list">
                                            <?php foreach ($delivLines as $line): ?>
                                                <li><?= svg_icon('check', 16) ?> <span><?= e($line) ?></span></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                                <a
                                    href="<?= e($quoteHref(['package' => (int) $pkg['id']])) ?>"
                                    class="btn <?= !empty($pkg['is_popular']) ? 'btn-primary' : 'btn-outline' ?> btn-block"
                                    data-open-modal="quote-modal"
                                    data-package-id="<?= (int) $pkg['id'] ?>"
                                    data-package-price="<?= (int) $pkg['price_ugx'] ?>"
                                >
                                    Ask about this<span class="visually-hidden">: <?= e($pkg['name']) ?></span>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- 2b. Shop products -->
            <?php if (!empty($products)): ?>
                <section class="content-panel" id="shop" aria-labelledby="products-heading">
                    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:0.75rem; margin-block-end:1.1rem;">
                        <h2 id="products-heading" class="m-0">Shop (<?= count($products) ?>)</h2>
                        <a href="<?= e(route_url('/shop')) ?>" class="btn btn-outline btn-sm">Browse the whole shop</a>
                    </div>
                    <div class="product-grid">
                        <?php foreach ($products as $p): ?>
                            <?php View::partial('product_card', ['p' => $p, 'hideSeller' => true]); ?>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- 3. About & Specialties -->
            <section class="content-panel" id="about" aria-labelledby="about-provider-heading">
                <h2 id="about-provider-heading">About <?= e($provider['business_name']) ?></h2>
                <div style="white-space:pre-line; color:var(--slate-700); margin-block-end:1.25rem;"><?= e($provider['bio']) ?></div>

                <?php if (!empty($tags)): ?>
                    <h3 style="font-size:0.95rem; margin:0 0 0.6rem; color:var(--navy-900);">What they do</h3>
                    <div class="tag-row">
                        <?php foreach ($tags as $t): ?>
                            <span class="tag-chip"><?= e($t) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- 4. Reviews and writing one -->
            <section class="content-panel" id="reviews" aria-labelledby="reviews-heading">
                <h2 id="reviews-heading">Reviews (<?= count($reviews) ?>)</h2>

                <?php if (empty($reviews)): ?>
                    <p class="text-muted">Worked with <?= e($provider['business_name']) ?> recently? Be the first customer to share how it went.</p>
                <?php else: ?>
                    <div style="display:grid; gap:1rem; margin-block-end:1.75rem;">
                        <?php foreach ($reviews as $rev): ?>
                            <article style="border:1px solid var(--slate-200); border-radius:var(--radius-md); padding:1.1rem; background:var(--slate-50);">
                                <div style="display:flex; flex-wrap:wrap; justify-content:space-between; gap:0.5rem; margin-block-end:0.45rem;">
                                    <div>
                                        <strong style="color:var(--navy-900);"><?= e($rev['reviewer_name']) ?></strong>
                                        <?php if (!empty($rev['reviewer_city'])): ?>
                                            <span class="text-muted" style="font-size:0.85rem;"> &middot; <?= e($rev['reviewer_city']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($rev['verified_request'])): ?>
                                            <span class="review-proof"><?= svg_icon('check', 16) ?> Sent a request through Kopii</span>
                                        <?php endif; ?>
                                        <?php if (!empty($rev['service_hired'])): ?>
                                            <span class="badge badge-type" style="margin-inline-start:0.4rem;"><?= e($rev['service_hired']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="rating-pill" role="img" aria-label="<?= (int) $rev['rating'] ?> out of 5 stars">
                                        <?php for ($s = 1; $s <= 5; $s++): ?>
                                            <?= svg_icon($s <= (int) $rev['rating'] ? 'star' : 'star-outline', 16) ?>
                                        <?php endfor; ?>
                                    </span>
                                </div>
                                <p style="margin:0; color:var(--slate-700); font-size:0.94rem;"><?= e($rev['comment']) ?></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <details style="border-block-start:1px solid var(--slate-200); padding-block-start:1.1rem;">
                    <summary style="cursor:pointer; font-weight:700; color:var(--cobalt-700);">Worked with <?= e($provider['business_name']) ?>? Write a review</summary>
                    <form method="POST" action="<?= e(route_url('/provider/' . $provider['slug'] . '/review')) ?>" class="stack-form" style="margin-block-start:1.1rem;">
                        <?= csrf_field() ?>
                        <div class="visually-hidden" aria-hidden="true">
                            <label for="review_hp_field">Leave blank</label>
                            <input type="text" id="review_hp_field" name="review_hp_field" tabindex="-1" autocomplete="off">
                        </div>

                        <p class="text-muted m-0" style="font-size:0.85rem;">
                            Reviews from people who requested a quote through Kopii appear straight away. Others are checked by our team first.
                        </p>

                        <fieldset class="form-fieldset">
                            <legend>Your Rating *</legend>
                            <div class="star-radio-group">
                                <?php foreach ([5 => '5 Stars (Excellent)', 4 => '4 Stars (Great)', 3 => '3 Stars (Good)', 2 => '2 Stars', 1 => '1 Star'] as $val => $lbl): ?>
                                    <label class="star-choice">
                                        <input type="radio" name="rating" value="<?= $val ?>"<?= $val === 5 ? ' checked' : '' ?>>
                                        <span><?= e($lbl) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>

                        <div class="form-row-2">
                            <div class="field">
                                <label for="rev-name">Your Full Name *</label>
                                <input type="text" id="rev-name" name="reviewer_name" value="<?= e($authUser['full_name'] ?? '') ?>" autocomplete="name" required>
                            </div>
                            <div class="field">
                                <label for="rev-city">Your City (Optional)</label>
                                <input type="text" id="rev-city" name="reviewer_city" placeholder="e.g. Kampala, Entebbe" autocomplete="address-level2">
                            </div>
                        </div>

                        <div class="field">
                            <label for="rev-service">Service or Event Hired For (Optional)</label>
                            <input type="text" id="rev-service" name="service_hired" placeholder="e.g. Wedding Photography, Corporate Portraits">
                        </div>

                        <div class="field">
                            <label for="rev-comment">Your Review *</label>
                            <textarea id="rev-comment" name="comment" minlength="10" required placeholder="Share what it was like working together, quality of deliverables, and timeliness..."></textarea>
                        </div>

                        <div>
                            <button type="submit" class="btn btn-primary">Send review</button>
                        </div>
                    </form>
                </details>
            </section>
        </div>

        <!-- Sidebar: price, contact, trust and location. On phones the same three contact actions also sit in the bar at the bottom. -->
        <aside class="sticky-hire-card" aria-label="Contact <?= e($provider['business_name']) ?>">
            <div class="rate-block">
                <span class="rate-label"><?= (int) $provider['starting_price_ugx'] > 0 ? 'Prices start from' : 'Price' ?></span>
                <div class="rate-value tnum"><?= (int) $provider['starting_price_ugx'] > 0 ? e(format_ugx($provider['starting_price_ugx'])) : 'Ask for a price' ?></div>
            </div>

            <div class="cta-stack">
                <a href="<?= e($quoteHref()) ?>" class="btn btn-primary btn-lg btn-block" data-open-modal="quote-modal">
                    <?= svg_icon('mail', 20) ?> Get a quote
                </a>

                <a
                    href="<?= e(whatsapp_url((string) $provider['whatsapp'], $waMessage)) ?>"
                    target="_blank"
                    rel="noopener"
                    class="btn btn-whatsapp-outline btn-lg btn-block"
                >
                    <?= svg_icon('whatsapp', 20) ?> Chat on WhatsApp
                </a>

                <a href="<?= e(tel_url((string) $provider['phone'])) ?>" class="btn btn-ghost btn-block">
                    <?= svg_icon('phone', 20) ?> Call <?= e(display_ug_phone((string) $provider['phone'])) ?>
                </a>
            </div>

            <?php if (!empty($provider['is_verified'])): ?>
                <div class="trust-box">
                    <strong><?= svg_icon('verified', 16) ?> Verified by Kopii<?= !empty($provider['verified_at']) ? ' on ' . e(date('j M Y', (int) strtotime((string) $provider['verified_at']))) : '' ?></strong>
                    <ul>
                        <li><?= svg_icon('check', 16) ?> Phone number confirmed</li>
                        <li><?= svg_icon('check', 16) ?> Photos of real work checked</li>
                        <li><?= svg_icon('check', 16) ?> Prices are clear</li>
                    </ul>
                    <span class="hint">Checked by hand by the Kopii team. It is not a guarantee, so still agree the work in writing.</span>
                </div>
            <?php else: ?>
                <div class="trust-box is-pending">
                    <strong>Not verified yet</strong>
                    <span class="hint">The Kopii team has not checked this business yet. Ask for photos of their past work before you agree anything.</span>
                </div>
            <?php endif; ?>
            <?php if (!empty($provider['updated_at'])): ?>
                <p class="last-updated">Listing last updated <?= e(date('j M Y', (int) strtotime((string) $provider['updated_at']))) ?></p>
            <?php endif; ?>

            <?php View::partial('safety_line'); ?>

            <?php $today = strtolower(date('D')); ?>
            <?php if (!empty($hours) || $address !== ''): ?>
                <div class="visit-box" id="location">
                    <h2 class="visit-title">Location and hours</h2>
                    <?php if ($address !== ''): ?>
                        <?php $mapQuery = implode(', ', array_filter([$address, (string) ($provider['neighborhood'] ?? ''), (string) $provider['city'], 'Uganda'])); ?>
                        <p class="visit-address">
                            <?= svg_icon('map-pin', 16) ?>
                            <span><?= e($address) ?><br><span class="text-muted"><?= !empty($provider['neighborhood']) ? e($provider['neighborhood']) . ', ' : '' ?><?= e($provider['city']) ?></span></span>
                        </p>
                        <div class="visit-actions">
                            <a class="btn btn-outline btn-block" href="<?= e(map_search_url($address, (string) ($provider['neighborhood'] ?? ''), (string) $provider['city'], 'Uganda')) ?>" target="_blank" rel="noopener noreferrer">
                                <?= svg_icon('map-pin', 20) ?> Get directions
                            </a>
                            <?php /* No map loads with the page (it would cost data); "Show map" fetches one only when tapped.
                                     Without JavaScript it is simply a link to Google Maps. */ ?>
                            <a class="btn btn-ghost btn-block" href="<?= e(map_search_url($mapQuery)) ?>" target="_blank" rel="noopener noreferrer"
                               data-show-map="<?= e('https://www.google.com/maps?q=' . rawurlencode($mapQuery) . '&output=embed') ?>">
                                Show map
                            </a>
                        </div>
                        <div class="map-slot" data-map-slot hidden></div>
                    <?php endif; ?>
                    <?php if (!empty($hours)): ?>
                        <?php $status = open_status($hours); ?>
                        <p class="open-status">
                            <span class="open-now <?= $status['open'] ? 'is-open' : 'is-closed' ?>"><?= e($status['label']) ?></span>
                            <?php if ($status['detail'] !== ''): ?><span class="text-muted"> &middot; <?= e($status['detail']) ?></span><?php endif; ?>
                        </p>
                        <table class="hours-table">
                            <caption class="visually-hidden">Opening hours</caption>
                            <?php foreach (WEEK_DAYS as $dayKey => [$dayName]): ?>
                                <tr<?= $dayKey === $today ? ' class="is-today"' : '' ?>>
                                    <th scope="row"><?= e($dayName) ?><?= $dayKey === $today ? ' <span class="visually-hidden">(today)</span>' : '' ?></th>
                                    <td class="tnum"><?= isset($hours[$dayKey]) ? e(time_12h($hours[$dayKey][0]) . ' – ' . time_12h($hours[$dayKey][1])) : 'Closed' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <dl class="facts">
                <div class="row-between">
                    <dt class="text-muted">Based in</dt>
                    <dd class="dd-strong"><?= !empty($provider['neighborhood']) ? e($provider['neighborhood']) . ', ' : '' ?><?= e($provider['city']) ?></dd>
                </div>
                <?php $servedAreas = area_list($provider['service_areas'] ?? ''); ?>
                <?php if (!empty($servedAreas)): ?>
                    <div class="row-between">
                        <dt class="text-muted">Also serves</dt>
                        <dd class="dd-strong" style="margin:0; text-align:end; min-inline-size:0; overflow-wrap:anywhere;"><?= e(implode(', ', $servedAreas)) ?></dd>
                    </div>
                <?php endif; ?>
                <div class="row-between">
                    <dt class="text-muted">On Kopii since</dt>
                    <dd class="dd-strong"><?= e(date('M Y', (int) strtotime((string) $provider['created_at']))) ?></dd>
                </div>
                <div class="row-between">
                    <dt class="text-muted">Typical Response</dt>
                    <dd class="dd-strong"><?= e($provider['response_time']) ?></dd>
                </div>
                <div class="row-between">
                    <dt class="text-muted">Contact Person</dt>
                    <dd class="dd-strong"><?= e($provider['owner_name']) ?></dd>
                </div>
                <?php if (!empty($provider['instagram'])): ?>
                    <div class="row-between">
                        <dt class="text-muted">Instagram</dt>
                        <dd class="dd-strong"><?= e($provider['instagram']) ?></dd>
                    </div>
                <?php endif; ?>
                <?php $websiteUrl = safe_url($provider['website'] ?? ''); ?>
                <?php if ($websiteUrl !== ''): ?>
                    <div class="row-between">
                        <dt class="text-muted">Website</dt>
                        <dd style="margin:0; font-weight:700; min-inline-size:0; overflow-wrap:anywhere; text-align:end;">
                            <a href="<?= e($websiteUrl) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e(url_host($websiteUrl)) ?></a>
                        </dd>
                    </div>
                <?php endif; ?>
            </dl>

            <?php if ($provider['status'] === 'active' && (int) (current_user()['id'] ?? 0) !== (int) $provider['user_id']): ?>
                <?php View::partial('report_box', ['targetType' => 'provider', 'targetId' => (int) $provider['id'], 'noun' => 'listing']); ?>
            <?php endif; ?>
        </aside>
    </div>

    <!-- More businesses in the same category -->
    <?php if (!empty($related)): ?>
        <section class="section-pad-sm" style="margin-block-start:1.5rem;">
            <div class="section-head">
                <div>
                    <h2>More in <?= e($provider['category_name']) ?></h2>
                    <p>Compare a few businesses before you choose.</p>
                </div>
                <a href="<?= e(route_url(category_path($provider['category_slug']))) ?>" class="btn btn-outline">
                    See all<span class="visually-hidden"> in <?= e($provider['category_name']) ?></span>
                </a>
            </div>
            <div class="provider-grid">
                <?php foreach ($related as $p): ?>
                    <?php View::partial('provider_card', ['p' => $p]); ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php
// The quote form. app.js opens it as a dialog. Without JavaScript, "Get a quote" links to ?quote=open
// and it is shown in place on the page; a form sent back with a problem also comes back open.
$serverOpen = $quoteOpen || old('client_name') !== '';
$selectedPackage = (int) old('package_id', (string) $pickedPackage);
?>
<dialog id="quote-modal" class="modal-box" closedby="any" aria-labelledby="quote-modal-title"<?= $serverOpen ? ' open data-server-open' : '' ?>>
    <div class="modal-head">
        <h2 id="quote-modal-title">Get a quote from <?= e($provider['business_name']) ?></h2>
        <a href="<?= e(route_url($profilePath)) ?>" class="btn btn-ghost" data-close-modal aria-label="Close">
            <?= svg_icon('close', 20) ?>
        </a>
    </div>
    <div class="modal-body">
        <p class="text-muted" style="margin-block:0 1rem; font-size:0.9rem;">
            Tell them what you need. They will reply by phone or WhatsApp.
        </p>

        <form method="POST" action="<?= e(route_url($profilePath . '/inquire')) ?>" class="stack-form" data-validate>
            <?= csrf_field() ?>
            <div class="visually-hidden" aria-hidden="true">
                <label for="website_confirm_hp">Leave empty</label>
                <input type="text" id="website_confirm_hp" name="website_confirm_hp" tabindex="-1" autocomplete="off">
            </div>

            <div class="field">
                <label for="q-details">What do you need? *</label>
                <textarea
                    id="q-details"
                    name="project_details"
                    minlength="8"
                    maxlength="3000"
                    rows="4"
                    aria-describedby="q-details-hint"
                    data-error="q-details-err"
                    required
                ><?= e(old('project_details')) ?></textarea>
                <span class="hint" id="q-details-hint">e.g. &ldquo;Wedding photos in Entebbe on 14 March, about 150 guests&rdquo;</span>
                <div id="q-details-err" class="error-msg">Write a few words about what you need (at least 8 letters).</div>
            </div>

            <div class="form-row-2">
                <div class="field">
                    <label for="q-name">Your name *</label>
                    <input type="text" id="q-name" name="client_name" value="<?= e(old('client_name', $authUser['full_name'] ?? '')) ?>"
                           autocomplete="name" maxlength="100" data-error="q-name-err" required>
                    <div id="q-name-err" class="error-msg">Enter your name.</div>
                </div>
                <div class="field">
                    <label for="q-phone">Phone or WhatsApp *</label>
                    <input type="tel" id="q-phone" name="client_phone" value="<?= e(old('client_phone', '')) ?>"
                           inputmode="tel" autocomplete="tel" maxlength="20" pattern="[0-9+ ()\-]{9,20}"
                           aria-describedby="q-phone-hint" data-error="q-phone-err" required>
                    <span class="hint" id="q-phone-hint">e.g. 0772 123 456</span>
                    <div id="q-phone-err" class="error-msg">Enter a phone number like 0772 123 456.</div>
                </div>
            </div>

            <details class="more-fields"<?= old('client_email') !== '' || old('event_date') !== '' || old('budget_ugx') !== '' || $selectedPackage > 0 ? ' open' : '' ?>>
                <summary>Add more details (optional)</summary>
                <div class="stack-form">
                    <?php if (!empty($packages)): ?>
                        <div class="field">
                            <label for="q-package">Which price option?</label>
                            <select id="q-package" name="package_id">
                                <option value="">Not sure yet</option>
                                <?php foreach ($packages as $pkg): ?>
                                    <option value="<?= (int) $pkg['id'] ?>"<?= $selectedPackage === (int) $pkg['id'] ? ' selected' : '' ?>>
                                        <?= e($pkg['name']) ?> — <?= e(format_ugx($pkg['price_ugx'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="form-row-2">
                        <div class="field">
                            <label for="q-date">When?</label>
                            <input type="date" id="q-date" name="event_date" value="<?= e(old('event_date')) ?>">
                        </div>
                        <div class="field">
                            <label for="q-budget">Your budget (UGX)</label>
                            <input type="text" inputmode="numeric" id="q-budget" name="budget_ugx" value="<?= e(old('budget_ugx')) ?>" aria-describedby="q-budget-hint" data-ugx>
                            <span class="hint" id="q-budget-hint">e.g. 450,000 or 450k</span>
                        </div>
                    </div>
                    <div class="field">
                        <label for="q-loc">Where?</label>
                        <input type="text" id="q-loc" name="event_location" value="<?= e(old('event_location')) ?>" maxlength="150" aria-describedby="q-loc-hint">
                        <span class="hint" id="q-loc-hint">e.g. Munyonyo, Kampala</span>
                    </div>
                    <div class="field">
                        <label for="q-email">Email</label>
                        <input type="email" id="q-email" name="client_email" value="<?= e(old('client_email', $authUser['email'] ?? '')) ?>"
                               autocomplete="email" autocorrect="off" autocapitalize="none" spellcheck="false" maxlength="190"
                               aria-describedby="q-email-hint" data-error="q-email-err">
                        <span class="hint" id="q-email-hint">Only if you also want replies and a copy by email.</span>
                        <div id="q-email-err" class="error-msg">Check the email address, or leave it empty.</div>
                    </div>
                </div>
            </details>

            <?php View::partial('safety_line'); ?>
            <p class="hint form-privacy">Your name, phone and message go to <?= e($provider['business_name']) ?> so they can reply. See our <a href="<?= e(route_url('/privacy')) ?>">Privacy Policy</a>.</p>

            <div class="form-actions">
                <a href="<?= e(route_url($profilePath)) ?>" class="btn btn-outline" data-close-modal>Cancel</a>
                <button type="submit" class="btn btn-primary btn-lg">Send request</button>
            </div>
        </form>
    </div>
</dialog>

<?php if ($isActive): ?>
    <?php View::partial('contact_bar', [
        'label'      => 'Contact ' . $provider['business_name'],
        'phone'      => (string) $provider['phone'],
        'whatsapp'   => (string) $provider['whatsapp'],
        'waText'     => $waMessage,
        'thirdLabel' => 'Get a quote',
        'thirdHref'  => $quoteHref(),
        'modalId'    => 'quote-modal',
    ]); ?>
<?php endif; ?>
