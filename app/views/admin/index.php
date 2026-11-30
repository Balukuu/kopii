<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * @var array $attention pending_reviews, unverified_providers, unconfirmed_emails, open_messages
 * @var array $health    checks from SiteHealth::checks()
 * @var array $week      accounts, listings, products, opportunities, proposals, inquiries, reviews (last 7 days)
 * @var array $stats     providers, portfolios, cities, reviews
 * @var int   $hidden    listings that are not public
 * @var array $recent    latest admin_log rows
 */
View::partial('admin_header', ['adminTab' => $adminTab]);
$allClear = (int) ($attention['pending_listings'] ?? 0) === 0 && (int) $attention['pending_reviews'] === 0 && (int) $attention['unverified_providers'] === 0 && (int) $attention['open_messages'] === 0;
$healthCount = SiteHealth::summary($health);
$levelLabel  = [SiteHealth::OK => 'Fine', SiteHealth::WARN => 'Review', SiteHealth::FAIL => 'Fix'];
?>
<section class="section-pad-sm">
    <div class="container">
        <h2 class="admin-section-title">Needs your attention</h2>

        <?php if ($allClear): ?>
            <p class="all-clear"><?= svg_icon('check', 16) ?> You are all caught up: no listings, reviews or messages are waiting and every live listing is Verified.</p>
        <?php endif; ?>

        <div class="attention-grid">
            <?php if (staff_can('listings.moderate')): ?>
            <a class="attention-card<?= (int) ($attention['pending_listings'] ?? 0) > 0 ? ' is-urgent' : '' ?>" href="<?= e(route_url('/admin/providers', ['status' => 'pending'])) ?>">
                <span class="attention-label">Listings to approve</span>
                <strong class="tnum"><?= (int) ($attention['pending_listings'] ?? 0) ?></strong>
                <span class="attention-hint">New listings are not public until someone approves them.</span>
            </a>
            <?php endif; ?>
            <?php if (staff_can('inbox')): ?>
            <a class="attention-card<?= (int) $attention['open_messages'] > 0 ? ' is-urgent' : '' ?>" href="<?= e(route_url('/admin/inbox', ['status' => 'open'])) ?>">
                <span class="attention-label">Messages &amp; reports</span>
                <strong class="tnum"><?= (int) $attention['open_messages'] ?></strong>
                <span class="attention-hint">Contact messages and reported listings nobody has dealt with yet.</span>
            </a>
            <?php endif; ?>
            <?php if (staff_can('reviews')): ?>
            <a class="attention-card<?= (int) $attention['pending_reviews'] > 0 ? ' is-urgent' : '' ?>" href="<?= e(route_url('/admin/reviews', ['status' => 'pending'])) ?>">
                <span class="attention-label">Reviews waiting</span>
                <strong class="tnum"><?= (int) $attention['pending_reviews'] ?></strong>
                <span class="attention-hint">Not public, and not counted in ratings, until you approve them.</span>
            </a>
            <?php endif; ?>
            <?php if (staff_can('listings.moderate')): ?>
            <a class="attention-card<?= (int) $attention['unverified_providers'] > 0 ? ' is-urgent' : '' ?>" href="<?= e(route_url('/admin/providers', ['status' => 'active', 'verified' => '0'])) ?>">
                <span class="attention-label">Listings to verify</span>
                <strong class="tnum"><?= (int) $attention['unverified_providers'] ?></strong>
                <span class="attention-hint">Live listings that do not have the Verified badge yet.</span>
            </a>
            <?php endif; ?>
            <?php if (staff_can('users')): ?>
            <a class="attention-card" href="<?= e(route_url('/admin/users', ['email' => 'unconfirmed'])) ?>">
                <span class="attention-label">Emails to confirm</span>
                <strong class="tnum"><?= (int) $attention['unconfirmed_emails'] ?></strong>
                <span class="attention-hint">Accounts that have not confirmed their address. You can resend the link.</span>
            </a>
            <?php endif; ?>
        </div>

        <?php if (!empty($pendingQueue)): ?>
            <h2 class="admin-section-title">Waiting for approval, oldest first</h2>
            <div class="admin-card">
                <ul class="log-list">
                    <?php foreach ($pendingQueue as $q): ?>
                        <li>
                            <span><a href="<?= e(route_url('/admin/providers/' . (int) $q['id'])) ?>"><strong><?= e($q['business_name']) ?></strong></a> &middot; <?= e($q['category_name']) ?> &middot; <?= e($q['city']) ?></span>
                            <span class="log-meta">Waiting since <?= e(time_ago((string) $q['updated_at'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (staff_can('settings')): ?>
        <h2 class="admin-section-title">Is the site ready to go live?</h2>
        <div class="admin-card" id="health">
            <p class="health-summary">
                <?php if ($healthCount['fail'] > 0): ?>
                    <strong><?= (int) $healthCount['fail'] ?> to fix</strong>
                <?php else: ?>
                    <strong>Nothing to fix</strong>
                <?php endif; ?>
                &middot; <?= (int) $healthCount['warn'] ?> to review &middot; <?= (int) $healthCount['ok'] ?> fine
            </p>
            <ul class="health-list">
                <?php foreach ($health as $check): ?>
                    <li class="health-<?= e($check['level']) ?>">
                        <span class="health-flag"><?= e($levelLabel[$check['level']] ?? '') ?></span>
                        <span>
                            <strong><?= e($check['title']) ?></strong>
                            <span class="health-detail"><?= e($check['detail']) ?></span>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <form method="POST" action="<?= e(route_url('/admin/health/test-email')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline btn-sm"><?= svg_icon('mail', 16) ?> Send a test email to me</button>
                <span class="hint">Proves that lead alerts, password resets and confirmation links can reach an inbox.</span>
            </form>
        </div>
        <?php endif; ?>

        <h2 class="admin-section-title">Last 7 days</h2>
        <div class="kpi-grid">
            <div class="kpi-card">
                <span>New accounts</span>
                <strong class="tnum"><?= (int) $week['accounts'] ?></strong>
            </div>
            <div class="kpi-card">
                <span>New listings</span>
                <strong class="tnum"><?= (int) $week['listings'] ?></strong>
            </div>
            <div class="kpi-card">
                <span>New products</span>
                <strong class="tnum"><?= (int) $week['products'] ?></strong>
            </div>
            <div class="kpi-card">
                <span>New opportunities</span>
                <strong class="tnum"><?= (int) $week['opportunities'] ?></strong>
            </div>
            <div class="kpi-card">
                <span>Proposals sent</span>
                <strong class="tnum"><?= (int) $week['proposals'] ?></strong>
            </div>
            <div class="kpi-card">
                <span>Quote requests &amp; enquiries</span>
                <strong class="tnum"><?= (int) $week['inquiries'] ?></strong>
            </div>
            <div class="kpi-card">
                <span>New reviews</span>
                <strong class="tnum"><?= (int) $week['reviews'] ?></strong>
            </div>
        </div>

        <h2 class="admin-section-title">Marketplace</h2>
        <div class="kpi-grid">
            <div class="kpi-card">
                <span>Live listings</span>
                <strong class="tnum"><?= (int) $stats['providers'] ?></strong>
            </div>
            <div class="kpi-card">
                <span>Paused or suspended listings</span>
                <strong class="tnum"><?= (int) $hidden ?></strong>
            </div>
            <div class="kpi-card">
                <span>Portfolio items</span>
                <strong class="tnum"><?= (int) $stats['portfolios'] ?></strong>
            </div>
            <div class="kpi-card">
                <span>Published reviews</span>
                <strong class="tnum"><?= (int) $stats['reviews'] ?></strong>
            </div>
        </div>

        <h2 class="admin-section-title">Recent admin activity</h2>
        <?php if (empty($recent)): ?>
            <p class="empty-state">Nothing yet. Verifying a listing, pausing one or moderating a review will be recorded here.</p>
        <?php else: ?>
            <div class="admin-card">
                <ul class="log-list">
                    <?php foreach ($recent as $row): ?>
                        <li>
                            <span><?= e(AdminLogModel::describe($row)) ?></span>
                            <?php if ((string) $row['note'] !== ''): ?>
                                <span class="log-note">&ldquo;<?= e($row['note']) ?>&rdquo;</span>
                            <?php endif; ?>
                            <span class="log-meta"><?= e($row['admin_name'] ?? 'An administrator') ?> &middot; <?= e(time_ago((string) $row['created_at'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <p><a href="<?= e(route_url('/admin/activity')) ?>">See all activity</a></p>
        <?php endif; ?>
    </div>
</section>
