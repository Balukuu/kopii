<?php
defined('KOPII_APP') or exit('Direct access denied.');

/**
 * Text messages (one-time codes, "your listing is live", new-request alerts).
 *
 * Which gateway sends them is set in app/config/env.php:
 *
 *   'sms' => ['driver' => 'log']                          // default: write to storage/sms.log, send nothing
 *   'sms' => ['driver' => 'africastalking', 'username' => '...', 'api_key' => '...', 'sender_id' => 'KOPII']
 *   'sms' => ['driver' => 'egosms', 'username' => '...', 'password' => '...', 'sender_id' => 'KOPII']
 *
 * No keys are ever written in the code. Numbers are always in +2567XXXXXXXX form (normalize_ug_mobile()).
 */
interface SmsProvider
{
    /** Send one message. True when the gateway accepted it (not a promise it was delivered). */
    public function send(string $to, string $message): bool;

    /** Short name for logs and the admin go-live checklist. */
    public function name(): string;
}

/** Writes every message to storage/sms.log instead of sending it. For a developer's machine. */
final class LogSmsProvider implements SmsProvider
{
    public function send(string $to, string $message): bool
    {
        $line = '[' . date('Y-m-d H:i:s') . '] To: ' . $to . "\n" . $message . "\n" . str_repeat('-', 40) . "\n";
        return @file_put_contents(KOPII_ROOT . '/storage/sms.log', $line, FILE_APPEND | LOCK_EX) !== false;
    }

    public function name(): string
    {
        return 'log (storage/sms.log, nothing is sent)';
    }
}

/**
 * Africa's Talking (https://africastalking.com), which covers MTN and Airtel Uganda.
 *
 * ADAPTER STUB: written against Africa's Talking's documented REST API (POST /version1/messaging with
 * username, to, message, from and an apiKey header) but NOT tested against a live account. Before going
 * live, put real keys in env.php, send a test from Admin > Overview and check the response.
 */
final class AfricasTalkingSmsProvider implements SmsProvider
{
    public function __construct(private array $cfg)
    {
    }

    public function send(string $to, string $message): bool
    {
        $username = (string) ($this->cfg['username'] ?? '');
        $apiKey   = (string) ($this->cfg['api_key'] ?? '');
        if ($username === '' || $apiKey === '' || !function_exists('curl_init')) {
            error_log('[Kopii] SMS not sent: Africa\'s Talking username/api_key missing in env.php, or no curl.');
            return false;
        }
        $host = $username === 'sandbox' ? 'https://api.sandbox.africastalking.com' : 'https://api.africastalking.com';
        $body = ['username' => $username, 'to' => $to, 'message' => $message];
        if (!empty($this->cfg['sender_id'])) {
            $body['from'] = (string) $this->cfg['sender_id'];
        }
        $ch = curl_init($host . '/version1/messaging');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($body),
            CURLOPT_HTTPHEADER     => ['Accept: application/json', 'apiKey: ' . $apiKey, 'Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
        ]);
        $response = (string) curl_exec($ch);
        $status   = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($status < 200 || $status >= 300 || !str_contains($response, '"Success"')) {
            error_log('[Kopii] Africa\'s Talking SMS failed (' . $status . '): ' . substr($response, 0, 300));
            return false;
        }
        return true;
    }

    public function name(): string
    {
        return "Africa's Talking";
    }
}

/**
 * EgoSMS (https://www.egosms.co), a Ugandan gateway.
 *
 * ADAPTER STUB: not implemented yet. EgoSMS offers an HTTP and a JSON API; fill in send() from the
 * documentation that comes with the account, then test from Admin > Overview. Until then every send()
 * is logged as a failure, so nothing pretends to have been delivered.
 */
final class EgoSmsProvider implements SmsProvider
{
    public function __construct(private array $cfg)
    {
    }

    public function send(string $to, string $message): bool
    {
        error_log('[Kopii] SMS not sent: the EgoSMS adapter is a stub (app/core/Sms.php). To ' . $to);
        return false;
    }

    public function name(): string
    {
        return 'EgoSMS (stub, not working yet)';
    }
}

final class Sms
{
    private static ?SmsProvider $provider = null;

    public static function provider(): SmsProvider
    {
        if (self::$provider === null) {
            $cfg = app_config('sms', []);
            $cfg = is_array($cfg) ? $cfg : [];
            self::$provider = match ((string) ($cfg['driver'] ?? 'log')) {
                'africastalking' => new AfricasTalkingSmsProvider($cfg),
                'egosms'         => new EgoSmsProvider($cfg),
                default          => new LogSmsProvider(),
            };
        }
        return self::$provider;
    }

    /** For tests: use a different provider. */
    public static function use(SmsProvider $provider): void
    {
        self::$provider = $provider;
    }

    public static function send(string $to, string $message): bool
    {
        try {
            return self::provider()->send($to, $message);
        } catch (Throwable $e) {
            report_exception($e);
            return false;
        }
    }

    /**
     * Whether phone codes can reach people. True with a real gateway, and on a developer's machine
     * (codes are read from storage/sms.log). On a live site without a gateway, phone verification is
     * switched off rather than asking people for codes that never arrive.
     */
    public static function available(): bool
    {
        return !(self::provider() instanceof LogSmsProvider) || app_is_local();
    }
}
