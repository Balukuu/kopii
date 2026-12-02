<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * About Kopii. #verified is linked from every Verified badge and from the home page: keep that id.
 *
 * @var array $stats
 * @var array $work  real portfolio photos, one per business
 */
$photos = array_slice($work, 0, 3);
// As on the home page: live counts are only shown once they say something.
$showCounts = (int) ($stats['providers'] ?? 0) >= 50;
?>
<nav class="breadcrumb-bar" aria-label="Breadcrumb">
    <div class="container">
        <ol class="breadcrumb-list">
            <li><a href="<?= e(route_url('/')) ?>">Kopii</a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page">About Kopii</li>
        </ol>
    </div>
</nav>

<!-- 1. What Kopii is, beside real work from its businesses -->
<section class="about-top" aria-labelledby="about-title">
    <div class="container">
        <div class="login-panel about-hero<?= $photos === [] ? ' is-text-only' : '' ?>">
            <div class="about-hero-copy">
                <p class="about-eyebrow">Where Customers Meet Businesses</p>
                <h1 id="about-title">One trusted place to find businesses, products and services in Uganda</h1>
                <p class="about-lead">Kopii helps customers find businesses they can trust, and helps good businesses get found.</p>
                <div class="about-actions">
                    <a href="<?= e(route_url('/explore')) ?>" class="btn btn-on-dark btn-lg">Explore businesses</a>
                    <a href="<?= e(route_url('/register/business')) ?>" class="btn btn-transparent btn-lg">List your business</a>
                </div>
            </div>
            <?php if ($photos !== []): ?>
                <ul class="about-photos" role="list" aria-label="Real work from businesses on Kopii">
                    <?php foreach ($photos as $i => $w): ?>
                        <li>
                            <a href="<?= e(route_url('/provider/' . $w['provider_slug'])) ?>">
                                <?= picture($w['image_path'], work_alt($w), $i === 0 ? '(min-width: 62rem) 18rem, 45vw' : '(min-width: 62rem) 14rem, 45vw', 640, 480, ['maxWidth' => 640]) ?>
                                <span><strong><?= e($w['business_name']) ?></strong> <?= e($w['provider_city'] ?? 'Uganda') ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <ul class="hero-facts-list about-facts" role="list">
            <?php if ($showCounts): ?>
                <li><strong class="tnum"><?= number_format((int) $stats['providers']) ?></strong><span>live businesses</span></li>
                <li><strong class="tnum"><?= number_format((int) $stats['portfolios']) ?></strong><span>photos of real work</span></li>
            <?php else: ?>
                <li><strong>Real work</strong><span>photos from the businesses themselves</span></li>
                <li><strong>Direct</strong><span>WhatsApp, phone or a request</span></li>
            <?php endif; ?>
            <li><strong>UGX</strong><span>prices in shillings</span></li>
            <li><strong>Free</strong><span>to contact a business</span></li>
        </ul>
    </div>
</section>

<!-- 2. Why it exists -->
<section class="home-section surface-white" aria-labelledby="about-why">
    <div class="container">
        <div class="about-head">
            <h2 id="about-why">Why Kopii</h2>
            <p>Two people are looking for each other. Kopii brings them together, starting in Uganda and growing across East Africa.</p>
        </div>
        <div class="about-sides">
            <div class="about-side">
                <h3>Customers</h3>
                <p>struggle to find businesses they can trust and compare.</p>
            </div>
            <div class="about-side is-business">
                <h3>Good businesses</h3>
                <p>struggle to be seen beyond their own neighbourhood.</p>
            </div>
        </div>
        <ul class="about-reasons" role="list">
            <li>
                <span class="about-icon"><?= svg_icon('shield', 24) ?></span>
                <h3>Checked before it goes live</h3>
                <p>The Kopii team approves every new listing against our <a href="<?= e(route_url('/listing-rules')) ?>">listing rules</a>.</p>
            </li>
            <li>
                <span class="about-icon"><?= svg_icon('image', 24) ?></span>
                <h3>See before you call</h3>
                <p>Real photos, services, prices in UGX, opening hours, location and customer reviews.</p>
            </li>
            <li>
                <span class="about-icon"><?= svg_icon('map-pin', 24) ?></span>
                <h3>Close to you</h3>
                <p>Search by town and neighbourhood, or let <a href="<?= e(route_url('/hire')) ?>">Get matched</a> pick the best few for your need and budget.</p>
            </li>
            <li>
                <span class="about-icon"><?= svg_icon('whatsapp', 24) ?></span>
                <h3>Direct contact</h3>
                <p>Talk to the business yourself. Kopii does not mark up prices.</p>
            </li>
        </ul>
    </div>
</section>

<!-- 3. The Verified badge -->
<section class="home-section surface-grey" id="verified" aria-labelledby="about-verified">
    <div class="container about-verified">
        <div class="about-head">
            <h2 id="about-verified"><?= svg_icon('verified', 24) ?> How we check a Verified business</h2>
            <p>Every listing is approved before it goes public. The green Verified badge goes further: someone on the Kopii team has checked three things by hand.</p>
            <p class="about-note"><strong>It is not a guarantee.</strong> Always agree the work and price in writing. See the <a href="<?= e(route_url('/safety')) ?>">safety tips</a>.</p>
        </div>
        <ol class="how-flow about-checks" role="list">
            <li><span class="how-flow-icon"><?= svg_icon('phone', 20) ?></span><span class="how-flow-text"><strong>Their phone works</strong> A working Ugandan phone or WhatsApp number.</span></li>
            <li><span class="how-flow-icon"><?= svg_icon('image', 20) ?></span><span class="how-flow-text"><strong>The photos are theirs</strong> Their own work, not pictures taken from somewhere else.</span></li>
            <li><span class="how-flow-icon"><?= svg_icon('check', 20) ?></span><span class="how-flow-text"><strong>The prices are clear</strong> A starting price or packages, in UGX.</span></li>
        </ol>
    </div>
</section>

<!-- 4. What works now and what does not yet (never list a later feature as working) -->
<section class="home-section surface-white" aria-labelledby="about-stage">
    <div class="container">
        <div class="about-head">
            <h2 id="about-stage">Where we are today</h2>
            <p>Kopii is growing in stages. We will say clearly when something new is ready.</p>
        </div>
        <div class="about-stages">
            <div class="about-stage is-now">
                <h3>Works today</h3>
                <ul role="list">
                    <li><?= svg_icon('check', 20) ?> Find and compare businesses and products</li>
                    <li><?= svg_icon('check', 20) ?> Contact them by WhatsApp, phone or request</li>
                    <li><?= svg_icon('check', 20) ?> Post what you need and receive offers</li>
                    <li><?= svg_icon('check', 20) ?> Read and leave reviews</li>
                </ul>
            </div>
            <div class="about-stage">
                <h3>Coming later</h3>
                <ul role="list">
                    <li><?= svg_icon('clock', 20) ?> Online ordering</li>
                    <li><?= svg_icon('clock', 20) ?> Online booking</li>
                    <li><?= svg_icon('clock', 20) ?> Online payment</li>
                </ul>
                <p>For now you pay the business directly. No one may ask you to pay &ldquo;through Kopii&rdquo;.</p>
            </div>
        </div>

        <div class="about-end">
            <div>
                <h2>Questions?</h2>
                <p>Read the help pages, or ask the Kopii team.</p>
            </div>
            <div class="about-actions">
                <a href="<?= e(route_url('/help')) ?>" class="btn btn-primary btn-lg">Help and questions</a>
                <a href="<?= e(route_url('/contact')) ?>" class="btn btn-outline btn-lg">Contact us</a>
            </div>
        </div>
    </div>
</section>
