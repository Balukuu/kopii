<?php
defined('KOPII_APP') or exit('Direct access denied.');
/** @var array $p */
// compact: one photo instead of three (the home page row, where several cards load at once).
$shots = !empty($compact) ? array_slice($p['portfolio_preview'] ?? [], 0, 1) : ($p['portfolio_preview'] ?? []);
$shotCount = count($shots);
$profileUrl = route_url('/provider/' . $p['slug']);
$tags = array_slice(array_filter(array_map('trim', explode(',', (string) ($p['specialties'] ?? '')))), 0, 3);
$matchReasons = !empty($p['match_reasons']) && is_array($p['match_reasons']) ? array_slice($p['match_reasons'], 0, 3) : [];
$waGreeting = wa_text_business((string) $p['business_name']);
$eager = !empty($eager); // the first card on a page: its photo is what the visitor sees first
// How wide the photos are shown: a card is about a third of a wide screen, or most of a phone.
$mainSizes = '(min-width: 64rem) 15rem, (min-width: 48rem) 30vw, 80vw';
$sideSizes = '(min-width: 64rem) 8rem, (min-width: 48rem) 15vw, 30vw';
?>
<article class="provider-card">
    <div class="card-work-strip<?= $shotCount <= 1 ? ' single-shot' : '' ?>">
        <?php if ($shotCount === 0): ?>
            <?php if (!empty($p['cover_path'])): ?>
                <?= picture($p['cover_path'], (string) $p['business_name'], $mainSizes, 640, 360, ['class' => 'shot-main', 'eager' => $eager]) ?>
            <?php else: ?>
                <div class="card-work-placeholder">
                    <?= svg_icon($p['category_icon'] ?? 'camera', 24) ?>
                    <span><?= e($p['category_name']) ?></span>
                </div>
            <?php endif; ?>
        <?php elseif ($shotCount === 1): ?>
            <?= picture($shots[0]['image_path'], work_alt($shots[0]), $mainSizes, 640, 360, ['class' => 'shot-main', 'eager' => $eager]) ?>
        <?php else: ?>
            <?= picture($shots[0]['image_path'], work_alt($shots[0]), $mainSizes, 480, 360, ['class' => 'shot-main', 'eager' => $eager]) ?>
            <?= picture($shots[1]['image_path'], work_alt($shots[1]), $sideSizes, 320, 180) ?>
            <?php if (isset($shots[2])): ?>
                <?= picture($shots[2]['image_path'], work_alt($shots[2]), $sideSizes, 320, 180) ?>
            <?php else: ?>
                <?= picture($shots[0]['image_path'], '', $sideSizes, 320, 180) ?>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (!empty($p['match_score'])): ?>
            <span class="card-match-pill"><?= (int) $p['match_score'] ?>% Match</span>
        <?php endif; ?>
    </div>

    <header>
        <div class="avatar-status-wrap" aria-hidden="true">
            <div class="avatar-badge">
                <?php if (!empty($p['avatar_path'])): ?>
                    <?= picture($p['avatar_path'], '', '50px', 50, 50, ['maxWidth' => 320]) ?>
                <?php else: ?>
                    <?= e(initials($p['business_name'])) ?>
                <?php endif; ?>
            </div>
            <?php if (!empty($p['is_available'])): ?>
                <span class="status-dot" title="Available for hire"></span>
            <?php endif; ?>
        </div>

        <div class="card-title-wrap">
            <h3>
                <a class="card-link" href="<?= e($profileUrl) ?>"><?= e($p['business_name']) ?></a>
            </h3>

            <?php if (!empty($p['is_verified'])): ?>
                <div class="verified-expert-line">
                    <?= svg_icon('verified', 16) ?>
                    <span><strong>Verified</strong> &middot; <?= e($p['category_name']) ?></span>
                </div>
            <?php else: ?>
                <div class="unverified-role-line">
                    <?= svg_icon($p['category_icon'] ?? 'sparkles', 16) ?>
                    <span><?= e($p['category_name']) ?> &middot; <?= $p['provider_type'] === 'business' ? 'Business' : 'Freelancer' ?></span>
                </div>
            <?php endif; ?>

            <div class="card-meta-line">
                <?php if (ProviderModel::isFeaturedNow($p)): ?>
                    <span class="badge badge-promoted">Featured</span>
                <?php endif; ?>
                <span><?= svg_icon('map-pin', 16) ?> <?= e($p['city']) ?><?= !empty($p['neighborhood']) ? ', ' . e($p['neighborhood']) : '' ?></span>
                <?php if (!empty($p['years_experience'])): ?>
                    <span><?= (int) $p['years_experience'] ?>+ years</span>
                <?php endif; ?>
                <?php if ((int) ($p['review_count'] ?? 0) > 0): ?>
                    <span class="rating-pill"><?= svg_icon('star', 16) ?> <?= e(number_format((float) $p['avg_rating'], 1)) ?> (<?= (int) $p['review_count'] ?>)</span>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <div class="provider-card-body">
        <p class="card-headline"><?= e($p['headline']) ?></p>

        <?php if (!empty($matchReasons)): ?>
            <div class="expertise-block">
                <span class="expertise-label">Why they match</span>
                <div class="tag-row">
                    <?php foreach ($matchReasons as $reason): ?>
                        <span class="tag-chip"><?= e($reason) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php elseif (!empty($tags)): ?>
            <div class="expertise-block">
                <span class="expertise-label">What they do</span>
                <div class="tag-row">
                    <?php foreach ($tags as $tag): ?>
                        <span class="tag-chip"><?= e($tag) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        <div class="card-footer-inner">
            <div class="price-tag">
                <span>From</span>
                <strong class="tnum"><?= e(format_ugx($p['starting_price_ugx'])) ?></strong>
            </div>
            <div class="card-actions">
                <button
                    type="button"
                    class="btn btn-outline btn-sm save-btn needs-js"
                    data-save-kind="business"
                    data-save-id="<?= (int) $p['id'] ?>"
                    aria-pressed="false"
                    aria-label="Save <?= e($p['business_name']) ?>"
                >
                    <svg class="heart" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                    <span data-save-label data-on="Saved" data-off="Save">Save</span>
                </button>
                <a
                    href="<?= e(whatsapp_url((string) $p['whatsapp'], $waGreeting)) ?>"
                    target="_blank"
                    rel="noopener"
                    class="btn btn-whatsapp btn-sm"
                    aria-label="WhatsApp <?= e($p['business_name']) ?>"
                >
                    <?= svg_icon('whatsapp', 16) ?> WhatsApp
                </a>
            </div>
        </div>
    </footer>
</article>
