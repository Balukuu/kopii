# Kopii — Owner's Guide

For the Kopii owner and team: how to run the marketplace day to day. No technical knowledge needed. Sign in at **kopii.online/login** with your administrator account; you land on **Admin → Overview**.

---

## Every day (10 minutes)

1. **Overview → Listings to approve.** Open each listing, oldest first.
   - It is a real business, the phone number works, the description is honest and in the right category, the photos are their own, and nothing breaks the listing rules (kopii.online/listing-rules)? Press **Approve and publish**. The owner gets an email and the listing is public.
   - Something missing or wrong? Write exactly what to change in **What needs to change** and press **Send back for changes**. The owner sees your note on their dashboard and by email, fixes it and sends it back; it returns to your queue.
2. **Inbox.** Contact messages and reports about listings. Deal with each one, then press **Mark as dealt with** (add a note for the team).
3. **Reviews.** Approve genuine reviews; delete fake or abusive ones.

## Every week

- **Listings → Verified: Not verified.** Call or WhatsApp a few businesses, look at their photos and prices, and tick the three checks to give the **Verified** badge. Only verify what you actually checked: the site tells customers what the badge means.
- **Reports.** See sign-ups, enquiries and the busiest categories. **Download CSV** opens in Excel or Google Sheets.
- **Categories.** Add categories and subcategories as the marketplace grows (for example *Plumbing* under *Home Repairs*). Give each one a short **description**: it is shown at the top of the category page and helps Google.

## Paid plans and Featured spots

Kopii does not take payments online yet. When a business pays you (for example by Mobile Money):

1. Open its listing in **Listings**, card **Plan and featuring**.
2. Choose the plan (or a Featured end date), and type the Mobile Money transaction ID in **Payment reference**.
3. Save. The owner is emailed and the payment reference is kept in **Activity**.

Featured listings are shown first and always carry a gold **Featured** label. Change prices and plans under **Plans & fees**.

## Your team

Give staff only the access they need: **Users → find the person → Manage → Role**.

- **Moderator**: approves and verifies listings, moderates products, opportunities and reviews, manages categories, answers the inbox.
- **Support**: answers the inbox, looks up accounts, resends confirmation emails.
- **Administrator**: everything, including money (plans, Featured), suspending accounts and roles. Keep this to as few people as possible.

When someone leaves, change their role back to *Customer*. Everything each person does is recorded under **Activity**.

## When something goes wrong

- **A listing breaks the rules after going live:** open it and press **Pause listing** with the reason (the owner is emailed). **Make it live again** when fixed.
- **An account is abusive or fraudulent:** **Users → Manage → Suspend** with a reason. They are signed out at once and their listing is hidden.
- **Someone cannot sign in:** they can use *Forgot your password?*. If they never confirmed their email, **Users → Manage → Resend confirmation email**.

## What you own and must keep

The brief requires that Kopii, not a developer, controls these. Make sure each is in the owner's name and that you have the passwords:

- the domain (kopii.online) and the hosting / cPanel account;
- the administrator account on the site;
- the Google account used for Google Analytics (or the Plausible account) and Google Search Console;
- the email address used as `support_email`;
- later, the payment-provider account.

## Backups

The site makes a backup every night (database, photos and settings) and keeps the last 14, in cPanel → File Manager → `storage/backups`. **Once a month, download the newest one to your own computer or cloud drive.** The Overview's *Is the site ready to go live?* panel turns red if backups stop. Restoring is described in the README, section *Backups and restoring*; ask your developer to do it with you once so you know it works.

## What customers and businesses see

- **Help & FAQs**: kopii.online/help (questions are in `app/config/faqs.php`; a developer can change them).
- **Listing rules**: kopii.online/listing-rules. **Terms**, **Privacy** and **Safety tips** are linked in the footer.
- Have a lawyer read the Terms and Privacy Policy before launch, and check whether Kopii must register with Uganda's Personal Data Protection Office.

## Not built yet (later phases)

Online booking, ordering, payments and commission are planned for later phases and are **not** working yet. Do not advertise them until they are built and tested end to end.
