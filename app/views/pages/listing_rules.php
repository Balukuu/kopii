<?php
defined('KOPII_APP') or exit('Direct access denied.');
/** @var string $updated */
?>
<nav class="breadcrumb-bar" aria-label="Breadcrumb">
    <div class="container">
        <ol class="breadcrumb-list">
            <li><a href="<?= e(route_url('/')) ?>">Kopii</a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page">Listing rules</li>
        </ol>
    </div>
</nav>

<section class="section-pad">
    <div class="container">
        <article class="legal-doc">
            <h1>Listing rules</h1>
            <p class="legal-updated">Last updated <?= e($updated) ?></p>

            <p>Kopii only works if customers can trust what they find. These rules apply to every business listing, product and opportunity on Kopii, together with the <a href="<?= e(route_url('/terms')) ?>">Terms of Use</a>.</p>

            <h2>1. How a listing goes live</h2>
            <ol>
                <li>You create your account and describe your business.</li>
                <li>The Kopii team checks the listing against these rules. We aim to do this within one working day.</li>
                <li>If it is ready, we approve it and email you: it is now public. If something needs changing, we email you a note saying what, and show it on your dashboard. Make the changes and press <strong>Send for approval again</strong>.</li>
            </ol>
            <p>While a listing waits for approval, only you and the Kopii team can see it. You can keep adding photos, prices and products in the meantime.</p>

            <h2>2. What every listing must have</h2>
            <ul>
                <li><strong>A real business or person</strong> that customers can actually reach and buy from in Uganda.</li>
                <li><strong>A working phone or WhatsApp number</strong> that you answer.</li>
                <li><strong>An honest name and description</strong> of what you offer, in the right category.</li>
                <li><strong>Your own photos</strong> of your work, products or premises. No stock photos and no pictures taken from other businesses.</li>
                <li><strong>Prices that mean what they say.</strong> A starting price or package price must be one a customer can really get.</li>
            </ul>

            <h2>3. What is not allowed</h2>
            <ul>
                <li>Anything illegal in Uganda, including counterfeit goods, stolen items, unlicensed medicines, weapons and drugs.</li>
                <li>Pretending to be another business or person, or using their name, logo or photos.</li>
                <li>Asking customers for a fee to "unlock" a job, a booking or a loan, and any other scheme to take money without delivering.</li>
                <li>Adult content, hateful content, or anything that targets people for who they are.</li>
                <li>Fake reviews, reviewing your own business, or offering anything in return for a review.</li>
                <li>Several listings for the same business, or a listing used only to advertise another website.</li>
            </ul>

            <h2>4. The Verified badge</h2>
            <p>Approval means a listing follows these rules. The green <strong>Verified</strong> badge goes further: the Kopii team has checked by hand that</p>
            <ol>
                <li>the phone or WhatsApp number works,</li>
                <li>the photos are the business&rsquo;s own work, and</li>
                <li>the pricing is clear (a starting price or packages).</li>
            </ol>
            <p>Verification is not a guarantee of quality. Customers should still agree the work and price in writing. See the <a href="<?= e(route_url('/safety')) ?>">safety tips</a>.</p>

            <h2>5. Featured placements</h2>
            <p>A <strong>Featured</strong> listing is shown first in search results and on the home page, for an agreed period. Featured listings are always labelled &ldquo;Featured&rdquo;, so customers can tell them apart. Featured placement does not change how a listing is checked.</p>

            <h2>6. Payments</h2>
            <p>Kopii does not take payments yet. Customers pay businesses directly. Until online payment is introduced, no one may ask a customer to pay &ldquo;through Kopii&rdquo;. When payment, refund and cancellation rules apply, they will be published here before they take effect.</p>

            <h2>7. When a rule is broken</h2>
            <p>We may send a listing back for changes, hide a product or opportunity, pause a listing or suspend an account. We tell you why by email, except where that would put someone at risk. Anyone can report a listing with the &ldquo;Report&rdquo; link on its page; the business is not told who reported it. If you think we made a mistake, <a href="<?= e(route_url('/contact')) ?>">contact us</a>.</p>
        </article>
    </div>
</section>
