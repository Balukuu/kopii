<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * @var array $filters q, kind, category, city
 * @var array $kinds   key => label
 * @var array $categories
 * @var array $cities
 * @var array $opportunities
 * @var int   $page
 * @var int   $pages
 * @var int   $total
 */
$current = query_with($filters);
$activeFilters = $current;
$link   = static fn(array $changes = []): string => route_url('/opportunities', query_with($current, $changes));
$toggle = static fn(string $key, string $on): string => route_url('/opportunities', query_with($current, [$key => ($current[$key] ?? null) === $on ? null : $on]));

$chips = [];
foreach ($kinds as $key => $label) {
    $chips[] = ['label' => $label, 'href' => $toggle('kind', $key), 'on' => $filters['kind'] === $key];
}
foreach ($topTowns as $town) {
    $chips[] = ['label' => $town, 'href' => $toggle('city', $town), 'on' => strcasecmp($filters['city'], $town) === 0];
}

$categoryName = '';
foreach ($categories as $cat) {
    if ($cat['slug'] === $filters['category']) {
        $categoryName = (string) $cat['name'];
    }
}
$active = [];
if ($filters['q'] !== '') {
    $active[] = ['label' => '"' . $filters['q'] . '"', 'href' => $link(['q' => null])];
}
if ($filters['kind'] !== '') {
    $active[] = ['label' => $kinds[$filters['kind']] ?? $filters['kind'], 'href' => $link(['kind' => null])];
}
if ($categoryName !== '') {
    $active[] = ['label' => $categoryName, 'href' => $link(['category' => null])];
}
if ($filters['city'] !== '') {
    $active[] = ['label' => $filters['city'], 'href' => $link(['city' => null])];
}

$moreCount = count(array_filter([$filters['kind'] !== '', $filters['category'] !== '']));
$countText = count_noun((int) $total, 'open request', 'open requests')
    . ($filters['city'] !== '' ? ' in ' . $filters['city'] : '')
    . ($filters['q'] !== '' ? ' for "' . $filters['q'] . '"' : '');

$sheetFields = static function () use ($kinds, $categories, $filters): void { ?>
    <div class="field">
        <label for="o-kind">Kind</label>
        <select id="o-kind" name="kind">
            <option value="">All kinds</option>
            <?php foreach ($kinds as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= $filters['kind'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="o-cat">Category</label>
        <select id="o-cat" name="category">
            <option value="">All categories</option>
            <?php View::partial('category_options', ['categories' => $categories, 'valueKey' => 'slug', 'selected' => $filters['category']]); ?>
        </select>
    </div>
<?php };
?>
<nav class="breadcrumb-bar" aria-label="Breadcrumb">
    <div class="container">
        <ol class="breadcrumb-list">
            <li><a href="<?= e(route_url('/')) ?>">Kopii</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="<?= e(route_url('/explore')) ?>">Explore</a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page">Customer requests</li>
        </ol>
    </div>
</nav>

<section class="explore-bar">
    <div class="container">
        <div class="explore-head">
            <div class="explore-head-text">
                <h1 class="page-title">What customers need</h1>
                <p class="text-muted m-0 explore-intro">Jobs, projects, tenders and supply requests from customers and businesses. Send an offer with your price and timeline.</p>
                <?php View::partial('how_it_works', ['for' => 'requests']); ?>
            </div>
            <a href="<?= e(route_url('/opportunities/new')) ?>" class="btn btn-primary explore-post"><?= svg_icon('plus', 16) ?> Post a request</a>
        </div>

        <?php View::partial('filter_bar', [
            'action'     => '/opportunities',
            'label'      => 'Search requests',
            'hidden'     => [],
            'search'     => ['q', 'o-q', 'Search requests', $filters['q'], 'e.g. photographer, logo, fabric'],
            'location'   => ['city', 'o-city', 'Where', $filters['city'], 'Anywhere in Uganda', 'options' => $cities],
            'moreFields' => $sheetFields,
            'moreCount'  => $moreCount,
            'chips'      => $chips,
            'nearMe'     => ['towns' => $townCoords],
            'active'     => $active,
            'clearHref'  => route_url('/opportunities'),
            'countText'  => $countText,
            'openHref'   => route_url('/opportunities', $current + ['filters' => 'open']),
            'closeHref'  => route_url('/opportunities', $current),
            'sheetOpen'  => ($_GET['filters'] ?? '') === 'open',
            'defaults'   => [],
        ]); ?>
    </div>
</section>

<section class="section-pad-sm results-section">
    <div class="container" data-live="results" id="results" tabindex="-1">
        <?php if (empty($opportunities)): ?>
            <div class="content-panel empty-state">
                <h2><?= empty($activeFilters) ? 'Nothing is open right now' : 'No open requests match that search' ?></h2>
                <p class="text-muted">Need something done? Post it, and businesses will contact you with prices.</p>
                <div class="empty-actions">
                    <a href="<?= e(route_url('/opportunities/new', query_with(['title' => $filters['q'], 'city' => $filters['city']]))) ?>" class="btn btn-primary btn-lg"><?= svg_icon('plus', 20) ?> Post what you need</a>
                    <?php if (!empty($activeFilters)): ?>
                        <a href="<?= e(route_url('/opportunities')) ?>" class="btn btn-outline" data-live-link>Clear filters</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="opp-list">
                <?php foreach ($opportunities as $o): ?>
                    <?php View::partial('opportunity_card', ['o' => $o, 'kinds' => $kinds]); ?>
                <?php endforeach; ?>
            </div>
            <?php View::partial('admin_pager', ['page' => $page, 'pages' => $pages, 'total' => $total, 'path' => '/opportunities', 'query' => $activeFilters]); ?>
        <?php endif; ?>
    </div>
</section>
