# Kopii — "Easy for anyone" UX change log

Branch `ux-easy-for-anyone`, November–December 2026. One commit (or a small group) per section of the brief; `git log --oneline main..` lists them.

**Status key:** ✅ Done · 🟡 Partly done (what is missing is said) · ❌ Not done (why is said)

Everything was checked on a 360×740 phone layout first, then 768, 1280 and 1440 wide, in headless Chrome (numbers below come from those runs). The flows in section 4 of the brief were run end to end with curl, without JavaScript, and the JavaScript behaviour was checked in the browser.

---

## Summary of the numbers

| On a 360px phone | Before | After |
|---|---|---|
| Home page height | 17,798px (24.1 screens) | ≈5,100px (6.9 screens) |
| Explore: top of the first result | 1,206px (below the fold) | 572px (above the fold) |
| Shop: top of the first result | 1,211px | 587px |
| Tap targets under 44px, home page | 99 | 3 (card titles; the whole card is the link) |
| axe-core WCAG 2.0–2.2 A/AA violations, 21 pages + sign-up pages | 1 serious (fixed) | 0 |

Performance: see **Performance (C6)** below.

---

## A. Mobile usability

| Item | Status | Notes |
|---|---|---|
| A1 Filters push results off screen | ✅ | One shared filter bar (`partials/filter_bar.php`) on Explore, category pages, work photos, Shop and the requests board. Phones: search box, location box, **Filters (n)** bottom sheet (a modal `<dialog>`: focus stays inside, Esc closes, focus returns). Quick chips: Verified only, Open now, Under UGX 100k, top towns, and **Near me** (only shown when the visitor has already allowed location; the nearest town is picked on the phone, nothing is sent to Kopii). Live count ("3 businesses in Kampala"), removable active-filter chips and Clear all. Results update as filters change (typing waits 400ms), fetching only the page body (`X-Kopii-Partial`), and the address bar follows. Without JavaScript the form submits normally, chips are links and Filters opens the sheet in place (`?filters=open`); Apply is shown only then. First result is above the fold on every filter page. |
| A2 Contact buttons buried | ✅ | Phones get a bottom bar: Call · WhatsApp · Get a quote (Message seller on products), clear of the iPhone home bar, hidden while a dialog is open or a text field has focus (keyboard up). Above the fold: name, category, Verified badge, town, rating, starting price, Open now/Closed. Sticky jump menu: Work · Prices · Shop · About · Reviews · Location (only the sections a listing has). "Get a quote" also works without JavaScript (`?quote=open`). |
| A3 Home page too long | ✅ | 24.1 → 6.9 screens. Order as specified: hero with a 3-tab segmented control, popular categories (2-column tiles, max 8, All categories), featured businesses (swipe row of 6, See all), How Kopii works as two tabs, one swipe row each for Shop / What customers need / Recent work (6 each), Verified in three lines, final CTA. Popular searches only on wider screens and in the footer. Footer columns fold on phones. |
| A4 Tap targets | ✅ | Buttons, chips, nav, breadcrumbs, footer links, checkboxes and form controls are ≥44px, with ≥8px gaps. Exceptions, as WCAG 2.2 allows: links inside a sentence, and card titles (the whole card is the target). |
| A5 Bottom navigation | ✅ | Home · Search · Saved · Account for everyone; Account becomes **Dashboard** for a business, with a dot for new requests. Saved shows a count. The menu keeps the secondary links. **One deliberate difference:** on a business or product page the contact bar (A2) takes the bottom nav's place, so two bars do not cover the screen. |

## B. Clarity and wording

| Item | Status | Notes |
|---|---|---|
| B1 One vocabulary | 🟡 | Business / Freelancer / Customer / Request / Listing across public pages, both dashboards, sign-up, JavaScript, emails and the admin labels that were touched. Business dashboard says **Customer requests**. "See all all talent" is gone. WhatsApp opens with the specified messages; login sub-text as specified. **Missing:** some older admin screens still say "provider" here and there, and internal names in code (provider, inquiry, lead) were left alone on purpose. |
| B2 Plain language | 🟡 | Rewritten: home, Explore, Shop, requests board, listing and product pages, quote/message forms, Get matched, sign-up, log-in, Help, dashboards' key screens. Every form error says what to do ("Enter a phone number like 0772 123 456"). **Missing:** Terms, Privacy, Listing rules, Safety and About were not rewritten (they need the owner's or a lawyer's review anyway). |
| B3 No empty "popular" places | ✅ | Home and footer Popular categories and Popular searches come from live listings, busiest first. Get matched hides empty categories behind "Show all categories" (a native toggle). Empty category pages keep their helpful empty state (now with "Post what you need"). |
| B4 No dead-end searches | ✅ | "No businesses found for 'plumer' in Gulu", **Did you mean "plumber"?**, the 3 closest categories, Try all of Uganda, and **Post what you need** (pre-filled: "Looking for plumber in Gulu", town selected; log-in returns to it). Search keywords per category (plumber → Home Repairs, mc → DJs, saloon → Beauty, …) are seeded and editable in **Admin → Categories**; a subcategory matches its parent's. |
| B5 Navigation | ✅ | Explore · Categories · Shop · Post a request · Help, then Log in / **List your business**; Work photos, What customers need, Get matched, Saved, Safety, About under **More**. New `/categories` page. Breadcrumbs on every page (and as structured data); one H1 per page. |

## C. Data, content and polish

| Item | Status | Notes |
|---|---|---|
| C1 Seed and demo data | 🟡 | No seeded business shows `kopii.online` as its website. All six demo businesses have opening hours; two have a street for Get directions. Each business has photos of its own: 11 crops cut from each business's own seed photo, so no picture appears under two businesses (the coffee photo was under three). Existing databases are fixed by `Seeder::refreshDemoListings()` (touches only demo listings that still show bundled images). Products without a photo show a clean category illustration with the product name. **Partly:** 3 of the 8 demo products have photos (only photos of the seller's own work were used); the other 5 show the illustration. New product photos need real images. |
| C2 Footer copyright | ✅ | "© 2026 Kopii Online Uganda" (current year). |
| C3 Listing page additions | ✅ | Save (heart) and Share (phone share sheet, else WhatsApp share + Copy link; the WhatsApp link works without JavaScript). "Open now · Closes 6pm" / "Closed · Opens 8am tomorrow" and the full hours table. Get directions (Google Maps link); **Show map** loads a map only when tapped (no map script on page load). "Listing last updated {date}". |
| C4 Profile strength | ✅ | "Your listing: N% ready" with a to-do list and one-tap links: logo, 3+ work photos, prices, opening hours, location, reply within a day (shows how many requests are waiting over a day). The reasons are phrased as advice; Kopii has no data yet to back "2× more requests". |
| C5 Accessibility | 🟡 | axe-core finds 0 WCAG 2.0–2.2 A/AA violations on 21 public, sign-up and dashboard pages (it found one, a star rating label without a role, now fixed). Empty headings: none; heading order fixed (footer headings are H2). Work photos get an optional **Describe this photo** (alt text, falls back to the title); decorative images have `alt=""`. With JavaScript, forms use `novalidate` and their own messages (aria-invalid, aria-describedby, announced in a live region, focus to the first problem); without it the browser's checks remain. Search boxes have visible labels. Dialogs and the filter sheet trap focus, close on Esc and return focus. Reduced motion and Data saver turn animation off. 200% text: no sideways scrolling on any tested page at 1280px; at 360px wide every tested page except the listing page passes (it overflows by 14px, a 180px-wide equivalent layout). **Not done:** a hand keyboard-only run through a quote request and a business sign-up (the parts were checked separately: native dialogs, focus moves, all controls are real buttons/links/inputs); a Lighthouse score (Lighthouse is not installed here; axe-core was used instead). Contrast was checked by axe (color-contrast rule) rather than by hand. |
| C6 Performance | 🟡 | Responsive WebP + JPEG copies at 320/640/1024/1600px made at upload (and for existing photos by `bin/build-assets.php`), served with `<picture>`, `srcset`/`sizes`, width and height; first visible photo `fetchpriority="high"`, the rest lazy. On phones result cards show one photo instead of three, and below-the-fold sections use `content-visibility` so their photos wait. Logo: 9.6KB WebP instead of the 55.6KB PNG (**not** SVG: the logo is a raster image). CSS 152KB → 114KB minified (20.5KB gzipped), JS 56KB → 41KB (10.9KB gzipped). Year-long immutable caching for versioned CSS/JS/fonts. **Data saver** (footer and account page): cookie, 320px photos only, no animation. Targets: home under 400KB ✅ (199KB), CLS under 0.1 ✅ (0.000 on Home, Explore and Product; 0.061 on the business page), LCP under 2.5s 🟡 (met in one Home run, 2.16s; medians here are 3.2–4.4s, and this single-threaded local server makes them pessimistic: check with Lighthouse on the live server). |

### Performance (C6)

Measured in headless Chrome as a phone (360×740, 2× screen) on **Slow 4G** (562.5ms RTT, 1.44 Mbps down) with **4× CPU slowdown**, cache empty, logged out. Text files are gzipped as `mod_deflate` does on the live server (a small router does it for the local PHP server). "Before" is commit `4b72209` (main); "after" is this branch. Each figure is the **median of 3 runs**.

| Page | Transferred before → after | LCP before → after | CLS before → after |
|---|---|---|---|
| Home | 914 KB → **199 KB** | 6.66 s → **3.15 s** | 0.000 → 0.000 |
| Explore | 897 KB → **201 KB** | 4.47 s → **4.26 s** | 0.000 → 0.000 |
| Business page | 701 KB → **282 KB** | 5.70 s → **4.36 s** | 0.000 → 0.061 |
| Product page | 329 KB → **182 KB** | 4.47 s → **4.26 s** | 0.000 → 0.000 |

All runs, per page (LCP, seconds): Home before 3.72/7.36/6.66, after 4.98/2.16/3.15; Explore before 5.4/4.18/4.47, after 4.26/3.82/4.98; Business page before 5.69/6.15/5.7, after 4.36/4.22/4.36; Product page before 3.96/4.47/5.78, after 4.26/4.42/3.69.

Honest caveats: PHP's built-in server answers **one request at a time**, so photos, CSS and the page queue behind each other in a way a real server does not; LCP figures here are pessimistic and varied by up to ±1.5s between identical runs, which is why medians are given. Transfer sizes are exact and do not depend on that.

Business page CLS: the first final run gave **0.217**. When DM Sans loaded, the long last breadcrumb (the business name) wrapped onto a second line and pushed the whole page down. Breadcrumbs now stay on one line, and the current page's name is cut with "…" (the full name is the heading just below); that page was then measured again (3 runs, figures above). What remains, **0.061**, is one fact in the profile header that is a little wider in DM Sans than in its size-matched Arial fallback and wraps when the font arrives. That is under the 0.1 target, but not 0. To check on the live server: Chrome DevTools → Lighthouse (mobile) on Home, Explore, a listing and a product.

## E. "Easy for anyone"

| Item | Status | Notes |
|---|---|---|
| E1 Phone-first accounts | ✅ | Sign up and log in with a Ugandan mobile; email optional. Accepts 0772…, 772…, +256772…, 256772…, spaces and dashes; stores +2567XXXXXXXX (existing accounts normalised by migration v11). SMS code (6 digits, hashed, 10 minutes, 5 tries, rate limits per number and per connection) confirms the phone **before** the account exists. Log in with password (phone or email in one box) or with an SMS code. Forgot password by SMS or email. `SmsProvider` interface: `LogSmsProvider` (storage/sms.log), an Africa's Talking adapter and an EgoSMS stub, chosen in env.php, no keys in code. Phone-only accounts get a placeholder address on a reserved `.invalid` domain (the email column is required and unique); it is never shown or mailed. A number changed on the account page is no longer "confirmed". **Needs:** real gateway keys; the Africa's Talking adapter is untested against a live account. |
| E2 3-step business sign-up | ✅ | You (name, phone + code, password, optional email) → Your business (Freelancer/Business cards, name, category picker with icons that filters by typing and by keywords, town) → Show customers (one line, optional photo from camera or gallery). Progress bar "Step n of 3", progress saved in the session and as a draft on the phone, "What happens next" screen ("We'll check your listing within 1 working day. We'll SMS you when it's live."). Every step is a plain form post. |
| E3 Guided help | ✅ | Examples under non-obvious fields. "How does this work?" 3-step explainer on Explore, Get matched, the requests board and business sign-up. Floating **Help** on wider screens (WhatsApp from config, questions, Report a problem); on phones the same links are in the menu and footer. Help page grouped into I'm looking for something / I run a business / Safety & payments, with a search box (server-side and live). |
| E4 Language-ready | 🟡 | `__('key')` helper and `app/lang/en.php`; language switcher in the footer and account page; empty Luganda (`lg.php`) and Kiswahili (`sw.php`) files that fall back to English; adding a language needs no code. UGX shown as "UGX 450,000" everywhere; inputs accept "450k", "1.5m", "450,000", "UGX 450,000". **Missing:** only the layout (menu, footer, bottom nav, Help, tray) and the shared contact bar, safety line, Verified tip and Save/Share use translation keys. Page bodies, forms, dashboards, admin and emails are still English text in the templates; moving them is mechanical but large (every view). |
| E5 Visible trust | ✅ | Verified badge with tap/hover explanation. The safety line wherever money is discussed (listing, product, quote and request forms, Get matched, confirmation). After a request: "Request sent to {Business}. They usually reply {response time}.", SMS copy (max 3 a day per number) plus the email copy, "Also message them on WhatsApp", "See similar businesses". |
| E6 Saved and recent without an account | ✅ | Saved businesses and products in localStorage (try/catch), merged into the account after log-in and kept there (`saved_items`), so they follow the person to another phone. The old Compare shortlist uses the same list (comparison is on the Saved page). Recently viewed on the Saved page. |
| E7 Customer account area | ✅ | My requests with status Sent → Seen by the business → Replied (or Booked); businesses mark them by opening Customer requests and choosing Replied. Saved; My posted requests and offers (existing); Settings: phone, email, password, language, data saver, notifications, delete account. |
| E8 Notifications | ✅ | `notifications` table, bell with unread count, `/notifications`. Business: new request, listing approved / sent back, new review. Customer: request seen / replied, new offer on a posted request. Copies by SMS (SmsProvider) and email (Mailer), each switchable per person; in-app always on. |

## 3. Launch readiness

| Item | Status | Notes |
|---|---|---|
| 1 Demo logins only locally | ✅ | Shown only with `app_env = local` (already so; kept). |
| 2 Installer refuses once installed | ✅ | Already so; DEPLOY.md says to delete it and the go-live checklist flags it. |
| 3 Force demo admin password change | ✅ | On a live site, an admin logging in with the documented demo password (or an account marked `must_change_password`) can only use the account page until it is changed; demo passwords are refused as new ones. |
| 4 support_email, support_whatsapp | ✅ | In env.php (installer and example); used by Help, the Help page, the footer and the menu; checked by the go-live list. |
| 5 Backups | ✅ | Cron documented (README, DEPLOY.md), newest 14 kept (existed). **Restore guide** in OWNER-GUIDE.md, **tested**: backup made, restored into a fresh copy, site/listing/photo/search/shop came back (SQLite; MySQL import not tested here). |
| 6 Analytics | ✅ | Config-driven Plausible or GA4 (existed), CSP-compatible, GA4 only after cookie consent; docs say the owner's account must own it. |
| 7 Search Console | ✅ | Verification setting (existed); robots.txt and sitemap.xml list listings, categories (now /categories too), products and open requests. |
| 8 MySQL | 🟡 | Schema and migrations written for MySQL 8 / MariaDB 10.6 and SQLite (v8–v11 add columns and tables idempotently; named parameters are never reused). **Not tested on MySQL**: no MySQL server was available. Test on a MySQL copy before launch. |
| 9 Structured data | ✅ | LocalBusiness (with hours, address, rating) on listings, Product + Offer (UGX) on products, BreadcrumbList on every public page, Organization + WebSite + SearchAction on the home page. |

---

## New settings, files and jobs

**env.php:** `app_key`, `support_whatsapp`, `sms` (`driver` = log / africastalking / egosms + keys). See `app/config/env.example.php`.

**Run after every deploy:** `php bin/build-assets.php` (photo sizes, minified CSS/JS, WebP logo). Its outputs are not committed (`uploads/seed/v/`, `assets/css/app.min.css`, `assets/js/app.min.js`).

**Cron:** unchanged: the nightly `php bin/backup.php` (see DEPLOY.md).

**Database (migrations v8–v11, automatic):** `categories.keywords`, `portfolio_items.alt_text`, tables `saved_items`, `sms_codes`, `notifications`; `users.phone_verified_at`, `notify_email`, `notify_sms`, `language`, `must_change_password`; `inquiries.seen_at`, `replied_at`; demo listings refreshed; phone numbers normalised.

**New routes:** `/categories`, `/saved` (+ `/saved/sync`), `/request-sent`, `/notifications`, `/register/customer` (POST), `/register/business` (3 steps, `/done`), `/register/verify`, `/login/code`, `/forgot-password/phone`, `/reset-password/phone`, `/settings/data-saver`, `/settings/language`, `/account/notifications`. All old URLs still work (`POST /register` from old forms is handled).

**New files:** `app/core/Sms.php`, `app/core/Lang.php`, `app/lang/{en,lg,sw}.php`, `app/models/{SavedModel,SmsCodeModel,NotificationModel}.php`, `app/controllers/{SignupController,PhoneLoginController,SavedController,SettingsController}.php`, `bin/build-assets.php`, partials (filter bar, no results, contact bar, save/share, Verified badge, safety line, how it works, wizard progress, …), `docs/DEPLOY.md`.

**New dependencies:** none.

## How it was tested

- **Screen sizes:** 360×740 (all measurements), 768, 1280×800; 390 and 1440 spot-checked. No sideways scrolling on any tested page.
- **Flows (curl, no JavaScript):** 1 "plumber" in Gulu → suggestions (Did you mean, Home Repairs) → Post what you need pre-filled; after flow 3 approval the same search finds 1 business. 2 quote request → confirmation → SMS copy → in the business's Customer requests. 3 business signs up by phone (code from sms.log), 3 steps, "waiting for approval", admin approves, listing live, "is live" SMS. 4 customer logs in by phone, sees Sent → Seen → Replied, bell shows 2 unread, logs out. 5 admin edits a category's description and keywords → shown on the category page and found by search.
- **JavaScript (headless Chrome):** live filters, sheet, chips, Filters count, quote dialog from the contact bar, Save, Verified tip, package pre-select, form validation; re-run with the minified script.
- **Regression:** 62 pages (all admin tabs, both dashboards' tabs, every public page) with no errors or PHP warnings; Get matched, reviews, Report this listing, Compare (via Saved) and the work gallery still work.
- **Accessibility:** axe-core 4.10 (WCAG 2.0/2.1/2.2 A and AA) on 26 pages.

## What could not be done or tested, and what is needed

1. **SMS gateway:** needs an Africa's Talking (or EgoSMS) account in Kopii's name and its keys in env.php; then test with "Log in with an SMS code". The EgoSMS adapter must be written if that gateway is chosen.
2. **MySQL / MariaDB:** needs a MySQL 8 or MariaDB 10.6 copy (a subdomain) to run the five flows once before launch.
3. **Live performance check:** Lighthouse (mobile) on the live server, where requests are served in parallel and gzip is real.
4. **Translations:** Luganda and Kiswahili text (a translator), and moving page bodies and emails into `app/lang` (E4).
5. **Hand keyboard-only run** of a quote request and a business sign-up, and a screen-reader pass (NVDA/TalkBack).
6. **Analytics / Search Console:** need the owner's Google (or Plausible) account.
7. **Product photos:** 5 demo products use the illustrated placeholder; real photos are needed for them.
8. **Legal:** Terms and Privacy need a lawyer, now also covering phone numbers and SMS.
