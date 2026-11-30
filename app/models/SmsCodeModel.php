<?php
defined('KOPII_APP') or exit('Direct access denied.');

/**
 * One-time SMS codes: confirming a phone number at sign-up, logging in with a code, and resetting a
 * password by phone.
 *
 * A code is 6 digits, lasts 10 minutes, and only a hash of it is stored. Each code accepts 5 wrong
 * tries and is then burned. Sending is limited per number and per connection, and checking is limited
 * per number, so neither the SMS bill nor the codes can be brute-forced.
 */
final class SmsCodeModel
{
    public const PURPOSES   = ['register', 'login', 'reset', 'verify'];
    private const LIFETIME  = 600;   // seconds
    private const MAX_TRIES = 5;     // wrong codes before a code is burned

    /**
     * Send a new code. Returns null when sent, or a message for the visitor explaining why not.
     */
    public static function send(string $e164, string $purpose): ?string
    {
        if (!in_array($purpose, self::PURPOSES, true)) {
            return 'Something went wrong. Please try again.';
        }
        $ip = client_ip();
        if (RateLimiter::tooMany('sms_phone', $e164, 3, 900) || RateLimiter::tooMany('sms_phone_day', $e164, 8, 86400)) {
            return 'We have sent several codes to this number. Please wait 15 minutes before asking for another.';
        }
        if (RateLimiter::tooMany('sms_ip', $ip, 15, 3600)) {
            return 'Too many codes were asked for from this connection. Please try again in an hour.';
        }

        $code = (string) random_int(100000, 999999);
        $pdo  = Database::connection();
        // A new code replaces any earlier one for the same number and purpose.
        $pdo->prepare('UPDATE sms_codes SET used_at = :now WHERE phone = :p AND purpose = :pu AND used_at IS NULL')
            ->execute([':now' => date('Y-m-d H:i:s'), ':p' => $e164, ':pu' => $purpose]);
        $pdo->prepare('INSERT INTO sms_codes (phone, purpose, code_hash, attempts, created_at, expires_at) VALUES (:p, :pu, :h, 0, :c, :e)')
            ->execute([
                ':p' => $e164, ':pu' => $purpose, ':h' => self::hash($e164, $purpose, $code),
                ':c' => date('Y-m-d H:i:s'), ':e' => date('Y-m-d H:i:s', time() + self::LIFETIME),
            ]);

        RateLimiter::hit('sms_phone', $e164);
        RateLimiter::hit('sms_phone_day', $e164);
        RateLimiter::hit('sms_ip', $ip);

        $why = match ($purpose) {
            'login' => 'to log in',
            'reset' => 'to set a new password',
            default => 'to confirm your phone number',
        };
        $sent = Sms::send($e164, 'Your Kopii code is ' . $code . '. Use it ' . $why . '. It expires in 10 minutes. Kopii will never ask you for this code on a call.');
        return $sent ? null : 'We could not send the code just now. Please check the number and try again in a minute.';
    }

    /** Check a code. True once (the code is then used up). */
    public static function check(string $e164, string $purpose, string $code): bool
    {
        $code = (string) preg_replace('/\D+/', '', $code);
        if (strlen($code) !== 6 || RateLimiter::tooMany('sms_check', $e164, 15, 3600)) {
            return false;
        }
        RateLimiter::hit('sms_check', $e164);

        $pdo  = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT id, code_hash, attempts, expires_at FROM sms_codes
             WHERE phone = :p AND purpose = :pu AND used_at IS NULL ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':p' => $e164, ':pu' => $purpose]);
        $row = $stmt->fetch();
        if (!$row || (string) $row['expires_at'] < date('Y-m-d H:i:s') || (int) $row['attempts'] >= self::MAX_TRIES) {
            return false;
        }
        if (!hash_equals((string) $row['code_hash'], self::hash($e164, $purpose, $code))) {
            $pdo->prepare('UPDATE sms_codes SET attempts = attempts + 1 WHERE id = :id')->execute([':id' => (int) $row['id']]);
            return false;
        }
        $pdo->prepare('UPDATE sms_codes SET used_at = :now WHERE id = :id')->execute([':now' => date('Y-m-d H:i:s'), ':id' => (int) $row['id']]);
        RateLimiter::clear('sms_check', $e164);
        return true;
    }

    private static function hash(string $e164, string $purpose, string $code): string
    {
        // Keyed with the site's secret when there is one, so a copied database does not reveal codes.
        $key = (string) app_config('app_key', 'kopii-sms-codes');
        return hash_hmac('sha256', $e164 . '|' . $purpose . '|' . $code, $key);
    }
}
