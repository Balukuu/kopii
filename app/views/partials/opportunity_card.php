<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * A customer request (job, project, tender or supply request): what kind and when it closes on top,
 * the title and a short description, where and in which field, the budget in a box, and how many
 * businesses have offered. The whole card opens the request.
 *
 * @var array $o       a row from OpportunityModel::search()
 * @var array $kinds   key => label
 * @var bool  $compact shorter description (the home page row)
 */
$days    = OpportunityModel::daysLeft($o);
$closing = $days === 0 ? 'Closes today' : ($days === 1 ? 'Closes tomorrow' : 'Closes in ' . $days . ' days');
$urgency = $days <= 3 ? ' is-urgent' : ($days <= 7 ? ' is-soon' : '');
$count   = (int) ($o['response_count'] ?? 0);
$kind    = (string) $o['kind'];
$icon    = ['job' => 'user', 'project' => 'sparkles', 'tender' => 'layers', 'supply' => 'truck'][$kind] ?? 'inbox';
?>
<article class="req-card">
    <div class="req-top">
        <span class="req-kind is-<?= e($kind) ?>"><?= svg_icon($icon, 16) ?> <?= e($kinds[$kind] ?? ucfirst($kind)) ?></span>
        <span class="req-due<?= $urgency ?>"><?= svg_icon('clock', 16) ?> <?= e($closing) ?></span>
    </div>

    <h3 class="req-title"><a class="req-link" href="<?= e(route_url('/opportunities/' . (int) $o['id'])) ?>"><?= e($o['title']) ?></a></h3>
    <p class="req-desc"><?= e(text_excerpt((string) $o['description'], !empty($compact) ? 140 : 220)) ?></p>

    <p class="req-where">
        <?php if (!empty($o['category_name'])): ?><span><?= e($o['category_name']) ?></span><?php endif; ?>
        <span><?= svg_icon('map-pin', 16) ?> <?= e($o['city']) ?></span>
        <span class="req-posted">Posted <?= e(time_ago((string) $o['created_at'])) ?></span>
    </p>

    <div class="req-budget">
        <span class="req-budget-label">Budget</span>
        <strong class="tnum"><?= e(budget_range($o['budget_min_ugx'], $o['budget_max_ugx'])) ?></strong>
    </div>

    <div class="req-foot">
        <span class="req-offers<?= $count === 0 ? ' is-first' : '' ?>">
            <?= $count === 0 ? 'No offers yet: be the first' : e(count_noun($count, 'offer', 'offers')) . ' so far' ?>
        </span>
        <span class="req-cta" aria-hidden="true">Send an offer <?= svg_icon('arrow-right', 16) ?></span>
    </div>
</article>
