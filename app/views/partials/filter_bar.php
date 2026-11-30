<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * The search and filter bar used by Explore, category pages, the work gallery, the shop and the
 * opportunities board.
 *
 * Phones (under 768px) see one search box, one location box, a "Filters (n)" button that opens the
 * other filters in a bottom sheet, a row of one-tap chips, the live result count and the active
 * filters. Wider screens see every field inline.
 *
 * Without JavaScript everything still works: the form submits to the same page, the chips are links,
 * and "Filters" is a link that reloads the page with the sheet shown in place (?filters=open).
 * With JavaScript (app.js, initLiveFilters) results refresh as filters change, the sheet is a modal
 * dialog, and the address bar keeps up so the link can be shared.
 *
 * @var string   $action     the page's path, e.g. /explore
 * @var string   $label      what the search landmark is called, e.g. "Search businesses"
 * @var array    $hidden     name => value, kept with every search (e.g. the explore tab)
 * @var array    $search     [name, id, label, value, placeholder]
 * @var array    $location   [name, id, label, value, placeholder, 'options' => list|null, 'datalist' => list|null]
 * @var callable $moreFields prints the fields that live in the sheet
 * @var int      $moreCount  how many of those are set (shown on the Filters button)
 * @var array    $chips      list of ['label' => , 'href' => , 'on' => bool]
 * @var ?array   $nearMe     ['towns' => [name => [lat, lng]]] or null when the page has no town filter
 * @var array    $active     list of ['label' => , 'href' => ] (the remove link)
 * @var string   $clearHref
 * @var string   $countText
 * @var string   $openHref   this page with ?filters=open (no-JS "Filters" link)
 * @var string   $closeHref  this page without it
 * @var bool     $sheetOpen
 * @var string   $above      optional HTML (already escaped) printed above the count, e.g. view tabs
 * @var array    $defaults   name => value that means "no filter" (left out of shared links)
 */
$moreCount = (int) ($moreCount ?? 0);
$sheetOpen = !empty($sheetOpen);
$locOptions  = $location['options'] ?? null;
$locDatalist = $location['datalist'] ?? null;
?>
<search class="filter-bar" aria-label="<?= e($label) ?>">
    <form action="<?= e(route_url($action)) ?>" method="GET" class="filter-form" data-live-filter novalidate
          data-defaults="<?= e((string) json_encode(array_map('strval', $defaults ?? []))) ?>">
        <?php foreach ($hidden ?? [] as $hName => $hValue): ?>
            <input type="hidden" name="<?= e($hName) ?>" value="<?= e($hValue) ?>">
        <?php endforeach; ?>

        <div class="filter-main">
            <div class="field filter-q">
                <label for="<?= e($search[1]) ?>"><?= e($search[2]) ?></label>
                <span class="input-icon"><?= svg_icon('search', 20) ?></span>
                <input type="search" id="<?= e($search[1]) ?>" name="<?= e($search[0]) ?>" value="<?= e($search[3]) ?>"
                       placeholder="<?= e($search[4]) ?>" maxlength="80" autocomplete="off" spellcheck="false" enterkeyhint="search">
            </div>
            <div class="filter-where-row">
                <div class="field filter-where">
                    <label for="<?= e($location[1]) ?>"><?= e($location[2]) ?></label>
                    <span class="input-icon"><?= svg_icon('map-pin', 20) ?></span>
                    <?php if (is_array($locOptions)): ?>
                        <select id="<?= e($location[1]) ?>" name="<?= e($location[0]) ?>">
                            <option value=""><?= e($location[4]) ?></option>
                            <?php foreach ($locOptions as $opt): ?>
                                <option value="<?= e($opt) ?>"<?= strcasecmp((string) $location[3], (string) $opt) === 0 ? ' selected' : '' ?>><?= e($opt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input type="search" id="<?= e($location[1]) ?>" name="<?= e($location[0]) ?>" value="<?= e($location[3]) ?>"
                               placeholder="<?= e($location[4]) ?>" maxlength="60" autocomplete="off" spellcheck="false" enterkeyhint="search"
                               <?= is_array($locDatalist) ? 'list="' . e($location[1]) . '-list"' : '' ?>>
                        <?php if (is_array($locDatalist)): ?>
                            <datalist id="<?= e($location[1]) ?>-list">
                                <?php foreach ($locDatalist as $place): ?>
                                    <option value="<?= e($place) ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <a class="btn btn-outline filter-toggle" href="<?= e($openHref) ?>#filter-sheet" data-filter-open aria-haspopup="dialog">
                    <?= svg_icon('layers', 20) ?>
                    <span>Filters<?php if ($moreCount > 0): ?> <span class="filter-toggle-count tnum">(<?= $moreCount ?>)</span><?php endif; ?></span>
                </a>
            </div>
        </div>

        <dialog class="filter-sheet" id="filter-sheet" aria-labelledby="filter-sheet-title"<?= $sheetOpen ? ' open data-server-open' : '' ?>>
            <div class="filter-sheet-head">
                <h2 id="filter-sheet-title">Filters</h2>
                <a class="btn btn-ghost filter-sheet-close" href="<?= e($closeHref) ?>" data-filter-close aria-label="Close filters">
                    <?= svg_icon('close', 20) ?>
                </a>
            </div>
            <div class="filter-sheet-body">
                <?php $moreFields(); ?>
            </div>
            <div class="filter-sheet-foot">
                <a class="btn btn-ghost" href="<?= e($clearHref) ?>">Clear all</a>
                <button type="submit" class="btn btn-primary" data-filter-apply>
                    <span data-apply-label>Show results</span>
                </button>
            </div>
        </dialog>
    </form>

    <div data-live="summary" class="filter-summary">
        <?php if (!empty($chips) || $nearMe !== null): ?>
            <ul class="quick-chips" role="list" aria-label="Quick filters">
                <?php if ($nearMe !== null): ?>
                    <li hidden data-near-me-item>
                        <button type="button" class="chip" data-near-me data-towns="<?= e((string) json_encode($nearMe['towns'])) ?>">
                            <?= svg_icon('map-pin', 16) ?> Near me
                        </button>
                    </li>
                <?php endif; ?>
                <?php foreach ($chips as $chip): ?>
                    <li>
                        <a class="chip<?= !empty($chip['on']) ? ' is-on' : '' ?>" href="<?= e($chip['href']) ?>" data-live-link<?= !empty($chip['on']) ? ' aria-current="true"' : '' ?>>
                            <?php if (!empty($chip['on'])): ?><?= svg_icon('check', 16) ?><?php endif; ?>
                            <?= e($chip['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?= $above ?? '' ?>

        <div class="result-line">
            <p class="result-count" id="result-count" role="status" aria-live="polite" data-result-count><?= e($countText) ?></p>
            <?php if (!empty($active)): ?>
                <ul class="active-filters" role="list" aria-label="Filters in use">
                    <?php foreach ($active as $a): ?>
                        <li>
                            <a class="chip is-on chip-remove" href="<?= e($a['href']) ?>" data-live-link>
                                <?= e($a['label']) ?> <?= svg_icon('close', 16) ?><span class="visually-hidden">, remove this filter</span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    <li><a class="chip chip-clear" href="<?= e($clearHref) ?>" data-live-link>Clear all</a></li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</search>
