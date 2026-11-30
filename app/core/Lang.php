<?php
defined('KOPII_APP') or exit('Direct access denied.');

/**
 * Translations.
 *
 * Every language is one file in app/lang (en.php, lg.php, sw.php) returning ['key' => 'text'].
 * __('nav.explore') gives the text in the visitor's language, falling back to English for a key the
 * file does not have yet, and to the key itself if English lacks it too (so a missing string is
 * visible, never a blank). Placeholders: __('count.businesses', ['n' => 12]) replaces :n.
 *
 * Adding a language needs no code: copy en.php to xx.php, set its 'language.name', and translate.
 */

/** @return array<string, string> code => the language's own name, for every file in app/lang */
function available_languages(): array
{
    static $list = null;
    if ($list === null) {
        $list = [];
        foreach (glob(KOPII_ROOT . '/app/lang/*.php') ?: [] as $file) {
            $code = basename($file, '.php');
            if (!preg_match('/^[a-z]{2,3}$/', $code)) {
                continue;
            }
            $strings = lang_strings($code);
            $list[$code] = (string) ($strings['language.name'] ?? strtoupper($code));
        }
        // English first, the rest in file order.
        uksort($list, static fn(string $a, string $b): int => ($a === 'en' ? -1 : 0) <=> ($b === 'en' ? -1 : 0) ?: strcmp($a, $b));
    }
    return $list;
}

/** The visitor's language: their cookie when it names a language we have, else English. */
function current_language(): string
{
    static $lang = null;
    if ($lang === null) {
        $wanted = (string) ($_COOKIE['kopii_lang'] ?? 'en');
        $lang = isset(available_languages()[$wanted]) ? $wanted : 'en';
    }
    return $lang;
}

/** @return array<string, string> */
function lang_strings(string $code): array
{
    static $cache = [];
    if (!isset($cache[$code])) {
        $file = KOPII_ROOT . '/app/lang/' . $code . '.php';
        $data = is_file($file) ? require $file : [];
        $cache[$code] = is_array($data) ? array_filter($data, static fn($v): bool => is_string($v) && $v !== '') : [];
    }
    return $cache[$code];
}

/** Translate a key into the visitor's language. */
function __(string $key, array $replace = []): string
{
    $text = lang_strings(current_language())[$key] ?? lang_strings('en')[$key] ?? $key;
    foreach ($replace as $name => $value) {
        $text = str_replace(':' . $name, (string) $value, $text);
    }
    return $text;
}
