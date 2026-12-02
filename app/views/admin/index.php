<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * @var array $attention pending_reviews, unverified_providers, unconfirmed_emails, open_messages
 * @var array $health    checks from SiteHealth::checks()
 * @var array $week      accounts, listings, products, opportunities, proposals, inquiries, reviews (last 7 days)
 * @var array $stats     providers, portfolios, cities, reviews
 * @var array $weeks     customer requests per week, all businesses
 * @var int   $hidden    listings that are not public
 * @var array $recent    latest admin_log rows
 */
View::partial('admin_header', ['adminTab' => $adminTab]);
$allClear = (int) ($attention['pending_listings'] ?? 0) === 0 && (int) $attention['pending_reviews'] === 0 && (int) $attention['unverified_providers'] === 0 && (int) $attention['open_messages'] === 0;
$healthCount = SiteHealth::summary($health);
$levelLabel  = [SiteHealth::OK => 'Fine', SiteHealth::WARN => 'Review', SiteHealth::FAIL => 'Fix'];
// What needs a look first (to fix, then to review); what is fine is folded away.
$healthOpen = array_merge(
    array_filter($health, static fn(array $c): bool => $c['level'] === SiteHealth::FAIL),
    array_filter($health, static fn(array $c): bool => $c['level'] === SiteHealth::WARN)
);
$healthFine = array_filter($health, static fn(array $c): bool => $c['level'] === SiteHealth::OK);
$healthRow  = static function (array $check) use ($levelLabel): void { ?>
    <li class="health-<?= e($check['level']) ?>">
        <span class="health-flag"><?= e($levelLabel[$check['level']] ?? '') ?></span>
        <span><strong><?= e($check['title']) ?></strong> <span class="health-detail"><?= e($check['detail']) ?></span></span>
    </li>
<?php };

// [permission, icon, label, hint, count, href, urgent when above zero]
$todo = [
    ['listings.moderate', 'layers',   'Listings to approve', 'Not public until approved', (int) ($attention['pending_listings'] ?? 0), route_url('/admin/providers', ['status' => 'pending']), true],
    ['inbox',             'mail',     'Messages and reports', 'Nobody has dealt with them yet', (int) $attention['open_messages'], route_url('/admin/inbox', ['status' => 'open']), true],
    ['reviews',           'star',     'Reviews waiting', 'Not public until approved', (int) $attention['pending_reviews'], route_url('/admin/reviews', ['status' => 'pending']), true],
    ['listings.moderate', 'verified', 'Listings to verify', 'Live, without the badge', (int) $attention['unverified_providers'], route_url('/admin/providers', ['status' => 'active', 'verified' => '0']), true],
    ['users',             'user',     'Emails to confirm', 'You can resend the link', (int) $attention['unconfirmed_emails'], route_url('/admin/users', ['email' => 'unconfirmed']), false],
];
?>
<section class="dash-page">
    <div class="container">
        <h2 class="admin-section-title">Needs your attention</h2>
        <?php if ($allClear): ?>
            <p class="all-clear"><?= svg_icon('check', 16) ?> You are all caught up: no listings, reviews or messages are waiting and every live listing is Verified.</p>
        <?php endif; ?>
        <nav class="dash-quick is-todo" aria-label="Needs your attention">
            <?php foreach ($todo as [$permission, $icon, $label, $hint, $count, $href, $urgent]): ?>
                <?php if (!staff_can($permission)) { continue; } ?>
                <a href="<?= e($href) ?>"<?= $urgent && $count > 0 ? ' class="is-urgent"' : '' ?>>
                    <span class="dash-quick-icon"><?= svg_icon($icon, 20) ?></span>
                    <span><strong><?= e($label) ?></strong> <small><?= e($hint) ?></small></span>
                    <b class="tnum"><?= $count ?></b>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if (!empty($pendingQueue)): ?>
            <section class="dash-card dash-wide" aria-labelledby="ad-queue">
                <h3 id="ad-queue" class="dash-title">Waiting for approval, oldest first</h3>
                <ul class="log-list">
                    <?php foreach ($pendingQueue as $q): ?>
                        <li>
                            <span><a href="<?= e(route_url('/admin/providers/' . (int) $q['id'])) ?>"><strong><?= e($q['business_name']) ?></strong></a> &middot; <?= e($q['category_name']) ?> &middot; <?= e($q['city']) ?></span>
                            <span class="log-meta">Waiting since <?= e(time_ago((string) $q['updated_at'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <div class="dash-cards">
            <section class="dash-card" aria-labelledby="ad-req">
                <div class="dash-card-head"><h3 id="ad-req"><?= svg_icon('inbox', 16) ?> Customer requests</h3></div>
                <p class="dash-figure"><strong class="tnum"><?= (int) $week['inquiries'] ?></strong></p>
                <p class="dash-sub">in the last 7 days, across all businesses</p>
                <?php View::partial('week_bars', ['weeks' => $weeks]); ?>
            </section>

            <section class="dash-card" aria-labelledby="ad-week">
                <div class="dash-card-head"><h3 id="ad-week"><?= svg_icon('clock', 16) ?> New in the last 7 days</h3></div>
                <dl class="dash-rows">
                    <?php foreach (['accounts' => 'Accounts', 'listings' => 'Listings', 'products' => 'Products', 'opportunities' => 'Jobs and requests posted', 'proposals' => 'Offers sent', 'reviews' => 'Reviews'] as $key => $label): ?>
                        <div><dt><?= e($label) ?></dt><dd class="tnum"><?= (int) $week[$key] ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            </section>

            <section class="dash-card" aria-labelledby="ad-market">
                <div class="dash-card-head">
                    <h3 id="ad-market"><?= svg_icon('globe', 16) ?> Marketplace</h3>
                    <?php if (staff_can('reports')): ?><a href="<?= e(route_url('/admin/reports')) ?>" aria-label="See reports"><?= svg_icon('arrow-right', 20) ?></a><?php endif; ?>
                </div>
                <p class="dash-figure"><strong class="tnum"><?= (int) $stats['providers'] ?></strong></p>
                <p class="dash-sub">live listings in <?= e(count_noun((int) $stats['cities'], 'town', 'towns')) ?></p>
                <dl class="dash-rows">
                    <div><dt>Not public</dt><dd class="tnum"><?= (int) $hidden ?></dd></div>
                    <div><dt>Work photos</dt><dd class="tnum"><?= (int) $stats['portfolios'] ?></dd></div>
                    <div><dt>Published reviews</dt><dd class="tnum"><?= (int) $stats['reviews'] ?></dd></div>
                </dl>
            </section>
        </div>

        <div class="dash-cards dash-two">
            <?php if (staff_can('settings')): ?>
            <section class="dash-card" id="health" aria-labelledby="ad-health">
                <h3 id="ad-health" class="dash-title">Is the site ready to go live?</h3>
                <p class="health-summary">
                    <strong><?= $healthCount['fail'] > 0 ? (int) $healthCount['fail'] . ' to fix' : 'Nothing to fix' ?></strong>
                    &middot; <?= (int) $healthCount['warn'] ?> to review &middot; <?= (int) $healthCount['ok'] ?> fine
                </p>
                <ul class="health-list"><?php array_map($healthRow, $healthOpen); ?></ul>
                <?php if ($healthFine !== []): ?>
                    <details class="form-more">
                        <summary>Show the <?= count($healthFine) ?> that are fine</summary>
                        <ul class="health-list"><?php array_map($healthRow, $healthFine); ?></ul>
                    </details>
                <?php endif; ?>
                <form method="POST" action="<?= e(route_url('/admin/health/test-email')) ?>" class="dash-foot-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline btn-sm"><?= svg_icon('mail', 16) ?> Send a test email to me</button>
                    <span class="hint">Proves that request alerts, password resets and confirmation links can reach an inbox.</span>
                </form>
            </section>
            <?php endif; ?>

            <section class="dash-card" aria-labelledby="ad-log">
                <div class="dash-card-head">
                    <h3 id="ad-log" class="dash-title">Recent admin activity</h3>
                    <a class="btn btn-sm dash-all" href="<?= e(route_url('/admin/activity')) ?>">See all</a>
                </div>
                <?php if (empty($recent)): ?>
                    <p class="text-muted">Nothing yet. Verifying a listing, pausing one or moderating a review will be recorded here.</p>
                <?php else: ?>
                    <ul class="log-list dash-log">
                        <?php foreach ($recent as $row): ?>
                            <li>
                                <span><?= e(AdminLogModel::describe($row)) ?></span>
                                <?php if ((string) $row['note'] !== ''): ?><span class="log-note">&ldquo;<?= e($row['note']) ?>&rdquo;</span><?php endif; ?>
                                <span class="log-meta"><?= e($row['admin_name'] ?? 'An administrator') ?> &middot; <?= e(time_ago((string) $row['created_at'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>
    </div>
</section>
