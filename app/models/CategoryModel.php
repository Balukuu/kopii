<?php
defined('KOPII_APP') or exit('Direct access denied.');

class CategoryModel
{
    /**
     * Every service category with how many live listings use it, as one list in display order: each
     * top-level category followed by its subcategories. Each row carries `depth` (0 or 1) and
     * `parent_slug`; a top-level category's provider_count includes its subcategories' listings.
     */
    public static function allWithCounts(): array
    {
        $pdo = Database::connection();
        $sql = "
            SELECT
                c.*,
                COUNT(DISTINCT CASE WHEN p.status = 'active' THEN p.id END) AS provider_count,
                COUNT(DISTINCT CASE WHEN p.status = 'active' THEN pi.id END) AS portfolio_count
            FROM categories c
            LEFT JOIN providers p ON p.category_id = c.id
            LEFT JOIN portfolio_items pi ON pi.provider_id = p.id
            GROUP BY c.id, c.name, c.slug, c.icon, c.description, c.keywords, c.parent_id, c.sort_order
            ORDER BY c.sort_order ASC, c.name ASC
        ";
        return self::ordered($pdo->query($sql)->fetchAll());
    }

    /**
     * Categories that have at least one live listing, busiest first. "Popular" lists (home page,
     * footer) use this so they never send anyone to an empty page.
     */
    public static function popular(int $limit = 8, bool $topLevelOnly = true): array
    {
        $rows = self::allWithCounts();
        if ($topLevelOnly) {
            $rows = self::topLevel($rows);
        }
        $rows = array_values(array_filter($rows, static fn(array $c): bool => (int) ($c['provider_count'] ?? 0) > 0));
        usort($rows, static fn(array $a, array $b): int => (int) $b['provider_count'] <=> (int) $a['provider_count']);
        return array_slice($rows, 0, $limit);
    }

    /**
     * Help for a search that found nothing: the categories closest to what was typed and, when a word
     * looks misspelled, the word it was probably meant to be ("plumer" -> "plumber").
     *
     * Words are compared with each category's name and its search keywords (set in Admin > Categories).
     * Categories with live listings are preferred, so a suggestion is never another dead end.
     *
     * @return array{didYouMean: ?string, categories: list<array>}
     */
    public static function suggestFor(string $query, int $limit = 3): array
    {
        $words = self::words($query);
        $all   = self::allWithCounts();
        if (empty($words)) {
            return ['didYouMean' => null, 'categories' => array_slice(self::popular($limit), 0, $limit)];
        }

        $scored     = [];
        $vocabulary = [];
        foreach ($all as $cat) {
            $catWords = array_merge(self::words((string) $cat['name']), self::words((string) ($cat['keywords'] ?? '')));
            foreach ($catWords as $w) {
                $vocabulary[$w] = true;
            }
            $score = 0;
            foreach ($words as $w) {
                foreach ($catWords as $cw) {
                    if ($w === $cw) {
                        $score += 6;
                    } elseif (strlen($w) >= 3 && (str_starts_with($cw, $w) || str_starts_with($w, $cw))) {
                        $score += 4;
                    } elseif (strlen($w) >= 4 && levenshtein($w, $cw) <= (strlen($w) >= 7 ? 2 : 1)) {
                        $score += 3;
                    }
                }
            }
            if ($score > 0) {
                $score += (int) ($cat['provider_count'] ?? 0) > 0 ? 2 : 0;
                $scored[] = [$score, $cat];
            }
        }
        usort($scored, static fn(array $a, array $b): int => $b[0] <=> $a[0] ?: (int) $b[1]['provider_count'] <=> (int) $a[1]['provider_count']);
        $categories = array_map(static fn(array $s): array => $s[1], $scored);

        // Fill up with the busiest categories, so the visitor always has somewhere to go.
        $seen = array_flip(array_map(static fn(array $c): int => (int) $c['id'], $categories));
        foreach (self::popular($limit) as $cat) {
            if (!isset($seen[(int) $cat['id']])) {
                $categories[] = $cat;
            }
        }

        // "Did you mean": swap each word that is not a known word for its nearest known word.
        $fixed   = [];
        $changed = false;
        foreach ($words as $w) {
            if (isset($vocabulary[$w]) || strlen($w) < 4) {
                $fixed[] = $w;
                continue;
            }
            $best = null;
            $bestDistance = strlen($w) >= 7 ? 3 : 2;
            foreach (array_keys($vocabulary) as $known) {
                $d = levenshtein($w, (string) $known);
                if ($d < $bestDistance) {
                    $best = (string) $known;
                    $bestDistance = $d;
                }
            }
            $fixed[] = $best ?? $w;
            $changed = $changed || $best !== null;
        }

        return [
            'didYouMean' => $changed ? implode(' ', $fixed) : null,
            'categories' => array_slice($categories, 0, $limit),
        ];
    }

    /** Lower-case words of 2+ letters, without "and", "&" and the like. */
    private static function words(string $text): array
    {
        $text  = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
        $parts = preg_split('/[^a-z0-9]+/', $text) ?: [];
        $stop  = ['and' => 1, 'the' => 1, 'for' => 1, 'in' => 1, 'of' => 1, 'a' => 1, 'my' => 1, 'near' => 1, 'me' => 1];
        return array_values(array_unique(array_filter($parts, static fn(string $w): bool => strlen($w) >= 2 && !isset($stop[$w]))));
    }

    /** Top-level categories only (with counts that include their subcategories). */
    public static function topLevel(array $all): array
    {
        return array_values(array_filter($all, static fn(array $c): bool => (int) ($c['depth'] ?? 0) === 0));
    }

    /** The subcategories of one category, from an allWithCounts() list. */
    public static function childrenOf(array $all, int $parentId): array
    {
        return array_values(array_filter($all, static fn(array $c): bool => (int) ($c['parent_id'] ?? 0) === $parentId));
    }

    /**
     * Put rows in tree order (parent, its children, next parent...) and add depth, parent_slug and
     * parent_name. A row whose parent no longer exists is treated as top-level.
     */
    private static function ordered(array $rows): array
    {
        $byId = [];
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
        }
        $children = [];
        $roots    = [];
        foreach ($rows as $row) {
            $parent = (int) ($row['parent_id'] ?? 0);
            if ($parent > 0 && isset($byId[$parent]) && (int) ($byId[$parent]['parent_id'] ?? 0) === 0) {
                $children[$parent][] = $row;
            } else {
                $roots[] = $row;
            }
        }

        $out = [];
        foreach ($roots as $root) {
            $kids = $children[(int) $root['id']] ?? [];
            $root['depth']        = 0;
            $root['parent_slug']  = '';
            $root['parent_name']  = '';
            $root['child_count']  = count($kids);
            if (isset($root['provider_count'])) {
                foreach ($kids as $kid) {
                    $root['provider_count']  = (int) $root['provider_count'] + (int) $kid['provider_count'];
                    $root['portfolio_count'] = (int) ($root['portfolio_count'] ?? 0) + (int) ($kid['portfolio_count'] ?? 0);
                }
            }
            $out[] = $root;
            foreach ($kids as $kid) {
                $kid['depth']       = 1;
                $kid['parent_slug'] = (string) $root['slug'];
                $kid['parent_name'] = (string) $root['name'];
                $kid['child_count'] = 0;
                $out[] = $kid;
            }
        }
        return $out;
    }

    /**
     * SQL (and its parameters) that keeps listings in a category or any of its subcategories.
     * $alias is the categories table alias in the caller's query.
     *
     * @return array{0: string, 1: array<string,string>}
     */
    public static function filterSql(string $slug, string $alias = 'c'): array
    {
        return [
            '(' . $alias . '.slug = :cat_slug OR ' . $alias . '.parent_id = (SELECT cp.id FROM categories cp WHERE cp.slug = :cat_parent_slug))',
            [':cat_slug' => $slug, ':cat_parent_slug' => $slug],
        ];
    }

    /** Sitemap rows: every category's slug. */
    public static function slugs(): array
    {
        return Database::connection()->query('SELECT slug FROM categories ORDER BY sort_order ASC, name ASC')->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function findBySlug(string $slug): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM categories WHERE slug = :slug LIMIT 1');
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // ---------------------------------------------------------------------------------------
    // Admin: manage the lists providers and sellers choose from
    //
    // There are two lists. "service" categories (photography, catering...) are what providers are
    // listed under; "product" categories (fabric, groceries...) are what shop products are filed under.
    // A slug is made once, from the first name, and never changes: it sits in public URLs and links.
    // ---------------------------------------------------------------------------------------

    public const KINDS = ['service', 'product'];

    /** Icons svg_icon() can draw. ('briefcase' is the fallback shape.) */
    public const ICONS = ['camera', 'video', 'palette', 'scissors', 'utensils', 'code', 'sparkles', 'home', 'music', 'truck', 'layers', 'image', 'search', 'wrench', 'sun', 'leaf', 'briefcase'];

    private static function table(string $kind): string
    {
        return $kind === 'product' ? 'product_categories' : 'categories';
    }

    /** Every category of a kind with how many listings (providers or products) use it. */
    public static function adminList(string $kind): array
    {
        $pdo = Database::connection();
        if ($kind === 'product') {
            $sql = 'SELECT c.*, (SELECT COUNT(*) FROM products x WHERE x.category_id = c.id) AS uses
                    FROM product_categories c
                    ORDER BY c.sort_order ASC, c.name ASC';
        } else {
            $sql = 'SELECT c.*, (SELECT COUNT(*) FROM providers x WHERE x.category_id = c.id) AS uses,
                           (SELECT COUNT(*) FROM opportunities o WHERE o.category_id = c.id) AS opportunity_uses
                    FROM categories c
                    ORDER BY c.sort_order ASC, c.name ASC';
            return self::ordered($pdo->query($sql)->fetchAll());
        }
        return $pdo->query($sql)->fetchAll();
    }

    /** How many subcategories a service category has (a category with subcategories cannot become one). */
    public static function childCount(int $id): int
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM categories WHERE parent_id = :id');
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    public static function adminFind(string $kind, int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM ' . self::table($kind) . ' WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Another category of this kind already has this name (ignoring case). */
    public static function adminNameTaken(string $kind, string $name, int $exceptId = 0): bool
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) FROM ' . self::table($kind) . ' WHERE LOWER(name) = LOWER(:name) AND id <> :id'
        );
        $stmt->execute([':name' => trim($name), ':id' => $exceptId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** @param array $d name, icon, sort_order, description, parent_id (service categories only; null = top level) */
    public static function adminCreate(string $kind, array $d): int
    {
        $pdo   = Database::connection();
        $table = self::table($kind);
        $slug  = self::uniqueSlug($table, (string) $d['name']);

        if ($kind === 'product') {
            $pdo->prepare('INSERT INTO product_categories (name, slug, icon, description, sort_order) VALUES (:name, :slug, :icon, :desc, :sort)')
                ->execute([':name' => $d['name'], ':slug' => $slug, ':icon' => $d['icon'], ':desc' => $d['description'] ?? '', ':sort' => (int) $d['sort_order']]);
        } else {
            $pdo->prepare('INSERT INTO categories (name, slug, icon, description, keywords, parent_id, sort_order) VALUES (:name, :slug, :icon, :desc, :kw, :parent, :sort)')
                ->execute([':name' => $d['name'], ':slug' => $slug, ':icon' => $d['icon'], ':desc' => $d['description'] ?? '', ':kw' => $d['keywords'] ?? '', ':parent' => $d['parent_id'] ?? null, ':sort' => (int) $d['sort_order']]);
        }
        return (int) $pdo->lastInsertId();
    }

    public static function adminUpdate(string $kind, int $id, array $d): void
    {
        $pdo = Database::connection();
        if ($kind === 'product') {
            $pdo->prepare('UPDATE product_categories SET name = :name, icon = :icon, description = :desc, sort_order = :sort WHERE id = :id')
                ->execute([':name' => $d['name'], ':icon' => $d['icon'], ':desc' => $d['description'] ?? '', ':sort' => (int) $d['sort_order'], ':id' => $id]);
        } else {
            $pdo->prepare('UPDATE categories SET name = :name, icon = :icon, description = :desc, keywords = :kw, parent_id = :parent, sort_order = :sort WHERE id = :id')
                ->execute([':name' => $d['name'], ':icon' => $d['icon'], ':desc' => $d['description'] ?? '', ':kw' => $d['keywords'] ?? '', ':parent' => $d['parent_id'] ?? null, ':sort' => (int) $d['sort_order'], ':id' => $id]);
        }
    }

    /** Delete a category. The caller has already made sure nothing uses it (the database refuses otherwise). */
    public static function adminDelete(string $kind, int $id): void
    {
        Database::connection()->prepare('DELETE FROM ' . self::table($kind) . ' WHERE id = :id')->execute([':id' => $id]);
    }

    private static function uniqueSlug(string $table, string $name): string
    {
        $pdo  = Database::connection();
        $base = slugify($name);
        $slug = $base;
        for ($n = 2; $n < 500; $n++) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM ' . $table . ' WHERE slug = :slug');
            $stmt->execute([':slug' => $slug]);
            if ((int) $stmt->fetchColumn() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $n;
        }
        return $base . '-' . bin2hex(random_bytes(3));
    }
}
