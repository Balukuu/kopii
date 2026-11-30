<?php
defined('KOPII_APP') or exit('Direct access denied.');

/**
 * Backups: the database, every uploaded photo and the site settings, in one archive in
 * storage/backups (which .htaccess keeps off the web). bin/backup.php runs it; a daily cPanel cron job
 * runs that. Old archives are deleted so the disk does not fill up.
 *
 * Restoring is described in the README ("Backups and restoring"). In short: import database.sql in
 * phpMyAdmin (or put kopii.sqlite back), copy uploads/ back, and put env.php back in app/config/.
 *
 * A backup on the same server does not survive losing that server: also keep the host's own backups on,
 * and download an archive regularly.
 */
final class Backup
{
    public const DIR  = '/storage/backups';
    public const KEEP = 14;

    /**
     * Make one backup. Returns the archive's path.
     *
     * @throws RuntimeException when the archive cannot be written
     */
    public static function run(PDO $pdo, int $keep = self::KEEP): string
    {
        $dir = KOPII_ROOT . self::DIR;
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('Cannot create ' . $dir);
        }

        $stamp   = date('Ymd-His');
        $work    = $dir . '/.work-' . $stamp . '-' . bin2hex(random_bytes(3));
        mkdir($work, 0750);

        try {
            // 1. The database
            if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
                $dbFile = $work . '/kopii.sqlite';
                // VACUUM INTO writes a consistent copy even while the site is being used.
                try {
                    $pdo->exec('VACUUM INTO ' . $pdo->quote($dbFile));
                } catch (Throwable) {
                    copy(KOPII_ROOT . '/storage/kopii.sqlite', $dbFile);
                }
            } else {
                self::dumpMysql($pdo, $work . '/database.sql');
            }

            // 2. What to restore it with, and how
            file_put_contents($work . '/RESTORE.txt', implode("\n", [
                'Kopii backup made ' . date('j F Y H:i') . ' (' . date_default_timezone_get() . ').',
                '',
                'database.sql  - import it into the empty MySQL database with phpMyAdmin (Import tab).',
                'kopii.sqlite  - (local copies only) put it back in storage/.',
                'uploads/      - copy the folder back over the site\'s uploads/ folder.',
                'env.php       - the site settings (database password, mail). Put it in app/config/. Keep it private.',
                '',
                'Then open the site, sign in as an administrator and check the admin overview.',
            ]) . "\n");

            $archive = class_exists('ZipArchive')
                ? self::zip($work, $dir . '/kopii-backup-' . $stamp . '.zip')
                : self::tarGz($work, $dir . '/kopii-backup-' . $stamp . '.tar');
        } finally {
            self::removeTree($work);
        }

        self::prune($keep);
        return $archive;
    }

    /** The newest backup, or null when there is none. @return array{name:string,time:int,size:int}|null */
    public static function latest(): ?array
    {
        $all = self::all();
        return $all[0] ?? null;
    }

    /** Backups, newest first. @return list<array{name:string,time:int,size:int}> */
    public static function all(): array
    {
        $files = array_merge(
            glob(KOPII_ROOT . self::DIR . '/kopii-backup-*.zip') ?: [],
            glob(KOPII_ROOT . self::DIR . '/kopii-backup-*.tar.gz') ?: []
        );
        $out   = [];
        foreach ($files as $file) {
            $out[] = ['name' => basename($file), 'time' => (int) filemtime($file), 'size' => (int) filesize($file)];
        }
        usort($out, static fn(array $a, array $b): int => $b['time'] <=> $a['time']);
        return $out;
    }

    private static function prune(int $keep): void
    {
        foreach (array_slice(self::all(), max(1, $keep)) as $old) {
            @unlink(KOPII_ROOT . self::DIR . '/' . $old['name']);
        }
    }

    /** A plain-SQL dump of every table: structure, then rows in batches of 100. */
    private static function dumpMysql(PDO $pdo, string $file): void
    {
        $fh = fopen($file, 'wb');
        if ($fh === false) {
            throw new RuntimeException('Cannot write ' . $file);
        }
        fwrite($fh, "-- Kopii database backup, " . date('Y-m-d H:i:s') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

        $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = \'BASE TABLE\'')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            $q      = '`' . str_replace('`', '``', (string) $table) . '`';
            $create = $pdo->query('SHOW CREATE TABLE ' . $q)->fetch(PDO::FETCH_NUM);
            fwrite($fh, "DROP TABLE IF EXISTS {$q};\n" . $create[1] . ";\n\n");

            $stmt  = $pdo->query('SELECT * FROM ' . $q);
            $batch = [];
            while (($row = $stmt->fetch(PDO::FETCH_NUM)) !== false) {
                $batch[] = '(' . implode(',', array_map(static fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)) . ')';
                if (count($batch) === 100) {
                    fwrite($fh, "INSERT INTO {$q} VALUES\n" . implode(",\n", $batch) . ";\n");
                    $batch = [];
                }
            }
            if (!empty($batch)) {
                fwrite($fh, "INSERT INTO {$q} VALUES\n" . implode(",\n", $batch) . ";\n");
            }
            fwrite($fh, "\n");
        }
        fwrite($fh, "SET FOREIGN_KEY_CHECKS = 1;\n");
        fclose($fh);
    }

    private static function zip(string $work, string $target): string
    {
        $zip = new ZipArchive();
        if ($zip->open($target, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('Cannot create ' . $target);
        }
        foreach (scandir($work) ?: [] as $name) {
            if ($name !== '.' && $name !== '..') {
                $zip->addFile($work . '/' . $name, $name);
            }
        }
        self::addTree($zip, KOPII_ROOT . '/uploads', 'uploads');
        if (is_file(KOPII_ROOT . '/app/config/env.php')) {
            $zip->addFile(KOPII_ROOT . '/app/config/env.php', 'env.php');
        }
        if (!$zip->close()) {
            throw new RuntimeException('Could not finish ' . $target);
        }
        return $target;
    }

    /** Fallback when the zip extension is missing: a .tar.gz built with PharData (always available). */
    private static function tarGz(string $work, string $tarPath): string
    {
        $tar = new PharData($tarPath);
        $tar->buildFromDirectory($work);
        $base = KOPII_ROOT . '/uploads';
        $it   = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $tar->addFile($file->getPathname(), 'uploads/' . str_replace('\\', '/', substr($file->getPathname(), strlen($base) + 1)));
        }
        if (is_file(KOPII_ROOT . '/app/config/env.php')) {
            $tar->addFile(KOPII_ROOT . '/app/config/env.php', 'env.php');
        }
        $tar->compress(Phar::GZ);
        unset($tar);
        @unlink($tarPath);
        return $tarPath . '.gz';
    }

    private static function addTree(ZipArchive $zip, string $base, string $prefix): void
    {
        if (!is_dir($base)) {
            return;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->isFile()) {
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($base) + 1));
                $zip->addFile($file->getPathname(), $prefix . '/' . $relative);
            }
        }
    }

    private static function removeTree(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $file) {
            $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
        }
        @rmdir($dir);
    }
}
