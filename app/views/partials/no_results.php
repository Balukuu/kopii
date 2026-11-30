<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * A search that found nothing is never a dead end: say what was searched, offer a spelling fix and
 * the closest categories, a wider search, and a way for businesses to come to the customer.
 *
 * @var string  $what          "businesses", "work photos", "products", "opportunities"
 * @var array   $filters       the page's filters (q, city, area, ...)
 * @var array   $suggestions   CategoryModel::suggestFor() result, or [] when not relevant
 * @var string  $clearHref
 * @var ?string $allUgandaHref the same search without the town, or null when no town was set
 * @var string  $searchPath    where a "did you mean" search goes (default /explore)
 */
$q      = trim((string) ($filters['q'] ?? ''));
$town   = trim((string) (($filters['area'] ?? '') !== '' ? $filters['area'] : ($filters['city'] ?? '')));
$didYou = $suggestions['didYouMean'] ?? null;
$cats   = $suggestions['categories'] ?? [];
$searchPath = $searchPath ?? '/explore';
?>
<div class="content-panel empty-state" role="region" aria-labelledby="no-results-title">
    <h2 id="no-results-title">
        <?php if ($q !== ''): ?>
            No <?= e($what) ?> found for &ldquo;<?= e($q) ?>&rdquo;<?= $town !== '' ? ' in ' . e($town) : '' ?>
        <?php else: ?>
            No <?= e($what) ?> match these filters<?= $town !== '' ? ' in ' . e($town) : '' ?>
        <?php endif; ?>
    </h2>

    <?php if ($didYou !== null): ?>
        <p class="did-you-mean">
            Did you mean
            <a href="<?= e(route_url($searchPath, query_with(['q' => $didYou, 'city' => $filters['city'] ?? '', 'area' => $filters['area'] ?? '']))) ?>">&ldquo;<?= e($didYou) ?>&rdquo;</a>?
        </p>
    <?php endif; ?>

    <?php if (!empty($cats)): ?>
        <p class="text-muted">Try one of these:</p>
        <ul class="suggest-list" role="list">
            <?php foreach ($cats as $cat): ?>
                <li>
                    <a class="chip" href="<?= e(route_url(category_path((string) $cat['slug']), query_with(['city' => $filters['city'] ?? '']))) ?>">
                        <?= svg_icon((string) ($cat['icon'] ?? 'briefcase'), 16) ?> <?= e($cat['name']) ?>
                        <?php if ((int) ($cat['provider_count'] ?? 0) > 0): ?><span class="tnum">(<?= (int) $cat['provider_count'] ?>)</span><?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
            <?php if ($allUgandaHref !== null): ?>
                <li><a class="chip" href="<?= e($allUgandaHref) ?>" data-live-link><?= svg_icon('globe', 16) ?> Try all of Uganda</a></li>
            <?php endif; ?>
        </ul>
    <?php elseif ($allUgandaHref !== null): ?>
        <p><a class="chip" href="<?= e($allUgandaHref) ?>" data-live-link><?= svg_icon('globe', 16) ?> Try all of Uganda</a></p>
    <?php endif; ?>

    <div class="post-need">
        <p><strong>Can&rsquo;t find it?</strong> Tell businesses what you need. They will contact you with prices.</p>
        <a class="btn btn-primary btn-lg" href="<?= e(route_url('/opportunities/new', query_with(['title' => $q, 'city' => $filters['city'] ?? '']))) ?>">
            <?= svg_icon('plus', 20) ?> Post what you need
        </a>
    </div>

    <p class="empty-clear"><a href="<?= e($clearHref) ?>" data-live-link>Clear all filters</a></p>
</div>
