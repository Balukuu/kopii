<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * @var string $from       first day (Y-m-d)
 * @var string $to         last day (Y-m-d)
 * @var array  $report     days => [metric => count], total => [metric => count]
 * @var array  $snapshot   the marketplace right now
 * @var array  $byCategory category, live_listings, enquiries
 * @var array  $metrics    metric key => label
 */
View::partial('admin_header', ['adminTab' => $adminTab]);
$total  = $report['total'];
$range  = ['from' => $from, 'to' => $to];
$quick  = [
    'Last 7 days'   => ['from' => date('Y-m-d', strtotime('-6 days')), 'to' => date('Y-m-d')],
    'Last 30 days'  => ['from' => date('Y-m-d', strtotime('-29 days')), 'to' => date('Y-m-d')],
    'This month'    => ['from' => date('Y-m-01'), 'to' => date('Y-m-d')],
    'Last month'    => ['from' => date('Y-m-01', strtotime('first day of last month')), 'to' => date('Y-m-t', strtotime('last day of last month'))],
    'Last 12 months' => ['from' => date('Y-m-d', strtotime('-364 days')), 'to' => date('Y-m-d')],
];
?>
<section class="dash-page">
    <div class="container">
        <form class="admin-filters" method="GET" action="<?= e(route_url('/admin/reports')) ?>">
            <div class="field">
                <label for="r-from">From</label>
                <input id="r-from" type="date" name="from" value="<?= e($from) ?>" max="<?= e(date('Y-m-d')) ?>">
            </div>
            <div class="field">
                <label for="r-to">To</label>
                <input id="r-to" type="date" name="to" value="<?= e($to) ?>" max="<?= e(date('Y-m-d')) ?>">
            </div>
            <div class="cell-actions">
                <button type="submit" class="btn btn-primary btn-sm">Show</button>
                <a class="btn btn-outline btn-sm" href="<?= e(route_url('/admin/reports/export', $range)) ?>"><?= svg_icon('arrow-right', 16) ?> Download CSV</a>
            </div>
        </form>
        <p class="report-quick">
            <?php foreach ($quick as $label => $q): ?>
                <a href="<?= e(route_url('/admin/reports', $q)) ?>"<?= $q === $range ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </p>

        <h2 class="admin-section-title">
            <?= e(date('j M Y', (int) strtotime($from))) ?> to <?= e(date('j M Y', (int) strtotime($to))) ?>
        </h2>
        <div class="kpi-grid">
            <?php foreach ($metrics as $key => $label): ?>
                <div class="kpi-card">
                    <span><?= e($label) ?></span>
                    <strong class="tnum"><?= number_format((int) $total[$key]) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="hint">Payments, bookings and commission are not reported because Kopii does not take payments yet. They will appear here once that module is built and switched on.</p>

        <h2 class="admin-section-title">The marketplace today</h2>
        <div class="kpi-grid">
            <div class="kpi-card"><span>Live listings</span><strong class="tnum"><?= number_format((int) $snapshot['live_listings']) ?></strong></div>
            <div class="kpi-card"><span>Waiting for approval</span><strong class="tnum"><?= number_format((int) $snapshot['pending_listings']) ?></strong></div>
            <div class="kpi-card"><span>Verified listings</span><strong class="tnum"><?= number_format((int) $snapshot['verified_listings']) ?></strong></div>
            <div class="kpi-card"><span>Featured now</span><strong class="tnum"><?= number_format((int) $snapshot['featured_listings']) ?></strong></div>
            <div class="kpi-card"><span>On a paid plan</span><strong class="tnum"><?= number_format((int) $snapshot['paid_plans']) ?></strong></div>
            <div class="kpi-card"><span>Products in the shop</span><strong class="tnum"><?= number_format((int) $snapshot['live_products']) ?></strong></div>
            <div class="kpi-card"><span>Customer accounts</span><strong class="tnum"><?= number_format((int) $snapshot['customers']) ?></strong></div>
        </div>

        <h2 class="admin-section-title">By category</h2>
        <div class="table-scroll" tabindex="0" role="group" aria-label="Table, scrolls sideways">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Category</th>
                        <th scope="col">Live listings now</th>
                        <th scope="col">Customer requests in this period</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($byCategory as $row): ?>
                        <tr>
                            <td><?= e($row['category']) ?></td>
                            <td class="tnum"><?= (int) $row['live_listings'] ?></td>
                            <td class="tnum"><?= (int) $row['enquiries'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h2 class="admin-section-title">Day by day</h2>
        <div class="table-scroll" tabindex="0" role="group" aria-label="Table, scrolls sideways">
            <table class="data-table report-table">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <?php foreach ($metrics as $label): ?>
                            <th scope="col"><?= e($label) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_reverse($report['days'], true) as $day => $counts): ?>
                        <tr>
                            <th scope="row" class="tnum"><?= e(date('D j M', (int) strtotime($day))) ?></th>
                            <?php foreach ($counts as $n): ?>
                                <td class="tnum"><?= $n > 0 ? (int) $n : '<span class="cell-sub">0</span>' ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th scope="row">Total</th>
                        <?php foreach ($total as $n): ?>
                            <td class="tnum"><strong><?= (int) $n ?></strong></td>
                        <?php endforeach; ?>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</section>
