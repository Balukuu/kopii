<?php
defined('KOPII_APP') or exit('Direct access denied.');

/**
 * The questions on /help, in groups. Plain text answers (they are also given to search engines as
 * FAQ structured data). Keep them true to what the site actually does: when a feature changes, change
 * the answer here too.
 *
 * @return list<array{title: string, items: list<array{0: string, 1: string}>}>
 */
return [
    [
        'title' => 'Finding and contacting businesses',
        'items' => [
            ['What is Kopii?', 'Kopii is a marketplace for Uganda where customers meet businesses. You can search for businesses, products and services by keyword, category and place, see photos and prices in UGX, and contact the business directly by phone, WhatsApp or a request form.'],
            ['Does it cost anything to use Kopii as a customer?', 'No. Browsing, searching and contacting businesses is free, and you do not need an account to send a request.'],
            ['How do I find a business near me?', 'Use the search box on the home page or the Explore page. Choose a category, then pick your town and type your area or neighbourhood. Results include businesses based there and businesses that say they serve that area.'],
            ['How do I contact a business?', 'Open the business page and press "Request a quote", "Chat on WhatsApp" or "Call". A request goes to the business by email and to their Kopii dashboard. If you give your email address, we send you a copy so you know it was sent.'],
            ['Can I contact several businesses at once?', 'Yes. Use "Get matched": describe what you need and send one request to up to five matching businesses.'],
            ['Can I buy or book through Kopii?', 'Not yet. For now you agree the price, delivery and payment directly with the business. Online booking, ordering and payment are planned for a later stage; until then no Kopii page will ask you to pay through the site.'],
        ],
    ],
    [
        'title' => 'Trust and safety',
        'items' => [
            ['Are the businesses on Kopii checked?', 'Every new listing is checked by the Kopii team before it becomes public. Listings with the green Verified badge have had three more checks: the phone or WhatsApp number works, the photos are the business\'s own work, and the pricing is clear. Verification is not a guarantee, so still agree the work in writing.'],
            ['How do I pay a business safely?', 'Agree the price and what is included in writing first (a WhatsApp message counts), avoid paying everything upfront, check the name on a Mobile Money payment before you confirm it, and never pay to "unlock" a booking. Our safety tips page explains more.'],
            ['Something went wrong with a business. What can I do?', 'Use "Report this listing" on the business page, or write to us from the Contact page. Reports are anonymous to the business. The Kopii team can pause or remove listings that break the rules, but cannot get money back for you because payments do not go through Kopii.'],
            ['How do reviews work?', 'Anyone can write a review. Reviews from people who sent that business a request through Kopii appear straight away; others are checked by the Kopii team first.'],
        ],
    ],
    [
        'title' => 'Listing your business',
        'items' => [
            ['How do I list my business?', 'Choose "List your business", create your account and describe your business. Then add photos, your prices or packages, products for the shop and your opening hours from your dashboard.'],
            ['How much does it cost to list?', 'Listing is free at launch. Optional paid plans and Featured placements may be offered; we will always tell you about any fee before it applies.'],
            ['When will my listing be visible?', 'After the Kopii team approves it, usually within one working day. You will get an email when it is live. If something needs changing, we tell you what, and you can send it back for approval from your dashboard.'],
            ['Why was my listing sent back?', 'Usually because it was missing something customers need, such as a working phone number, a clear description or real photos, or because it broke the listing rules. The note we sent tells you exactly what to change.'],
            ['How do I get the Verified badge?', 'Make sure your phone or WhatsApp number works, add at least three photos of your own work, and show a starting price or packages. The Kopii team then checks your listing by hand.'],
            ['What does "Featured" mean?', 'Featured listings are shown first in search and on the home page, and are clearly labelled "Featured". Featured placement is arranged with the Kopii team.'],
            ['Can I sell products as well as services?', 'Yes. Add products with photos, a price in UGX and their availability on the "Shop Products" tab of your dashboard. Customers message you about them; there is no checkout yet.'],
        ],
    ],
    [
        'title' => 'Your account',
        'items' => [
            ['I forgot my password.', 'Use "Forgot your password?" on the sign-in page. We email you a link that works for 60 minutes.'],
            ['How do I change my email address or password?', 'Sign in and open "Account". Changing your email sends a confirmation link to the new address.'],
            ['How do I delete my account?', 'Sign in, open "Account" and use "Delete account". This removes your listing, photos, products and reviews you wrote.'],
            ['How do I see or correct the personal information Kopii holds about me?', 'Most of it is on your Account and Dashboard pages. For anything else, write to us from the Contact page and choose the personal data topic. The Privacy Policy explains what we keep and why.'],
        ],
    ],
];
