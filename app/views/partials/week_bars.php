<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * Customer requests per week as a small bar chart (one series, every bar labelled).
 *
 * @var array $weeks from InquiryModel::perWeek(): ['start' => DateTimeImmutable, 'count' => int], oldest first
 */
$maxWeek = max(1, ...array_column($weeks, 'count'));
?>
<ol class="dash-bars" role="list" aria-label="Requests per week, last <?= count($weeks) ?> weeks">
    <?php foreach ($weeks as $w): ?>
        <?php $says = $w['start']->format('j M') . ' to ' . $w['start']->modify('+6 days')->format('j M') . ': ' . count_noun($w['count'], 'request', 'requests'); ?>
        <li title="<?= e($says) ?>">
            <span class="visually-hidden"><?= e($says) ?></span>
            <?php if ($w['count'] > 0): ?><span class="dash-bar-value tnum" aria-hidden="true"><?= (int) $w['count'] ?></span><?php endif; ?>
            <span class="dash-bar<?= $w['count'] === 0 ? ' is-empty' : '' ?>" style="block-size: <?= round($w['count'] / $maxWeek * 100) ?>%" aria-hidden="true"></span>
        </li>
    <?php endforeach; ?>
</ol>
<p class="dash-axis" aria-hidden="true"><span><?= e($weeks[0]['start']->format('j M')) ?></span><span>This week</span></p>
