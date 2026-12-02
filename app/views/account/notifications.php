<?php
defined('KOPII_APP') or exit('Direct access denied.');
/** @var array $items rows from NotificationModel::forUser() (newest first) */
?>
<section class="dash-header dash-hero is-compact">
    <div class="container">
        <h1><strong>Notifications</strong></h1>
        <?php View::partial('dash_tabs', ['active' => 'notifications']); ?>
    </div>
</section>

<section class="dash-page">
    <div class="container account-narrow">
        <p class="text-muted">New requests, replies, offers and news about your listing. Choose SMS and email copies on your <a href="<?= e(route_url('/account')) ?>#notifications">account page</a>.</p>

        <?php if (empty($items)): ?>
            <div class="content-panel empty-state">
                <h2>Nothing yet</h2>
                <p class="text-muted">When a business replies or a customer sends you a request, you will see it here.</p>
            </div>
        <?php else: ?>
            <ul class="notif-list" role="list">
                <?php foreach ($items as $n): ?>
                    <li class="notif<?= empty($n['read_at']) ? ' is-unread' : '' ?>">
                        <?php if (empty($n['read_at'])): ?><span class="visually-hidden">New: </span><?php endif; ?>
                        <?php if ((string) $n['link'] !== ''): ?>
                            <a href="<?= e(route_url((string) parse_url((string) $n['link'], PHP_URL_PATH), (static function (string $l): array { parse_str((string) parse_url($l, PHP_URL_QUERY), $q); return $q; })((string) $n['link']))) ?><?= ($frag = parse_url((string) $n['link'], PHP_URL_FRAGMENT)) ? '#' . e($frag) : '' ?>"><strong><?= e($n['title']) ?></strong></a>
                        <?php else: ?>
                            <strong><?= e($n['title']) ?></strong>
                        <?php endif; ?>
                        <?php if ((string) $n['body'] !== ''): ?><p><?= e($n['body']) ?></p><?php endif; ?>
                        <span class="hint"><?= e(time_ago((string) $n['created_at'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
