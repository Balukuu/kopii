<?php
defined('KOPII_APP') or exit('Direct access denied.');

/**
 * /saved: the businesses and products someone saved, and what they looked at recently.
 *
 * A visitor's lists live on their phone (localStorage). app.js asks for this page with the ids in the
 * address (?b=1,2&p=5&rb=3&rp=7) and swaps in the result. A signed-in person's saved items are also
 * kept on their account, so they follow them to another phone; app.js merges the two once after
 * logging in (POST /saved/sync).
 */
class SavedController
{
    public function index(): void
    {
        $user  = current_user();
        $ids   = static fn(string $key): array => array_slice(array_values(array_unique(array_filter(
            array_map('intval', explode(',', (string) ($_GET[$key] ?? ''))),
            static fn(int $v): bool => $v > 0
        ))), 0, 60);

        $business = $ids('b');
        $product  = $ids('p');
        if ($user !== null) {
            try {
                $mine     = SavedModel::forUser((int) $user['id']);
                $business = array_values(array_unique(array_merge($business, $mine['business'])));
                $product  = array_values(array_unique(array_merge($product, $mine['product'])));
            } catch (Throwable $e) {
                report_exception($e);
            }
        }
        $recentB = array_values(array_diff($ids('rb'), $business));
        $recentP = array_values(array_diff($ids('rp'), $product));

        $providers = !empty($business) ? self::inOrder(ProviderModel::search(['ids' => $business], 60), $business) : [];
        $products  = !empty($product) ? self::inOrder(ProductModel::search(['ids' => $product], 60), $product) : [];
        $recentProviders = !empty($recentB) ? self::inOrder(ProviderModel::search(['ids' => $recentB], 12), $recentB) : [];
        $recentProducts  = !empty($recentP) ? self::inOrder(ProductModel::search(['ids' => $recentP], 12), $recentP) : [];

        View::render('pages/saved', [
            'pageTitle'       => 'Saved — Kopii',
            'noindex'         => true,
            'currentRoute'    => '/saved',
            'providers'       => $providers,
            'products'        => $products,
            'recentProviders' => $recentProviders,
            'recentProducts'  => $recentProducts,
            'signedIn'        => $user !== null,
        ]);
    }

    /**
     * Merge the phone's saved lists into the signed-in account, or record one change
     * (op = add | remove). Answers with the account's full lists as JSON for app.js to keep.
     */
    public function sync(): void
    {
        verify_csrf();
        header('Content-Type: application/json; charset=utf-8');
        $user = current_user();
        if ($user === null) {
            http_response_code(401);
            echo json_encode(['ok' => false]);
            return;
        }
        if (RateLimiter::tooMany('saved_sync', (string) $user['id'], 120, 3600)) {
            http_response_code(429);
            echo json_encode(['ok' => false]);
            return;
        }
        RateLimiter::hit('saved_sync', (string) $user['id']);

        $uid  = (int) $user['id'];
        $kind = (string) ($_POST['kind'] ?? '');
        $op   = (string) ($_POST['op'] ?? 'merge');
        $list = static fn(string $key): array => array_slice(array_filter(array_map('intval', explode(',', (string) ($_POST[$key] ?? '')))), 0, 200);

        if ($op === 'remove' && in_array($kind, SavedModel::KINDS, true)) {
            SavedModel::remove($uid, $kind, (int) ($_POST['id'] ?? 0));
        } elseif ($op === 'add' && in_array($kind, SavedModel::KINDS, true)) {
            SavedModel::add($uid, $kind, [(int) ($_POST['id'] ?? 0)]);
        } else {
            SavedModel::add($uid, 'business', $list('business'));
            SavedModel::add($uid, 'product', $list('product'));
        }

        echo json_encode(['ok' => true] + SavedModel::forUser($uid));
    }

    /** Rows in the order the ids were given (newest saved first). */
    private static function inOrder(array $rows, array $ids): array
    {
        $byId = [];
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
        }
        $out = [];
        foreach ($ids as $id) {
            if (isset($byId[$id])) {
                $out[] = $byId[$id];
            }
        }
        return $out;
    }
}
