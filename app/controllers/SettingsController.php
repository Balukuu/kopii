<?php
defined('KOPII_APP') or exit('Direct access denied.');

/**
 * Small visitor settings kept in cookies (so they work without an account and without JavaScript):
 * Data saver and the language. A signed-in person's language is also stored on their account.
 */
class SettingsController
{
    public function dataSaver(): void
    {
        verify_csrf();
        $on = ($_POST['on'] ?? '') === '1';
        self::setCookie('kopii_data_saver', $on ? '1' : '', $on ? 31536000 : -3600);
        flash('success', $on ? 'Data saver is on: smaller photos and no animation.' : 'Data saver is off.');
        self::back();
    }

    public function language(): void
    {
        verify_csrf();
        $lang = (string) ($_POST['lang'] ?? 'en');
        if (!isset(available_languages()[$lang])) {
            $lang = 'en';
        }
        self::setCookie('kopii_lang', $lang, 31536000);
        $user = current_user();
        if ($user !== null) {
            try {
                Database::connection()->prepare('UPDATE users SET language = :l WHERE id = :id')->execute([':l' => $lang, ':id' => (int) $user['id']]);
            } catch (Throwable $e) {
                report_exception($e);
            }
        }
        self::back();
    }

    private static function setCookie(string $name, string $value, int $seconds): void
    {
        setcookie($name, $value, [
            'expires'  => time() + $seconds,
            'path'     => base_path() !== '' ? base_path() : '/',
            'secure'   => request_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /** Back to the page the setting was changed on (a path on this site only). */
    private static function back(): never
    {
        $return = (string) ($_POST['return'] ?? '/');
        if (!preg_match('#^/(?!/)[A-Za-z0-9/_\-.~%]*(\?[A-Za-z0-9_\-.~%&=+,]*)?$#', $return)) {
            $return = '/';
        }
        header('Location: ' . base_path() . $return, true, 303);
        exit;
    }
}
