<?php
defined('KOPII_APP') or exit('Direct access denied.');

class MarketplaceController
{
    public function home(): void
    {
        $uganda = require KOPII_ROOT . '/app/config/uganda.php';
        // "Popular" means categories with live listings, busiest first (never an empty page).
        $popularCategories = CategoryModel::popular(8);
        $featuredProviders = ProviderModel::search(['sort' => 'featured'], 6);
        $showcaseWork = ProviderModel::portfolioShowcaseFeed([], 6);
        // A real work photo for each popular category tile: one the "Recent work" row does not already show, if any.
        $shown = array_column($showcaseWork, 'image_path');
        $categoryPhotos = [];
        foreach ($popularCategories as $cat) {
            $photos = array_filter(array_column(ProviderModel::portfolioShowcaseFeed(['category' => $cat['slug']], 12), 'image_path'));
            $fresh  = array_diff($photos, $shown, $categoryPhotos);
            $categoryPhotos[$cat['slug']] = (string) (reset($fresh) ?: (reset($photos) ?: ''));
        }
        $stats = ProviderModel::marketplaceStats();

        View::render('pages/home', [
            'pageTitle'         => 'Kopii — Where Customers Meet Businesses in Uganda',
            'metaDescription'   => 'Kopii is a marketplace for Uganda: discover trusted businesses, products and services near you, compare photos and UGX prices, and contact them directly. Businesses list free at launch.',
            'structuredData'    => [
                [
                    '@type'       => 'Organization',
                    'name'        => 'Kopii',
                    'url'         => absolute_url('/'),
                    'logo'        => site_origin() . asset_url('assets/images/logo-wordmark.png'),
                    'slogan'      => 'Where Customers Meet Businesses',
                    'areaServed'  => 'UG',
                ],
                [
                    '@type'           => 'WebSite',
                    'name'            => 'Kopii',
                    'url'             => absolute_url('/'),
                    'potentialAction' => [
                        '@type'       => 'SearchAction',
                        'target'      => absolute_url('/explore') . '?q={search_term_string}',
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
            ],
            'currentRoute'      => '/',
            'cities'            => $uganda['cities'],
            'areaSuggestions'   => $uganda['kampala_areas'],
            'popularCategories' => $popularCategories,
            'popularSearches'   => ProviderModel::popularSearches(12),
            'featuredProviders' => $featuredProviders,
            'heroWork'          => self::heroWork(),
            'heroCategories'    => array_slice($popularCategories, 0, 5),
            'showcaseWork'      => $showcaseWork,
            'categoryPhotos'    => $categoryPhotos,
            'stats'             => $stats,
            'latestProducts'      => ProductModel::latest(6),
            'latestOpportunities' => OpportunityModel::latest(6),
            'opportunityKinds'    => $uganda['opportunity_kinds'],
        ]);
    }

    /**
     * Up to seven real portfolio photos for the home hero (the featured card and the map pins), each
     * from a different provider, verified providers first. Every photo links to the listing it came from.
     */
    private static function heroWork(): array
    {
        $picked = [];
        $seen   = [];
        $feed   = ProviderModel::portfolioShowcaseFeed([], 40);
        // Stable sort: verified providers first, otherwise keep the feed's featured / newest order.
        usort($feed, static fn($a, $b) => (int) $b['is_verified'] <=> (int) $a['is_verified']);
        foreach ($feed as $item) {
            $pid = (int) $item['provider_id'];
            if (isset($seen[$pid]) || (string) $item['image_path'] === '') {
                continue;
            }
            $seen[$pid] = true;
            $picked[]   = $item;
            if (count($picked) === 7) {
                break;
            }
        }
        return $picked;
    }

    /**
     * The home hero's search form ("I'm looking for ..."). One form serves several destinations, so
     * it works without JavaScript: Talent and Business & Services go to /explore filtered by provider
     * type (there "area" also matches the city), Products to /shop and Opportunities to
     * /opportunities, which filter by city only.
     */
    public function search(): void
    {
        $cut   = static fn(string $s, int $max): string => function_exists('mb_substr') ? mb_substr($s, 0, $max, 'UTF-8') : substr($s, 0, $max);
        $find  = (string) ($_GET['find'] ?? '');
        $q     = $cut(trim((string) ($_GET['q'] ?? '')), 80);
        $where = $cut(trim((string) ($_GET['where'] ?? '')), 60);

        if ($find !== 'products' && $find !== 'opportunities') {
            $type = match ($find) {
                'talent'   => 'freelancer',
                'business' => 'business',
                default    => '',
            };
            redirect_to('/explore', array_filter(['q' => $q, 'area' => $where, 'type' => $type], 'strlen'));
        }

        // The shop and the board know cities, not neighbourhoods: keep the place only if it is a city.
        $city = '';
        if ($where !== '') {
            $uganda = require KOPII_ROOT . '/app/config/uganda.php';
            foreach ($uganda['cities'] as $known) {
                if (strcasecmp($known, $where) === 0) {
                    $city = $known;
                    break;
                }
            }
        }

        redirect_to($find === 'products' ? '/shop' : '/opportunities', array_filter(['q' => $q, 'city' => $city], 'strlen'));
    }

    public function hireWizard(): void
    {
        $uganda = require KOPII_ROOT . '/app/config/uganda.php';
        $categories = CategoryModel::allWithCounts();

        $criteria = [
            'category'  => trim((string) ($_GET['category'] ?? '')),
            'city'      => trim((string) ($_GET['city'] ?? '')),
            'type'      => trim((string) ($_GET['type'] ?? '')),
            'timeline'  => trim((string) ($_GET['timeline'] ?? 'Within 2 weeks')),
            'max_price' => (int) ($_GET['max_price'] ?? 0),
            'q'         => trim((string) ($_GET['q'] ?? '')),
        ];

        $isMatched = !empty($_GET['matched']) || $criteria['category'] !== '' || $criteria['q'] !== '';
        $matches   = ProviderModel::matchTalent($criteria, 6);
        $selectedCat = $criteria['category'] !== '' ? CategoryModel::findBySlug($criteria['category']) : null;

        View::render('pages/hire', [
            'pageTitle'    => 'Get matched with providers in Uganda | Kopii',
            'metaDescription' => 'Tell Kopii what you are building or planning in Uganda and get matched with photographers, creatives, and local businesses.',
            'currentRoute' => '/hire',
            'categories'   => CategoryModel::topLevel($categories),
            'cities'       => $uganda['cities'],
            'criteria'     => $criteria,
            'selectedCat'  => $selectedCat,
            'isMatched'    => $isMatched,
            'matches'      => $matches,
        ]);
    }

    /**
     * Validate and tidy the contact fields shared by the quote form, the hire brief and the product enquiry.
     *
     * @return array{0: array, 1: list<string>} the cleaned values and a list of problems
     */
    public static function cleanLead(array $post): array
    {
        $clean = [
            'name'       => trim((string) ($post['client_name'] ?? '')),
            'email'      => strtolower(trim((string) ($post['client_email'] ?? ''))),
            'phone'      => trim((string) ($post['client_phone'] ?? '')),
            'details'    => trim((string) ($post['project_details'] ?? '')),
            'event_date' => trim((string) ($post['event_date'] ?? '')),
            'location'   => trim((string) ($post['event_location'] ?? '')),
            'budget'     => !empty($post['budget_ugx'])
                ? min((int) (parse_ugx($post['budget_ugx']) ?? 0), 1000000000)
                : null,
        ];

        $problems = [];
        if (text_length($clean['name']) < 2 || text_length($clean['name']) > 100) {
            $problems[] = 'Enter your name.';
        }
        // Optional: most people here reach each other by phone or WhatsApp. If one is given it must be real.
        if ($clean['email'] !== '' && (!filter_var($clean['email'], FILTER_VALIDATE_EMAIL) || strlen($clean['email']) > 190)) {
            $problems[] = 'Check the email address, or leave it empty.';
        }
        $digits = phone_digit_count($clean['phone']);
        if ($digits < 9 || $digits > 15) {
            $problems[] = 'Enter a phone number like 0772 123 456.';
        }
        if (text_length($clean['details']) < 8) {
            $problems[] = 'Write a few words about what you need.';
        } elseif (text_length($clean['details']) > 3000) {
            $problems[] = 'Make your message shorter (3,000 letters at most).';
        }
        if (text_length($clean['event_date']) > 40 || text_length($clean['location']) > 150) {
            $problems[] = 'Make the date and place shorter.';
        }

        return [$clean, $problems];
    }

    public function submitHireBrief(): void
    {
        verify_csrf();

        if (!empty($_POST['brief_confirm_hp'])) {
            redirect_to('/hire');
        }

        $backTo = [
            'matched'   => '1',
            'category'  => trim((string) ($_POST['category'] ?? '')),
            'city'      => trim((string) ($_POST['city'] ?? '')),
            'max_price' => (int) ($_POST['max_price'] ?? 0),
        ];

        // One brief goes to up to five providers, so it is limited more tightly than a single request.
        $ip = client_ip();
        if (RateLimiter::tooMany('brief', $ip, 10, 3600)) {
            set_old_input($_POST);
            flash('error', 'You have sent a lot of briefs in a short time. Please wait a little while before sending another.');
            redirect_to('/hire', $backTo);
        }

        $rawIds      = $_POST['provider_ids'] ?? [];
        $providerIds = is_array($rawIds)
            ? ProviderModel::activeIdsFrom(array_slice(array_values($rawIds), 0, 20))
            : [];
        $providerIds = array_slice($providerIds, 0, 5);
        $timeline    = trim((string) ($_POST['timeline'] ?? ''));

        [$clean, $problems] = self::cleanLead($_POST);
        if (empty($providerIds)) {
            array_unshift($problems, 'Tick at least one business to send it to.');
        }
        if (text_length($timeline) > 60) {
            $problems[] = 'Make the time shorter.';
        }

        if (!empty($problems)) {
            set_old_input($_POST);
            flash('error', 'Nothing was sent yet. ' . implode(' ', $problems));
            redirect_to('/hire', $backTo);
        }

        RateLimiter::hit('brief', $ip);

        $fullDetails = ($timeline !== '' ? "[Timeline: {$timeline}] " : '') . $clean['details'];
        $sentCount = 0;
        $sentTo    = [];

        foreach ($providerIds as $pid) {
            $lead = [
                'provider_id'     => $pid,
                'client_user_id'  => current_user()['id'] ?? null,
                'package_id'      => null,
                'client_name'     => $clean['name'],
                'client_email'    => $clean['email'],
                'client_phone'    => $clean['phone'],
                'event_date'      => $clean['event_date'],
                'event_location'  => $clean['location'],
                'budget_ugx'      => $clean['budget'],
                'project_details' => $fullDetails,
            ];
            InquiryModel::create($lead);
            Notifier::newLead($pid, $lead);
            $sentTo[] = (string) (ProviderModel::notificationTarget($pid)['business_name'] ?? '');
            $sentCount++;
        }

        Notifier::leadConfirmation(['client_name' => $clean['name'], 'client_email' => $clean['email'], 'project_details' => $fullDetails], array_values(array_filter($sentTo)));

        clear_old_input();
        $firstRow = ProviderModel::search(['ids' => [$providerIds[0]]], 1)[0] ?? [];
        self::confirmSent([
            'kind'           => 'brief',
            'names'          => array_values(array_filter($sentTo)),
            'first'          => $firstRow,
            'customer_phone' => $clean['phone'],
            'customer_email' => $clean['email'],
        ]);
    }

    /**
     * After a quote request, product message or multi-business request: remember what was sent (in the
     * session only, so nobody can open someone else's confirmation), text the customer a copy, and show
     * the confirmation screen.
     *
     * @param array $info kind (quote|product|brief), names (businesses it went to), first (the first
     *                    business's row: slug, whatsapp, response_time, category_slug, city),
     *                    product (name or ''), customer_phone, customer_email
     */
    public static function confirmSent(array $info): never
    {
        $first = $info['first'] ?? [];
        $_SESSION['request_sent'] = [
            'kind'          => (string) ($info['kind'] ?? 'quote'),
            'names'         => array_values(array_filter(array_map('strval', $info['names'] ?? []))),
            'slug'          => (string) ($first['slug'] ?? ''),
            'whatsapp'      => (string) ($first['whatsapp'] ?? ''),
            'response_time' => (string) ($first['response_time'] ?? ''),
            'category_slug' => (string) ($first['category_slug'] ?? ''),
            'city'          => (string) ($first['city'] ?? ''),
            'product'       => (string) ($info['product'] ?? ''),
            'emailed'       => ($info['customer_email'] ?? '') !== '',
            'texted'        => false,
        ];

        // A copy by SMS, at most 3 a day to any one number (the number is typed by the visitor, so this
        // must not become a way to send texts to strangers).
        $to = normalize_ug_mobile((string) ($info['customer_phone'] ?? ''));
        if ($to !== null && Sms::available() && !RateLimiter::tooMany('sms_copy', $to, 3, 86400)) {
            RateLimiter::hit('sms_copy', $to);
            $names = text_excerpt(implode(', ', $_SESSION['request_sent']['names']), 70);
            $reply = $_SESSION['request_sent']['response_time'] !== '' ? ' They usually reply ' . lcfirst($_SESSION['request_sent']['response_time']) . '.' : '';
            $_SESSION['request_sent']['texted'] = Sms::send($to, 'Kopii: your request was sent to ' . $names . '.' . $reply
                . ' Kopii does not take payments: agree the price in writing and do not pay everything upfront.');
        }
        redirect_to('/request-sent');
    }

    /** GET /request-sent: the confirmation screen. */
    public function requestSent(): void
    {
        $sent = $_SESSION['request_sent'] ?? null;
        if (!is_array($sent) || empty($sent['names'])) {
            redirect_to('/');
        }
        $similar = [];
        if ($sent['category_slug'] !== '') {
            $similar = array_values(array_filter(
                ProviderModel::search(['category' => $sent['category_slug'], 'city' => $sent['city']], 4),
                static fn(array $p): bool => (string) $p['slug'] !== $sent['slug']
            ));
            if (count($similar) < 2) {
                $similar = array_values(array_filter(
                    ProviderModel::search(['category' => $sent['category_slug']], 4),
                    static fn(array $p): bool => (string) $p['slug'] !== $sent['slug']
                ));
            }
        }
        View::render('pages/request_sent', [
            'pageTitle'    => 'Request sent — Kopii',
            'noindex'      => true,
            'currentRoute' => '/request-sent',
            'sent'         => $sent,
            'similar'      => array_slice($similar, 0, 3),
        ]);
    }

    /** /categories: every service category with how many businesses it has. */
    public function categories(): void
    {
        $all = CategoryModel::allWithCounts();
        $top = CategoryModel::topLevel($all);
        $withListings = array_values(array_filter($top, static fn(array $c): bool => (int) $c['provider_count'] > 0));
        usort($withListings, static fn(array $a, array $b): int => (int) $b['provider_count'] <=> (int) $a['provider_count']);
        $empty = array_values(array_filter($top, static fn(array $c): bool => (int) $c['provider_count'] === 0));

        View::render('pages/categories', [
            'pageTitle'       => 'All categories — Kopii',
            'metaDescription' => 'Every kind of business on Kopii, from photographers and caterers to plumbers and electricians, across Uganda.',
            'structuredData'  => [structured_breadcrumbs([['Kopii', '/'], ['Categories', '/categories']])],
            'currentRoute'    => '/categories',
            'all'             => $all,
            'withListings'    => $withListings,
            'empty'           => $empty,
        ]);
    }

    /** /category/{slug}: a category's own page (its description, subcategories and listings). */
    public function category(array $params): void
    {
        $category = CategoryModel::findBySlug((string) ($params['slug'] ?? ''));
        if ($category === null) {
            http_response_code(404);
            View::render('pages/404', ['pageTitle' => 'Category not found — Kopii']);
            return;
        }
        $this->renderExplore((string) $category['slug']);
    }

    public function explore(): void
    {
        $this->renderExplore(null);
    }

    private function renderExplore(?string $forcedCategory): void
    {
        $uganda = require KOPII_ROOT . '/app/config/uganda.php';
        $categories = CategoryModel::allWithCounts();

        $tab = ($_GET['tab'] ?? 'providers') === 'work' ? 'work' : 'providers';
        $shortlistRaw = trim((string) ($_GET['shortlist'] ?? ''));
        $shortlistIds = [];
        if ($shortlistRaw !== '') {
            $shortlistIds = array_values(array_filter(array_map('intval', explode(',', $shortlistRaw)), static fn($v) => $v > 0));
        }

        $filters = [
            'q'         => trim((string) ($_GET['q'] ?? '')),
            'category'  => $forcedCategory ?? trim((string) ($_GET['category'] ?? '')),
            'city'      => trim((string) ($_GET['city'] ?? '')),
            'area'      => function_exists('mb_substr') ? mb_substr(trim((string) ($_GET['area'] ?? '')), 0, 60, 'UTF-8') : substr(trim((string) ($_GET['area'] ?? '')), 0, 60),
            'type'      => trim((string) ($_GET['type'] ?? '')),
            'max_price' => (int) ($_GET['max_price'] ?? 0),
            'verified'  => !empty($_GET['verified']) ? 1 : 0,
            'open_now'  => !empty($_GET['open_now']) ? 1 : 0,
            'sort'      => trim((string) ($_GET['sort'] ?? 'featured')),
        ];
        if (!in_array($filters['sort'], ['featured', 'rating', 'price_asc', 'work', 'newest'], true)) {
            $filters['sort'] = 'featured';
        }
        if (!empty($shortlistIds)) {
            $filters['ids'] = $shortlistIds;
        }

        $activeCategory = $filters['category'] !== '' ? CategoryModel::findBySlug($filters['category']) : null;
        $providers = ProviderModel::search($filters, 36);
        $totalProviders = count($shortlistIds) > 0 ? count($providers) : ProviderModel::countSearch($filters);
        $workItems = ProviderModel::portfolioShowcaseFeed($filters, 30);

        // Nothing found: suggest the nearest categories and a spelling fix (only worth working out then).
        $nothing = $tab === 'work' ? empty($workItems) : empty($providers);
        $suggestions = $nothing && $filters['q'] !== '' ? CategoryModel::suggestFor($filters['q']) : [];
        if ($nothing && $filters['q'] === '') {
            $suggestions = ['didYouMean' => null, 'categories' => CategoryModel::popular(3)];
        }

        $heading = 'Find a business in Uganda';
        if (!empty($shortlistIds)) {
            $heading = 'Comparing your saved businesses (' . count($providers) . ')';
        } elseif ($activeCategory) {
            $heading = $activeCategory['name'] . ($filters['city'] !== '' ? ' in ' . $filters['city'] : ' in Uganda');
        } elseif ($filters['area'] !== '') {
            $heading = 'Businesses near ' . $filters['area'] . ($filters['city'] !== '' ? ', ' . $filters['city'] : '');
        } elseif ($filters['city'] !== '') {
            $heading = 'Businesses in ' . $filters['city'];
        }
        if ($tab === 'work' && empty($shortlistIds)) {
            $heading = 'Photos of real work' . ($activeCategory ? ': ' . $activeCategory['name'] : '');
        }

        // A category's subcategories (shown as links on its page) and, for a subcategory, its parent.
        $subcategories  = [];
        $parentCategory = null;
        if ($activeCategory) {
            $subcategories = CategoryModel::childrenOf($categories, (int) $activeCategory['id']);
            if (!empty($activeCategory['parent_id'])) {
                $parentCategory = CategoryModel::findById((int) $activeCategory['parent_id']);
                $subcategories  = CategoryModel::childrenOf($categories, (int) $activeCategory['parent_id']);
            }
        }

        // A category, with no other filter, has one address: /category/{slug}. Old links and the filter
        // form use /explore?category=..., which search engines are told is the same page.
        $canonical = null;
        $breadcrumbs = [['Kopii', '/'], ['Explore', '/explore']];
        if ($activeCategory) {
            $canonical = absolute_url(category_path((string) $activeCategory['slug']));
            if ($parentCategory) {
                $breadcrumbs[] = [(string) $parentCategory['name'], category_path((string) $parentCategory['slug'])];
            }
            $breadcrumbs[] = [(string) $activeCategory['name'], category_path((string) $activeCategory['slug'])];
        }

        View::render('pages/explore', [
            'pageTitle'      => $heading . ' — Kopii',
            'metaDescription' => $activeCategory && !empty($activeCategory['description'])
                ? text_excerpt((string) $activeCategory['description'], 155)
                : null,
            'canonicalUrl'   => $canonical,
            'structuredData' => $activeCategory ? [structured_breadcrumbs($breadcrumbs)] : [],
            'currentRoute'   => '/explore',
            'heading'        => $heading,
            'activeCategory' => $activeCategory,
            'parentCategory' => $parentCategory,
            'subcategories'  => $subcategories,
            'tab'            => $tab,
            'filters'        => $filters,
            'categoryPage'   => $forcedCategory !== null,
            'shortlistIds'   => $shortlistIds,
            'shortlistMode'  => !empty($shortlistIds),
            'suggestions'    => $suggestions,
            'topTowns'       => $uganda['top_towns'],
            'townCoords'     => $uganda['town_coords'],
            'cities'         => $uganda['cities'],
            'areaSuggestions' => $uganda['kampala_areas'],
            'categories'     => $categories,
            'providers'      => $providers,
            'totalProviders' => $totalProviders,
            'workItems'      => $workItems,
        ]);
    }

    public function showProvider(array $params): void
    {
        $slug = (string) ($params['slug'] ?? '');
        $provider = ProviderModel::findBySlug($slug);
        if (!$provider || ($provider['status'] !== 'active' && (current_user()['id'] ?? 0) !== (int) $provider['user_id'] && !is_staff())) {
            http_response_code(404);
            View::render('pages/404', ['pageTitle' => 'Provider Not Found — Kopii']);
            return;
        }

        ProviderModel::incrementViews((int) $provider['id']);

        $related = array_values(array_filter(
            ProviderModel::search(['category' => $provider['category_slug']], 4),
            static fn($p) => (int) $p['id'] !== (int) $provider['id']
        ));

        $shareImage = share_image_path($provider['cover_path'] ?: ($provider['avatar_path'] ?: ($provider['portfolio'][0]['image_path'] ?? null)));

        View::render('pages/provider', [
            'pageTitle'       => $provider['business_name'] . ' (' . $provider['city'] . ') — ' . $provider['category_name'] . ' | Kopii',
            'metaDescription' => $provider['headline'],
            'ogImage'         => $shareImage,
            'noindex'         => $provider['status'] !== 'active',
            'structuredData'  => $provider['status'] === 'active' ? [
                self::businessStructuredData($provider, $shareImage),
                structured_breadcrumbs([
                    ['Kopii', '/'],
                    [(string) $provider['category_name'], category_path((string) $provider['category_slug'])],
                    [(string) $provider['business_name'], '/provider/' . $provider['slug']],
                ]),
            ] : [],
            'currentRoute'    => '/provider',
            'provider'        => $provider,
            'related'         => array_slice($related, 0, 3),
            'products'        => $provider['status'] === 'active' ? ProductModel::forProvider((int) $provider['id'], true) : [],
        ]);
    }

    /** schema.org LocalBusiness for a listing's page: what search engines show as the business's details. */
    private static function businessStructuredData(array $provider, ?string $image): array
    {
        $data = [
            '@type'       => 'LocalBusiness',
            'name'        => (string) $provider['business_name'],
            'description' => text_excerpt((string) $provider['bio'], 300),
            'url'         => absolute_url('/provider/' . $provider['slug']),
            'telephone'   => '+' . normalize_ug_phone((string) $provider['phone']),
            'address'     => array_filter([
                '@type'           => 'PostalAddress',
                'streetAddress'   => trim((string) ($provider['address'] ?? '')) ?: null,
                'addressLocality' => trim((string) ($provider['neighborhood'] ?? '')) !== '' ? $provider['neighborhood'] . ', ' . $provider['city'] : (string) $provider['city'],
                'addressCountry'  => 'UG',
            ]),
        ];
        if ($image !== null) {
            $data['image'] = site_origin() . asset_url($image);
        }
        if ((int) $provider['starting_price_ugx'] > 0) {
            $data['priceRange'] = 'From ' . format_ugx($provider['starting_price_ugx']);
        }
        $hours = opening_hours($provider['opening_hours'] ?? null);
        foreach ($hours as $day => [$open, $close]) {
            $data['openingHoursSpecification'][] = [
                '@type'     => 'OpeningHoursSpecification',
                'dayOfWeek' => 'https://schema.org/' . WEEK_DAYS[$day][0],
                'opens'     => $open,
                'closes'    => $close,
            ];
        }
        $sameAs = array_values(array_filter([
            safe_url($provider['website'] ?? ''),
            !empty($provider['instagram']) ? 'https://www.instagram.com/' . ltrim((string) $provider['instagram'], '@') : '',
        ]));
        if (!empty($sameAs)) {
            $data['sameAs'] = $sameAs;
        }
        if ((int) $provider['review_count'] > 0) {
            $data['aggregateRating'] = [
                '@type'       => 'AggregateRating',
                'ratingValue' => (float) $provider['avg_rating'],
                'reviewCount' => (int) $provider['review_count'],
                'bestRating'  => 5,
            ];
        }
        return $data;
    }

    public function submitInquiry(array $params): void
    {
        verify_csrf();
        $slug = (string) ($params['slug'] ?? '');
        $provider = ProviderModel::findBySlug($slug);
        if (!$provider || $provider['status'] !== 'active') {
            flash('error', 'That provider is not accepting requests right now.');
            redirect_to('/explore');
        }

        // Honeypot spam protection
        if (!empty($_POST['website_confirm_hp'])) {
            redirect_to('/provider/' . $slug);
        }

        $providerId = (int) $provider['id'];
        $ip         = client_ip();
        if (RateLimiter::tooMany('inquiry', $ip, 20, 3600) || RateLimiter::tooMany('inquiry_provider', $ip . '|' . $providerId, 5, 3600)) {
            set_old_input($_POST);
            flash('error', 'You have sent a lot of requests in a short time. Please wait a little while before sending another.');
            redirect_to('/provider/' . $slug);
        }

        [$clean, $problems] = self::cleanLead($_POST);
        if (!empty($problems)) {
            set_old_input($_POST);
            flash('error', 'Nothing was sent yet. ' . implode(' ', $problems));
            redirect_to('/provider/' . $slug);
        }

        // A package can only be attached if it really belongs to this provider.
        $packageId = null;
        $wanted    = (int) ($_POST['package_id'] ?? 0);
        foreach ($provider['packages'] ?? [] as $package) {
            if ($wanted > 0 && (int) $package['id'] === $wanted) {
                $packageId = $wanted;
                break;
            }
        }

        RateLimiter::hit('inquiry', $ip);
        RateLimiter::hit('inquiry_provider', $ip . '|' . $providerId);

        $lead = [
            'provider_id'     => $providerId,
            'client_user_id'  => current_user()['id'] ?? null,
            'package_id'      => $packageId,
            'client_name'     => $clean['name'],
            'client_email'    => $clean['email'],
            'client_phone'    => $clean['phone'],
            'event_date'      => $clean['event_date'],
            'event_location'  => $clean['location'],
            'budget_ugx'      => $clean['budget'],
            'project_details' => $clean['details'],
        ];
        InquiryModel::create($lead);
        Notifier::newLead($providerId, $lead);
        Notifier::leadConfirmation($lead, [(string) $provider['business_name']]);

        self::confirmSent([
            'kind'           => 'quote',
            'names'          => [(string) $provider['business_name']],
            'first'          => $provider,
            'customer_phone' => $clean['phone'],
            'customer_email' => $clean['email'],
        ]);
    }

    public function submitReview(array $params): void
    {
        verify_csrf();
        $slug = (string) ($params['slug'] ?? '');
        $provider = ProviderModel::findBySlug($slug);
        if (!$provider || $provider['status'] !== 'active') {
            flash('error', 'That provider is not accepting reviews right now.');
            redirect_to('/explore');
        }

        if (!empty($_POST['review_hp_field'])) {
            redirect_to('/provider/' . $slug);
        }

        $providerId = (int) $provider['id'];
        $ip         = client_ip();
        if (RateLimiter::tooMany('review', $ip, 10, 3600) || RateLimiter::tooMany('review_provider', $ip . '|' . $providerId, 2, 86400)) {
            flash('error', 'You have already sent a review for this provider recently. Please try again later.');
            redirect_to('/provider/' . $slug);
        }

        $user = current_user();
        if ($user && (int) $user['id'] === (int) $provider['user_id']) {
            flash('error', 'You cannot review your own listing.');
            redirect_to('/provider/' . $slug);
        }

        $name    = trim((string) ($_POST['reviewer_name'] ?? ''));
        $rating  = (int) ($_POST['rating'] ?? 0);
        $comment = trim((string) ($_POST['comment'] ?? ''));
        $city    = trim((string) ($_POST['reviewer_city'] ?? ''));
        $service = trim((string) ($_POST['service_hired'] ?? ''));

        if (text_length($name) < 2 || text_length($name) > 80 || $rating < 1 || $rating > 5
            || text_length($comment) < 10 || text_length($comment) > 1500
            || text_length($city) > 80 || text_length($service) > 120) {
            flash('error', 'Please enter your name, choose a star rating (1–5), and write between 10 and 1,500 characters about your experience.');
            redirect_to('/provider/' . $slug);
        }

        if ($user && ReviewModel::existsFromUser($providerId, (int) $user['id'])) {
            flash('error', 'You have already reviewed this provider.');
            redirect_to('/provider/' . $slug);
        }

        // A review from someone who really asked this provider for a quote through Kopii goes live
        // straight away. Everything else waits for an administrator, so ratings (which drive the
        // ranking) cannot be bought, faked, or pumped by the provider's friends.
        $verifiedRequest = false;
        if ($user) {
            $account         = UserModel::findById((int) $user['id']);
            $emailConfirmed  = !empty($account['email_verified_at']);
            $verifiedRequest = InquiryModel::userHasContacted($providerId, (int) $user['id'], (string) $user['email'], $emailConfirmed);
        }

        ReviewModel::create([
            'provider_id'      => $providerId,
            'reviewer_user_id' => $user['id'] ?? null,
            'reviewer_name'    => $name,
            'reviewer_city'    => $city,
            'service_hired'    => $service,
            'rating'           => $rating,
            'comment'          => $comment,
            'status'           => $verifiedRequest ? ReviewModel::PUBLISHED : ReviewModel::PENDING,
            'verified_request' => $verifiedRequest,
        ]);

        RateLimiter::hit('review', $ip);
        RateLimiter::hit('review_provider', $ip . '|' . $providerId);

        if ($verifiedRequest) {
            Notify::user((int) $provider['user_id'], 'review.posted', 'New ' . $rating . '-star review from ' . $name, text_excerpt($comment, 300), '/provider/' . $slug . '#reviews');
        }

        // A review that is not public yet needs an administrator: say so by email, so it does not wait unseen.
        if (!$verifiedRequest) {
            Notifier::reviewWaiting((string) $provider['business_name'], [
                'reviewer_name' => $name,
                'rating'        => $rating,
                'comment'       => $comment,
            ]);
        }

        flash('success', $verifiedRequest
            ? 'Thank you! Your review is now live on ' . $provider['business_name'] . '\'s showcase.'
            : 'Thank you! Your review will appear on ' . $provider['business_name'] . '\'s showcase once the Kopii team has checked it.');
        redirect_to('/provider/' . $slug);
    }

    public function about(): void
    {
        $stats = ProviderModel::marketplaceStats();
        View::render('pages/about', [
            'pageTitle'    => 'About Kopii — Where Customers Meet Businesses in Uganda',
            'currentRoute' => '/about',
            'work'         => self::heroWork(),
            'stats'        => $stats,
        ]);
    }
}
