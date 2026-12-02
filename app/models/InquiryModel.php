<?php
defined('KOPII_APP') or exit('Direct access denied.');

class InquiryModel
{
    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO inquiries (
                provider_id, client_user_id, package_id, product_id, product_name, client_name, client_email, client_phone,
                event_date, event_location, budget_ugx, project_details, status, created_at
            ) VALUES (
                :pid, :cuid, :pkgid, :prodid, :prodname, :cname, :cemail, :cphone,
                :edate, :eloc, :budget, :details, :status, :created
            )'
        );
        $budget = !empty($data['budget_ugx']) ? max(0, (int) $data['budget_ugx']) : null;
        $pkgId  = !empty($data['package_id']) ? (int) $data['package_id'] : null;

        $stmt->execute([
            ':pid'     => (int) $data['provider_id'],
            ':cuid'    => !empty($data['client_user_id']) ? (int) $data['client_user_id'] : null,
            ':pkgid'   => $pkgId,
            ':prodid'  => !empty($data['product_id']) ? (int) $data['product_id'] : null,
            ':prodname' => !empty($data['product_name']) ? substr(trim((string) $data['product_name']), 0, 160) : null,
            ':cname'   => trim((string) $data['client_name']),
            ':cemail'  => strtolower(trim((string) $data['client_email'])),
            ':cphone'  => trim((string) $data['client_phone']),
            ':edate'   => trim((string) ($data['event_date'] ?? '')),
            ':eloc'    => trim((string) ($data['event_location'] ?? '')),
            ':budget'  => $budget,
            ':details' => trim((string) $data['project_details']),
            ':status'  => 'new',
            ':created' => date('Y-m-d H:i:s'),
        ]);
        return (int) $pdo->lastInsertId();
    }

    /** Requests a business has left as "new" for longer than $hours (the "reply within a day" check). */
    public static function overdueCount(int $providerId, int $hours = 24): int
    {
        $stmt = Database::connection()->prepare(
            "SELECT COUNT(*) FROM inquiries WHERE provider_id = :pid AND status = 'new' AND created_at < :before"
        );
        $stmt->execute([':pid' => $providerId, ':before' => date('Y-m-d H:i:s', time() - $hours * 3600)]);
        return (int) $stmt->fetchColumn();
    }

    public static function forProvider(int $providerId, ?string $statusFilter = null): array
    {
        $pdo = Database::connection();
        $params = [':pid' => $providerId];
        $statusSql = '';
        if ($statusFilter && in_array($statusFilter, ['new', 'contacted', 'booked', 'archived'], true)) {
            $statusSql = ' AND i.status = :status';
            $params[':status'] = $statusFilter;
        }

        $sql = "
            SELECT i.*, sp.name AS package_name, sp.price_ugx AS package_price
            FROM inquiries i
            LEFT JOIN service_packages sp ON sp.id = i.package_id
            WHERE i.provider_id = :pid {$statusSql}
            ORDER BY CASE WHEN i.status = 'new' THEN 0 ELSE 1 END ASC, i.id DESC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Requests per week (Monday to Sunday), oldest first, ending with this week.
     *
     * @param ?array $dates created_at values to count; null counts every request on the site
     * @return list<array{start: DateTimeImmutable, count: int}>
     */
    public static function perWeek(?array $dates = null, int $number = 8): array
    {
        $monday = new DateTimeImmutable('monday this week');
        $weeks  = [];
        for ($i = $number - 1; $i >= 0; $i--) {
            $start = $monday->modify('-' . $i . ' weeks');
            $weeks[$start->format('Y-m-d')] = ['start' => $start, 'count' => 0];
        }
        if ($dates === null) {
            $stmt = Database::connection()->prepare('SELECT created_at FROM inquiries WHERE created_at >= :from');
            $stmt->execute([':from' => array_key_first($weeks) . ' 00:00:00']);
            $dates = $stmt->fetchAll(PDO::FETCH_COLUMN);
        }
        foreach ($dates as $date) {
            $key = (new DateTimeImmutable((string) $date))->modify('monday this week')->format('Y-m-d');
            if (isset($weeks[$key])) {
                $weeks[$key]['count']++;
            }
        }
        return array_values($weeks);
    }

    public static function countsForProvider(int $providerId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT status, COUNT(*) AS cnt FROM inquiries WHERE provider_id = :pid GROUP BY status');
        $stmt->execute([':pid' => $providerId]);
        $counts = ['all' => 0, 'new' => 0, 'contacted' => 0, 'booked' => 0, 'archived' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $st = (string) $row['status'];
            $c  = (int) $row['cnt'];
            if (isset($counts[$st])) {
                $counts[$st] = $c;
            }
            $counts['all'] += $c;
        }
        return $counts;
    }

    /**
     * Requests a signed-in client has sent. They are matched by account, and by email address only
     * once that address has been confirmed: otherwise anyone could register somebody else's address
     * and read that person's requests.
     */
    public static function forClient(int $userId, string $email, bool $emailVerified = false): array
    {
        $pdo = Database::connection();

        $where  = 'i.client_user_id = :uid';
        $params = [':uid' => $userId];
        if ($emailVerified && $email !== '') {
            $where .= ' OR LOWER(i.client_email) = LOWER(:email)';
            $params[':email'] = $email;
        }

        $sql = "
            SELECT i.*, p.business_name, p.slug AS provider_slug, p.whatsapp AS provider_whatsapp, sp.name AS package_name,
                   pd.slug AS product_slug
            FROM inquiries i
            INNER JOIN providers p ON p.id = i.provider_id
            LEFT JOIN service_packages sp ON sp.id = i.package_id
            LEFT JOIN products pd ON pd.id = i.product_id
            WHERE ({$where})
            ORDER BY i.id DESC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Has this person asked this provider for a quote through Kopii? (Used to gate instant reviews.) */
    public static function userHasContacted(int $providerId, int $userId, string $email, bool $emailVerified): bool
    {
        $where  = 'client_user_id = :uid';
        $params = [':pid' => $providerId, ':uid' => $userId];
        if ($emailVerified && $email !== '') {
            $where .= ' OR LOWER(client_email) = LOWER(:email)';
            $params[':email'] = $email;
        }

        $stmt = Database::connection()->prepare(
            "SELECT 1 FROM inquiries WHERE provider_id = :pid AND ({$where}) LIMIT 1"
        );
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Change a request's status. "contacted" (shown as Replied) and "booked" also record when the
     * business first replied. Returns the request as it was before, or null when it is not theirs.
     */
    public static function updateStatus(int $inquiryId, int $providerId, string $status): ?array
    {
        if (!in_array($status, ['new', 'contacted', 'booked', 'archived'], true)) {
            return null;
        }
        $pdo  = Database::connection();
        $find = $pdo->prepare('SELECT * FROM inquiries WHERE id = :id AND provider_id = :pid');
        $find->execute([':id' => $inquiryId, ':pid' => $providerId]);
        $before = $find->fetch() ?: null;
        if ($before === null) {
            return null;
        }
        $now = date('Y-m-d H:i:s');
        $pdo->prepare(
            'UPDATE inquiries SET status = :st,
                seen_at = COALESCE(seen_at, :now1),
                replied_at = CASE WHEN :st2 IN (\'contacted\', \'booked\') THEN COALESCE(replied_at, :now2) ELSE replied_at END
             WHERE id = :id AND provider_id = :pid'
        )->execute([':st' => $status, ':st2' => $status, ':now1' => $now, ':now2' => $now, ':id' => $inquiryId, ':pid' => $providerId]);
        return $before;
    }

    /**
     * The business opened its requests: every request not seen yet is marked seen now.
     * Returns those requests (so their customers can be told).
     */
    public static function markSeen(int $providerId): array
    {
        $pdo  = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM inquiries WHERE provider_id = :pid AND seen_at IS NULL');
        $stmt->execute([':pid' => $providerId]);
        $rows = $stmt->fetchAll();
        if (!empty($rows)) {
            $pdo->prepare('UPDATE inquiries SET seen_at = :now WHERE provider_id = :pid AND seen_at IS NULL')
                ->execute([':now' => date('Y-m-d H:i:s'), ':pid' => $providerId]);
        }
        return $rows;
    }

    /** What a customer sees for a request: Sent, Seen by the business, Replied (or Booked). */
    public static function customerStatus(array $inquiry): array
    {
        if (($inquiry['status'] ?? '') === 'booked') {
            return ['Booked', 'is-booked'];
        }
        if (!empty($inquiry['replied_at']) || ($inquiry['status'] ?? '') === 'contacted') {
            return ['Replied', 'is-replied'];
        }
        if (!empty($inquiry['seen_at'])) {
            return ['Seen by the business', 'is-seen'];
        }
        return ['Sent', 'is-sent'];
    }
}
