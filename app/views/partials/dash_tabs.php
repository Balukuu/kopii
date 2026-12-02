<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * The business dashboard's tabs, on every dashboard page.
 *
 * @var string $active       overview | inquiries | portfolio | packages | products | profile | jobs
 * @var int    $newProposals offers waiting on what this account posted
 */
$dashTabs = [
    'overview'  => ['Overview', 0, ''],
    'inquiries' => ['Requests', new_request_count(), 'new'],
    'portfolio' => ['Work photos', 0, ''],
    'packages'  => ['Prices', 0, ''],
    'products'  => ['Products', 0, ''],
    'profile'   => ['My listing', 0, ''],
    'jobs'      => ['Jobs and offers', $newProposals, 'new offers'],
];
?>
<nav class="dash-tabs" aria-label="Dashboard sections" data-dash-tabs>
    <?php foreach ($dashTabs as $key => [$label, $count, $what]): ?>
        <a class="dash-tab" href="<?= e($key === 'jobs' ? route_url('/dashboard/opportunities') : route_url('/dashboard', ['tab' => $key])) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>>
            <?= e($label) ?><?php if ($count > 0): ?> <span class="tab-count tnum"><?= (int) $count ?><span class="visually-hidden"> <?= e($what) ?></span></span><?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>
