<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * @var string $heading
 * @var array  $filters   q, category, city, max_price, in_stock, condition, sort
 * @var ?array $activeCategory
 * @var array  $categories rows from ProductModel::categories()
 * @var array  $cities
 * @var array  $conditions key => label
 * @var array  $products
 * @var int    $page
 * @var int    $pages
 * @var int    $total
 */
$user = current_user();
$defaults = ['sort' => 'newest', 'max_price' => 0];
$current  = query_with($filters, [], $defaults);
$link     = static fn(array $changes = []): string => route_url('/shop', query_with($current, $changes, $defaults));
$toggle   = static fn(string $key, mixed $on): string => route_url('/shop', query_with($current, [$key => ($current[$key] ?? null) == $on ? null : $on], $defaults));
$activeFilters = $current;

$priceLabels = [25000 => 'Under UGX 25k', 100000 => 'Under UGX 100k', 250000 => 'Under UGX 250k', 1000000 => 'Under UGX 1M'];

$chips = [
    ['label' => 'In stock', 'href' => $toggle('in_stock', 1), 'on' => !empty($filters['in_stock'])],
    ['label' => 'Under UGX 100k', 'href' => $toggle('max_price', 100000), 'on' => (int) $filters['max_price'] === 100000],
];
foreach ($topTowns as $town) {
    $chips[] = ['label' => $town, 'href' => $toggle('city', $town), 'on' => strcasecmp($filters['city'], $town) === 0];
}

$active = [];
if ($filters['q'] !== '') {
    $active[] = ['label' => '"' . $filters['q'] . '"', 'href' => $link(['q' => null])];
}
if ($activeCategory) {
    $active[] = ['label' => (string) $activeCategory['name'], 'href' => $link(['category' => null])];
}
if ($filters['city'] !== '') {
    $active[] = ['label' => $filters['city'], 'href' => $link(['city' => null])];
}
if ((int) $filters['max_price'] > 0) {
    $active[] = ['label' => $priceLabels[(int) $filters['max_price']] ?? 'Up to ' . format_ugx($filters['max_price']), 'href' => $link(['max_price' => null])];
}
if ($filters['condition'] !== '') {
    $active[] = ['label' => $conditions[$filters['condition']] ?? $filters['condition'], 'href' => $link(['condition' => null])];
}
if (!empty($filters['in_stock'])) {
    $active[] = ['label' => 'In stock', 'href' => $link(['in_stock' => null])];
}

$moreCount = count(array_filter([$filters['category'] !== '', (int) $filters['max_price'] > 0, $filters['condition'] !== '', !empty($filters['in_stock']), $filters['sort'] !== 'newest']));
$countText = count_noun((int) $total, 'product', 'products')
    . ($filters['city'] !== '' ? ' in ' . $filters['city'] : '')
    . ($filters['q'] !== '' ? ' for "' . $filters['q'] . '"' : '');

$sheetFields = static function () use ($categories, $filters, $conditions, $priceLabels): void { ?>
    <div class="field">
        <label for="s-cat">Category</label>
        <select id="s-cat" name="category">
            <option value="">All categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= e($cat['slug']) ?>"<?= $filters['category'] === $cat['slug'] ? ' selected' : '' ?>><?= e($cat['name']) ?> (<?= (int) $cat['product_count'] ?>)</option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="s-price">Price</label>
        <select id="s-price" name="max_price">
            <option value="0">Any price</option>
            <?php foreach ($priceLabels as $val => $lbl): ?>
                <option value="<?= $val ?>"<?= (int) $filters['max_price'] === $val ? ' selected' : '' ?>><?= e($lbl) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="s-cond">Condition</label>
        <select id="s-cond" name="condition">
            <option value="">New or used</option>
            <?php foreach ($conditions as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= $filters['condition'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="s-sort">Sort by</label>
        <select id="s-sort" name="sort">
            <option value="newest"<?= $filters['sort'] === 'newest' ? ' selected' : '' ?>>Newest first</option>
            <option value="price_asc"<?= $filters['sort'] === 'price_asc' ? ' selected' : '' ?>>Price: low to high</option>
            <option value="price_desc"<?= $filters['sort'] === 'price_desc' ? ' selected' : '' ?>>Price: high to low</option>
            <option value="popular"<?= $filters['sort'] === 'popular' ? ' selected' : '' ?>>Most viewed</option>
        </select>
    </div>
    <div class="filter-checks">
        <div class="checkbox-row">
            <input type="checkbox" id="s-stock" name="in_stock" value="1"<?= !empty($filters['in_stock']) ? ' checked' : '' ?>>
            <label for="s-stock">Hide items that are out of stock</label>
        </div>
    </div>
<?php };
?>
<nav class="breadcrumb-bar" aria-label="Breadcrumb">
    <div class="container">
        <ol class="breadcrumb-list">
            <li><a href="<?= e(route_url('/')) ?>">Kopii</a></li>
            <li aria-hidden="true">/</li>
            <?php if ($activeCategory): ?>
                <li><a href="<?= e(route_url('/shop')) ?>">Shop</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page"><?= e($activeCategory['name']) ?></li>
            <?php else: ?>
                <li aria-current="page">Shop</li>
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
                <?php endif; ?>
                <p class="text-muted m-0 explore-intro">Prices in UGX. Message the seller to ask questions and agree delivery. Kopii doesn&rsquo;t take payments yet.</p>
            </div>
            <a href="<?= e(route_url($user ? '/dashboard' : '/register/business', $user ? ['tab' => 'products'] : [])) ?>" class="btn btn-outline explore-match">Sell on Kopii</a>
        </div>

        <nav class="subcategory-nav" aria-label="Shop categories" data-live="categories">
            <ul role="list">
                <li><a class="chip" href="<?= e($link(['category' => null, 'page' => null])) ?>" data-live-link<?= $filters['category'] === '' ? ' aria-current="page"' : '' ?>>All</a></li>
                <?php foreach ($categories as $cat): ?>
                    <?php if ((int) $cat['product_count'] > 0 || $filters['category'] === $cat['slug']): ?>
                        <li><a class="chip" href="<?= e($link(['category' => $cat['slug'], 'page' => null])) ?>" data-live-link<?= $filters['category'] === $cat['slug'] ? ' aria-current="page"' : '' ?>><?= e($cat['name']) ?></a></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </nav>

        <?php View::partial('filter_bar', [
            'action'     => '/shop',
            'label'      => 'Search products',
            'hidden'     => [],
            'search'     => ['q', 's-q', 'What are you looking for?', $filters['q'], 'e.g. coffee, kitenge, phone'],
            'location'   => ['city', 's-city', 'Seller\'s town', $filters['city'], 'All towns', 'options' => $cities],
            'moreFields' => $sheetFields,
            'moreCount'  => $moreCount,
            'chips'      => $chips,
            'nearMe'     => ['towns' => $townCoords],
            'active'     => $active,
            'clearHref'  => route_url('/shop'),
            'countText'  => $countText,
            'openHref'   => route_url('/shop', $current + ['filters' => 'open']),
            'closeHref'  => route_url('/shop', $current),
            'sheetOpen'  => ($_GET['filters'] ?? '') === 'open',
            'defaults'   => $defaults,
        ]); ?>
    </div>
</section>

<section class="section-pad-sm results-section">
    <div class="container" data-live="results" id="results" tabindex="-1">
        <?php if (empty($products)): ?>
            <?php View::partial('no_results', [
                'what'          => 'products',
                'filters'       => $filters,
                'suggestions'   => [],
                'clearHref'     => route_url('/shop'),
                'allUgandaHref' => $filters['city'] !== '' ? $link(['city' => null]) : null,
                'searchPath'    => '/shop',
            ]); ?>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $i => $p): ?>
                    <?php View::partial('product_card', ['p' => $p, 'eager' => $i === 0]); ?>
                <?php endforeach; ?>
            </div>
            <?php View::partial('admin_pager', ['page' => $page, 'pages' => $pages, 'total' => $total, 'path' => '/shop', 'query' => $activeFilters]); ?>
        <?php endif; ?>
    </div>
</section>
