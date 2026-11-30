<?php
declare(strict_types=1);

/**
 * Make a backup of Kopii: the database, uploaded photos and app/config/env.php, in one archive in
 * storage/backups. Keeps the newest 14 (change with --keep=N).
 *
 *   php bin/backup.php            run it by hand (cPanel → Terminal)
 *   php bin/backup.php --keep=30  keep 30 archives instead of 14
 *
 * Daily from cPanel → Cron Jobs (once a day, e.g. 02:30):
 *   /usr/local/bin/php /home/CPANELUSER/public_html/bin/backup.php > /dev/null
 *
 * Command line only: it refuses to run from a browser (bin/.htaccess also blocks the folder).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('KOPII_APP', true);
define('KOPII_ROOT', dirname(__DIR__));

$envFile = KOPII_ROOT . '/app/config/env.php';
$config  = is_file($envFile)
    ? require $envFile
    : ['app_env' => 'local', 'timezone' => 'Africa/Kampala', 'db' => ['driver' => 'sqlite', 'database' => KOPII_ROOT . '/storage/kopii.sqlite']];

date_default_timezone_set($config['timezone'] ?? 'Africa/Kampala');

require_once KOPII_ROOT . '/app/core/Helpers.php';
app_config_store($config);
require_once KOPII_ROOT . '/app/core/UserFacingException.php';
require_once KOPII_ROOT . '/app/core/Database.php';
require_once KOPII_ROOT . '/app/core/Migrator.php';
require_once KOPII_ROOT . '/app/core/Backup.php';

$keep = Backup::KEEP;
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--keep=(\d{1,3})$/', $arg, $m)) {
        $keep = max(1, (int) $m[1]);
    }
}

try {
    Database::init($config);
    $archive = Backup::run(Database::connection(), $keep);
    $size    = filesize($archive);
    fwrite(STDOUT, 'Backup written: ' . $archive . ' (' . number_format(($size ?: 0) / 1048576, 1) . " MB)\n");
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Backup FAILED: ' . $e->getMessage() . "\n");
    error_log('[Kopii] backup failed: ' . $e->getMessage());
    exit(1);
}
