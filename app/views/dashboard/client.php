<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * The customer's dashboard (an account without a business listing).
 *
 * @var array $user
 * @var bool  $emailVerified
 * @var array $sentInquiries   rows from InquiryModel::forClient(), newest first
 * @var array $posted          what they posted, from OpportunityModel::forUser()
 * @var array $offers          newest offers on it, from OpportunityModel::offersForUser()
 * @var array $saved           from SavedModel::forUser()
 * @var int   $newProposals
 */
$hour     = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

// How far each request got. The same words as the status on each row.
$stages = ['is-sent' => 0, 'is-seen' => 0, 'is-replied' => 0, 'is-booked' => 0];
foreach ($sentInquiries as $inq) {
    $stages[InquiryModel::customerStatus($inq)[1]]++;
}
$savedCount  = count($saved['business']) + count($saved['product']);
$openPosts   = count(array_filter($posted, static fn(array $o): bool => $o['status'] === 'open' && OpportunityModel::isOpen($o)));
$offerStatus = ['new' => ['New', 'badge-featured'], 'shortlisted' => ['Shortlisted', 'badge-type'], 'hired' => ['Chosen', 'badge-verified']];
?>
<section class="dash-header dash-hero">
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

        <h2 class="visually-hidden">Overview</h2>
        <section class="dash-card dash-wide" aria-labelledby="cl-offers">
            <div class="dash-card-head">
                <h3 id="cl-offers" class="dash-title">Offers for you</h3>
                <?php if (!empty($posted)): ?><a class="btn btn-sm dash-all" href="<?= e(route_url('/dashboard/opportunities')) ?>">See posted requests</a><?php endif; ?>
            </div>
            <?php if (empty($offers)): ?>
                <p class="text-muted m-0"><?= empty($posted) ? 'Post what you need and your budget, and businesses send you offers here.' : 'No offers yet. We will tell you when one arrives.' ?></p>
                <?php if (empty($posted)): ?><p class="dash-empty-btn"><a class="btn btn-primary" href="<?= e(route_url('/opportunities/new')) ?>">Post a request</a></p><?php endif; ?>
            <?php else: ?>
                <table class="dash-table">
                    <thead><tr><th scope="col">Business</th><th scope="col">For your request</th><th scope="col">Price</th><th scope="col">Received</th><th scope="col">Status</th><th scope="col">Next step</th></tr></thead>
                    <tbody>
                        <?php foreach ($offers as $of): ?>
                            <?php [$ofLabel, $ofClass] = $offerStatus[$of['status']] ?? [ucfirst((string) $of['status']), 'badge-type']; ?>
                            <tr>
                                <th scope="row"><a href="<?= e(route_url('/provider/' . $of['provider_slug'])) ?>"><?= e($of['business_name']) ?></a></th>
                                <td class="dt-need"><?= e($of['title']) ?></td>
                                <td data-label="Price" class="tnum"><?= !empty($of['quote_ugx']) ? e(format_ugx($of['quote_ugx'])) : 'Not given' ?></td>
                                <td data-label="Received"><?= e(time_ago((string) $of['created_at'])) ?></td>
                                <td data-label="Status"><span class="badge <?= e($ofClass) ?>"><?= e($ofLabel) ?></span></td>
                                <td><a class="btn btn-primary btn-sm" href="<?= e(route_url('/dashboard/opportunities/' . (int) $of['opportunity_id'])) ?>">See offer<span class="visually-hidden"> from <?= e($of['business_name']) ?></span></a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

        <div class="dash-cards">
            <section class="dash-card" aria-labelledby="cl-jobs">
                <div class="dash-card-head">
                    <h3 id="cl-jobs"><?= svg_icon('layers', 16) ?> Requests you posted</h3>
                    <a href="<?= e(route_url('/dashboard/opportunities')) ?>" aria-label="See posted requests"><?= svg_icon('arrow-right', 20) ?></a>
                </div>
                <p class="dash-figure"><strong class="tnum"><?= count($posted) ?></strong><?php if ($newProposals > 0): ?> <span class="dash-chip tnum"><?= e(count_noun((int) $newProposals, 'new offer', 'new offers')) ?></span><?php endif; ?></p>
                <p class="dash-sub">Businesses send you offers</p>
                <dl class="dash-facts">
                    <div><dt>Open</dt><dd class="tnum"><?= $openPosts ?></dd></div>
                    <div><dt>Closed</dt><dd class="tnum"><?= count($posted) - $openPosts ?></dd></div>
                    <div><dt>Offers</dt><dd class="tnum"><?= array_sum(array_map('intval', array_column($posted, 'response_count'))) ?></dd></div>
                </dl>
            </section>

            <section class="dash-card" aria-labelledby="cl-req">
                <div class="dash-card-head"><h3 id="cl-req"><?= svg_icon('inbox', 16) ?> Quotes you asked for</h3></div>
                <p class="dash-figure"><strong class="tnum"><?= count($sentInquiries) ?></strong></p>
                <p class="dash-sub">Sent straight to a business you chose</p>
                <dl class="dash-facts is-four">
                    <div><dt>Sent</dt><dd class="tnum"><?= $stages['is-sent'] ?></dd></div>
                    <div><dt>Seen</dt><dd class="tnum"><?= $stages['is-seen'] ?></dd></div>
                    <div><dt>Replied</dt><dd class="tnum"><?= $stages['is-replied'] ?></dd></div>
                    <div><dt>Booked</dt><dd class="tnum"><?= $stages['is-booked'] ?></dd></div>
                </dl>
            </section>

            <section class="dash-card" aria-labelledby="cl-saved">
                <div class="dash-card-head">
                    <h3 id="cl-saved"><?= svg_icon('star', 16) ?> Saved</h3>
                    <a href="<?= e(route_url('/saved')) ?>" aria-label="See saved"><?= svg_icon('arrow-right', 20) ?></a>
                </div>
                <p class="dash-figure"><strong class="tnum"><?= $savedCount ?></strong></p>
                <p class="dash-sub"><?= $savedCount === 0 ? 'Tap the heart on a business to keep it here' : 'Kept on your account' ?></p>
                <dl class="dash-facts">
                    <div><dt>Businesses</dt><dd class="tnum"><?= count($saved['business']) ?></dd></div>
                    <div><dt>Products</dt><dd class="tnum"><?= count($saved['product']) ?></dd></div>
                </dl>
            </section>
        </div>

        <section class="dash-card dash-wide" aria-labelledby="cl-list">
            <h3 id="cl-list" class="dash-title">Quotes you asked for</h3>
            <?php if (empty($sentInquiries)): ?>
                <p class="text-muted m-0">None yet. <a href="<?= e(route_url('/explore')) ?>">Find a business</a> you like and tap Get a quote. Its reply will show here.</p>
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

        <details class="dash-card is-dark dash-list-biz" id="list-business">
            <summary>
                <span><strong>Run a business?</strong> List it free on this same account. Customers then contact you directly.</span>
                <span class="btn how-btn-gold">List my business <?= svg_icon('plus', 16) ?></span>
            </summary>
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
        </details>
    </div>
</section>
