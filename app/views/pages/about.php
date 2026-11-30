<?php
defined('KOPII_APP') or exit('Direct access denied.');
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

<section class="hero">
    <div class="container">
        <p class="hero-eyebrow">Where Customers Meet Businesses</p>
        <h1>One trusted place to find businesses, products and services in Uganda</h1>
        <p class="hero-lead">
            Kopii connects customers with businesses, products and services through one trusted, accessible and growing marketplace, making discovery easier and opportunities more accessible.
        </p>
        <div style="display:flex; flex-wrap:wrap; gap:0.85rem;">
            <a href="<?= e(route_url('/explore')) ?>" class="btn btn-on-dark btn-lg">Explore businesses</a>
            <a href="<?= e(route_url('/register/business')) ?>" class="btn btn-transparent btn-lg">List your business</a>
        </div>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <div class="section-head-center">
            <h2>Why Kopii</h2>
            <p>Customers struggle to find businesses they can trust and compare. Good businesses struggle to be seen beyond their own neighbourhood. Kopii brings the two together, starting in Uganda and growing across East Africa.</p>
        </div>

        <div class="value-matrix" style="margin-block-end: 3rem;">
            <div class="value-cell">
                <div class="value-icon"><?= svg_icon('shield', 24) ?></div>
                <h3>Checked before it goes live</h3>
                <p>The Kopii team approves every new listing against our <a href="<?= e(route_url('/listing-rules')) ?>">listing rules</a>. The Verified badge goes further: we confirm a working Ugandan phone number, the business&rsquo;s own photos and clear UGX pricing. It is not a guarantee, so always agree the work and price in writing.</p>
            </div>
            <div class="value-cell">
                <div class="value-icon"><?= svg_icon('image', 24) ?></div>
                <h3>See before you call</h3>
                <p>Business pages show real photos, services and packages, products, prices in UGX, opening hours, where to find them and reviews from customers.</p>
            </div>
            <div class="value-cell">
                <div class="value-icon"><?= svg_icon('map-pin', 24) ?></div>
                <h3>Close to you</h3>
                <p>Search by town and neighbourhood to find someone nearby. Short on time? &ldquo;Get matched&rdquo; ranks businesses against what you need, where and your budget, and sends one request to the best few.</p>
            </div>
            <div class="value-cell">
                <div class="value-icon"><?= svg_icon('whatsapp', 24) ?></div>
                <h3>Direct contact</h3>
                <p>Kopii does not mark up prices. Send a request to a business&rsquo;s inbox, or reach them straight away on WhatsApp or by phone. Online ordering, booking and payment will come in later stages, clearly announced when they do.</p>
            </div>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card">
                <span>Live businesses</span>
                <strong class="tnum"><?= (int) ($stats['providers'] ?? 0) ?></strong>
            </div>
            <div class="kpi-card">
                <span>Photos of real work</span>
                <strong class="tnum"><?= (int) ($stats['portfolios'] ?? 0) ?></strong>
            </div>
            <div class="kpi-card">
                <span>Cost to contact a business</span>
                <strong>Free</strong>
            </div>
            <div class="kpi-card">
                <span>Prices shown in</span>
                <strong>UGX</strong>
            </div>
        </div>

        <div class="section-head-center" style="margin-block-start:3rem;">
            <h2>Questions?</h2>
            <p>Read the <a href="<?= e(route_url('/help')) ?>">help pages</a> or <a href="<?= e(route_url('/contact')) ?>">contact the Kopii team</a>.</p>
        </div>
    </div>
</section>
