<?php
defined('KOPII_APP') or exit('Direct access denied.');

/**
 * HTML-escape output safely.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Runtime configuration (the array returned by app/config/env.php, set once from index.php).
 * Dot notation reads nested keys, e.g. app_config('mail.from_email', 'no-reply@example.com').
 */
function app_config_store(?array $set = null): array
{
    static $config = [];
    if ($set !== null) {
        $config = $set;
    }
    return $config;
}

function app_config(string $key, mixed $default = null): mixed
{
    $value = app_config_store();
    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

/**
 * True when running as a local development copy (app_env = local). Used to gate anything that
 * must never reach a live site: demo sign-in shortcuts, detailed error pages, mail written to a log.
 */
function app_is_local(): bool
{
    return app_config('app_env', 'production') === 'local';
}

/**
 * The visitor's IP address, for rate limiting.
 *
 * Only REMOTE_ADDR is trusted by default. Behind Cloudflare or another proxy every visitor
 * appears to come from the proxy, so name the header the proxy sets in app/config/env.php, e.g.
 * 'trusted_ip_header' => 'HTTP_CF_CONNECTING_IP'. Do not set it unless a proxy really overwrites
 * that header, because otherwise visitors could choose their own IP.
 */
function client_ip(): string
{
    $header = (string) app_config('trusted_ip_header', '');
    if ($header !== '' && preg_match('/^HTTP_[A-Z0-9_]+$/', $header) && !empty($_SERVER[$header])) {
        $candidate = trim(explode(',', (string) $_SERVER[$header])[0]);
        if (filter_var($candidate, FILTER_VALIDATE_IP)) {
            return $candidate;
        }
    }

    $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '0.0.0.0';
}

/**
 * The message to show a visitor for a caught exception. Messages written for visitors
 * (UserFacingException) pass through; anything else (database errors, file paths, bugs) is
 * logged for the site owner and replaced by a generic sentence so internals are never exposed.
 */
function report_exception(Throwable $e, string $fallback = 'Something went wrong on our side. Please try again in a moment.'): string
{
    if ($e instanceof UserFacingException) {
        return $e->getMessage();
    }
    error_log('[Kopii] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    return $fallback;
}

/** Number of digits in a phone number as typed ("+256 772 123 456" => 12). */
function phone_digit_count(string $raw): int
{
    return strlen((string) preg_replace('/\D+/', '', $raw));
}

/** Character count that is correct for non-ASCII text. */
function text_length(string $text): int
{
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
}

/**
 * Cut text to at most $max characters (correct for non-ASCII text), adding "…" when it was cut.
 * Whitespace runs collapse to single spaces, so it is also fit for a one-line summary.
 */
function text_excerpt(string $text, int $max): string
{
    $text = trim((string) preg_replace('/\s+/u', ' ', $text));
    if (text_length($text) <= $max) {
        return $text;
    }
    return function_exists('mb_substr')
        ? rtrim(mb_substr($text, 0, $max - 1, 'UTF-8')) . '…'
        : rtrim(substr($text, 0, $max - 1)) . '…';
}

/**
 * True when the visitor reached us over HTTPS, including behind a TLS-terminating
 * proxy or CDN (Cloudflare, cPanel proxy, load balancers) that forwards plain HTTP to PHP.
 */
function request_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    $forwarded = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    if ($forwarded === 'https') {
        return true;
    }
    return str_contains((string) ($_SERVER['HTTP_CF_VISITOR'] ?? ''), '"scheme":"https"');
}

/**
 * Browser-side defences sent with every page: a Content-Security-Policy, HSTS and a
 * Permissions-Policy. (nosniff, frame and referrer headers come from .htaccess.)
 *
 * The CSP is what limits the damage of an injection bug: scripts may only come from this site, so
 * injected markup cannot run code or load code from elsewhere. Styles still allow inline `style=""`
 * attributes (the views use them). The page font (DM Sans) is self-hosted in assets/fonts, so pages
 * load nothing from other hosts and fonts and styles are limited to this site too.
 *
 * Optional env.php switches:
 *   'csp'           => true (default, enforce) | 'report-only' (log violations in the browser console
 *                      without blocking anything, handy after adding a new third-party script) | false
 *   'hsts_max_age'  => seconds, default 15552000 (180 days); 0 turns HSTS off. Sent only on a live
 *                      site reached over HTTPS. Browsers then refuse plain HTTP for that long, so set
 *                      it to 0 first if HTTPS is ever misconfigured.
 */
/**
 * The analytics set up in app/config/env.php, checked, or null when there is none.
 *
 *   'analytics' => ['provider' => 'plausible', 'domain' => 'kopii.online']
 *       Cookieless (no consent banner needed). 'script' may point at a self-hosted copy.
 *   'analytics' => ['provider' => 'ga4', 'id' => 'G-XXXXXXXXXX']
 *       Google Analytics 4. It sets cookies, so it only loads after the visitor accepts the banner.
 *
 * @return array{provider: string, id: string, domain: string, script: string, origin: string}|null
 */
function analytics_config(): ?array
{
    $cfg = app_config('analytics', null);
    if (!is_array($cfg)) {
        return null;
    }
    $provider = (string) ($cfg['provider'] ?? '');
    if ($provider === 'ga4') {
        $id = strtoupper(trim((string) ($cfg['id'] ?? '')));
        if (!preg_match('/^G-[A-Z0-9]{4,20}$/', $id)) {
            return null;
        }
        return ['provider' => 'ga4', 'id' => $id, 'domain' => '', 'script' => 'https://www.googletagmanager.com/gtag/js?id=' . $id, 'origin' => 'https://www.googletagmanager.com'];
    }
    if ($provider === 'plausible') {
        $script = trim((string) ($cfg['script'] ?? 'https://plausible.io/js/script.js'));
        $parts  = parse_url($script);
        $domain = trim((string) ($cfg['domain'] ?? (parse_url((string) app_config('app_url', ''), PHP_URL_HOST) ?? '')));
        if (($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || $domain === '') {
            return null;
        }
        return ['provider' => 'plausible', 'id' => '', 'domain' => $domain, 'script' => $script, 'origin' => 'https://' . $parts['host']];
    }
    return null;
}

/** Analytics runs on public pages of a live site only: never locally, never in the admin console or dashboards. */
function analytics_active(): bool
{
    return analytics_config() !== null && !app_is_local() && !request_is_private_area();
}

function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }

    // Hosts the configured analytics needs, added to the policy below (nothing when there is none).
    $analytics = analytics_config();
    $extra     = ['script' => '', 'connect' => '', 'img' => ''];
    if ($analytics !== null && $analytics['provider'] === 'ga4') {
        $extra = [
            'script'  => ' https://www.googletagmanager.com',
            'connect' => ' https://*.google-analytics.com https://*.analytics.google.com https://*.googletagmanager.com',
            'img'     => ' https://*.google-analytics.com https://*.googletagmanager.com',
        ];
    } elseif ($analytics !== null) {
        $extra = ['script' => ' ' . $analytics['origin'], 'connect' => ' ' . $analytics['origin'], 'img' => ''];
    }

    $csp = app_config('csp', true);
    if ($csp !== false) {
        $directives = [
            "default-src 'self'",
            "script-src 'self'" . $extra['script'],
            "style-src 'self' 'unsafe-inline'",
            "font-src 'self'",
            "img-src 'self' data:" . $extra['img'],
            "connect-src 'self'" . $extra['connect'],
            // A listing's "Show map" loads Google's map in a frame, only when tapped.
            "frame-src https://www.google.com",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ];
        // Only meaningful (and only safe) where the site really is served over HTTPS.
        if (!app_is_local() && request_is_https()) {
            $directives[] = 'upgrade-insecure-requests';
        }
        $name = $csp === 'report-only' ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
        header($name . ': ' . implode('; ', $directives));
    }

    // Geolocation is allowed for this site only: the "Near me" chip asks the browser (never silently)
    // and uses the answer on the phone itself to pick the nearest town. Nothing else may ask.
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(self)');

    $maxAge = (int) app_config('hsts_max_age', 15552000);
    if ($maxAge > 0 && !app_is_local() && request_is_https()) {
        header('Strict-Transport-Security: max-age=' . $maxAge);
    }
}

/**
 * Compute base path automatically (supports both domain root and subdirectory installs).
 */
function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    // Normalise after dirname(): on Windows dirname('/index.php') returns '\', not '/'.
    $dir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
    $base = ($dir === '' || $dir === '.') ? '' : $dir;
    return $base;
}

/**
 * A filter page's query with some values changed: null or '' removes a key. Values that equal their
 * default (sort=featured, max_price=0, ...) are dropped too, so shared links stay short.
 *
 * @param array<string, mixed> $current  the page's filters as they are now
 * @param array<string, mixed> $changes  what this link changes
 * @param array<string, mixed> $defaults values that mean "no filter"
 */
function query_with(array $current, array $changes = [], array $defaults = []): array
{
    $query = array_merge($current, $changes);
    foreach ($query as $key => $value) {
        if ($value === null || $value === '' || $value === 0 || $value === '0' || $value === false || is_array($value)
            || (array_key_exists($key, $defaults) && (string) $defaults[$key] === (string) $value)) {
            unset($query[$key]);
        }
    }
    return $query;
}

/**
 * True when the page was asked for by app.js to refresh search results in place. The layout is then
 * left out: a phone on a slow connection downloads only the part of the page that changes.
 */
function is_partial_request(): bool
{
    return ($_SERVER['HTTP_X_KOPII_PARTIAL'] ?? '') === '1';
}

/** "1 business", "12 businesses": a count with the right form of its noun. */
function count_noun(int $count, string $singular, string $plural): string
{
    return number_format($count) . ' ' . ($count === 1 ? $singular : $plural);
}

/**
 * Build an application route URL.
 */
function route_url(string $path = '/', array $query = []): string
{
    $clean = '/' . ltrim($path, '/');
    if ($clean !== '/') {
        $clean = rtrim($clean, '/');
    }
    $url = base_path() . ($clean === '/' ? '/' : $clean);
    if (!empty($query)) {
        $filtered = array_filter($query, static fn($v) => $v !== null && $v !== '');
        if (!empty($filtered)) {
            $url .= '?' . http_build_query($filtered);
        }
    }
    return $url;
}

/**
 * Scheme + host (+ port) used when a link must work outside the browser, e.g. inside an email.
 *
 * Prefers the configured `app_url` so a forged Host header can never redirect a
 * password-reset link to another domain; only falls back to the request host when
 * no app_url is configured (local development).
 */
function site_origin(): string
{
    $configured = parse_url((string) app_config('app_url', ''));
    if (is_array($configured) && !empty($configured['scheme']) && !empty($configured['host'])) {
        return strtolower((string) $configured['scheme']) . '://' . $configured['host']
            . (isset($configured['port']) ? ':' . (int) $configured['port'] : '');
    }

    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^[A-Za-z0-9.\-]+(:\d{1,5})?$/', $host)) {
        $host = 'localhost';
    }
    return (request_is_https() ? 'https' : 'http') . '://' . $host;
}

/**
 * Fully-qualified application URL (for emails and sharing).
 */
function absolute_url(string $path = '/', array $query = []): string
{
    return site_origin() . route_url($path, $query);
}

/**
 * The path of this request without the site's folder (when installed in a subfolder) and without the
 * query string, e.g. "/provider/pearl-lens-studios". "/" for the home page.
 */
function request_path(): string
{
    $path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?? '/');
    $base = base_path();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    $path = '/' . ltrim($path, '/');
    if ($path === '/index.php') {
        return '/';
    }
    return $path === '/' ? '/' : rtrim($path, '/');
}

/**
 * The address search engines and link previews should treat as THE address of this page: the request's
 * path on the configured site URL, without tracking or filter parameters. Built on site_origin(), so a
 * forged Host header cannot change it.
 */
function canonical_url(): string
{
    return absolute_url(request_path());
}

/**
 * Pages that must stay out of search results: signed-in areas, the admin console, and the forms
 * that only make sense with a private link or a session.
 */
function request_is_private_area(): bool
{
    $path = request_path();
    foreach (['/admin', '/dashboard', '/account', '/login', '/forgot-password', '/reset-password', '/verify-email', '/hire/brief'] as $prefix) {
        if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
            return true;
        }
    }
    return false;
}

/**
 * A site file's URL with its last-changed time on the end (assets/css/app.css?v=1732450000). The server
 * tells browsers to keep CSS and JavaScript for a week; without this a returning visitor would keep the
 * old styles after an update. The address changes only when the file does, so caching still works.
 */
function versioned_asset_url(string $path): string
{
    $file = KOPII_ROOT . '/' . ltrim($path, '/');
    $time = is_file($file) ? (int) filemtime($file) : 0;
    return asset_url($path) . ($time > 0 ? '?v=' . $time : '');
}

/**
 * The stylesheet and script to serve: the minified copy (bin/build-assets.php) when it exists and is
 * newer than the source, otherwise the source itself. A developer editing app.css sees the change at
 * once; the live site gets the smaller file after each build.
 */
function built_asset_path(string $source, string $minified): string
{
    $src = KOPII_ROOT . '/' . $source;
    $min = KOPII_ROOT . '/' . $minified;
    return is_file($min) && (!is_file($src) || filemtime($min) >= filemtime($src)) ? $minified : $source;
}

function css_asset_path(): string
{
    return built_asset_path('assets/css/app.css', 'assets/css/app.min.css');
}

function js_asset_path(): string
{
    return built_asset_path('assets/js/app.js', 'assets/js/app.min.js');
}

/** The header logo: the small SVG or WebP when there is one, otherwise the PNG. */
function logo_asset_path(): string
{
    foreach (['assets/images/logo-wordmark.svg', 'assets/images/logo-wordmark.webp'] as $candidate) {
        if (is_file(KOPII_ROOT . '/' . $candidate)) {
            return $candidate;
        }
    }
    return 'assets/images/logo-wordmark.png';
}

/**
 * Build a static asset or uploaded media URL.
 */
function asset_url(string $path): string
{
    if ( str_starts_with($path, 'http://') || str_starts_with($path, 'https://') ) {
        return $path;
    }
    return base_path() . '/' . ltrim($path, '/');
}

/**
 * Redirect and terminate.
 */
function redirect_to(string $path, array $query = []): never
{
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        $target = $path;
    } else {
        // "/admin/reviews#waiting" keeps the part after # as a page anchor.
        $fragment = '';
        if (str_contains($path, '#')) {
            [$path, $anchor] = explode('#', $path, 2);
            $anchor   = (string) preg_replace('/[^A-Za-z0-9_-]/', '', $anchor);
            $fragment = $anchor !== '' ? '#' . $anchor : '';
        }
        $target = route_url($path, $query) . $fragment;
    }
    header('Location: ' . $target, true, 302);
    exit;
}

/**
 * Escape a visitor's search text so % and _ match themselves in a `LIKE ... ESCAPE '!'` pattern.
 * `!` is the escape character because the syntax for escaping a backslash differs between MySQL and SQLite.
 */
function like_escape(string $text): string
{
    return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text);
}

/**
 * Format Ugandan Shillings (UGX).
 */
function format_ugx(int|float|string|null $amount): string
{
    $num = (int) ($amount ?? 0);
    if ($num <= 0) {
        return 'Custom Quote';
    }
    return 'UGX ' . number_format($num, 0, '.', ',');
}

/**
 * Read an amount of money the way people type it: "450000", "450,000", "UGX 450,000", "450k",
 * "1.5m", "1,2m", "2 million". Returns whole shillings, or null when there is no number at all.
 */
function parse_ugx(mixed $raw): ?int
{
    $text = strtolower(trim((string) $raw));
    $text = (string) preg_replace('/\b(ugx|ush|shs?|\/=)\b|\/=/', '', $text);
    $text = trim($text);
    if ($text === '') {
        return null;
    }
    if (preg_match('/^(\d+(?:[.,]\d+)?)\s*(k|thousand|m|mn|million|b|bn|billion)$/', $text, $m)) {
        $number = (float) str_replace(',', '.', $m[1]);
        $factor = match ($m[2]) {
            'k', 'thousand' => 1000,
            'm', 'mn', 'million' => 1000000,
            default => 1000000000,
        };
        return (int) round(min($number * $factor, 1000000000000));
    }
    $digits = (string) preg_replace('/\D+/', '', $text);
    return $digits === '' ? null : (int) min((float) $digits, 1000000000000);
}

/** A product's price. 0 means the seller left it open: "Ask for price" (format_ugx() says "Custom Quote", which suits services). */
function product_price(int|float|string|null $amount): string
{
    return (int) ($amount ?? 0) > 0 ? format_ugx($amount) : 'Ask for price';
}

/** An opportunity's budget as one line: "UGX 500,000 – 900,000", "Up to UGX 2,000,000", or "Budget not stated". */
function budget_range(int|string|null $min, int|string|null $max): string
{
    $min = (int) ($min ?? 0);
    $max = (int) ($max ?? 0);
    if ($min > 0 && $max > 0) {
        return $min === $max
            ? format_ugx($min)
            : 'UGX ' . number_format($min, 0, '.', ',') . ' – ' . number_format($max, 0, '.', ',');
    }
    if ($max > 0) {
        return 'Up to ' . format_ugx($max);
    }
    if ($min > 0) {
        return 'From ' . format_ugx($min);
    }
    return 'Budget not stated';
}

/**
 * Availability of a product as [label, badge class] for the shop cards and pages.
 *
 * @return array{0: string, 1: string}
 */
function stock_badge(string $status): array
{
    return match ($status) {
        'low_stock'     => ['Low stock', 'badge-warn'],
        'made_to_order' => ['Made to order', 'badge-type'],
        'out_of_stock'  => ['Out of stock', 'badge-out'],
        default         => ['In stock', 'badge-avail'],
    };
}

/**
 * A Ugandan mobile number in one standard form, +2567XXXXXXXX, from any way people type it:
 * "0772 123 456", "772123456", "+256 772 123 456", "256-772-123-456", "(0772) 123456".
 * Null when it is not a Ugandan mobile number (nine digits after 256, starting with 7).
 */
function normalize_ug_mobile(string $raw): ?string
{
    $digits = (string) preg_replace('/\D+/', '', $raw);
    if (str_starts_with($digits, '00256')) {
        $digits = substr($digits, 2);
    }
    if (strlen($digits) === 10 && str_starts_with($digits, '07')) {
        $digits = '256' . substr($digits, 1);
    } elseif (strlen($digits) === 9 && str_starts_with($digits, '7')) {
        $digits = '256' . $digits;
    }
    return preg_match('/^2567\d{8}$/', $digits) ? '+' . $digits : null;
}

/** Accounts made without an email address get this placeholder (the column is required and unique). */
const PHONE_ONLY_EMAIL_DOMAIN = 'phone.kopii.invalid';

function placeholder_email_for(string $e164): string
{
    return 'ph' . preg_replace('/\D+/', '', $e164) . '@' . PHONE_ONLY_EMAIL_DOMAIN;
}

/** False for the placeholder of a phone-only account: never shown, never emailed. */
function is_real_email(?string $email): bool
{
    $email = strtolower(trim((string) $email));
    return $email !== '' && !str_ends_with($email, '@' . PHONE_ONLY_EMAIL_DOMAIN) && !str_ends_with($email, '.invalid');
}

/** "+256 772 123 456": how a stored +2567XXXXXXXX number is shown. */
function format_ug_mobile(?string $e164): string
{
    $e164 = (string) $e164;
    return preg_match('/^\+256(\d{3})(\d{3})(\d{3})$/', $e164, $m) ? '+256 ' . $m[1] . ' ' . $m[2] . ' ' . $m[3] : $e164;
}

/**
 * Normalize Ugandan phone numbers (+256) for WhatsApp & tel links.
 */
function normalize_ug_phone(string $raw): string
{
    $digits = preg_replace('/\D+/', '', $raw) ?? '';
    if ($digits === '') {
        return '';
    }
    if (str_starts_with($digits, '0') && strlen($digits) === 10) {
        return '256' . substr($digits, 1);
    }
    if (strlen($digits) === 9 && (str_starts_with($digits, '7') || str_starts_with($digits, '3'))) {
        return '256' . $digits;
    }
    return $digits;
}

function display_ug_phone(string $raw): string
{
    $norm = normalize_ug_phone($raw);
    if (strlen($norm) === 12 && str_starts_with($norm, '256')) {
        return '+256 ' . substr($norm, 3, 3) . ' ' . substr($norm, 6, 3) . ' ' . substr($norm, 9, 3);
    }
    return $raw;
}

function whatsapp_url(string $phone, string $message = ''): string
{
    $norm = normalize_ug_phone($phone);
    if ($norm === '') {
        return '#';
    }
    $url = 'https://wa.me/' . $norm;
    if ($message !== '') {
        $url .= '?text=' . rawurlencode($message);
    }
    return $url;
}

/** The message a customer's WhatsApp opens with when they tap WhatsApp on a business. */
function wa_text_business(string $businessName): string
{
    return 'Hi ' . $businessName . ", I found you on Kopii and I'd like to ask about your services.";
}

/** The message a customer's WhatsApp opens with when they ask about a product. */
function wa_text_product(string $businessName, string $productName): string
{
    return 'Hi ' . $businessName . ", I found you on Kopii and I'd like to ask about \"" . $productName . '".';
}

function tel_url(string $phone): string
{
    $norm = normalize_ug_phone($phone);
    return $norm !== '' ? 'tel:+' . $norm : '#';
}

/**
 * Create URL-safe slug.
 */
function slugify(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'provider-' . bin2hex(random_bytes(3));
}

/**
 * Human-readable relative date.
 */
function time_ago(string $datetime): string
{
    $ts = strtotime($datetime);
    if (!$ts) {
        return $datetime;
    }
    $diff = max(1, time() - $ts);
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        $m = (int) floor($diff / 60);
        return $m . ' min' . ($m === 1 ? '' : 's') . ' ago';
    }
    if ($diff < 86400) {
        $h = (int) floor($diff / 3600);
        return $h . ' hr' . ($h === 1 ? '' : 's') . ' ago';
    }
    if ($diff < 2592000) {
        $d = (int) floor($diff / 86400);
        return $d . ' day' . ($d === 1 ? '' : 's') . ' ago';
    }
    return date('M j, Y', $ts);
}

/**
 * Initials avatar fallback text.
 */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $first = isset($parts[0][0]) ? strtoupper($parts[0][0]) : 'K';
    $second = isset($parts[1][0]) ? strtoupper($parts[1][0]) : '';
    return $first . $second;
}

/**
 * CSRF Protection.
 */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    $expected  = (string) ($_SESSION['_csrf_token'] ?? '');
    if ($expected === '' || !hash_equals($expected, $submitted)) {
        http_response_code(419);
        exit('Session expired or invalid security token. Please go back, refresh the page, and try again.');
    }
}

/**
 * Flash Messages & Old Input Persistence.
 */
function flash(string $type, string $message): void
{
    $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return $flashes;
}

function set_old_input(array $data): void
{
    unset($data['password'], $data['new_password'], $data['current_password'], $data['csrf_token']);
    $_SESSION['_old_input'] = $data;
}

function old(string $key, mixed $default = ''): string
{
    return (string) ($_SESSION['_old_input'][$key] ?? $default);
}

function clear_old_input(): void
{
    unset($_SESSION['_old_input']);
}

/**
 * Auth Session Helpers.
 */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user']['id']);
}

function require_auth(): array
{
    if (!is_logged_in()) {
        // Remember where they were going (a page on this site, opened normally), so signing in takes
        // them back there with what they had filled in, e.g. "Post what you need" from a search.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $_SESSION['_intended'] = request_path() . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
        }
        flash('warning', 'Please log in first. It only takes a moment.');
        redirect_to('/login');
    }
    return $_SESSION['user'];
}

/**
 * The page someone was sent away from to log in, once, and only if it is a path on this site
 * (never another site, never the login page itself). Null when there is none.
 */
function pull_intended_url(): ?string
{
    $url = (string) ($_SESSION['_intended'] ?? '');
    unset($_SESSION['_intended']);
    if ($url === '' || !preg_match('#^/(?!/)[A-Za-z0-9/_\-.~%]*(\?[A-Za-z0-9_\-.~%&=+,]*)?$#', $url)
        || preg_match('#^/(login|logout|register|forgot-password|reset-password)#', $url)) {
        return null;
    }
    return $url;
}

/**
 * Kopii staff roles and what each may do in the admin console. "admin" may do everything; the other
 * roles let the owner give a team member only the part of the console they need.
 *
 *   moderator: checks and approves listings, moderates the shop, opportunities and reviews, manages
 *              categories and answers the inbox. Cannot touch plans, fees, Featured spots or accounts.
 *   support:   answers the inbox, looks up accounts and listings and resends confirmation links.
 *              Cannot change anything that is public.
 */
const STAFF_ROLES = [
    'admin'     => ['label' => 'Administrator', 'permissions' => ['*']],
    'moderator' => ['label' => 'Moderator', 'permissions' => [
        'overview', 'listings', 'listings.moderate', 'products', 'opportunities', 'reviews', 'categories', 'inbox', 'activity', 'reports',
    ]],
    'support'   => ['label' => 'Support', 'permissions' => [
        'overview', 'listings', 'users', 'inbox', 'reports',
    ]],
];

function is_staff_role(string $role): bool
{
    return isset(STAFF_ROLES[$role]);
}

/** Whether the signed-in person (or the given role) may use a part of the admin console. */
function staff_can(string $permission, ?string $role = null): bool
{
    $role ??= (string) (current_user()['role'] ?? '');
    $granted = STAFF_ROLES[$role]['permissions'] ?? [];
    return in_array('*', $granted, true) || in_array($permission, $granted, true);
}

/** The signed-in person works for Kopii (any staff role). */
function is_staff(): bool
{
    return is_staff_role((string) (current_user()['role'] ?? ''));
}

/**
 * Stop unless the signed-in person is staff with the given permission. Every admin page and action
 * calls this with the permission it needs; plain require_admin() asks for the overview, which every
 * staff role has.
 */
function require_admin(string $permission = 'overview'): array
{
    $user = require_auth();
    if (!is_staff_role((string) ($user['role'] ?? ''))) {
        http_response_code(403);
        exit('Access restricted to the Kopii team.');
    }
    if (!staff_can($permission, (string) $user['role'])) {
        http_response_code(403);
        View::render('pages/403', ['pageTitle' => 'Not available for your role — Kopii']);
        exit;
    }
    return $user;
}

/**
 * A short, non-reversible tag for an account's current password. The session keeps it, and every
 * request compares it with the database: when the password changes, every session that was opened
 * with the old one stops working. That matters when someone registers an address that is not
 * theirs, stays signed in, and the real owner later takes the account back with a password reset.
 */
function password_fingerprint(string $passwordHash): string
{
    return substr(hash('sha256', 'kopii-session|' . $passwordHash), 0, 32);
}

/** Sign a user in: fresh session id (against session fixation) and the account details the pages need. */
function start_user_session(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'        => (int) $user['id'],
        'full_name' => (string) $user['full_name'],
        'email'     => (string) $user['email'],
        'role'      => (string) $user['role'],
        'pwf'       => password_fingerprint((string) $user['password_hash']),
    ];
}

/**
 * Re-check the signed-in account against the database on every request. The session holds a copy of
 * the account (name, role), so without this a suspended user would stay signed in until their
 * session expired, and a role change would not apply until the next login.
 */
function refresh_session_user(): void
{
    if (!is_logged_in()) {
        return;
    }

    try {
        $row = UserModel::findById((int) $_SESSION['user']['id']);
    } catch (Throwable $e) {
        // Do not lock everyone out because of a database hiccup; the page itself will report it.
        report_exception($e);
        return;
    }

    if ($row === null || !empty($row['suspended_at'])) {
        $suspended = $row !== null;
        unset($_SESSION['user']);
        session_regenerate_id(true);
        if ($suspended) {
            flash('error', 'This account has been suspended. Please contact the Kopii team if you think that is a mistake.');
        }
        return;
    }

    // The password changed since this session was opened (or the session predates this check).
    $stored = (string) ($_SESSION['user']['pwf'] ?? '');
    if ($stored === '' || !hash_equals(password_fingerprint((string) $row['password_hash']), $stored)) {
        unset($_SESSION['user']);
        session_regenerate_id(true);
        flash('warning', 'Please sign in again.');
        return;
    }

    $_SESSION['user']['role']      = (string) $row['role'];
    $_SESSION['user']['full_name'] = (string) $row['full_name'];
    $_SESSION['user']['email']     = (string) $row['email'];
}

/**
 * Kopii's own support contacts, set in app/config/env.php ('support_whatsapp', 'support_email').
 * Used by the Help button, the contact page and system emails. Empty when not set.
 */
function support_whatsapp(): string
{
    $raw = trim((string) app_config('support_whatsapp', ''));
    return $raw !== '' && phone_digit_count($raw) >= 9 ? $raw : '';
}

function support_email(): string
{
    $raw = trim((string) app_config('support_email', ''));
    return filter_var($raw, FILTER_VALIDATE_EMAIL) ? $raw : '';
}

/** The signed-in business's listing id, looked up once per request (null for everyone else). */
function current_provider_id(): ?int
{
    static $id = false;
    if ($id === false) {
        $id = null;
        $user = current_user();
        if ($user !== null && ($user['role'] ?? '') === 'provider') {
            try {
                $row = ProviderModel::findByUserId((int) $user['id']);
                $id  = $row !== null ? (int) $row['id'] : null;
            } catch (Throwable $e) {
                report_exception($e);
            }
        }
    }
    return $id;
}

/** New customer requests waiting for the signed-in business (the dot on Dashboard). */
function new_request_count(): int
{
    static $n = null;
    if ($n === null) {
        $n = 0;
        $pid = current_provider_id();
        if ($pid !== null) {
            try {
                $n = (int) (InquiryModel::countsForProvider($pid)['new'] ?? 0);
            } catch (Throwable $e) {
                report_exception($e);
            }
        }
    }
    return $n;
}

/**
 * Data saver: the visitor asked for smaller photos and no animation (a cookie, so it also works
 * without JavaScript and is known before the page is built).
 */
function data_saver_on(): bool
{
    return ($_COOKIE['kopii_data_saver'] ?? '') === '1';
}

/** The current admin page (path + query, without the site's base path), for "come back here" form fields. */
function admin_current_path(): string
{
    $path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/admin'), PHP_URL_PATH) ?? '/admin');
    $base = base_path();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    if (!str_starts_with($path, '/admin')) {
        return '/admin';
    }
    $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
    return $path . ($query !== '' ? '?' . $query : '');
}

function admin_return_field(): string
{
    return '<input type="hidden" name="return" value="' . e(admin_current_path()) . '">';
}

/**
 * Send the admin back to the page a form came from. Only pages inside /admin are accepted, so the
 * hidden field cannot be used to bounce someone to another site.
 */
function admin_redirect_back(string $fallback = '/admin'): never
{
    $raw = (string) ($_POST['return'] ?? '');
    if (!preg_match('#^/admin(/[A-Za-z0-9_-]+)*(\?[A-Za-z0-9_=&%.+-]*)?(\#[A-Za-z0-9_-]+)?$#', $raw)) {
        $raw = $fallback;
    }

    $fragment = '';
    if (str_contains($raw, '#')) {
        [$raw, $anchor] = explode('#', $raw, 2);
        $fragment = '#' . $anchor;
    }
    $query = [];
    if (str_contains($raw, '?')) {
        [$raw, $queryString] = explode('?', $raw, 2);
        parse_str($queryString, $query);
    }

    redirect_to($raw . $fragment, $query);
}

/** What is waiting for an administrator's decision. Looked up once per request, however many places show it. */
function admin_attention_counts(): array
{
    static $counts = null;
    if ($counts === null) {
        try {
            $counts = AdminModel::attentionCounts();
        } catch (Throwable $e) {
            report_exception($e);
            $counts = ['pending_reviews' => 0, 'unverified_providers' => 0, 'unconfirmed_emails' => 0, 'open_messages' => 0, 'pending_listings' => 0];
        }
    }
    return $counts;
}

/**
 * The number on the nav badge: new listings waiting for approval, reviews waiting for approval and
 * messages and reports nobody has dealt with yet, counting only what the signed-in staff member's role
 * can act on. Listings without the Verified badge are deliberately not counted: most live listings are
 * unverified and the badge would never clear. They are shown on the admin overview instead.
 */
function admin_attention_total(): int
{
    $counts = admin_attention_counts();
    $total  = 0;
    if (staff_can('reviews')) {
        $total += (int) $counts['pending_reviews'];
    }
    if (staff_can('inbox')) {
        $total += (int) ($counts['open_messages'] ?? 0);
    }
    if (staff_can('listings.moderate')) {
        $total += (int) ($counts['pending_listings'] ?? 0);
    }
    return $total;
}

/**
 * Secure Image Upload Handler (validates MIME & dimensions, prevents script uploads).
 */
function upload_image(array $file, string $subdir, int $maxBytes = 6291456): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new UserFacingException('Image upload failed. Please choose a JPG, PNG, or WebP file under 6 MB.');
    }
    if (($file['size'] ?? 0) > $maxBytes || ($file['size'] ?? 0) <= 0) {
        throw new UserFacingException('Image must be smaller than 6 MB.');
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_file($tmpPath)) {
        throw new UserFacingException('Invalid temporary upload file.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string) $finfo->file($tmpPath);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        throw new UserFacingException('Unsupported image format. Please upload a JPG, PNG, or WebP photo.');
    }

    $imgInfo = @getimagesize($tmpPath);
    if ($imgInfo === false || $imgInfo[0] < 40 || $imgInfo[1] < 40) {
        throw new UserFacingException('Uploaded file is not a valid image.');
    }

    $subdir    = trim($subdir, '/');
    $targetDir = KOPII_ROOT . '/uploads/' . $subdir;
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0775, true);
    }

    // [largest edge of the stored photo, largest edge of the card thumbnail] in pixels
    $sizes = [
        'avatars'    => [640, 160],
        'covers'     => [1920, 800],
        'portfolios' => [1600, 640],
    ];
    [$maxEdge, $thumbEdge] = $sizes[$subdir] ?? [1600, 640];

    $filename  = date('Ymd') . '-' . bin2hex(random_bytes(10)) . '.' . $allowed[$mime];
    $destPath  = $targetDir . '/' . $filename;
    $thumbPath = $targetDir . '/thumbs/' . $filename;

    // Re-encode with GD: shrinks 6 MB phone photos to web size, bakes in the EXIF rotation,
    // and drops all metadata (including GPS coordinates). Returns false only when GD cannot
    // handle this format, in which case the original file is stored unchanged.
    $processed = ImageProcessor::process($tmpPath, $mime, $destPath, $thumbPath, $maxEdge, $thumbEdge);

    if (!$processed) {
        if (!move_uploaded_file($tmpPath, $destPath)) {
            if (!copy($tmpPath, $destPath)) {
                throw new UserFacingException('Could not save uploaded image.');
            }
        }
    }

    // Responsive WebP + JPEG copies (320-1600px) so phones download a photo the size of their screen.
    // A failure here only costs bandwidth: pages fall back to the thumbnail or the photo itself.
    try {
        ImageProcessor::variants($destPath);
    } catch (Throwable $e) {
        report_exception($e);
    }

    return 'uploads/' . $subdir . '/' . $filename;
}

/**
 * Relative path of the small thumbnail that upload_image() writes next to each photo.
 * uploads/portfolios/abc.jpg  ->  uploads/portfolios/thumbs/abc.jpg
 */
function thumb_path(string $path): string
{
    $dir = dirname($path);
    return ($dir === '.' ? '' : $dir . '/') . 'thumbs/' . basename($path);
}

/**
 * URL of the thumbnail for grids and cards. Falls back to the full image when no thumbnail
 * exists (seed images, photos uploaded before thumbnails, or servers without GD).
 */
function thumb_url(?string $path): string
{
    $path = (string) $path;
    if ($path === '' || !str_starts_with($path, 'uploads/') || str_contains($path, '..')) {
        return asset_url($path);
    }

    static $resolved = [];
    if (!isset($resolved[$path])) {
        $thumb = thumb_path($path);
        $resolved[$path] = is_file(KOPII_ROOT . '/' . $thumb) ? $thumb : $path;
    }
    return asset_url($resolved[$path]);
}

/**
 * The responsive copies that exist for an uploaded photo (see ImageProcessor::variants()).
 *
 * @return array{webp: array<int, string>, jpg: array<int, string>} width => URL, smallest first
 */
function image_variants(?string $path): array
{
    static $cache = [];
    $path = (string) $path;
    $out  = ['webp' => [], 'jpg' => []];
    if ($path === '' || !str_starts_with($path, 'uploads/') || str_contains($path, '..')) {
        return $out;
    }
    if (isset($cache[$path])) {
        return $cache[$path];
    }
    $dir  = dirname($path) . '/v/';
    $name = pathinfo($path, PATHINFO_FILENAME);
    foreach (glob(KOPII_ROOT . '/' . $dir . $name . '-*.*') ?: [] as $file) {
        if (preg_match('/^' . preg_quote($name, '/') . '-(\d+)\.(webp|jpg)$/', basename($file), $m)) {
            $out[$m[2]][(int) $m[1]] = asset_url($dir . basename($file));
        }
    }
    ksort($out['webp']);
    ksort($out['jpg']);
    return $cache[$path] = $out;
}

/**
 * A photo as <picture>: WebP for browsers that read it, JPEG otherwise, each in several widths so the
 * phone picks the smallest that looks sharp ($sizes says how wide it is shown). Width and height are
 * always set, so nothing jumps while it loads. Data saver offers only the smallest copies.
 *
 * Without responsive copies (older uploads, servers without GD) it is a plain <img> of the thumbnail
 * (or the photo itself when $useThumb is false). Data saver offers only the 320px copies.
 *
 * @param array{eager?: bool, class?: string, attrs?: string, useThumb?: bool, maxWidth?: int} $opt
 */
function picture(?string $path, string $alt, string $sizes, int $width, int $height, array $opt = []): string
{
    $eager = !empty($opt['eager']);
    $load  = $eager ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"';
    $class = !empty($opt['class']) ? ' class="' . e($opt['class']) . '"' : '';
    $attrs = isset($opt['attrs']) ? ' ' . $opt['attrs'] : '';
    $v     = image_variants($path);

    $limit = data_saver_on() ? 320 : (int) ($opt['maxWidth'] ?? 1600);
    $pick  = static fn(array $set): array => array_filter($set, static fn(int $w): bool => $w <= $limit, ARRAY_FILTER_USE_KEY) ?: array_slice($set, 0, 1, true);
    $webp  = $pick($v['webp']);
    $jpg   = $pick($v['jpg']);

    if ($webp === []) {
        $src = ($opt['useThumb'] ?? true) ? thumb_url($path) : asset_url((string) $path);
        return '<img' . $class . ' src="' . e($src) . '" alt="' . e($alt) . '" width="' . $width . '" height="' . $height . '" ' . $load . $attrs . '>';
    }

    $set = static fn(array $urls): string => implode(', ', array_map(static fn(int $w, string $u): string => $u . ' ' . $w . 'w', array_keys($urls), $urls));
    // Fallback src: a middle size, or the original (PNG sources have no JPEG copies).
    $fallback = $jpg !== [] ? (string) ($jpg[640] ?? end($jpg)) : asset_url((string) $path);
    $html  = '<picture>';
    $html .= '<source type="image/webp" srcset="' . e($set($webp)) . '" sizes="' . e($sizes) . '">';
    $html .= '<img' . $class . ' src="' . e($fallback) . '"'
        . ($jpg !== [] ? ' srcset="' . e($set($jpg)) . '" sizes="' . e($sizes) . '"' : '')
        . ' alt="' . e($alt) . '" width="' . $width . '" height="' . $height . '" ' . $load . $attrs . '>';
    return $html . '</picture>';
}

/**
 * The same choices as picture(), as data: for a script that swaps photos (the home hero).
 *
 * @return array{webp: string, jpg: string, src: string}
 */
function picture_sources(?string $path, int $maxWidth = 1600): array
{
    $v     = image_variants($path);
    $limit = data_saver_on() ? 320 : $maxWidth;
    $pick  = static fn(array $set): array => array_filter($set, static fn(int $w): bool => $w <= $limit, ARRAY_FILTER_USE_KEY) ?: array_slice($set, 0, 1, true);
    $set   = static fn(array $urls): string => implode(', ', array_map(static fn(int $w, string $u): string => $u . ' ' . $w . 'w', array_keys($urls), $urls));
    $webp  = $pick($v['webp']);
    $jpg   = $pick($v['jpg']);
    if ($webp === []) {
        return ['webp' => '', 'jpg' => '', 'src' => thumb_url($path)];
    }
    return [
        'webp' => $set($webp),
        'jpg'  => $jpg !== [] ? $set($jpg) : '',
        'src'  => $jpg !== [] ? (string) ($jpg[640] ?? end($jpg)) : asset_url((string) $path),
    ];
}

/**
 * A dark colour taken from the bottom of a photo, for a card whose photo fades into its text area
 * (white text stays readable: the lightness is fixed low and the colour is kept muted). Worked out
 * once per photo with GD and kept in storage/cache/tints.json; without GD or a photo: $fallback.
 */
function image_tint(?string $path, string $fallback = '#1c2742'): string
{
    static $mem = null;
    $path = (string) $path;
    if ($path === '' || !str_starts_with($path, 'uploads/') || str_contains($path, '..')) {
        return $fallback;
    }
    $file = KOPII_ROOT . '/' . $path;
    if (!is_file($file)) {
        return $fallback;
    }
    $cacheFile = KOPII_ROOT . '/storage/cache/tints.json';
    if ($mem === null) {
        $mem = is_file($cacheFile) ? (json_decode((string) file_get_contents($cacheFile), true) ?: []) : [];
    }
    $key = $path . '@' . (int) filemtime($file);
    if (isset($mem[$key])) {
        return (string) $mem[$key];
    }
    if (!function_exists('imagecreatefromstring')) {
        return $fallback;
    }
    // The smallest copy is plenty for an average colour.
    $small = KOPII_ROOT . '/' . dirname($path) . '/v/' . pathinfo($path, PATHINFO_FILENAME) . '-320.jpg';
    $img = @imagecreatefromstring((string) file_get_contents(is_file($small) ? $small : $file));
    if (!$img) {
        return $fallback;
    }
    $w = imagesx($img);
    $h = imagesy($img);
    $grid = imagecreatetruecolor(6, 4);
    imagecopyresampled($grid, $img, 0, 0, 0, (int) ($h * 0.55), 6, 4, $w, (int) ($h * 0.45));
    $r = $g = $b = 0;
    for ($x = 0; $x < 6; $x++) {
        for ($y = 0; $y < 4; $y++) {
            $c = imagecolorat($grid, $x, $y);
            $r += ($c >> 16) & 255;
            $g += ($c >> 8) & 255;
            $b += $c & 255;
        }
    }
    [$r, $g, $b] = [$r / 24 / 255, $g / 24 / 255, $b / 24 / 255];

    // RGB -> HSL, keep the hue, mute the saturation, fix the lightness low, back to RGB.
    $max = max($r, $g, $b);
    $min = min($r, $g, $b);
    $l = ($max + $min) / 2;
    $d = $max - $min;
    $hue = 0.0;
    $s = 0.0;
    if ($d > 0) {
        $s = $d / (1 - abs(2 * $l - 1));
        $hue = match ($max) {
            $r => fmod(($g - $b) / $d, 6),
            $g => ($b - $r) / $d + 2,
            default => ($r - $g) / $d + 4,
        } * 60;
        if ($hue < 0) {
            $hue += 360;
        }
    }
    $s = min($s, 0.42);
    $l = 0.18;
    $c = (1 - abs(2 * $l - 1)) * $s;
    $x = $c * (1 - abs(fmod($hue / 60, 2) - 1));
    $m = $l - $c / 2;
    [$r1, $g1, $b1] = match (true) {
        $hue < 60  => [$c, $x, 0],
        $hue < 120 => [$x, $c, 0],
        $hue < 180 => [0, $c, $x],
        $hue < 240 => [0, $x, $c],
        $hue < 300 => [$x, 0, $c],
        default    => [$c, 0, $x],
    };
    $hex = sprintf('#%02x%02x%02x', (int) round(($r1 + $m) * 255), (int) round(($g1 + $m) * 255), (int) round(($b1 + $m) * 255));

    $mem[$key] = $hex;
    if (!is_dir(dirname($cacheFile))) {
        @mkdir(dirname($cacheFile), 0775, true);
    }
    @file_put_contents($cacheFile, json_encode($mem, JSON_UNESCAPED_SLASHES), LOCK_EX);
    return $hex;
}

/** A short price for a pill: 35,000 -> "35K", 1,500,000 -> "1.5M". */
function format_ugx_short(int $amount): string
{
    if ($amount >= 1_000_000) {
        return 'UGX ' . rtrim(rtrim(number_format($amount / 1_000_000, 1), '0'), '.') . 'M';
    }
    if ($amount >= 1_000) {
        return 'UGX ' . rtrim(rtrim(number_format($amount / 1_000, 1), '0'), '.') . 'K';
    }
    return 'UGX ' . number_format($amount);
}

/**
 * The photo to show when a page is shared (WhatsApp, Facebook, X): the small thumbnail when there is one,
 * because a 1,920 px cover makes a link preview slow to appear. Returns a path relative to the site,
 * or null when the page has no photo of its own (the layout then uses the Kopii logo).
 */
function share_image_path(?string $path): ?string
{
    $path = (string) $path;
    if ($path === '' || !str_starts_with($path, 'uploads/') || str_contains($path, '..')) {
        return null;
    }
    $thumb = thumb_path($path);
    return is_file(KOPII_ROOT . '/' . $thumb) ? $thumb : $path;
}

/**
 * Delete an uploaded photo and its thumbnail. Only ever touches files inside /uploads,
 * and never the bundled uploads/seed demo images.
 */
function delete_upload(?string $path): void
{
    $path = (string) $path;
    if ($path === '' || !str_starts_with($path, 'uploads/') || str_starts_with($path, 'uploads/seed/') || str_contains($path, '..')) {
        return;
    }

    $uploadsRoot = realpath(KOPII_ROOT . '/uploads');
    if ($uploadsRoot === false) {
        return;
    }

    $relatives = [$path, thumb_path($path)];
    foreach (glob(KOPII_ROOT . '/' . dirname($path) . '/v/' . pathinfo($path, PATHINFO_FILENAME) . '-*.*') ?: [] as $variant) {
        if (!preg_match('/^' . preg_quote(pathinfo($path, PATHINFO_FILENAME), '/') . '-\d+\.(webp|jpg)$/', basename($variant))) {
            continue;
        }
        $relatives[] = dirname($path) . '/v/' . basename($variant);
    }
    foreach ($relatives as $relative) {
        $real = realpath(KOPII_ROOT . '/' . $relative);
        if ($real !== false && str_starts_with($real, $uploadsRoot . DIRECTORY_SEPARATOR) && is_file($real)) {
            @unlink($real);
        }
    }
}

/**
 * "Wakiso, Mukono ; Entebbe Rd" becomes "Wakiso, Mukono, Entebbe Rd": the places a provider says they
 * serve, split on commas, semicolons and new lines, tidied and de-duplicated. Null when there are too
 * many places (12) or one is too long (40 characters), so the caller can ask for a shorter list.
 */
function normalize_area_list(string $raw): ?string
{
    $seen = [];
    $out  = [];
    foreach (preg_split('/[,;\n]+/u', $raw) ?: [] as $part) {
        $part = trim((string) preg_replace('/\s+/u', ' ', $part));
        if ($part === '') {
            continue;
        }
        if (text_length($part) > 40) {
            return null;
        }
        $key = function_exists('mb_strtolower') ? mb_strtolower($part, 'UTF-8') : strtolower($part);
        if (!isset($seen[$key])) {
            $seen[$key] = true;
            $out[]      = $part;
        }
    }
    return count($out) > 12 ? null : implode(', ', $out);
}

/** The places a provider serves (the stored comma-separated text) as a list. */
function area_list(?string $stored): array
{
    return array_values(array_filter(array_map('trim', explode(',', (string) $stored)), static fn(string $v): bool => $v !== ''));
}

/**
 * Normalise a website address typed by a provider.
 * Returns '' for empty input, the cleaned https?:// URL when valid, or null when invalid.
 */
/** The week, in the order opening hours are shown. Keys match schema.org's day abbreviations (Mo, Tu...). */
const WEEK_DAYS = [
    'mon' => ['Monday', 'Mo'], 'tue' => ['Tuesday', 'Tu'], 'wed' => ['Wednesday', 'We'], 'thu' => ['Thursday', 'Th'],
    'fri' => ['Friday', 'Fr'], 'sat' => ['Saturday', 'Sa'], 'sun' => ['Sunday', 'Su'],
];

/**
 * A listing's opening hours as stored (JSON: {"mon":["08:00","17:00"], ...}, open days only) to an
 * array keyed by day. Anything unreadable counts as "no hours given".
 *
 * @return array<string, array{0:string,1:string}>
 */
function opening_hours(?string $stored): array
{
    $data = json_decode((string) $stored, true);
    if (!is_array($data)) {
        return [];
    }
    $hours = [];
    foreach (WEEK_DAYS as $day => $_) {
        $span = $data[$day] ?? null;
        if (is_array($span) && count($span) === 2 && preg_match('/^\d{2}:\d{2}$/', (string) $span[0]) && preg_match('/^\d{2}:\d{2}$/', (string) $span[1])) {
            $hours[$day] = [(string) $span[0], (string) $span[1]];
        }
    }
    return $hours;
}

/**
 * Read the opening-hours fields of the profile form (hours[mon][open], hours[mon][close], ...).
 * A day with both times blank is closed. Returns [stored JSON or null, list of problems].
 *
 * @return array{0: ?string, 1: list<string>}
 */
function opening_hours_from_post(mixed $posted): array
{
    if (!is_array($posted)) {
        return [null, []];
    }
    $hours    = [];
    $problems = [];
    foreach (WEEK_DAYS as $day => [$name]) {
        $open  = trim((string) ($posted[$day]['open'] ?? ''));
        $close = trim((string) ($posted[$day]['close'] ?? ''));
        if ($open === '' && $close === '') {
            continue;
        }
        $valid = static fn(string $t): bool => (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);
        if (!$valid($open) || !$valid($close)) {
            $problems[] = 'Give both an opening and a closing time for ' . $name . ', or leave both empty if you are closed.';
        } elseif ($close <= $open && $close !== '00:00') {
            $problems[] = 'On ' . $name . ' the closing time must be after the opening time.';
        } else {
            $hours[$day] = [$open, $close];
        }
    }
    return [empty($hours) ? null : json_encode($hours), $problems];
}

/** "Open now", "Closed now" or null when no hours are given, in Kampala time. */
function open_now_label(array $hours): ?string
{
    if (empty($hours)) {
        return null;
    }
    $day  = strtolower(date('D'));
    $now  = date('H:i');
    $span = $hours[$day] ?? null;
    if ($span !== null && $now >= $span[0] && ($now < $span[1] || $span[1] === '00:00')) {
        return 'Open now';
    }
    return 'Closed now';
}

/**
 * The alt text of a work photo: the description its owner gave ("Describe this photo"), else its title.
 * What a screen reader says, and what shows when a photo cannot load on a slow connection.
 */
function work_alt(array $item): string
{
    $alt = trim((string) ($item['alt_text'] ?? ''));
    return $alt !== '' ? $alt : trim((string) ($item['title'] ?? 'Photo of work'));
}

/** "18:00" -> "6pm", "08:30" -> "8:30am", "00:00" -> "midnight": how people say times in Uganda. */
function time_12h(string $hhmm): string
{
    if (!preg_match('/^(\d{2}):(\d{2})$/', $hhmm, $m)) {
        return $hhmm;
    }
    $h = (int) $m[1];
    $min = $m[2];
    if ($h === 0 && $min === '00') {
        return 'midnight';
    }
    $suffix = $h >= 12 ? 'pm' : 'am';
    $h12 = $h % 12 === 0 ? 12 : $h % 12;
    return $h12 . ($min !== '00' ? ':' . $min : '') . $suffix;
}

/**
 * Open or closed right now, with the next change: "Open now" + "Closes 6pm", or "Closed" + "Opens 8am
 * tomorrow" / "Opens 9am Monday". Kampala time.
 *
 * @return array{open: bool, label: string, detail: string}
 */
function open_status(array $hours, ?int $now = null): array
{
    $now ??= time();
    $day   = strtolower(date('D', $now));
    $time  = date('H:i', $now);
    $today = $hours[$day] ?? null;

    if ($today !== null && $time >= $today[0] && ($time < $today[1] || $today[1] === '00:00')) {
        return ['open' => true, 'label' => 'Open now', 'detail' => 'Closes ' . time_12h($today[1])];
    }
    if ($today !== null && $time < $today[0]) {
        return ['open' => false, 'label' => 'Closed', 'detail' => 'Opens ' . time_12h($today[0]) . ' today'];
    }
    $keys = array_keys(WEEK_DAYS);
    $i    = array_search($day, $keys, true);
    for ($step = 1; $step <= 7; $step++) {
        $next = $keys[($i + $step) % 7];
        if (isset($hours[$next])) {
            $when = $step === 1 ? 'tomorrow' : WEEK_DAYS[$next][0];
            return ['open' => false, 'label' => 'Closed', 'detail' => 'Opens ' . time_12h($hours[$next][0]) . ' ' . $when];
        }
    }
    return ['open' => false, 'label' => 'Closed', 'detail' => ''];
}

/** The path of a category's own page, e.g. /category/home-repairs. Pass it to route_url() or absolute_url(). */
function category_path(string $slug): string
{
    return '/category/' . rawurlencode($slug);
}

/**
 * Structured data (schema.org JSON-LD) for search engines. Pages pass a list of these arrays to the
 * layout as $structuredData; each is printed in its own <script type="application/ld+json"> block.
 * Those blocks are data, not code, so the Content-Security-Policy does not block them.
 */
function structured_data_json(array $data): string
{
    return (string) json_encode(
        ['@context' => 'https://schema.org'] + $data,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
    );
}

/** @param list<array{0:string,1:string}> $crumbs [label, path] from the home page down */
function structured_breadcrumbs(array $crumbs): array
{
    $items = [];
    foreach (array_values($crumbs) as $i => [$label, $path]) {
        $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $label, 'item' => absolute_url($path)];
    }
    return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
}

/** A Google Maps search link for an address. A link (not an embedded map) loads nothing until it is tapped. */
function map_search_url(string ...$parts): string
{
    $query = implode(', ', array_filter(array_map('trim', $parts), static fn(string $p): bool => $p !== ''));
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($query);
}

function normalize_website(string $raw): ?string
{
    $raw = trim($raw);
    if ($raw === '') {
        return '';
    }
    if (!preg_match('#^[a-z][a-z0-9+.\-]*://#i', $raw)) {
        $raw = 'https://' . ltrim($raw, '/');
    }
    if (strlen($raw) > 255 || filter_var($raw, FILTER_VALIDATE_URL) === false) {
        return null;
    }

    $parts = parse_url($raw);
    if ($parts === false || isset($parts['user']) || isset($parts['pass'])) {
        return null;
    }
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host   = (string) ($parts['host'] ?? '');
    if (!in_array($scheme, ['http', 'https'], true) || $host === '' || !str_contains($host, '.')) {
        return null;
    }
    return $raw;
}

/**
 * Output-side guard for stored URLs: only plain http(s) links with a host are ever rendered
 * as clickable, so a bad value in the database can never become a javascript: link.
 */
function safe_url(?string $url): string
{
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    $parts = parse_url($url);
    if ($parts === false || empty($parts['host'])) {
        return '';
    }
    return in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true) ? $url : '';
}

/**
 * Display text for a link: the host without "www.".
 */
function url_host(string $url): string
{
    $host = (string) (parse_url($url, PHP_URL_HOST) ?? '');
    return preg_replace('/^www\./i', '', $host) ?? $host;
}

/**
 * Inline Decorative SVG Icons (aria-hidden="true").
 */
function svg_icon(string $name, int $size = 20, string $class = ''): string
{
    // Icons come in three sizes only (16 inline, 20 default, 24 feature), whatever size is asked for,
    // and every size draws the same 1.5px line: the stroke-width is scaled against the 24px viewBox.
    $size   = $size <= 17 ? 16 : ($size <= 21 ? 20 : 24);
    $stroke = round(36 / $size, 2);

    $cls = $class !== '' ? ' class="' . e($class) . '"' : '';
    $attrs = 'width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $stroke . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"' . $cls;

    $paths = match ($name) {
        'camera'      => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3.5"/>',
        'video'       => '<rect x="2" y="6" width="14" height="12" rx="2"/><path d="m22 8-6 4 6 4V8z"/>',
        'palette'     => '<circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.93 0 1.65-.75 1.65-1.69 0-.43-.18-.83-.44-1.12-.29-.29-.44-.65-.44-1.12a1.64 1.64 0 0 1 1.67-1.67h2c3.05 0 5.56-2.5 5.56-5.55C22 6.01 17.5 2 12 2z"/>',
        'scissors'    => '<circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><line x1="20" y1="4" x2="8.12" y2="15.88"/><line x1="14.47" y1="14.48" x2="20" y2="20"/><line x1="8.12" y1="8.12" x2="12" y2="12"/>',
        'utensils'    => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
        'code'        => '<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>',
        'sparkles'    => '<path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/><path d="M5 3v4"/><path d="M3 5h4"/>',
        'home'        => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'music'       => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
        'truck'       => '<rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'search'      => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'map-pin'     => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'verified'    => '<path d="M12 2l2.4 2.1 3.1-.4.7 3.1 2.8 1.5-1.3 2.9 1.3 2.9-2.8 1.5-.7 3.1-3.1-.4L12 22l-2.4-2.1-3.1.4-.7-3.1-2.8-1.5 1.3-2.9-1.3-2.9 2.8-1.5.7-3.1 3.1.4Z"/><path d="m9 12 2 2 4-4"/>',
        'star'        => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" fill="currentColor"/>',
        'star-outline'=> '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        // The real WhatsApp logo (bubble + handset): a solid glyph, so it ignores the line-icon stroke.
        'whatsapp'    => '<path fill="currentColor" stroke="none" d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>',
        'phone'       => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'mail'        => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'globe'       => '<circle cx="12" cy="12" r="10"/><line x1="2" x2="22" y1="12" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
        'check'       => '<polyline points="20 6 9 17 4 12"/>',
        'plus'        => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'arrow-right' => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
        'menu'        => '<line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/>',
        'close'       => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'clock'       => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'image'       => '<rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>',
        'inbox'       => '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
        'layers'      => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        'user'        => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'eye'         => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off'     => '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/>',
        'trash'       => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
        'shield'      => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'wrench'      => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        'sun'         => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>',
        'leaf'        => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>',
        'pause'       => '<rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/>',
        'play'        => '<polygon points="7 4 20 12 7 20 7 4"/>',
        'chevron-left'=> '<polyline points="15 18 9 12 15 6"/>',
        'chevron-right'=> '<polyline points="9 18 15 12 9 6"/>',
        default       => '<rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
    };

    return '<svg ' . $attrs . '>' . $paths . '</svg>';
}
