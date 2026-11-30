<?php
defined('KOPII_APP') or exit('Direct access denied.');
/** @var string $adminTab overview | providers | products | opportunities | reviews | inbox | users | plans | categories | reports | activity */

$counts = admin_attention_counts();
// [path, label, waiting count, permission needed]. A tab the signed-in role cannot use is not shown.
$tabs = [
    'overview'      => ['/admin', 'Overview', 0, 'overview'],
    'providers'     => ['/admin/providers', 'Listings', staff_can('listings.moderate') ? (int) ($counts['pending_listings'] ?? 0) : 0, 'listings'],
    'products'      => ['/admin/products', 'Products', 0, 'products'],
    'opportunities' => ['/admin/opportunities', 'Opportunities', 0, 'opportunities'],
    'reviews'       => ['/admin/reviews', 'Reviews', (int) $counts['pending_reviews'], 'reviews'],
    'inbox'         => ['/admin/inbox', 'Inbox', (int) ($counts['open_messages'] ?? 0), 'inbox'],
    'users'         => ['/admin/users', 'Users', 0, 'users'],
    'plans'         => ['/admin/plans', 'Plans & fees', 0, 'plans'],
    'categories'    => ['/admin/categories', 'Categories', 0, 'categories'],
    'reports'       => ['/admin/reports', 'Reports', 0, 'reports'],
    'activity'      => ['/admin/activity', 'Activity', 0, 'activity'],
];
$role      = (string) (current_user()['role'] ?? '');
$roleLabel = STAFF_ROLES[$role]['label'] ?? 'Team';
?>
<section class="dash-header">
    <div class="container">
        <div class="admin-eyebrow">
            <span class="badge badge-featured"><?= svg_icon('shield', 16) ?> Kopii team &middot; <?= e($roleLabel) ?></span>
        </div>
        <h1 class="admin-title">Kopii admin</h1>
        <p class="admin-lede">Approve and verify listings, moderate the shop, opportunities and reviews, answer messages and reports, and look after accounts.</p>

        <nav class="dash-tabs" aria-label="Admin sections">
            <?php foreach ($tabs as $key => [$path, $label, $count, $permission]): ?>
                <?php if (!staff_can($permission)) { continue; } ?>
                <a class="dash-tab" href="<?= e(route_url($path)) ?>"<?= $adminTab === $key ? ' aria-current="page"' : '' ?>>
                    <?= e($label) ?>
                    <?php if ($count > 0): ?>
                        <span class="tab-count tnum"><?= (int) $count ?><span class="visually-hidden"> waiting</span></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
</section>
