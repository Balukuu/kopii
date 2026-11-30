<?php
defined('KOPII_APP') or exit('Direct access denied.');

/**
 * In-app notifications (the bell), and the one place that sends a notification by every channel a
 * person has switched on.
 *
 * Kinds: request.new, request.seen, request.replied, listing.approved, listing.rejected,
 * review.posted, proposal.new. A person turns SMS and email copies on or off on their account page;
 * the in-app notification is always kept.
 */
final class NotificationModel
{
    public static function create(int $userId, string $kind, string $title, string $body = '', string $link = ''): void
    {
        Database::connection()->prepare(
            'INSERT INTO notifications (user_id, kind, title, body, link, created_at) VALUES (:u, :k, :t, :b, :l, :c)'
        )->execute([
            ':u' => $userId, ':k' => $kind, ':t' => text_excerpt($title, 190), ':b' => text_excerpt($body, 500),
            ':l' => $link, ':c' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function unreadCount(int $userId): int
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :u AND read_at IS NULL');
        $stmt->execute([':u' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public static function forUser(int $userId, int $limit = 50): array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM notifications WHERE user_id = :u ORDER BY id DESC LIMIT ' . max(1, $limit));
        $stmt->execute([':u' => $userId]);
        return $stmt->fetchAll();
    }

    public static function markAllRead(int $userId): void
    {
        Database::connection()->prepare('UPDATE notifications SET read_at = :t WHERE user_id = :u AND read_at IS NULL')
            ->execute([':t' => date('Y-m-d H:i:s'), ':u' => $userId]);
    }
}

final class Notify
{
    /**
     * Tell a person something: always in the app; by SMS when they allow it and their number is confirmed;
     * by email when they allow it, have a real address, and $email is true (some events already send
     * their own, fuller email through Notifier, so they pass false).
     */
    public static function user(int $userId, string $kind, string $title, string $body = '', string $link = '', bool $email = true): void
    {
        try {
            NotificationModel::create($userId, $kind, $title, $body, $link);
            $user = UserModel::findById($userId);
            if ($user === null || !empty($user['suspended_at'])) {
                return;
            }
            $url = $link !== '' ? absolute_url($link) : absolute_url('/notifications');
            if (!empty($user['notify_sms']) && !empty($user['phone_verified_at']) && normalize_ug_mobile((string) $user['phone']) !== null && Sms::available()) {
                Sms::send((string) normalize_ug_mobile((string) $user['phone']), 'Kopii: ' . text_excerpt($title, 110) . ' ' . $url);
            }
            if ($email && !empty($user['notify_email']) && is_real_email((string) $user['email'])) {
                Mailer::send((string) $user['email'], $title . ' — Kopii', trim($title . "\n\n" . $body . "\n\n" . $url
                    . "\n\nYou can turn these messages off on your account page: " . absolute_url('/account')));
            }
        } catch (Throwable $e) {
            report_exception($e); // a notification must never break the action that caused it
        }
    }

    /** The owner (user id) of a listing. */
    public static function ownerOf(int $providerId): ?int
    {
        $stmt = Database::connection()->prepare('SELECT user_id FROM providers WHERE id = :id');
        $stmt->execute([':id' => $providerId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }
}
