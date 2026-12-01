# Kopii — Owner's Guide

For the Kopii owner and team: how to run the marketplace day to day. No technical knowledge needed. Log in at **kopii.online/login** with your administrator account (your phone number or email, and your password). You land on **Admin → Overview**.

---

## Every day (10 minutes)

1. **Overview → Listings to approve.** Open each listing, oldest first.
   - Is it a real business, does the phone number work, is the description honest and in the right category, are the photos their own, and does nothing break the [listing rules](https://kopii.online/listing-rules)? Press **Approve and publish**. The owner gets an SMS (if an SMS gateway is set up), an email (if they gave one) and a notification in the app, and the listing is public.
   - Something missing or wrong? Write exactly what to change in **What needs to change** and press **Send back for changes**. The owner sees your note on their dashboard, fixes it and sends it back; it returns to your queue.
   - New businesses sign up in three short steps, so a new listing often has only one photo and no prices yet. That is fine to approve if it is real; the owner's dashboard shows them a checklist to finish it.
2. **Inbox.** Contact messages and reports about listings. Deal with each one, then press **Mark as dealt with** (add a note for the team).
3. **Reviews.** Approve genuine reviews; delete fake or abusive ones.

## Every week

- **Listings → Verified: Not verified.** Call or WhatsApp a few businesses, look at their photos and prices, and tick the three checks to give the **Verified** badge. Only verify what you actually checked: the site tells customers what the badge means. **Thin portfolio** shows the listings with fewer than 3 photos first.
- **Reports.** See sign-ups, requests and the busiest categories. **Download CSV** opens in Excel or Google Sheets.

## Categories, descriptions and search keywords

**Admin → Categories.**

- **Add** a category or a subcategory (for example *Plumbing* under *Home Repairs & Maintenance*). Its web address is made from the first name and never changes.
- **Description:** one or two sentences shown at the top of the category page (and to Google).
- **Search keywords:** the words people type that should find this category, separated by commas. Put everyday words and common misspellings here, for example `plumber, fundi, leaking pipe` or `salon, saloon, braids`. A search for any of them finds the businesses in that category, and a search that finds nothing suggests this category. A subcategory also matches its parent's keywords.
- Try it: search for one of your new keywords on the site. The change is live at once.
- A category that is in use cannot be deleted; move its businesses first.
- "Popular categories" on the home page and in the footer show only categories that have live businesses, busiest first, so they update by themselves.

## Featuring a business

Kopii does not take payments online yet. When a business pays you (for example by Mobile Money):

1. Open its listing in **Listings**, card **Plan and featuring**.
2. Choose the plan or a **Featured** end date, and type the Mobile Money transaction ID in **Payment reference**.
3. Save. The owner is emailed and the payment reference is kept in **Activity**.

Featured listings are shown first and always carry a gold **Featured** label. They stop being featured on the end date by themselves. Change prices and plans under **Plans & fees**.

## Handling reports

Reports come from **Report this listing** on business, product and request pages, and from **Report a problem** in Help. They land in **Inbox**.

1. Open the link to see the page that was reported.
2. Decide:
   - **Not a problem:** mark it dealt with and write why.
   - **A listing breaks the rules:** open its admin page and press **Pause listing** with the reason (the owner is told). **Make it live again** when it is fixed.
   - **A product or request:** **Products** or **Opportunities** → **Hide** with a reason (emailed to the owner), or **Reinstate**.
   - **Fraud or abuse:** **Users → Manage → Suspend** with a reason. They are logged out at once and everything they listed is hidden.
3. Mark the report as dealt with and add a short note. Everything is kept in **Activity**.

Kopii cannot get money back for anyone: payments do not go through Kopii. The site says so wherever money is mentioned.

## Changing the support WhatsApp number and email

These are in the site's settings file, `app/config/env.php` (cPanel → File Manager → `app/config` → `env.php` → Edit):

```php
'support_email'    => 'support@kopii.online',
'support_whatsapp' => '+256772123456',
```

Use a Ugandan number in any form (`0772 123 456` works too). Save the file. The Help button, the Help page and the footer then offer **Chat with Kopii on WhatsApp**; leave it empty (`''`) to hide that option. **Admin → Overview → Is the site ready to go live?** shows whether both are set.

## Text messages (SMS)

Phone sign-up codes, "your listing is live" and new-request alerts are sent by SMS through a gateway such as Africa's Talking. The gateway account must be in Kopii's name. Its keys go in `env.php` (see *DEPLOY.md*); never send them by chat or email. Until a gateway is set up, people can still sign up and log in with a password, but their phone numbers are not confirmed and no SMS is sent. The go-live checklist warns you about this.

## Backups

The site makes a backup every night (database, photos and settings) and keeps the newest 14, in cPanel → File Manager → `storage/backups`. **Once a month, download the newest one to your own computer or cloud drive.** The Overview's *Is the site ready to go live?* panel turns red if backups stop.

**Run a backup now:** cPanel → Terminal (or ask your developer): `php bin/backup.php`.

### Restoring from a backup

Do this with your developer the first time, so you both know it works. It was tested on 1 December 2026: a backup was made, restored into a fresh copy of the site, and the businesses, photos, search and shop all came back.

1. Download the backup archive (`kopii-backup-YYYYMMDD-HHMMSS.zip`) and unzip it on your computer. Inside is `RESTORE.txt` with the same steps.
2. **Database:** cPanel → phpMyAdmin → choose the Kopii database → **Import** → choose `database.sql` → **Go**. (On a developer's own copy there is `kopii.sqlite` instead: put it in the `storage/` folder.)
3. **Photos:** upload the `uploads/` folder back over the site's `uploads/` folder (File Manager → Upload, or extract the zip on the server).
4. **Settings:** put `env.php` back in `app/config/` (only if it was lost).
5. Run `php bin/build-assets.php` (it remakes the photo sizes phones use).
6. Open the site, log in as an administrator, and check the Overview.

## Adding a translation (Luganda, Swahili, ...)

The site's words for the menus, footer, buttons and messages are in `app/lang/`:

- `en.php` — English, complete. Every other language falls back to English for anything it does not have.
- `lg.php` — Luganda, `sw.php` — Kiswahili: ready, not translated yet.

To translate:

1. Open `app/lang/en.php` and copy the lines you want to translate into `lg.php` (or `sw.php`), inside the `return [ ... ];`.
2. Change only the text on the right. Keep the key on the left and any word starting with `:` (like `:n` or `:town`) exactly as it is.
3. Save and upload. Visitors pick the language at the bottom of any page.

To add another language, copy `en.php` to a new two-letter file (two or three letters, for example `ach.php` for Acholi), change `'language.name'` to the language's own name, and translate. No code changes are needed.

Not every page uses these files yet: see *CHANGELOG-UX.md* (E4) for which pages are still English-only.

## Your team

Give staff only the access they need: **Users → find the person → Manage → Role**.

- **Moderator**: approves and verifies listings, moderates products, requests and reviews, manages categories, answers the inbox.
- **Support**: answers the inbox, looks up accounts, resends confirmation emails.
- **Administrator**: everything, including money (plans, Featured), suspending accounts and roles. Keep this to as few people as possible.

When someone leaves, change their role back to *Customer*. Everything each person does is recorded under **Activity**.

## When something goes wrong

- **Someone cannot log in:** they can use **Forgot password?** (a code by SMS, or a link by email), or **Log in with an SMS code**. If they never confirmed their email, **Users → Manage → Resend confirmation email**.
- **Customers say a business never replies:** the business's dashboard shows "Reply to requests within a day" as a to-do. You can remind them, or pause the listing if it is abandoned.

## What you own and must keep

Make sure each of these is in Kopii's name (not a developer's) and that you have the passwords:

- the domain (kopii.online) and the hosting / cPanel account;
- the administrator account on the site (change the demo password: the site forces this on a live server);
- the SMS gateway account (Africa's Talking or EgoSMS);
- the Google account used for Google Analytics (or the Plausible account) and Google Search Console;
- the email address used as `support_email`, and the WhatsApp number used as `support_whatsapp`;
- later, the payment-provider account.

## What customers and businesses see

- **Help**: kopii.online/help (the questions are in `app/config/faqs.php`; a developer can change them).
- **Listing rules**: kopii.online/listing-rules. **Terms**, **Privacy** and **Safety tips** are linked in the footer.
- Have a lawyer read the Terms and Privacy Policy before launch, and check whether Kopii must register with Uganda's Personal Data Protection Office (phone numbers are personal data).

## Not built yet (later phases)

Online booking, ordering, payments and commission are planned for later phases and are **not** working yet. The site says "Kopii doesn't take payments yet" wherever money is discussed. Do not advertise them until they are built and tested end to end.
