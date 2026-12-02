<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * The dashboard tabs, on every dashboard and account page: a business sees the parts of its listing, a
 * customer sees what they posted, their notifications and account.
 *
 * @var string $active overview | inquiries | portfolio | packages | products | profile | jobs |
 *                     notifications | account
 */
$me        = (int) (current_user()['id'] ?? 0);
$newOffers = (int) ($newProposals ?? OpportunityModel::newResponseCount($me));
$jobs      = ['Jobs and offers', $newOffers, 'new offers', route_url('/dashboard/opportunities')];
$tabUrl    = static fn(string $t): string => route_url('/dashboard', ['tab' => $t]);

$dashTabs = current_provider_id() ? [
    'overview'  => ['Overview', 0, '', $tabUrl('overview')],
    'inquiries' => ['Requests', new_request_count(), 'new', $tabUrl('inquiries')],
    'portfolio' => ['Work photos', 0, '', $tabUrl('portfolio')],
    'packages'  => ['Prices', 0, '', $tabUrl('packages')],
    'products'  => ['Products', 0, '', $tabUrl('products')],
    'profile'   => ['My listing', 0, '', $tabUrl('profile')],
    'jobs'      => $jobs,
] : [
    'overview'      => ['Overview', 0, '', route_url('/dashboard')],
    'jobs'          => ['Posted requests', $newOffers, 'new offers', route_url('/dashboard/opportunities')],
    'notifications' => ['Notifications', NotificationModel::unreadCount($me), 'unread', route_url('/notifications')],
    'account'       => ['Account', 0, '', route_url('/account')],
];
?>
<nav class="dash-tabs" aria-label="Dashboard sections" data-dash-tabs>
    <?php foreach ($dashTabs as $key => [$label, $count, $what, $href]): ?>
        <a class="dash-tab" href="<?= e($href) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>>
            <?= e($label) ?><?php if ($count > 0): ?> <span class="tab-count tnum"><?= (int) $count ?><span class="visually-hidden"> <?= e($what) ?></span></span><?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>
