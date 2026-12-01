<?php
defined('KOPII_APP') or exit('Direct access denied.');

/**
 * The questions on /help, in three groups. Plain text answers in plain words (they are also given to
 * search engines as FAQ structured data). Keep them true to what the site actually does: when a feature
 * changes, change the answer here too.
 *
 * @return list<array{title: string, items: list<array{0: string, 1: string}>}>
 */
return [
    [
        'title' => "I'm looking for something",
        'items' => [
            ['What is Kopii?', 'Kopii is a marketplace for Uganda where customers meet businesses. Search for a business, product or service, see photos of real work and prices in UGX, then call, WhatsApp or send a request.'],
            ['Does it cost anything?', 'No. Searching and contacting businesses is free. You do not need an account to send a request.'],
            ['How do I find a business near me?', 'Type what you need and your town or area in the search box. You can also tap a town or "Near me" above the results, or use Filters to choose a category, price or "Open now".'],
            ['How do I contact a business?', 'On the business page, tap Call, WhatsApp or Get a quote. A request goes to the business straight away. You see a confirmation, and we send you a copy by SMS (and email if you gave one).'],
            ['How do I know if the business saw my request?', 'Create a free account (just your phone number) before you send it. Your requests then show as Sent, Seen by the business, or Replied, and the bell tells you when something changes.'],
            ['Can I ask several businesses at once?', 'Yes. Use "Get matched": answer two questions and send one request to up to five businesses. Or post what you need under "Post a request" and businesses send you offers.'],
            ['I could not find what I need.', 'Try a shorter word, or "Try all of Uganda". You can also post what you need, and businesses who do that work will contact you.'],
            ['How do I save businesses?', 'Tap the heart. Saved businesses and products are kept on your phone, and on your account if you log in. Find them under Saved. You can also compare saved businesses side by side.'],
        ],
    ],
    [
        'title' => 'I run a business',
        'items' => [
            ['How do I list my business?', 'Tap "List your business". It takes three short steps: you (with your phone number), your business, and one line about what you do with a photo. Then add prices, opening hours and more photos from your dashboard.'],
            ['How much does it cost?', 'Listing is free at launch. If paid plans or Featured places are offered later, we will tell you before any fee applies.'],
            ['When will my listing be live?', 'The Kopii team checks every new listing, usually within one working day. We send you an SMS (and an email if you gave one) when it is live. If something needs changing, we tell you what.'],
            ['Where do I see customer requests?', 'On your dashboard, under Customer requests. You also get an SMS and a notification for each new request. Mark a request Replied when you have answered, so the customer knows.'],
            ['How do I get the Verified badge?', 'Make sure your phone number works, add at least three photos of your own work, and show your prices. The Kopii team then checks your listing by hand.'],
            ['What does "Featured" mean?', 'Featured listings are shown first and are clearly labelled "Featured". It is arranged with the Kopii team.'],
            ['Can I sell products too?', 'Yes. Add products with photos and a price on the Shop Products tab of your dashboard. Customers message you about them. There is no checkout yet.'],
            ['I forgot my password.', 'Tap "Forgot password?" on the log-in page. We send a code to your phone, or a link to your email. You can also log in with an SMS code.'],
            ['How do I delete my account?', 'Log in, open Account and use "Delete account". This removes your listing, photos, products and the reviews you wrote.'],
        ],
    ],
    [
        'title' => 'Safety & payments',
        'items' => [
            ['Can I pay through Kopii?', 'Not yet. Kopii does not take payments. Agree the price in writing (a WhatsApp message counts) and do not pay everything upfront. No Kopii page will ask you to pay through the site.'],
            ['Are the businesses checked?', 'Every new listing is checked before it goes public. The green Verified badge means we also checked the phone number, that the photos are their own work, and that prices are clear. It is not a guarantee, so still agree the work in writing.'],
            ['How do I pay safely with Mobile Money?', 'Check the name that appears before you confirm. Pay in steps for big jobs. Never pay to "unlock" a job or a booking. Read our safety tips for more.'],
            ['Kopii will never ask for my code.', 'True. Kopii never phones you to ask for an SMS code or your password. If someone does, do not share it, and tell us.'],
            ['Something went wrong with a business. What can I do?', 'Tap "Report this listing" on its page, or "Report a problem" in the Help menu. Reports are not shown to the business. We can pause or remove listings that break the rules, but cannot get money back because payments do not go through Kopii.'],
            ['How do reviews work?', 'Anyone can write a review. Reviews from people who sent that business a request through Kopii appear straight away; others are checked by the Kopii team first.'],
            ['What information does Kopii keep about me?', 'Most of it is on your Account page. The Privacy Policy explains what we keep and why. To see or correct anything else, write to us from the Contact page.'],
        ],
    ],
];
