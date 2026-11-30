<?php
defined('KOPII_APP') or exit('Direct access denied.');
?>
<section class="section-pad auth-body">
    <div class="container">
        <div class="journey-head">
            <h1>Join Kopii</h1>
            <p>Where customers meet businesses. Choose the account that fits you. Both are free.</p>
        </div>

        <div class="journey-grid">
            <a class="journey-card" href="<?= e(route_url('/register/customer')) ?>">
                <span class="journey-icon"><?= svg_icon('search', 24) ?></span>
                <h2>I&rsquo;m a customer</h2>
                <p>I want to find businesses, products and services, and keep track of who I contact.</p>
                <ul class="deliverables-list">
                    <li><?= svg_icon('check', 16) ?> <span>See all your requests in one place</span></li>
                    <li><?= svg_icon('check', 16) ?> <span>Post what you need and receive proposals</span></li>
                    <li><?= svg_icon('check', 16) ?> <span>Leave reviews for businesses you used</span></li>
                </ul>
                <span class="btn btn-outline btn-block">Create a customer account</span>
                <span class="hint">You can browse and send requests without an account.</span>
            </a>

            <a class="journey-card is-business" href="<?= e(route_url('/register/business')) ?>">
                <span class="journey-icon"><?= svg_icon('briefcase', 24) ?></span>
                <h2>I run a business</h2>
                <p>I want customers to find my services or products, see my prices and contact me.</p>
                <ul class="deliverables-list">
                    <li><?= svg_icon('check', 16) ?> <span>A business page with photos, prices and hours</span></li>
                    <li><?= svg_icon('check', 16) ?> <span>Sell products in the Kopii shop</span></li>
                    <li><?= svg_icon('check', 16) ?> <span>Customer requests to your dashboard, email and WhatsApp</span></li>
                </ul>
                <span class="btn btn-primary btn-block">List my business</span>
                <span class="hint">Free at launch. Each new listing is checked before it goes live.</span>
            </a>
        </div>

        <p class="journey-foot">Already have an account? <a href="<?= e(route_url('/login')) ?>"><strong>Log in</strong></a></p>
    </div>
</section>
