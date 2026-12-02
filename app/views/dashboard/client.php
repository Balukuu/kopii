<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * The customer's dashboard (an account without a business listing).
 *
 * @var array $user
 * @var bool  $emailVerified
 * @var array $sentInquiries   rows from InquiryModel::forClient(), newest first
 * @var int   $myOpportunities
 * @var int   $newProposals
 */
$hour     = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

// How far each request got. The same words as the status on each row.
$stages = ['is-sent' => 0, 'is-seen' => 0, 'is-replied' => 0, 'is-booked' => 0];
foreach ($sentInquiries as $inq) {
    $stages[InquiryModel::customerStatus($inq)[1]]++;
}
$quick = [
    ['search', 'Find a business', 'See work and prices', route_url('/explore')],
    ['plus',   'Post a request',  'Businesses send you offers', route_url('/opportunities/new')],
    ['home',   'Shop products',   'From Ugandan businesses', route_url('/shop')],
    ['star',   'Saved',           'The ones you liked', route_url('/saved')],
];
?>
<section class="dash-header dash-hero is-customer">
    <div class="container">
        <div class="dash-hero-top">
            <div class="dash-hero-copy">
                <p class="dash-date"><?= e(date('l, j F Y')) ?></p>
                <h1><?= e($greeting) ?> <strong><?= e($user['full_name']) ?></strong></h1>
            </div>
            <div class="dash-hero-actions">
                <a href="<?= e(route_url('/explore')) ?>" class="btn dash-btn-glass"><?= svg_icon('search', 16) ?> Find a business</a>
                <a href="<?= e(route_url('/opportunities/new')) ?>" class="btn dash-btn-add"><?= svg_icon('plus', 20) ?> Post a request</a>
            </div>
        </div>
        <?php View::partial('dash_tabs', ['active' => 'overview', 'newProposals' => $newProposals]); ?>
    </div>
</section>

<section class="dash-page">
    <div class="container">
        <?php if (empty($emailVerified) && is_real_email($user['email'] ?? '')): ?>
            <div class="alert alert-warning dash-alert" role="status">
                <span>
                    <strong>Confirm your email address.</strong>
                    We sent a link to <?= e($user['email']) ?>. Until you confirm it, only requests sent while you were signed in are shown here.
                </span>
                <form method="POST" action="<?= e(route_url('/verify-email/resend')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline btn-sm">Send the link again</button>
                </form>
            </div>
        <?php endif; ?>

        <h2 class="visually-hidden">My requests</h2>
        <nav class="dash-quick" aria-label="What would you like to do?">
            <?php foreach ($quick as [$icon, $label, $why, $href]): ?>
                <a href="<?= e($href) ?>">
                    <span class="dash-quick-icon"><?= svg_icon($icon, 20) ?></span>
                    <span><strong><?= e($label) ?></strong> <small><?= e($why) ?></small></span>
                    <?= svg_icon('arrow-right', 16) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="dash-cards">
            <section class="dash-card" aria-labelledby="cl-req">
                <div class="dash-card-head"><h3 id="cl-req"><?= svg_icon('inbox', 16) ?> Requests you sent</h3></div>
                <p class="dash-figure"><strong class="tnum"><?= count($sentInquiries) ?></strong></p>
                <p class="dash-sub">to businesses on Kopii</p>
                <dl class="dash-facts is-four">
                    <div><dt>Sent</dt><dd class="tnum"><?= $stages['is-sent'] ?></dd></div>
                    <div><dt>Seen</dt><dd class="tnum"><?= $stages['is-seen'] ?></dd></div>
                    <div><dt>Replied</dt><dd class="tnum"><?= $stages['is-replied'] ?></dd></div>
                    <div><dt>Booked</dt><dd class="tnum"><?= $stages['is-booked'] ?></dd></div>
                </dl>
            </section>

            <section class="dash-card" aria-labelledby="cl-jobs">
                <div class="dash-card-head">
                    <h3 id="cl-jobs"><?= svg_icon('layers', 16) ?> Jobs you posted</h3>
                    <a href="<?= e(route_url('/dashboard/opportunities')) ?>" aria-label="See jobs and offers"><?= svg_icon('arrow-right', 20) ?></a>
                </div>
                <p class="dash-figure"><strong class="tnum"><?= (int) $myOpportunities ?></strong><?php if ($newProposals > 0): ?> <span class="dash-chip tnum"><?= e(count_noun((int) $newProposals, 'new offer', 'new offers')) ?></span><?php endif; ?></p>
                <p class="dash-sub">Say what you need and your budget, and businesses come to you.</p>
                <a class="btn btn-primary btn-block dash-card-btn" href="<?= e(route_url('/opportunities/new')) ?>">Post a request</a>
            </section>

            <section class="dash-card is-dark" aria-labelledby="cl-biz">
                <h3 id="cl-biz" class="dash-title">Run a business?</h3>
                <p>List it free on this same account. Show your work and prices, and customers contact you directly.</p>
                <a class="btn how-btn-gold btn-block dash-card-btn" href="#list-business">List my business free</a>
            </section>
        </div>

        <section class="dash-card dash-wide" aria-labelledby="cl-list">
            <h3 id="cl-list" class="dash-title">Your requests</h3>
            <?php if (empty($sentInquiries)): ?>
                <p class="text-muted m-0">You have not sent any requests yet. <a href="<?= e(route_url('/explore')) ?>">Find a business</a> and tap Get a quote.</p>
            <?php else: ?>
                <table class="dash-table">
                    <thead><tr><th scope="col">Business</th><th scope="col">What you asked for</th><th scope="col">Sent</th><th scope="col">Status</th><th scope="col">Follow up</th></tr></thead>
                    <tbody>
                        <?php foreach ($sentInquiries as $inq): ?>
                            <?php [$stLabel, $stClass] = InquiryModel::customerStatus($inq); ?>
                            <tr>
                                <th scope="row"><a href="<?= e(route_url('/provider/' . $inq['provider_slug'])) ?>"><?= e($inq['business_name']) ?></a></th>
                                <td class="dt-need">
                                    <?php if (!empty($inq['product_name'])): ?>
                                        <span class="text-muted">About <?php if (!empty($inq['product_slug'])): ?><a href="<?= e(route_url('/product/' . $inq['product_slug'])) ?>"><?= e($inq['product_name']) ?></a><?php else: ?><?= e($inq['product_name']) ?><?php endif; ?>:</span>
                                    <?php endif; ?>
                                    <?= e($inq['project_details']) ?>
                                </td>
                                <td data-label="Sent"><?= e(time_ago((string) $inq['created_at'])) ?></td>
                                <td data-label="Status"><span class="request-status <?= e($stClass) ?>"><?= e($stLabel) ?></span></td>
                                <td><a class="btn btn-whatsapp btn-sm" href="<?= e(whatsapp_url((string) $inq['provider_whatsapp'], 'Hi ' . $inq['business_name'] . ', I am following up on my request on Kopii.')) ?>" target="_blank" rel="noopener" aria-label="Chat with <?= e($inq['business_name']) ?> on WhatsApp"><?= svg_icon('whatsapp', 16) ?> WhatsApp</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

        <section class="dash-card" id="list-business" aria-labelledby="cl-form">
            <h3 id="cl-form" class="dash-title">List your business</h3>
            <p class="dash-sub">It takes a few minutes. You can add photos and prices next.</p>
            <form method="POST" action="<?= e(route_url('/dashboard/become-provider')) ?>" class="stack-form">
                <?= csrf_field() ?>
                <div class="form-row-2">
                    <div class="field">
                        <label for="bp-name">Business name *</label>
                        <input type="text" id="bp-name" name="business_name" required>
                    </div>
                    <div class="field">
                        <label for="bp-cat">Category *</label>
                        <select id="bp-cat" name="category_id" required>
                            <?php View::partial('category_options', ['categories' => $categories, 'valueKey' => 'id', 'selected' => '']); ?>
                        </select>
                    </div>
                </div>
                <div class="form-row-2">
                    <div class="field">
                        <label for="bp-city">Town *</label>
                        <select id="bp-city" name="city">
                            <?php foreach ($cities as $c): ?>
                                <option value="<?= e($c) ?>"><?= e($c) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="bp-phone">Phone or WhatsApp number *</label>
                        <input type="tel" id="bp-phone" name="phone" autocomplete="tel" placeholder="e.g. 0772 123 456" required>
                    </div>
                </div>
                <div><button type="submit" class="btn btn-primary btn-lg">List my business free</button></div>
            </form>
        </section>
    </div>
</section>
