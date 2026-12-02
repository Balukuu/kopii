<?php
defined('KOPII_APP') or exit('Direct access denied.');
/** @var string $adminTab overview | providers | products | opportunities | reviews | inbox | users | plans | categories | reports | activity */

$counts = admin_attention_counts();
// [path, label, waiting count, permission needed]. A tab the signed-in role cannot use is not shown.
$tabs = [
    'overview'      => ['/admin', 'Overview', 0, 'overview'],
    'providers'     => ['/admin/providers', 'Listings', staff_can('listings.moderate') ? (int) ($counts['pending_listings'] ?? 0) : 0, 'listings'],
    'products'      => ['/admin/products', 'Products', 0, 'products'],
    'opportunities' => ['/admin/opportunities', 'Jobs', 0, 'opportunities'],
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
<section class="dash-header dash-hero is-admin<?= $adminTab === 'overview' ? '' : ' is-compact' ?>">
    <div class="container">
        <div class="dash-hero-top">
            <div class="dash-hero-copy">
                <?php if ($adminTab === 'overview'): ?>
                    <p class="dash-date"><?= e(date('l, j F Y')) ?></p>
                    <h1><?= (int) date('G') < 12 ? 'Good morning' : ((int) date('G') < 17 ? 'Good afternoon' : 'Good evening') ?> <strong><?= e((string) (current_user()['full_name'] ?? 'Kopii team')) ?></strong></h1>
                    <ul class="dash-pills" role="list"><li><?= svg_icon('shield', 16) ?> Kopii team, <?= e($roleLabel) ?></li></ul>
                <?php else: ?>
                    <h1><strong>Kopii admin</strong></h1>
                <?php endif; ?>
            </div>
            <div class="dash-hero-actions">
                <a href="<?= e(route_url('/')) ?>" class="btn dash-btn-glass"><?= svg_icon('globe', 16) ?> See the site</a>
            </div>
        </div>

        <nav class="dash-tabs" aria-label="Admin sections" data-dash-tabs>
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
