<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * @var array $provider
 * @var array $weeks  requests per week, oldest first: ['start' => DateTimeImmutable, 'count' => int]
 */
$publicUrl = route_url('/provider/' . $provider['slug']);
$hour      = (int) date('G');
$greeting  = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$newCount  = (int) $inquiryCounts['new'];
$tabUrl    = static fn(string $t): string => route_url('/dashboard', ['tab' => $t]);

// What a business adds most. The same list is the "Add new" menu and the buttons on the overview.
$addActions = [
    ['image',   'Add work photos', 'Show what you have done',   $tabUrl('portfolio') . '#work-form'],
    ['layers',  'Add a price',     'Tell people what it costs', $tabUrl('packages') . '#package-form'],
    ['home',    'Add a product',   'Sell it in the shop',       $tabUrl('products') . '#product-form'],
    ['clock',   'Set opening hours', 'Show when you are open',    $tabUrl('profile') . '#hours'],
];
?>
<section class="dash-header dash-hero<?= $tab === 'overview' ? '' : ' is-compact' ?>">
    <div class="container">
        <div class="dash-hero-top">
            <div class="dash-hero-copy">
                <?php if ($tab === 'overview'): ?><p class="dash-date"><?= e(date('l, j F Y')) ?></p><?php endif; ?>
                <h1><?= $tab === 'overview' ? e($greeting) . ' ' : '' ?><strong><?= e($provider['business_name']) ?></strong></h1>
                <?php if ($tab === 'overview'): ?>
                <ul class="dash-pills" role="list">
                    <li><?= svg_icon('map-pin', 16) ?> <?= e($provider['category_name']) ?>, <?= e($provider['city']) ?></li>
                    <?php if (!empty($provider['is_verified'])): ?><li><?= svg_icon('verified', 16) ?> Verified</li><?php endif; ?>
                    <?php if ($featuredNow): ?><li><?= svg_icon('star', 16) ?> Featured</li><?php endif; ?>
                </ul>
                <?php endif; ?>
            </div>
            <div class="dash-hero-actions">
                <a href="<?= e($publicUrl) ?>" class="btn dash-btn-glass"><?= svg_icon('globe', 16) ?> See my listing</a>
                <button type="button" class="btn dash-btn-add" popovertarget="dash-add"><?= svg_icon('plus', 20) ?> Add new</button>
                <div id="dash-add" class="dash-add-menu" popover="auto" aria-label="Add to your listing">
                    <?php foreach ($addActions as [$icon, $label, $why, $href]): ?>
                        <a href="<?= e($href) ?>"><?= svg_icon($icon, 20) ?><span><strong><?= e($label) ?></strong> <small><?= e($why) ?></small></span></a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <?php View::partial('dash_tabs', ['active' => $tab, 'newProposals' => $newProposals]); ?>
    </div>
</section>

<section class="dash-page">
    <div class="container">
        <?php $listingStatus = (string) ($provider['status'] ?? 'active'); ?>
        <?php if ($listingStatus === 'pending'): ?>
            <div class="alert alert-info listing-status" role="status">
                <strong>Your listing is waiting for approval.</strong>
                The Kopii team checks every new listing before customers can see it, usually within one working day, and emails you when it is live.
                Meanwhile, add photos of your work, your prices and your opening hours: complete listings are approved faster.
                <a href="<?= e(route_url('/listing-rules')) ?>">What we check</a>.
            </div>
        <?php elseif ($listingStatus === 'rejected'): ?>
            <div class="alert alert-warning listing-status" role="status">
                <strong>The Kopii team asked for a few changes before your listing can go live:</strong>
                <blockquote class="listing-status-note"><?= e((string) ($provider['review_note'] ?? '')) ?></blockquote>
                Make the changes below (Profile, Portfolio or Packages), then send it back.
                <form method="POST" action="<?= e(route_url('/dashboard/resubmit')) ?>" class="listing-status-action">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-primary btn-sm">Send for approval again</button>
                </form>
            </div>
        <?php elseif ($listingStatus !== 'active'): ?>
            <div class="alert alert-warning" role="status">
                Your listing is paused by the Kopii team, so it is hidden from search and customers cannot send you requests.
                Check your email for the reason, or contact the Kopii team to have it made live again.
            </div>
        <?php endif; ?>

        <?php if ($tab === 'overview'): ?>
            <?php
            $next      = current(array_filter($checks, static fn(array $c): bool => !$c['done'])) ?: null;
            $maxWeek   = max(1, ...array_column($weeks, 'count'));
            $eightWeek = array_sum(array_column($weeks, 'count'));
            $rated     = (int) $provider['review_count'];
            $shareText = $provider['business_name'] . ' on Kopii: ' . absolute_url('/provider/' . $provider['slug']);
            $statusNames = ['new' => 'New', 'contacted' => 'Replied', 'booked' => 'Booked', 'archived' => 'Archived'];
            ?>
            <h2 class="visually-hidden">Overview</h2>
            <nav class="dash-quick" aria-label="Add to your listing">
                <?php foreach ($addActions as [$icon, $label, $why, $href]): ?>
                    <a href="<?= e($href) ?>">
                        <span class="dash-quick-icon"><?= svg_icon($icon, 20) ?></span>
                        <span><strong><?= e($label) ?></strong> <small><?= e($why) ?></small></span>
                        <?= svg_icon('plus', 16) ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="dash-cards">
                <section class="dash-card" aria-labelledby="dc-req">
                    <div class="dash-card-head">
                        <h3 id="dc-req"><?= svg_icon('inbox', 16) ?> Customer requests</h3>
                        <a href="<?= e($tabUrl('inquiries')) ?>" aria-label="See all requests"><?= svg_icon('arrow-right', 20) ?></a>
                    </div>
                    <p class="dash-figure"><strong class="tnum"><?= (int) $inquiryCounts['all'] ?></strong><?php if ($newCount > 0): ?> <span class="dash-chip tnum"><?= $newCount ?> new</span><?php endif; ?></p>
                    <p class="dash-sub"><?= e(count_noun($eightWeek, 'request', 'requests')) ?> in the last 8 weeks</p>
                    <ol class="dash-bars" role="list" aria-label="Requests per week, last 8 weeks">
                        <?php foreach ($weeks as $i => $w): ?>
                            <?php $range = $w['start']->format('j M') . ' to ' . $w['start']->modify('+6 days')->format('j M'); ?>
                            <li title="<?= e($range . ': ' . count_noun($w['count'], 'request', 'requests')) ?>">
                                <span class="visually-hidden"><?= e($range . ': ' . count_noun($w['count'], 'request', 'requests')) ?></span>
                                <?php if ($w['count'] > 0): ?><span class="dash-bar-value tnum" aria-hidden="true"><?= (int) $w['count'] ?></span><?php endif; ?>
                                <span class="dash-bar<?= $w['count'] === 0 ? ' is-empty' : '' ?>" style="block-size: <?= round($w['count'] / $maxWeek * 100) ?>%" aria-hidden="true"></span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                    <p class="dash-axis" aria-hidden="true"><span><?= e($weeks[0]['start']->format('j M')) ?></span><span>This week</span></p>
                    <dl class="dash-facts">
                        <div><dt>New</dt><dd class="tnum"><?= $newCount ?></dd></div>
                        <div><dt>Replied</dt><dd class="tnum"><?= (int) $inquiryCounts['contacted'] ?></dd></div>
                        <div><dt>Booked</dt><dd class="tnum"><?= (int) $inquiryCounts['booked'] ?></dd></div>
                    </dl>
                </section>

                <section class="dash-card" aria-labelledby="dc-ready">
                    <div class="dash-card-head">
                        <h3 id="dc-ready"><?= svg_icon('check', 16) ?> Your listing</h3>
                        <a href="<?= e($tabUrl('profile')) ?>" aria-label="Edit my listing"><?= svg_icon('arrow-right', 20) ?></a>
                    </div>
                    <p class="dash-figure"><strong class="tnum"><?= (int) $completeness ?>%</strong> <span class="dash-chip"><?= $next === null ? 'All done' : 'ready' ?></span></p>
                    <p class="dash-sub"><?= count(array_filter(array_column($checks, 'done'))) ?> of <?= count($checks) ?> steps done</p>
                    <div class="dash-steps" aria-hidden="true">
                        <?php foreach (array_column($checks, 'done') as $done): ?><span<?= $done ? ' class="is-done"' : '' ?>></span><?php endforeach; ?>
                    </div>
                    <div class="dash-next">
                        <?php if ($next !== null): ?>
                            <span>Next step</span>
                            <a href="<?= e($next['href']) ?>"><?= e($next['label']) ?> <?= svg_icon('arrow-right', 16) ?></a>
                            <?php if (!empty($next['note'])): ?><small class="tnum"><?= e($next['note']) ?></small><?php endif; ?>
                        <?php else: ?>
                            <span>Well done</span>
                            <p>Keep it fresh: add a new work photo after each job.</p>
                        <?php endif; ?>
                    </div>
                    <dl class="dash-facts">
                        <div><dt>Photos</dt><dd class="tnum"><?= count($portfolio) ?></dd></div>
                        <div><dt>Prices</dt><dd class="tnum"><?= count($packages) ?></dd></div>
                        <div><dt>Products</dt><dd class="tnum"><?= count($products) ?></dd></div>
                    </dl>
                </section>

                <section class="dash-card" aria-labelledby="dc-page">
                    <div class="dash-card-head">
                        <h3 id="dc-page"><?= svg_icon('eye', 16) ?> Your page</h3>
                        <a href="<?= e($publicUrl) ?>" aria-label="See my listing"><?= svg_icon('arrow-right', 20) ?></a>
                    </div>
                    <p class="dash-figure"><strong class="tnum"><?= number_format((int) $provider['views_count']) ?></strong></p>
                    <p class="dash-sub">views since you joined</p>
                    <div class="dash-rating">
                        <?php if ($rated > 0): ?>
                            <strong class="tnum"><?= number_format((float) $provider['avg_rating'], 1) ?></strong>
                            <span><?= svg_icon('star', 20) ?> from <?= e(count_noun($rated, 'review', 'reviews')) ?></span>
                        <?php else: ?>
                            <span>No reviews yet. Ask a happy customer to leave one on your page.</span>
                        <?php endif; ?>
                    </div>
                    <div class="dash-share">
                        <p>Share your page and get more requests.</p>
                        <a class="btn btn-whatsapp btn-block" href="https://wa.me/?text=<?= e(rawurlencode($shareText)) ?>" target="_blank" rel="noopener"><?= svg_icon('whatsapp', 20) ?> Share on WhatsApp</a>
                    </div>
                </section>
            </div>

            <section class="dash-card dash-wide" aria-labelledby="dc-recent">
                <div class="dash-card-head">
                    <h3 id="dc-recent" class="dash-title">Recent customer requests</h3>
                    <a class="btn btn-sm dash-all" href="<?= e($tabUrl('inquiries')) ?>">See all</a>
                </div>
                <?php if (empty($inquiries)): ?>
                    <p class="text-muted m-0">No requests yet. Add photos of your work and your prices so customers can find you.</p>
                <?php else: ?>
                    <table class="dash-table">
                        <thead><tr><th scope="col">Customer</th><th scope="col">What they need</th><th scope="col">Budget</th><th scope="col">Received</th><th scope="col">Status</th><th scope="col">Reply</th></tr></thead>
                        <tbody>
                            <?php foreach (array_slice($inquiries, 0, 5) as $inq): ?>
                                <tr>
                                    <th scope="row"><?= e($inq['client_name']) ?></th>
                                    <td class="dt-need"><?= e(text_excerpt((string) $inq['project_details'], 110)) ?></td>
                                    <td data-label="Budget" class="tnum"><?= !empty($inq['budget_ugx']) ? e(format_ugx($inq['budget_ugx'])) : 'Not given' ?></td>
                                    <td data-label="Received"><?= e(time_ago((string) $inq['created_at'])) ?></td>
                                    <td data-label="Status"><span class="badge <?= $inq['status'] === 'new' ? 'badge-featured' : 'badge-type' ?>"><?= e($statusNames[$inq['status']] ?? ucfirst((string) $inq['status'])) ?></span></td>
                                    <td><a class="btn btn-whatsapp btn-sm" href="<?= e(whatsapp_url((string) $inq['client_phone'], 'Hi ' . $inq['client_name'] . ', thanks for reaching out to ' . $provider['business_name'] . ' on Kopii!')) ?>" target="_blank" rel="noopener" aria-label="Reply to <?= e($inq['client_name']) ?> on WhatsApp"><?= svg_icon('whatsapp', 16) ?> WhatsApp</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>

            <div class="dash-cards dash-bottom">
                <section class="dash-card strength-panel" aria-labelledby="dash-strength-label">
                    <h3 id="dash-strength-label" class="dash-title">Help customers choose you</h3>
                    <ol class="strength-list">
                        <?php foreach ($checks as $c): ?>
                            <li class="<?= $c['done'] ? 'is-done' : '' ?>">
                                <span class="strength-mark" aria-hidden="true"><?= svg_icon($c['done'] ? 'check' : 'plus', 16) ?></span>
                                <div>
                                    <?php if ($c['done']): ?>
                                        <strong><?= e($c['label']) ?></strong> <span class="visually-hidden">(done)</span>
                                    <?php else: ?>
                                        <a href="<?= e($c['href']) ?>"><strong><?= e($c['label']) ?></strong></a>
                                        <?php if (!empty($c['note'])): ?><span class="strength-note tnum"><?= e($c['note']) ?></span><?php endif; ?>
                                        <span class="hint"><?= e($c['why']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </section>

                <section class="dash-card" aria-labelledby="dc-ver">
                    <?php
                    $verifyChecks = [
                        'Your phone and WhatsApp numbers work'          => true,
                        'Original work: at least 3 real photos'         => count($portfolio) >= 3,
                        'Clear pricing: a starting rate or one package' => (int) $provider['starting_price_ugx'] > 0 || count($packages) >= 1,
                    ];
                    ?>
                    <?php if (!empty($provider['is_verified'])): ?>
                        <h3 id="dc-ver" class="dash-title"><?= svg_icon('verified', 20) ?> You are Verified<?= !empty($provider['verified_at']) ? ' since ' . e(date('j M Y', (int) strtotime((string) $provider['verified_at']))) : '' ?></h3>
                        <p class="text-muted m-0">The Kopii team checked your phone, photos and prices. Keep your numbers working and your photos up to date, because customers see the date.</p>
                    <?php else: ?>
                        <h3 id="dc-ver" class="dash-title">Get Verified</h3>
                        <p class="text-muted m-0">The Kopii team checks listings by hand. Verified businesses rank higher and customers trust them more. We look for:</p>
                        <ul class="deliverables-list">
                            <?php foreach ($verifyChecks as $label => $done): ?>
                                <li><?= svg_icon($done ? 'check' : 'plus', 16) ?> <span><?= e($label) ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>

                <section class="dash-card" aria-labelledby="dc-plan">
                    <h3 id="dc-plan" class="dash-title">Your plan: <?= e($plan['name']) ?></h3>
                    <?php if (!empty($plan['lapsed_from'])): ?>
                        <p class="text-muted m-0">Your <?= e($plan['lapsed_from']) ?> plan ended on <?= e(date('j M Y', (int) strtotime((string) $plan['expires_on']))) ?>, so your listing is back on the free <?= e($plan['name']) ?> plan. Nothing was deleted.</p>
                    <?php elseif (!empty($plan['expires_on'])): ?>
                        <p class="text-muted m-0">Active until <?= e(date('j M Y', (int) strtotime((string) $plan['expires_on']))) ?>. After that your listing returns to the free plan and nothing is deleted.</p>
                    <?php else: ?>
                        <p class="text-muted m-0"><?= e($plan['name']) ?> is free.</p>
                    <?php endif; ?>
                    <ul class="deliverables-list">
                        <li><?= svg_icon('check', 16) ?> <span>Up to <?= (int) $productLimit ?> shop products</span></li>
                        <?php if ($featuredNow): ?>
                            <li><?= svg_icon('check', 16) ?> <span>Featured<?= !empty($provider['featured_until']) ? ' until ' . e(date('j M Y', (int) strtotime((string) $provider['featured_until']))) : '' ?>: you rank first in search</span></li>
                        <?php endif; ?>
                    </ul>
                    <p class="hint m-0">To change your plan or ask about a Featured spot, <a href="<?= e(route_url('/contact')) ?>">contact the Kopii team</a>.</p>
                </section>
            </div>

        <?php elseif ($tab === 'inquiries'): ?>
            <div class="content-panel">
                <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:1rem; margin-block-end:1.25rem;">
                    <h2 class="m-0">Customer requests (<?= (int) $inquiryCounts['all'] ?>)</h2>
                    <div style="display:flex; flex-wrap:wrap; gap:0.4rem;">
                        <?php foreach (['' => 'All (' . $inquiryCounts['all'] . ')', 'new' => 'New (' . $inquiryCounts['new'] . ')', 'contacted' => 'Replied (' . $inquiryCounts['contacted'] . ')', 'booked' => 'Booked (' . $inquiryCounts['booked'] . ')'] as $stKey => $stLabel): ?>
                            <a
                                href="<?= e(route_url('/dashboard', ['tab' => 'inquiries', 'status' => $stKey])) ?>"
                                class="btn btn-sm <?= ($statusFilter ?? '') === $stKey ? 'btn-primary' : 'btn-outline' ?>"
                            >
                                <?= e($stLabel) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if (empty($inquiries)): ?>
                    <p class="text-muted">No requests here yet.</p>
                <?php else: ?>
                    <?php foreach ($inquiries as $inq): ?>
                        <?php
                        $replyText = 'Hello ' . $inq['client_name'] . '! Thank you for your inquiry on Kopii for ' . $provider['business_name'] . '. Let\'s discuss your project details!';
                        ?>
                        <article class="lead-card<?= $inq['status'] === 'new' ? ' is-new' : '' ?>">
                            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-start; gap:1rem; margin-block-end:0.75rem;">
                                <div>
                                    <span class="badge <?= $inq['status'] === 'new' ? 'badge-verified' : ($inq['status'] === 'booked' ? 'badge-avail' : 'badge-type') ?>">
                                        <?= e(strtoupper((string) $inq['status'])) ?>
                                    </span>
                                    <h3 style="margin:0.35rem 0 0.15rem; font-size:1.12rem; color:var(--navy-900);">
                                        <?= e($inq['client_name']) ?>
                                    </h3>
                                    <div style="font-size:0.86rem; color:var(--slate-600);">
                                        Received <?= e(time_ago((string) $inq['created_at'])) ?>
                                        &middot; Phone: <strong><?= e($inq['client_phone']) ?></strong>
                                        <?php if ((string) $inq['client_email'] !== ''): ?>&middot; Email: <?= e($inq['client_email']) ?><?php endif; ?>
                                    </div>
                                </div>

                                <div style="display:flex; flex-wrap:wrap; gap:0.5rem;">
                                    <a href="<?= e(whatsapp_url((string) $inq['client_phone'], $replyText)) ?>" target="_blank" rel="noopener" class="btn btn-whatsapp btn-sm">
                                        <?= svg_icon('whatsapp', 16) ?> WhatsApp customer
                                    </a>
                                    <a href="<?= e(tel_url((string) $inq['client_phone'])) ?>" class="btn btn-outline btn-sm">
                                        <?= svg_icon('phone', 16) ?> Call
                                    </a>
                                </div>
                            </div>

                            <div style="display:flex; flex-wrap:wrap; gap:0.85rem; margin-block-end:0.75rem; font-size:0.86rem;">
                                <?php if (!empty($inq['product_name'])): ?>
                                    <span class="tag-chip">Product: <?= e($inq['product_name']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($inq['package_name'])): ?>
                                    <span class="tag-chip">Selected Package: <?= e($inq['package_name']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($inq['event_date'])): ?>
                                    <span class="tag-chip">Target Date: <?= e($inq['event_date']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($inq['event_location'])): ?>
                                    <span class="tag-chip"><?= !empty($inq['product_name']) ? 'Deliver to' : 'Location' ?>: <?= e($inq['event_location']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($inq['budget_ugx'])): ?>
                                    <span class="tag-chip">Budget: <?= e(format_ugx($inq['budget_ugx'])) ?></span>
                                <?php endif; ?>
                            </div>

                            <p style="margin:0 0 1rem; padding:0.85rem; background:var(--slate-50); border-radius:var(--radius-md); color:var(--slate-900);">
                                <?= e($inq['project_details']) ?>
                            </p>

                            <form method="POST" action="<?= e(route_url('/dashboard/inquiries/status')) ?>" style="display:flex; flex-wrap:wrap; align-items:center; gap:0.5rem;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="inquiry_id" value="<?= (int) $inq['id'] ?>">
                                <label for="st-<?= (int) $inq['id'] ?>" style="font-size:0.85rem; font-weight:700;">Status:</label>
                                <select id="st-<?= (int) $inq['id'] ?>" name="status" style="inline-size:auto; min-block-size:40px; padding:0.35rem 0.7rem;">
                                    <?php foreach (['new' => 'New', 'contacted' => 'Replied', 'booked' => 'Booked', 'archived' => 'Archived'] as $k => $v): ?>
                                        <option value="<?= $k ?>"<?= $inq['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-outline btn-sm">Save Status</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        <?php elseif ($tab === 'portfolio'): ?>
            <div class="profile-layout dash-post">
                <div>
                    <div class="content-panel">
                        <h2>Your work photos (<?= count($portfolio) ?>)</h2>
                        <p class="hint" style="margin-block:-0.5rem 1rem;">3 to 6 clear photos of your real work beat 20 stock images. Customers and the Kopii team both look at them.</p>
                        <?php if (empty($portfolio)): ?>
                            <p class="text-muted">Upload your best photographs, designs, or completed projects using the form so customers can see your craft!</p>
                        <?php else: ?>
                            <div class="work-grid">
                                <?php foreach ($portfolio as $item): ?>
                                    <article class="work-card">
                                        <img src="<?= e(thumb_url($item['image_path'])) ?>" alt="<?= e($item['title']) ?>" width="640" height="480" loading="lazy" style="aspect-ratio:4/3; object-fit:cover;">
                                        <div class="work-card-meta">
                                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.5rem;">
                                                <h3><?= e($item['title']) ?></h3>
                                                <?php if (!empty($item['project_tag'])): ?>
                                                    <span class="tag-chip"><?= e($item['project_tag']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (!empty($item['description'])): ?>
                                                <p class="text-muted" style="margin:0; font-size:0.84rem;"><?= e($item['description']) ?></p>
                                            <?php endif; ?>
                                            <div class="product-row-actions" style="margin-block-start:0.5rem;">
                                                <a class="btn btn-outline btn-sm" href="<?= e(route_url('/dashboard', ['tab' => 'portfolio', 'edit' => (string) (int) $item['id']])) ?>">Edit</a>
                                                <form method="POST" action="<?= e(route_url('/dashboard/portfolio/delete')) ?>" data-confirm="Yes, remove">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                                    <button type="submit" class="btn btn-danger-outline btn-sm">
                                                        <?= svg_icon('trash', 16) ?> Remove
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php $ei = $editingItem; ?>
                <aside class="content-panel" id="work-form">
                    <h2><?= $ei !== null ? 'Edit this photo' : 'Add work photos' ?></h2>
                    <form method="POST" action="<?= e(route_url($ei !== null ? '/dashboard/portfolio/update' : '/dashboard/portfolio/add')) ?>" enctype="multipart/form-data" class="stack-form">
                        <?= csrf_field() ?>
                        <?php if ($ei !== null): ?>
                            <input type="hidden" name="item_id" value="<?= (int) $ei['id'] ?>">
                            <div class="field">
                                <span class="label-strong" style="font-weight:600;">Current photo</span>
                                <img src="<?= e(thumb_url($ei['image_path'])) ?>" alt="<?= e($ei['title']) ?>" width="320" height="240" style="max-inline-size:100%; block-size:auto; border-radius:var(--radius-md);">
                            </div>
                        <?php endif; ?>
                        <div class="field">
                            <label for="p-img"><?= $ei !== null ? 'Replace the photo (optional)' : 'Choose up to ' . (int) $maxWorkPhotos . ' photos *' ?></label>
                            <input type="file" id="p-img" class="photo-input" name="<?= $ei !== null ? 'portfolio_image' : 'portfolio_images[]' ?>" accept="image/jpeg,image/png,image/webp" aria-describedby="p-img-hint" data-photo-preview<?= $ei === null ? ' multiple required' : '' ?>>
                            <span class="hint" id="p-img-hint">JPG, PNG or WebP, up to 6 MB each<?= $ei === null ? '. Several photos of one job can share a title' : '' ?>.</span>
                        </div>
                        <div class="field">
                            <label for="p-title">Title *</label>
                            <input type="text" id="p-title" name="title" value="<?= e($ei['title'] ?? '') ?>" maxlength="120" aria-describedby="p-title-hint" data-error="p-title-err" required>
                            <span class="hint" id="p-title-hint">e.g. &ldquo;Wedding at Speke Resort&rdquo; or &ldquo;Kitchen tiles in Ntinda&rdquo;</span>
                            <div class="error-msg" id="p-title-err">Give this photo a short title.</div>
                        </div>
                        <details class="form-more"<?= $ei !== null ? ' open' : '' ?>>
                        <summary>Add more details (optional)</summary>
                        <div class="field">
                            <label for="p-alt">Describe this photo (optional)</label>
                            <input type="text" id="p-alt" name="alt_text" value="<?= e($ei['alt_text'] ?? '') ?>" maxlength="200" aria-describedby="p-alt-hint">
                            <span class="hint" id="p-alt-hint">What can be seen, for people who cannot see the photo. e.g. &ldquo;Bride and groom by Lake Victoria at sunset&rdquo;. Leave empty to use the title.</span>
                        </div>
                        <div class="field">
                            <label for="p-tag">Kind of work (optional)</label>
                            <input type="text" id="p-tag" name="project_tag" value="<?= e($ei['project_tag'] ?? '') ?>" maxlength="60" aria-describedby="p-tag-hint">
                            <span class="hint" id="p-tag-hint">e.g. Wedding, Portrait, Plumbing</span>
                        </div>
                        <div class="field">
                            <label for="p-loc">Where was it done? (optional)</label>
                            <input type="text" id="p-loc" name="client_location" value="<?= e($ei['client_location'] ?? '') ?>" maxlength="120" aria-describedby="p-loc-hint">
                            <span class="hint" id="p-loc-hint">e.g. Entebbe, Kololo</span>
                        </div>
                        <div class="field">
                            <label for="p-desc">A few words about it (optional)</label>
                            <textarea id="p-desc" name="description" maxlength="1000" aria-describedby="p-desc-hint"><?= e($ei['description'] ?? '') ?></textarea>
                            <span class="hint" id="p-desc-hint">e.g. what the customer asked for and what you did</span>
                        </div>
                        <div class="checkbox-row">
                            <input type="checkbox" id="p-feat" name="is_featured" value="1"<?= $ei === null || !empty($ei['is_featured']) ? ' checked' : '' ?>>
                            <label for="p-feat">Show it first on my listing card</label>
                        </div>
                        </details>
                        <button type="submit" class="btn btn-primary btn-block">
                            <?php if ($ei !== null): ?>Save changes<?php else: ?><?= svg_icon('plus', 16) ?> Add to my listing<?php endif; ?>
                        </button>
                        <?php if ($ei !== null): ?>
                            <a class="btn btn-outline btn-block" href="<?= e(route_url('/dashboard', ['tab' => 'portfolio'])) ?>">Cancel</a>
                        <?php endif; ?>
                    </form>
                </aside>
            </div>

        <?php elseif ($tab === 'packages'): ?>
            <div class="profile-layout dash-post">
                <div>
                    <div class="content-panel">
                        <h2>Your prices (<?= count($packages) ?>)</h2>
                        <p class="hint" style="margin-block:-0.5rem 1rem;">Simple packages are easier to compare than hourly rates, for example "Basic clean, UGX 50,000" or "Full-day event setup, UGX 350,000".</p>
                        <?php if (empty($packages)): ?>
                            <p class="text-muted">No prices yet. Add one service and its price, and customers know what to expect before they call.</p>
                        <?php else: ?>
                            <div class="package-grid">
                                <?php foreach ($packages as $pkg): ?>
                                    <div class="package-card<?= !empty($pkg['is_popular']) ? ' is-popular' : '' ?>">
                                        <div>
                                            <?php if (!empty($pkg['is_popular'])): ?>
                                                <span class="badge badge-verified" style="margin-block-end:0.4rem;">Popular</span>
                                            <?php endif; ?>
                                            <h3 style="margin:0 0 0.25rem;"><?= e($pkg['name']) ?></h3>
                                            <strong class="tnum" style="font-size:1.25rem; color:var(--cobalt-700);"><?= e(format_ugx($pkg['price_ugx'])) ?></strong>
                                            <span class="text-muted" style="font-size:0.84rem;"> / <?= e($pkg['price_unit']) ?></span>
                                            <?php if (!empty($pkg['description'])): ?>
                                                <p class="text-muted" style="margin:0.5rem 0 0; font-size:0.88rem;"><?= e($pkg['description']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="product-row-actions">
                                            <a class="btn btn-outline btn-sm" href="<?= e(route_url('/dashboard', ['tab' => 'packages', 'edit' => (string) (int) $pkg['id']])) ?>">Edit</a>
                                            <form method="POST" action="<?= e(route_url('/dashboard/packages/delete')) ?>" data-confirm="Yes, delete">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="package_id" value="<?= (int) $pkg['id'] ?>">
                                                <button type="submit" class="btn btn-danger-outline btn-sm">
                                                    <?= svg_icon('trash', 16) ?> Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php $ep = $editingPackage; ?>
                <aside class="content-panel" id="package-form">
                    <h2><?= $ep !== null ? 'Edit this price' : 'Add a service and price' ?></h2>
                    <form method="POST" action="<?= e(route_url($ep !== null ? '/dashboard/packages/update' : '/dashboard/packages/add')) ?>" class="stack-form">
                        <?= csrf_field() ?>
                        <?php if ($ep !== null): ?>
                            <input type="hidden" name="package_id" value="<?= (int) $ep['id'] ?>">
                        <?php endif; ?>
                        <div class="field">
                            <label for="pkg-name">What is the service? *</label>
                            <input type="text" id="pkg-name" name="name" value="<?= e($ep['name'] ?? '') ?>" maxlength="100" placeholder="e.g. Half-Day Event Coverage" required>
                        </div>
                        <div class="form-row-2">
                            <div class="field">
                                <label for="pkg-price">Price (UGX) *</label>
                                <input type="text" inputmode="numeric" id="pkg-price" name="price_ugx" value="<?= $ep !== null ? (int) $ep['price_ugx'] : '' ?>" placeholder="e.g. 650000" required>
                            </div>
                            <div class="field">
                                <label for="pkg-unit">Price is</label>
                                <select id="pkg-unit" name="price_unit">
                                    <?php foreach ($priceUnits as $u): ?>
                                        <option value="<?= e($u) ?>"<?= ($ep['price_unit'] ?? '') === $u ? ' selected' : '' ?>><?= e($u) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <details class="form-more"<?= $ep !== null ? ' open' : '' ?>>
                        <summary>Add more details (optional)</summary>
                        <div class="field">
                            <label for="pkg-turn">How long does it take?</label>
                            <input type="text" id="pkg-turn" name="turnaround" value="<?= e($ep['turnaround'] ?? '') ?>" maxlength="80" placeholder="e.g. 5 business days">
                        </div>
                        <div class="field">
                            <label for="pkg-desc">Short summary</label>
                            <input type="text" id="pkg-desc" name="description" value="<?= e($ep['description'] ?? '') ?>" maxlength="500" placeholder="Who is this package best for?">
                        </div>
                        <div class="field">
                            <label for="pkg-deliv">What is included? (one per line)</label>
                            <textarea id="pkg-deliv" name="deliverables" maxlength="1000" placeholder="Up to 4 hours coverage&#10;120 retouched high-res photos&#10;Online gallery link"><?= e($ep['deliverables'] ?? '') ?></textarea>
                        </div>
                        <div class="checkbox-row">
                            <input type="checkbox" id="pkg-pop" name="is_popular" value="1"<?= !empty($ep['is_popular']) ? ' checked' : '' ?>>
                            <label for="pkg-pop">Mark as &ldquo;Popular&rdquo;</label>
                        </div>
                        </details>
                        <button type="submit" class="btn btn-primary btn-block"><?= $ep !== null ? 'Save changes' : 'Add this price' ?></button>
                        <?php if ($ep !== null): ?>
                            <a class="btn btn-outline btn-block" href="<?= e(route_url('/dashboard', ['tab' => 'packages'])) ?>">Cancel</a>
                        <?php endif; ?>
                    </form>
                </aside>
            </div>

        <?php elseif ($tab === 'products'): ?>
            <?php
            $f = static fn(string $key, mixed $fallback = '') => $editing !== null ? ($editing[$key] ?? $fallback) : $fallback;
            $val = static fn(string $key, mixed $fallback = '') => old($key, (string) $f($key, $fallback));
            $editId = $editing !== null ? (int) $editing['id'] : 0;
            $slots  = $maxImages - ($editing !== null ? count($editing['images']) : 0);
            ?>
            <div class="profile-layout dash-post">
                <div>
                    <div class="content-panel">
                        <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:0.75rem; margin-block-end:1.1rem;">
                            <h2 class="m-0">Your shop products (<?= count($products) ?>)</h2>
                            <a href="<?= e(route_url('/shop')) ?>" class="btn btn-outline btn-sm"><?= svg_icon('globe', 16) ?> View the shop</a>
                        </div>
                        <p class="hint" style="margin-block-start:0;">Your <?= e($plan['name']) ?> plan allows up to <?= (int) $productLimit ?> products.</p>
                        <?php if (empty($products)): ?>
                            <p class="text-muted m-0">List what you sell: photos, a price in UGX and a short description. Customers message you from the product page, and their messages land in Customer requests.</p>
                        <?php else: ?>
                            <?php foreach ($products as $prod): ?>
                                <?php
                                [$stockLabel, $stockClass] = stock_badge((string) $prod['stock_status']);
                                $statusLabel = ['active' => 'Live', 'paused' => 'Paused', 'suspended' => 'Hidden by Kopii'][$prod['status']] ?? ucfirst((string) $prod['status']);
                                ?>
                                <div class="product-row">
                                    <div class="product-row-thumb">
                                        <?php if (!empty($prod['cover_path'])): ?>
                                            <img src="<?= e(thumb_url($prod['cover_path'])) ?>" alt="" width="160" height="160" loading="lazy">
                                        <?php else: ?>
                                            <?= svg_icon('image', 24) ?>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <div class="card-badges" style="margin-block-end:0.3rem;">
                                            <span class="badge <?= $prod['status'] === 'active' ? 'badge-avail' : ($prod['status'] === 'suspended' ? 'badge-out' : 'badge-type') ?>"><?= e($statusLabel) ?></span>
                                            <span class="badge <?= e($stockClass) ?>"><?= e($stockLabel) ?></span>
                                        </div>
                                        <h3><?= e($prod['name']) ?></h3>
                                        <div class="text-muted" style="font-size:0.88rem;">
                                            <strong class="tnum" style="color:var(--ink);"><?= e(product_price($prod['price_ugx'])) ?></strong>
                                            <?= (int) $prod['price_ugx'] > 0 && $prod['price_unit'] !== 'each' ? ' ' . e($prod['price_unit']) : '' ?>
                                            &middot; <?= e($prod['category_name']) ?>
                                            &middot; <?= (int) $prod['views_count'] ?> views
                                            &middot; <?= (int) $prod['enquiry_count'] ?> <?= (int) $prod['enquiry_count'] === 1 ? 'request' : 'requests' ?>
                                        </div>
                                        <div class="product-row-actions">
                                            <a class="btn btn-outline btn-sm" href="<?= e(route_url('/dashboard', ['tab' => 'products', 'edit' => (string) (int) $prod['id']])) ?>">Edit</a>
                                            <a class="btn btn-outline btn-sm" href="<?= e(route_url('/product/' . $prod['slug'])) ?>">View</a>
                                            <?php if ($prod['status'] !== 'suspended'): ?>
                                                <form method="POST" action="<?= e(route_url('/dashboard/products/status')) ?>">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="product_id" value="<?= (int) $prod['id'] ?>">
                                                    <input type="hidden" name="status" value="<?= $prod['status'] === 'active' ? 'paused' : 'active' ?>">
                                                    <button type="submit" class="btn btn-outline btn-sm"><?= $prod['status'] === 'active' ? 'Pause' : 'List again' ?></button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="POST" action="<?= e(route_url('/dashboard/products/delete')) ?>" data-confirm="Yes, delete">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="product_id" value="<?= (int) $prod['id'] ?>">
                                                <button type="submit" class="btn btn-danger-outline btn-sm"><?= svg_icon('trash', 16) ?> Delete</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <aside class="content-panel" id="product-form">
                    <h2><?= $editing !== null ? 'Edit product' : 'Add a product' ?></h2>
                    <form method="POST" action="<?= e(route_url('/dashboard/products/save')) ?>" enctype="multipart/form-data" class="stack-form">
                        <?= csrf_field() ?>
                        <?php if ($editing !== null): ?>
                            <input type="hidden" name="product_id" value="<?= $editId ?>">
                        <?php endif; ?>

                        <?php if ($slots > 0): ?>
                            <div class="field">
                                <label for="pd-photos"><?= $editing !== null ? 'Add photos' : 'Photos' ?> (JPG, PNG or WebP, up to <?= (int) $slots ?> more)</label>
                                <input type="file" id="pd-photos" class="photo-input" data-photo-preview name="product_images[]" accept="image/jpeg,image/png,image/webp" multiple>
                            </div>
                        <?php endif; ?>

                        <div class="field">
                            <label for="pd-name">Product name *</label>
                            <input type="text" id="pd-name" name="name" value="<?= e($val('name')) ?>" maxlength="160" required placeholder="e.g. Mt. Elgon Arabica Coffee, 500 g">
                        </div>
                        <div class="field">
                            <label for="pd-cat">Category *</label>
                            <select id="pd-cat" name="category_id" required>
                                <option value="">Choose a category</option>
                                <?php foreach ($productCategories as $cat): ?>
                                    <option value="<?= (int) $cat['id'] ?>"<?= (int) $val('category_id', '0') === (int) $cat['id'] ? ' selected' : '' ?>><?= e($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-row-2">
                            <div class="field">
                                <label for="pd-price">Price (UGX)</label>
                                <input type="text" inputmode="numeric" id="pd-price" name="price_ugx" value="<?= e($val('price_ugx') === '0' ? '' : $val('price_ugx')) ?>" placeholder="Ask for price">
                            </div>
                            <div class="field">
                                <label for="pd-unit">Price is</label>
                                <select id="pd-unit" name="price_unit">
                                    <?php foreach ($productUnits as $u): ?>
                                        <option value="<?= e($u) ?>"<?= $val('price_unit', 'each') === $u ? ' selected' : '' ?>><?= e($u) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <details class="form-more"<?= $editing !== null || old('description') !== '' ? ' open' : '' ?>>
                        <summary>Add more details (optional)</summary>
                        <div class="form-row-2">
                            <div class="field">
                                <label for="pd-stock">Availability</label>
                                <select id="pd-stock" name="stock_status">
                                    <?php foreach ($stockStatuses as $key => $label): ?>
                                        <option value="<?= e($key) ?>"<?= $val('stock_status', 'in_stock') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label for="pd-cond">Condition</label>
                                <select id="pd-cond" name="item_condition">
                                    <?php foreach ($productConditions as $key => $label): ?>
                                        <option value="<?= e($key) ?>"<?= $val('item_condition', 'new') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="field">
                            <label for="pd-desc">Description</label>
                            <textarea id="pd-desc" name="description" rows="5" maxlength="2000" placeholder="Size, materials, what is included, delivery options..."><?= e($val('description')) ?></textarea>
                        </div>
                        </details>

                        <?php if ($editing !== null && !empty($editing['images'])): ?>
                            <div class="field">
                                <span class="label-strong" style="font-weight:600;">Current photos</span>
                                <div class="photo-strip">
                                    <?php foreach ($editing['images'] as $img): ?>
                                        <figure>
                                            <img src="<?= e(thumb_url($img['image_path'])) ?>" alt="" width="160" height="160" loading="lazy">
                                            <button type="submit" class="btn btn-danger-outline btn-sm" formaction="<?= e(route_url('/dashboard/products/image/delete')) ?>" formnovalidate name="image_id" value="<?= (int) $img['id'] ?>">Remove</button>
                                        </figure>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <button type="submit" class="btn btn-primary btn-block"><?= $editing !== null ? 'Save changes' : 'Add to my shop' ?></button>
                        <?php if ($editing !== null): ?>
                            <a class="btn btn-outline btn-block" href="<?= e(route_url('/dashboard', ['tab' => 'products'])) ?>">Cancel</a>
                        <?php endif; ?>
                    </form>
                </aside>
            </div>

        <?php elseif ($tab === 'profile'): ?>
            <div class="content-panel" style="max-inline-size:52rem;">
                <h2>My listing</h2>
                <p class="hint" style="margin-block:-0.5rem 1rem;">What customers see on your page. Change what you need, then save.</p>
                <form method="POST" action="<?= e(route_url('/dashboard/profile')) ?>" enctype="multipart/form-data" class="stack-form">
                    <?= csrf_field() ?>

                    <div class="form-row-2">
                        <div class="field">
                            <label for="ed-name">Business name *</label>
                            <input type="text" id="ed-name" name="business_name" value="<?= e($provider['business_name']) ?>" required>
                        </div>
                        <div class="field">
                            <label for="ed-cat">Category *</label>
                            <select id="ed-cat" name="category_id" required>
                                <?php View::partial('category_options', ['categories' => $categories, 'valueKey' => 'id', 'selected' => (string) (int) $provider['category_id']]); ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="field">
                            <label for="ed-type">Who does the work?</label>
                            <select id="ed-type" name="provider_type">
                                <option value="freelancer"<?= $provider['provider_type'] === 'freelancer' ? ' selected' : '' ?>>Freelancer (I work alone)</option>
                                <option value="business"<?= $provider['provider_type'] === 'business' ? ' selected' : '' ?>>Business with a team</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="ed-price">Prices start from (UGX)</label>
                            <input type="text" inputmode="numeric" id="ed-price" name="starting_price_ugx" value="<?= (int) $provider['starting_price_ugx'] ?>">
                        </div>
                    </div>

                    <div class="field">
                        <label for="ed-head">One line about your business *</label>
                        <input type="text" id="ed-head" name="headline" value="<?= e($provider['headline']) ?>" maxlength="200" required>
                    </div>

                    <div class="field">
                        <label for="ed-bio">About your business *</label>
                        <textarea id="ed-bio" name="bio" rows="5" required><?= e($provider['bio']) ?></textarea>
                    </div>

                    <div class="form-row-2">
                        <div class="field">
                            <label for="ed-city">Town *</label>
                            <select id="ed-city" name="city">
                                <?php foreach ($cities as $c): ?>
                                    <option value="<?= e($c) ?>"<?= $provider['city'] === $c ? ' selected' : '' ?>><?= e($c) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="ed-area">Area or street</label>
                            <input type="text" id="ed-area" name="neighborhood" value="<?= e($provider['neighborhood'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="field">
                        <label for="ed-serves">Other places you serve</label>
                        <input type="text" id="ed-serves" name="service_areas" value="<?= e($provider['service_areas'] ?? '') ?>" maxlength="200" placeholder="e.g. Wakiso, Mukono, Entebbe Road">
                        <span class="hint">Shown on your page and used when customers search by area. Separate places with commas (up to 12).</span>
                    </div>

                    <div class="field">
                        <label for="ed-address">Street address or directions (optional)</label>
                        <input type="text" id="ed-address" name="address" value="<?= e($provider['address'] ?? '') ?>" maxlength="200" placeholder="e.g. Plot 14, Kampala Road, 2nd floor of Mukwano Arcade" autocomplete="street-address">
                        <span class="hint">If customers can visit you, this shows on your page with a &ldquo;Get directions&rdquo; link to Google Maps. Leave it empty if you work from home or only travel to customers.</span>
                    </div>

                    <fieldset class="form-fieldset hours-fieldset" id="hours">
                        <legend>Opening hours (optional)</legend>
                        <p class="hint">Leave a day empty if you are closed. Customers see whether you are open now.</p>
                        <?php $savedHours = opening_hours($provider['opening_hours'] ?? null); ?>
                        <div class="hours-grid">
                            <?php foreach (WEEK_DAYS as $dayKey => [$dayName]): ?>
                                <?php [$dOpen, $dClose] = $savedHours[$dayKey] ?? ['', '']; ?>
                                <span class="hours-day" id="hours-<?= e($dayKey) ?>"><?= e($dayName) ?></span>
                                <label class="visually-hidden" for="hours-<?= e($dayKey) ?>-open"><?= e($dayName) ?> opens</label>
                                <input type="time" id="hours-<?= e($dayKey) ?>-open" name="hours[<?= e($dayKey) ?>][open]" value="<?= e($dOpen) ?>" aria-describedby="hours-<?= e($dayKey) ?>">
                                <span aria-hidden="true">to</span>
                                <label class="visually-hidden" for="hours-<?= e($dayKey) ?>-close"><?= e($dayName) ?> closes</label>
                                <input type="time" id="hours-<?= e($dayKey) ?>-close" name="hours[<?= e($dayKey) ?>][close]" value="<?= e($dClose) ?>" aria-describedby="hours-<?= e($dayKey) ?>">
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <div class="form-row-2">
                        <div class="field">
                            <label for="ed-phone">Phone Number *</label>
                            <input type="tel" id="ed-phone" name="phone" value="<?= e($provider['phone']) ?>" autocomplete="tel" required>
                        </div>
                        <div class="field">
                            <label for="ed-wa">WhatsApp Number *</label>
                            <input type="tel" id="ed-wa" name="whatsapp" value="<?= e($provider['whatsapp']) ?>" required>
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="field">
                            <label for="ed-exp">Years of Experience</label>
                            <input type="text" inputmode="numeric" id="ed-exp" name="years_experience" value="<?= (int) $provider['years_experience'] ?>">
                        </div>
                        <div class="field">
                            <label for="ed-resp">Typical Response Time</label>
                            <select id="ed-resp" name="response_time">
                                <?php foreach ($responseTimes as $rt): ?>
                                    <option value="<?= e($rt) ?>"<?= $provider['response_time'] === $rt ? ' selected' : '' ?>><?= e($rt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="field">
                            <label for="ed-spec">What you do best (separate with commas)</label>
                            <input type="text" id="ed-spec" name="specialties" value="<?= e($provider['specialties'] ?? '') ?>">
                        </div>
                        <div class="field">
                            <label for="ed-ig">Instagram Handle</label>
                            <input type="text" id="ed-ig" name="instagram" value="<?= e($provider['instagram'] ?? '') ?>" placeholder="@yourstudio">
                        </div>
                    </div>

                    <div class="field">
                        <label for="ed-web">Website</label>
                        <input type="text" id="ed-web" name="website" value="<?= e($provider['website'] ?? '') ?>" placeholder="https://yourstudio.ug" inputmode="url" autocomplete="url" autocapitalize="none" spellcheck="false" maxlength="255">
                        <span class="hint">Shown on your public profile. Optional.</span>
                    </div>

                    <div class="form-row-2">
                        <div class="field">
                            <label for="ed-avatar">Logo or photo of you</label>
                            <input type="file" id="ed-avatar" name="avatar_image" accept="image/jpeg,image/png,image/webp">
                        </div>
                        <div class="field">
                            <label for="ed-cover">Cover photo</label>
                            <input type="file" id="ed-cover" name="cover_image" accept="image/jpeg,image/png,image/webp">
                        </div>
                    </div>

                    <div class="checkbox-row">
                        <input type="checkbox" id="ed-avail" name="is_available" value="1"<?= !empty($provider['is_available']) ? ' checked' : '' ?>>
                        <label for="ed-avail">I am available for work now</label>
                    </div>

                    <div class="dash-save">
                        <button type="submit" class="btn btn-primary btn-lg">Save my listing</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>
