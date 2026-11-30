<?php
defined('KOPII_APP') or exit('Direct access denied.');

/**
 * Saved businesses and products of a signed-in person. Visitors keep theirs on the phone
 * (localStorage, see app.js); when they log in, app.js sends that list here and it is merged in.
 */
final class SavedModel
{
    public const KINDS = ['business', 'product'];

    /** @return array{business: list<int>, product: list<int>} newest first */
    public static function forUser(int $userId): array
    {
        $out  = ['business' => [], 'product' => []];
        $stmt = Database::connection()->prepare('SELECT kind, item_id FROM saved_items WHERE user_id = :u ORDER BY id DESC');
        $stmt->execute([':u' => $userId]);
        foreach ($stmt->fetchAll() as $row) {
            if (isset($out[$row['kind']])) {
                $out[$row['kind']][] = (int) $row['item_id'];
            }
        }
        return $out;
    }

    /** Add items (ignoring ones already saved). At most 200 of each kind per person. */
    public static function add(int $userId, string $kind, array $ids): void
    {
        if (!in_array($kind, self::KINDS, true)) {
            return;
        }
        $pdo    = Database::connection();
        $have   = array_flip(self::forUser($userId)[$kind]);
        $room   = 200 - count($have);
        $insert = $pdo->prepare('INSERT INTO saved_items (user_id, kind, item_id, created_at) VALUES (:u, :k, :i, :t)');
        foreach (array_unique(array_map('intval', $ids)) as $id) {
            if ($id <= 0 || isset($have[$id]) || $room <= 0) {
                continue;
            }
            $insert->execute([':u' => $userId, ':k' => $kind, ':i' => $id, ':t' => date('Y-m-d H:i:s')]);
            $have[$id] = true;
            $room--;
        }
    }

    public static function remove(int $userId, string $kind, int $id): void
    {
        Database::connection()->prepare('DELETE FROM saved_items WHERE user_id = :u AND kind = :k AND item_id = :i')
            ->execute([':u' => $userId, ':k' => $kind, ':i' => $id]);
    }
}
