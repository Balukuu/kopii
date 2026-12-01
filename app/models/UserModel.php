<?php
defined('KOPII_APP') or exit('Direct access denied.');

class UserModel
{
    public static function findByEmail(string $email): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
        $stmt->execute([':email' => trim($email)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Record that the owner of this address has proved control of it. */
    public static function markEmailVerified(int $userId): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE users SET email_verified_at = :now WHERE id = :id AND email_verified_at IS NULL'
        );
        $stmt->execute([':now' => date('Y-m-d H:i:s'), ':id' => $userId]);
    }

    /** Change an account's role (an administrator giving or taking away staff access). */
    public static function setRole(int $userId, string $role): void
    {
        Database::connection()
            ->prepare('UPDATE users SET role = :role WHERE id = :id')
            ->execute([':role' => $role, ':id' => $userId]);
    }

    public static function updatePassword(int $userId, string $newPassword): void
    {
        $stmt = Database::connection()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $stmt->execute([
            ':hash' => password_hash($newPassword, PASSWORD_DEFAULT),
            ':id'   => $userId,
        ]);
    }

    /**
     * Name and phone. A Ugandan mobile is stored as +2567XXXXXXXX. A different number is no longer
     * "confirmed" (it was never checked by SMS), so it cannot be used to log in with a code, and cannot
     * block the number's real owner from signing up with it.
     */
    public static function updateDetails(int $userId, string $fullName, string $phone): void
    {
        $phone = normalize_ug_mobile($phone) ?? trim($phone);
        Database::connection()
            ->prepare('UPDATE users SET full_name = :name,
                           phone_verified_at = CASE WHEN phone = :same THEN phone_verified_at ELSE NULL END,
                           phone = :phone
                       WHERE id = :id')
            ->execute([':name' => trim($fullName), ':same' => $phone, ':phone' => $phone, ':id' => $userId]);
    }

    /**
     * Change the sign-in email. The new address starts out unconfirmed: it has not proved anything yet,
     * and quote requests are only matched to an account by a confirmed address.
     */
    public static function updateEmail(int $userId, string $email): void
    {
        Database::connection()
            ->prepare('UPDATE users SET email = :email, email_verified_at = NULL WHERE id = :id')
            ->execute([':email' => strtolower(trim($email)), ':id' => $userId]);
    }

    /**
     * Delete an account and everything that belongs to it, for good.
     *
     * Foreign keys remove the listing (with its portfolio, packages, products, photos, leads received and
     * reviews received), the opportunities the person posted with their proposals, and the sign-in
     * tokens. What the keys do not cover is handled here:
     *   - reviews the person wrote about other providers are deleted (they carry the person's name);
     *   - quote requests they sent stay in those providers' inboxes, but lose the link to the account.
     *
     * @return list<string> the uploaded photos to delete from disk, once this has succeeded
     */
    public static function deleteAccount(int $userId): array
    {
        $pdo   = Database::connection();
        $files = [];

        $collect = static function (string $sql) use ($pdo, $userId, &$files): void {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':uid' => $userId]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $path) {
                if ($path !== null && $path !== '') {
                    $files[] = (string) $path;
                }
            }
        };
        $collect('SELECT avatar_path FROM users WHERE id = :uid');
        $collect('SELECT avatar_path FROM providers WHERE user_id = :uid');
        $collect('SELECT cover_path FROM providers WHERE user_id = :uid');
        $collect('SELECT pi.image_path FROM portfolio_items pi INNER JOIN providers p ON p.id = pi.provider_id WHERE p.user_id = :uid');
        $collect('SELECT i.image_path FROM product_images i INNER JOIN products pr ON pr.id = i.product_id INNER JOIN providers p ON p.id = pr.provider_id WHERE p.user_id = :uid');

        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM reviews WHERE reviewer_user_id = :uid')->execute([':uid' => $userId]);
            $pdo->prepare('UPDATE inquiries SET client_user_id = NULL WHERE client_user_id = :uid')->execute([':uid' => $userId]);
            $pdo->prepare('UPDATE inquiries SET product_id = NULL WHERE product_id IN (SELECT pr.id FROM products pr INNER JOIN providers p ON p.id = pr.provider_id WHERE p.user_id = :uid)')
                ->execute([':uid' => $userId]);
            $pdo->prepare('DELETE FROM users WHERE id = :uid')->execute([':uid' => $userId]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return array_values(array_unique($files));
    }

    /**
     * @param array $data full_name, email (a placeholder for phone-only accounts), phone, password, role,
     *                    phone_verified (bool): the number was confirmed with an SMS code
     */
    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, phone, password_hash, role, phone_verified_at, created_at)
             VALUES (:name, :email, :phone, :hash, :role, :pverified, :created)'
        );
        $now = date('Y-m-d H:i:s');
        $stmt->execute([
            ':name'      => trim((string) $data['full_name']),
            ':email'     => strtolower(trim((string) $data['email'])),
            ':phone'     => trim((string) ($data['phone'] ?? '')),
            // The sign-up wizard keeps only a hash between steps, never the password itself.
            ':hash'      => (string) ($data['password_hash'] ?? password_hash((string) $data['password'], PASSWORD_DEFAULT)),
            ':role'      => $data['role'] ?? 'provider',
            ':pverified' => !empty($data['phone_verified']) ? $now : null,
            ':created'   => $now,
        ]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * The account with this mobile number (+2567XXXXXXXX). When several accounts share a number (older
     * accounts were not checked), the one that confirmed it wins, then the oldest.
     */
    public static function findByPhone(string $e164): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM users WHERE phone = :p ORDER BY CASE WHEN phone_verified_at IS NULL THEN 1 ELSE 0 END, id ASC LIMIT 1'
        );
        $stmt->execute([':p' => $e164]);
        return $stmt->fetch() ?: null;
    }

    /** Someone else already confirmed this number: it cannot be used for a new account. */
    public static function phoneTakenByVerified(string $e164, int $exceptUserId = 0): bool
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM users WHERE phone = :p AND phone_verified_at IS NOT NULL AND id <> :id');
        $stmt->execute([':p' => $e164, ':id' => $exceptUserId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function markPhoneVerified(int $userId, string $e164): void
    {
        Database::connection()->prepare('UPDATE users SET phone = :p, phone_verified_at = :t WHERE id = :id')
            ->execute([':p' => $e164, ':t' => date('Y-m-d H:i:s'), ':id' => $userId]);
    }
}
