<?php
defined('KOPII_APP') or exit('Direct access denied.');
/**
 * The bell in the menu for a signed-in person, with how many notifications they have not read.
 * Without JavaScript it is a plain link to the notifications page.
 */
$user = current_user();
if ($user === null || !class_exists('NotificationModel')) {
    return;
}
try {
    $unread = NotificationModel::unreadCount((int) $user['id']);
} catch (Throwable $e) {
    report_exception($e);
    return;
}
?>
<li>
    <a class="nav-link nav-bell" href="<?= e(route_url('/notifications')) ?>"<?= (request_path() === '/notifications') ? ' aria-current="page"' : '' ?>>
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
        <span>Notifications</span>
        <?php if ($unread > 0): ?>
            <span class="nav-badge tnum" role="img" aria-label="<?= (int) $unread ?> unread"><?= $unread > 99 ? '99+' : (int) $unread ?></span>
        <?php endif; ?>
    </a>
</li>
