<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * @var string $tab        providers | work
 * @var array  $filters
 * @var ?array $activeCategory
 * @var int    $totalProviders
 * @var array  $workItems
 */
$forcedCategory = !empty($categoryPage);
$basePath = $forcedCategory ? category_path((string) $activeCategory['slug']) : '/explore';
$defaults = ['sort' => 'featured', 'tab' => 'providers', 'max_price' => 0];

// The query as it is now, without the forced category (it is part of a category page's address).
$current = query_with([
    'q' => $filters['q'], 'area' => $filters['area'], 'category' => $forcedCategory ? '' : $filters['category'],
    'city' => $filters['city'], 'type' => $filters['type'], 'max_price' => (int) $filters['max_price'],
    'verified' => $filters['verified'], 'open_now' => $filters['open_now'], 'sort' => $filters['sort'], 'tab' => $tab,
], [], $defaults);
if (!empty($shortlistIds)) {
    $current['shortlist'] = implode(',', $shortlistIds);
}
$link = static fn(array $changes = []): string => route_url($basePath, query_with($current, $changes, $defaults));
$toggle = static fn(string $key, mixed $on): string => route_url($basePath, query_with($current, [$key => ($current[$key] ?? null) == $on ? null : $on], $defaults));

// One-tap chips. "Under UGX 100k" and the towns switch between themselves and "off".
$chips = [
    ['label' => 'Verified only', 'href' => $toggle('verified', 1), 'on' => !empty($filters['verified'])],
    ['label' => 'Open now', 'href' => $toggle('open_now', 1), 'on' => !empty($filters['open_now'])],
    ['label' => 'Under UGX 100k', 'href' => $toggle('max_price', 100000), 'on' => (int) $filters['max_price'] === 100000],
];
foreach ($topTowns as $town) {
    $chips[] = ['label' => $town, 'href' => $toggle('city', $town), 'on' => strcasecmp((string) $filters['city'], $town) === 0];
}

// What is filtering the list right now, each with a link that removes it.
$priceLabels = [100000 => 'Under UGX 100k', 300000 => 'Up to UGX 300k', 500000 => 'Up to UGX 500k', 1000000 => 'Up to UGX 1M', 2500000 => 'Up to UGX 2.5M'];
$active = [];
if ($filters['q'] !== '') {
    $active[] = ['label' => '"' . $filters['q'] . '"', 'href' => $link(['q' => null])];
}
if ($filters['area'] !== '') {
    $active[] = ['label' => $filters['area'], 'href' => $link(['area' => null])];
}
if (!$forcedCategory && $activeCategory) {
    $active[] = ['label' => (string) $activeCategory['name'], 'href' => $link(['category' => null])];
}
if ($filters['city'] !== '') {
    $active[] = ['label' => $filters['city'], 'href' => $link(['city' => null])];
}
if ($filters['type'] !== '') {
    $active[] = ['label' => $filters['type'] === 'freelancer' ? 'Freelancers' : 'Businesses with a team', 'href' => $link(['type' => null])];
}
if ((int) $filters['max_price'] > 0) {
    $active[] = ['label' => $priceLabels[(int) $filters['max_price']] ?? 'Up to ' . format_ugx($filters['max_price']), 'href' => $link(['max_price' => null])];
}
if (!empty($filters['verified'])) {
    $active[] = ['label' => 'Verified', 'href' => $link(['verified' => null])];
}
if (!empty($filters['open_now'])) {
    $active[] = ['label' => 'Open now', 'href' => $link(['open_now' => null])];
}

$moreCount = count(array_filter([
    !$forcedCategory && $filters['category'] !== '', $filters['city'] !== '', $filters['type'] !== '',
    (int) $filters['max_price'] > 0, !empty($filters['verified']), !empty($filters['open_now']), $filters['sort'] !== 'featured',
]));

// "12 businesses in Kampala", "4 work photos for "wedding""
$place = $filters['area'] !== '' ? $filters['area'] : $filters['city'];
$countText = ($tab === 'work' ? count_noun(count($workItems), 'work photo', 'work photos') : count_noun((int) $totalProviders, 'business', 'businesses'))
    . ($place !== '' ? ' in ' . $place : '')
    . ($filters['q'] !== '' ? ' for "' . $filters['q'] . '"' : '');

// The two views of the same search: businesses, or their work photos.
ob_start(); ?>
<nav class="mode-tabs" aria-label="Show">
    <a class="mode-tab" href="<?= e($link(['tab' => null])) ?>" data-live-link<?= $tab === 'providers' ? ' aria-current="page"' : '' ?>>
        <?= svg_icon('user', 16) ?> Businesses <span class="tnum">(<?= (int) $totalProviders ?>)</span>
    </a>
    <a class="mode-tab" href="<?= e($link(['tab' => 'work'])) ?>" data-live-link<?= $tab === 'work' ? ' aria-current="page"' : '' ?>>
        <?= svg_icon('image', 16) ?> Work photos <span class="tnum">(<?= count($workItems) ?>)</span>
    </a>
</nav>
<?php $modeTabs = (string) ob_get_clean();

$sheetFields = static function () use ($forcedCategory, $categories, $filters, $cities, $priceLabels): void { ?>
    <?php if (!$forcedCategory): ?>
        <div class="field">
            <label for="f-cat">Category</label>
            <select id="f-cat" name="category">
                <option value="">All categories</option>
                <?php View::partial('category_options', ['categories' => $categories, 'valueKey' => 'slug', 'selected' => $filters['category'], 'showCounts' => true]); ?>
            </select>
        </div>
    <?php endif; ?>
    <div class="field">
        <label for="f-city">Town</label>
        <select id="f-city" name="city">
            <option value="">All of Uganda</option>
            <?php foreach ($cities as $c): ?>
                <option value="<?= e($c) ?>"<?= strcasecmp((string) $filters['city'], $c) === 0 ? ' selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="f-type">Who</label>
        <select id="f-type" name="type">
            <option value="">Freelancers and businesses</option>
            <option value="freelancer"<?= $filters['type'] === 'freelancer' ? ' selected' : '' ?>>Freelancers (one person)</option>
            <option value="business"<?= $filters['type'] === 'business' ? ' selected' : '' ?>>Businesses with a team</option>
        </select>
    </div>
    <div class="field">
        <label for="f-price">Starting price</label>
        <select id="f-price" name="max_price">
            <option value="0">Any price</option>
            <?php foreach ($priceLabels as $val => $lbl): ?>
                <option value="<?= $val ?>"<?= (int) $filters['max_price'] === $val ? ' selected' : '' ?>><?= e($lbl) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="f-sort">Sort by</label>
        <select id="f-sort" name="sort">
            <option value="featured"<?= $filters['sort'] === 'featured' ? ' selected' : '' ?>>Recommended</option>
            <option value="rating"<?= $filters['sort'] === 'rating' ? ' selected' : '' ?>>Best rated</option>
            <option value="price_asc"<?= $filters['sort'] === 'price_asc' ? ' selected' : '' ?>>Lowest price</option>
            <option value="work"<?= $filters['sort'] === 'work' ? ' selected' : '' ?>>Most work photos</option>
            <option value="newest"<?= $filters['sort'] === 'newest' ? ' selected' : '' ?>>Newest</option>
        </select>
    </div>
    <div class="filter-checks">
        <div class="checkbox-row">
            <input type="checkbox" id="f-verified" name="verified" value="1"<?= !empty($filters['verified']) ? ' checked' : '' ?>>
            <label for="f-verified">Verified businesses only</label>
        </div>
        <div class="checkbox-row">
            <input type="checkbox" id="f-open" name="open_now" value="1"<?= !empty($filters['open_now']) ? ' checked' : '' ?>>
            <label for="f-open">Open now</label>
        </div>
    </div>
<?php };
?>
<nav class="breadcrumb-bar" aria-label="Breadcrumb">
    <div class="container">
        <ol class="breadcrumb-list">
            <li><a href="<?= e(route_url('/')) ?>">Kopii</a></li>
            <li aria-hidden="true">/</li>
            <?php if (!empty($activeCategory)): ?>
                <li><a href="<?= e(route_url('/explore')) ?>">Explore</a></li>
                <li aria-hidden="true">/</li>
                <?php if (!empty($parentCategory)): ?>
                    <li><a href="<?= e(route_url(category_path((string) $parentCategory['slug']))) ?>"><?= e($parentCategory['name']) ?></a></li>
                    <li aria-hidden="true">/</li>
                <?php endif; ?>
                <li aria-current="page"><?= e($activeCategory['name']) ?></li>
            <?php else: ?>
                <li aria-current="page"><?= $tab === 'work' ? 'Work photos' : 'Explore' ?></li>
            <?php endif; ?>
        </ol>
    </div>
</nav>

<section class="explore-bar">
    <div class="container">
        <div class="explore-head">
            <div class="explore-head-text">
                <h1 class="page-title" data-live="heading"><?= e($heading) ?></h1>
                <?php if (!empty($activeCategory['description'])): ?>
                    <p class="text-muted m-0 category-description"><?= e($activeCategory['description']) ?></p>
                <?php else: ?>
                    <p class="text-muted m-0 explore-intro">See photos of real work and prices in UGX, then contact the business directly.</p>
                <?php endif; ?>
                <?php View::partial('how_it_works', ['for' => 'customer']); ?>
            </div>
            <a href="<?= e(route_url('/hire', array_filter(['category' => $filters['category'], 'city' => $filters['city']]))) ?>" class="btn btn-outline explore-match">
                Get matched
            </a>
        </div>
        <?php if (!empty($subcategories)): ?>
            <nav class="subcategory-nav" aria-label="<?= e(($parentCategory['name'] ?? $activeCategory['name']) . ' subcategories') ?>">
                <ul role="list">
                    <?php $parentForChips = $parentCategory ?? $activeCategory; ?>
                    <li><a class="chip" href="<?= e(route_url(category_path((string) $parentForChips['slug']))) ?>"<?= (int) $parentForChips['id'] === (int) $activeCategory['id'] ? ' aria-current="page"' : '' ?>>All <?= e($parentForChips['name']) ?></a></li>
                    <?php foreach ($subcategories as $sub): ?>
                        <li>
                            <a class="chip" href="<?= e(route_url(category_path((string) $sub['slug']))) ?>"<?= (int) $sub['id'] === (int) $activeCategory['id'] ? ' aria-current="page"' : '' ?>>
                                <?= e($sub['name']) ?><?php if ((int) $sub['provider_count'] > 0): ?> <span class="tnum">(<?= (int) $sub['provider_count'] ?>)</span><?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        <?php endif; ?>

        <?php View::partial('filter_bar', [
            'action'     => $basePath,
            'label'      => 'Search businesses',
            'hidden'     => array_filter(['tab' => $tab === 'work' ? 'work' : '', 'shortlist' => $current['shortlist'] ?? '']),
            'search'     => ['q', 'f-q', 'What do you need?', $filters['q'], 'e.g. plumber, wedding photos, cake'],
            'location'   => ['area', 'f-area', 'Town or area', $filters['area'], 'e.g. Ntinda, Gulu', 'datalist' => array_values(array_unique(array_merge($cities, $areaSuggestions)))],
            'moreFields' => $sheetFields,
            'moreCount'  => $moreCount,
            'chips'      => $chips,
            'nearMe'     => ['towns' => $townCoords],
            'active'     => $active,
            'clearHref'  => route_url($basePath, $tab === 'work' ? ['tab' => 'work'] : []),
            'countText'  => $countText,
            'openHref'   => route_url($basePath, $current + ['filters' => 'open']),
            'closeHref'  => route_url($basePath, $current),
            'sheetOpen'  => ($_GET['filters'] ?? '') === 'open',
            'above'      => $modeTabs,
            'defaults'   => $defaults,
        ]); ?>
    </div>
</section>

<section class="section-pad-sm results-section">
    <div class="container" data-live="results" id="results" tabindex="-1">
        <?php if (!empty($shortlistMode)): ?>
            <p class="compare-note">
                Comparing the businesses you saved.
                <a href="<?= e(route_url('/explore')) ?>">See all businesses</a>
            </p>
        <?php endif; ?>

        <?php if ($tab === 'work'): ?>
            <?php if (empty($workItems)): ?>
                <?php View::partial('no_results', ['what' => 'work photos', 'filters' => $filters, 'suggestions' => $suggestions, 'clearHref' => route_url($basePath, ['tab' => 'work']), 'allUgandaHref' => $place !== '' ? $link(['city' => null, 'area' => null]) : null]); ?>
            <?php else: ?>
                <div class="work-grid">
                    <?php foreach ($workItems as $w): ?>
                        <?php View::partial('work_card', ['w' => $w]); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <?php if (empty($providers)): ?>
                <?php
                // A category nobody has joined yet is an invitation, not a dead end. Only when it is the sole filter.
                $onlyCategory = $activeCategory !== null && $filters['q'] === '' && $filters['city'] === '' && $filters['area'] === '' && $filters['type'] === '' && (int) $filters['max_price'] === 0 && empty($filters['verified']) && empty($filters['open_now']);
                ?>
                <?php if ($onlyCategory): ?>
                    <div class="content-panel empty-state">
                        <h2>Nobody is listed in <?= e($activeCategory['name']) ?> yet</h2>
                        <p class="text-muted">Do this kind of work? List your business free and be the first customers find. Need it done now? <a href="<?= e(route_url('/opportunities/new')) ?>">Post what you need</a> and businesses will send you offers.</p>
                        <div class="empty-actions">
                            <a href="<?= e(route_url('/opportunities/new', ['category' => $activeCategory['slug']])) ?>" class="btn btn-primary">Post what you need</a>
                            <a href="<?= e(route_url('/register/business')) ?>" class="btn btn-outline">List my business free</a>
                        </div>
                    </div>
                <?php else: ?>
                    <?php View::partial('no_results', ['what' => 'businesses', 'filters' => $filters, 'suggestions' => $suggestions, 'clearHref' => route_url($basePath), 'allUgandaHref' => $place !== '' ? $link(['city' => null, 'area' => null]) : null]); ?>
                <?php endif; ?>
            <?php else: ?>
                <div class="provider-grid">
                    <?php foreach ($providers as $i => $p): ?>
                        <?php View::partial('provider_card', ['p' => $p, 'eager' => $i === 0]); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
