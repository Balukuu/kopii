<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * A business card: the photo fades into a dark colour taken from the photo itself, with the name,
 * a price pill, one line of facts, what they do, a few tags, and two actions (their page and
 * WhatsApp). Full cards can be swiped through up to three photos (CSS scroll snap, so it works
 * without JavaScript; app.js adds the dots and arrows). Compact cards show one photo.
 *
 * @var array $p
 * @var bool  $compact
 * @var bool  $eager   the first card on a page: its photo is what the visitor sees first
 */
$compact    = !empty($compact);
$eager      = !empty($eager);
$shots      = array_values(array_filter($p['portfolio_preview'] ?? [], static fn($s) => !empty($s['image_path'])));
$shots      = array_slice($shots, 0, $compact ? 1 : 3);
$profileUrl = route_url('/provider/' . $p['slug']);
$name       = (string) $p['business_name'];
$firstPhoto = $shots[0]['image_path'] ?? ($p['cover_path'] ?? null);
$tint       = image_tint($firstPhoto);
$price      = (int) ($p['starting_price_ugx'] ?? 0);
$reviews    = (int) ($p['review_count'] ?? 0);

$matchReasons = !empty($p['match_reasons']) && is_array($p['match_reasons']) ? array_slice($p['match_reasons'], 0, 3) : [];
$chips = $matchReasons ?: array_slice(array_filter(array_map('trim', explode(',', (string) ($p['specialties'] ?? '')))), 0, 2);
if (!$matchReasons && !empty($p['years_experience']) && count($chips) < 3) {
    $chips[] = (int) $p['years_experience'] . '+ years';
}
// Photos are shown the width of the card: a third of a wide screen, half a tablet, most of a phone.
$sizes = '(min-width: 64rem) 23rem, (min-width: 48rem) 45vw, 88vw';
?>
<article class="listing-card<?= $compact ? ' is-compact' : '' ?>" style="--tint: <?= e($tint) ?>">
    <div class="lc-media">
        <?php if (count($shots) > 1): ?>
            <div class="lc-track" data-lc-track tabindex="0" role="group" aria-label="<?= e(count($shots) . ' photos of ' . $name) ?>">
        <?php else: ?>
            <div class="lc-track is-single">
        <?php endif; ?>
            <?php if ($shots === [] && empty($p['cover_path'])): ?>
                <div class="lc-slide lc-placeholder" aria-hidden="true">
                    <?= svg_icon($p['category_icon'] ?? 'camera', 24) ?>
                    <span><?= e($p['category_name']) ?></span>
                </div>
            <?php elseif ($shots === []): ?>
                <a class="lc-slide" href="<?= e($profileUrl) ?>" tabindex="-1" aria-hidden="true">
                    <?= picture($p['cover_path'], '', $sizes, 640, 480, ['eager' => $eager]) ?>
                </a>
            <?php else: ?>
                <?php foreach ($shots as $i => $shot): ?>
                    <a class="lc-slide" href="<?= e($profileUrl) ?>" tabindex="-1" aria-hidden="true">
                        <?= picture($shot['image_path'], work_alt($shot), $sizes, 640, 480, ['eager' => $eager && $i === 0]) ?>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="lc-flags">
            <?php if (!empty($p['is_verified'])): ?>
                <span class="lc-flag is-verified"><?= svg_icon('verified', 16) ?> Verified</span>
            <?php endif; ?>
            <?php if (ProviderModel::isFeaturedNow($p)): ?>
                <span class="lc-flag">Featured</span>
            <?php endif; ?>
            <?php if (!empty($p['match_score'])): ?>
                <span class="lc-flag is-match"><?= (int) $p['match_score'] ?>% match</span>
            <?php endif; ?>
        </div>

        <button type="button" class="lc-save save-btn needs-js" data-save-kind="business" data-save-id="<?= (int) $p['id'] ?>"
                aria-pressed="false" aria-label="Save <?= e($name) ?>">
            <svg class="heart" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
            <span class="visually-hidden" data-save-label data-on="Saved" data-off="Save">Save</span>
        </button>

        <?php if (count($shots) > 1): ?>
            <button type="button" class="lc-arrow is-prev needs-js" data-lc-step="-1" tabindex="-1" aria-hidden="true"><?= svg_icon('chevron-left', 16) ?></button>
            <button type="button" class="lc-arrow is-next needs-js" data-lc-step="1" tabindex="-1" aria-hidden="true"><?= svg_icon('chevron-right', 16) ?></button>
            <div class="lc-dots" aria-hidden="true">
                <?php foreach ($shots as $i => $_): ?><span<?= $i === 0 ? ' class="is-active"' : '' ?>></span><?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="lc-body">
        <div class="lc-title-row">
            <h3 class="lc-name"><a href="<?= e($profileUrl) ?>"><?= e($name) ?></a></h3>
            <?php if ($price > 0): ?>
                <span class="lc-price tnum" title="From <?= e(format_ugx($price)) ?>"><span class="visually-hidden">From </span><?= e(format_ugx_short($price)) ?></span>
            <?php endif; ?>
        </div>

        <p class="lc-meta">
            <span><?= e($p['category_name']) ?></span>
            <span><?= svg_icon('map-pin', 16) ?> <?= e($p['city']) ?><?= !empty($p['neighborhood']) ? ', ' . e($p['neighborhood']) : '' ?></span>
            <?php if ($reviews > 0): ?>
                <span><?= svg_icon('star', 16) ?> <?= e(number_format((float) $p['avg_rating'], 1)) ?> <span class="lc-muted">(<?= $reviews ?>)</span></span>
            <?php endif; ?>
        </p>

        <?php if (!empty($p['headline'])): ?>
            <p class="lc-desc"><?= e($p['headline']) ?></p>
        <?php endif; ?>

        <?php if ($chips !== []): ?>
            <ul class="lc-chips" role="list" aria-label="<?= $matchReasons ? 'Why they match' : 'What they do' ?>">
                <?php foreach ($chips as $chip): ?>
                    <li><?= e($chip) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <div class="lc-actions">
            <a class="lc-primary" href="<?= e($profileUrl) ?>">See their work<span class="visually-hidden">: <?= e($name) ?></span></a>
            <a class="lc-whatsapp" href="<?= e(whatsapp_url((string) $p['whatsapp'], wa_text_business($name))) ?>" target="_blank" rel="noopener"
               aria-label="WhatsApp <?= e($name) ?>"><?= svg_icon('whatsapp', 20) ?></a>
        </div>
    </div>
</article>
