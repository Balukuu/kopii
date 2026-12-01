<?php
defined('KOPII_APP') or exit('Direct access denied.');

/**
 * Kopii Production Configuration Template (cPanel / LiteSpeed MySQL)
 *
 * Copy this file to `app/config/env.php` OR simply run `/install.php` in your browser
 * on your LiteSpeed / cPanel host to generate `app/config/env.php` automatically.
 */
return [
    'app_name'  => 'Kopii',
    'app_url'   => 'https://kopii.online', // No trailing slash; leave '' for auto-detection
    'app_env'   => 'production',           // 'production' or 'local'
    'timezone'  => 'Africa/Kampala',

    // Behind Cloudflare or another proxy, every visitor looks like the proxy's address, which breaks
    // per-visitor rate limiting. Name the header your proxy sets (for Cloudflare: 'HTTP_CF_CONNECTING_IP').
    // Leave empty if visitors connect directly. Only set it if a proxy really overwrites that header.
    'trusted_ip_header' => '',

    // Browser protections sent on every page (see send_security_headers() in app/core/Helpers.php).
    // 'csp': true enforces the Content-Security-Policy (scripts only from this site). Use 'report-only'
    // to log would-be violations in the browser console without blocking anything, e.g. while trying a
    // new third-party script, or false to switch it off.
    // 'hsts_max_age': seconds browsers must insist on HTTPS for this domain (default 180 days). It is
    // only sent on a live site reached over HTTPS. 0 turns it off. Because browsers remember it, if
    // HTTPS ever breaks set this to 0 and wait out the old value before relying on plain HTTP.
    'csp'          => true,
    'hsts_max_age' => 15552000,

    // The team's address. It is shown on the Contact page and in the Terms and Privacy Policy, named in
    // emails about a paused listing or suspended account, and it is where contact messages and "report
    // this listing" reports are emailed. Leave '' to email every administrator instead (messages are
    // always kept in Admin > Inbox either way).
    'support_email' => '',

    // Visitor statistics. Create the analytics account under the Kopii owner's own email, not a developer's.
    // Leave null for none. Two options:
    //   ['provider' => 'plausible', 'domain' => 'kopii.online']
    //       Cookieless, no consent banner needed (paid service; 'script' may point at a self-hosted copy).
    //   ['provider' => 'ga4', 'id' => 'G-XXXXXXXXXX']
    //       Google Analytics 4 (free). It sets cookies, so it only loads after a visitor accepts the
    //       cookie banner the site then shows. The Privacy Policy and the security policy adjust by themselves.
    // Analytics never runs on a local copy, in the admin console or on dashboards.
    'analytics' => null,

    // Google Search Console: the code from the "HTML tag" verification method (only the content="..."
    // value). Add the property under the Kopii owner's Google account, then submit /sitemap.xml there.
    'search_console' => '',

    // A long random secret (the installer writes one). Used to protect SMS codes in the database.
    'app_key' => 'CHANGE_ME_64_RANDOM_CHARACTERS',

    // Kopii's own contacts, used by the Help button, the Help and Contact pages and system messages.
    // support_whatsapp: a Ugandan number like +256772123456 (leave empty to hide the WhatsApp option).
    'support_email'    => 'support@kopii.online',
    'support_whatsapp' => '',

    // Text messages (sign-up codes, "your listing is live", new-request alerts). See app/core/Sms.php.
    //   ['driver' => 'log']   write to storage/sms.log only. On a live site this switches phone codes OFF.
    //   ['driver' => 'africastalking', 'username' => '...', 'api_key' => '...', 'sender_id' => 'KOPII']
    //   ['driver' => 'egosms', ...]   (adapter still a stub)
    'sms' => ['driver' => 'log'],

    // Outbound email (lead alerts to providers, password resets).
    // 'mail' uses PHP's mail() — the normal choice on cPanel. Use a From address on your own
    // domain and enable SPF + DKIM in cPanel → Email Deliverability so messages reach inboxes.
    // 'log' writes emails to storage/mail.log instead of sending (this is the default for app_env 'local').
    'mail' => [
        'driver'          => 'mail',
        'from_email'      => 'no-reply@kopii.online',
        'from_name'       => 'Kopii',
        'envelope_sender' => true,
    ],

    // Database connection: 'mysql' for cPanel/LiteSpeed production, 'sqlite' for local zero-config dev
    'db' => [
        'driver'   => 'mysql',
        'host'     => 'localhost',
        'port'     => 3306,
        'database' => 'cpaneluser_kopii',
        'username' => 'cpaneluser_kopii',
        'password' => 'CHANGE_ME_STRONG_PASSWORD',
        'charset'  => 'utf8mb4',
    ],
];
