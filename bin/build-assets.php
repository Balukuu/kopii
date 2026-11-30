<?php
declare(strict_types=1);

/**
 * Build the files that make Kopii fast on a slow phone connection. Run it after every deploy
 * (and after changing assets/css/app.css or assets/js/app.js):
 *
 *     php bin/build-assets.php
 *
 * It is safe to run as often as you like; it only writes what is missing or out of date.
 *
 *   1. Responsive photo copies: every photo in uploads/ (including the bundled demo photos) gets
 *      WebP and JPEG copies at 320, 640, 1024 and 1600px wide in a "v" folder beside it. New uploads
 *      get theirs straight away; this catches photos uploaded before, or while GD was missing.
 *   2. The header logo as a small WebP (assets/images/logo-wordmark.webp).
 *   3. Minified CSS and JavaScript (assets/css/app.min.css, assets/js/app.min.js). Pages use them
 *      automatically while they are newer than the source files.
 *
 * Needs the PHP GD extension for 1 and 2 (standard on cPanel).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('KOPII_APP', true);
define('KOPII_ROOT', dirname(__DIR__));
require KOPII_ROOT . '/app/core/UserFacingException.php';
require KOPII_ROOT . '/app/core/ImageProcessor.php';

$only = $argv[1] ?? 'all'; // all | images | logo | css | js

// 1. Responsive photo copies
if (in_array($only, ['all', 'images'], true)) {
    if (!ImageProcessor::available() || !function_exists('imagewebp')) {
        echo "Photos: skipped, the GD extension with WebP support is not available.\n";
    } else {
        $written = 0;
        $photos  = 0;
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(KOPII_ROOT . '/uploads', FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $path = str_replace('\\', '/', $file->getPathname());
            if (!preg_match('/\.(jpe?g|png|webp)$/i', $path) || preg_match('#/(thumbs|v)/#', $path)) {
                continue;
            }
            $photos++;
            try {
                $written += ImageProcessor::variants($path);
            } catch (Throwable $e) {
                echo '  could not process ' . $path . ': ' . $e->getMessage() . "\n";
            }
        }
        echo "Photos: {$photos} checked, {$written} copies written.\n";
    }
}

// 2. The logo as WebP
if (in_array($only, ['all', 'logo'], true)) {
    $png  = KOPII_ROOT . '/assets/images/logo-wordmark.png';
    $webp = KOPII_ROOT . '/assets/images/logo-wordmark.webp';
    if (!function_exists('imagewebp') || !is_file($png)) {
        echo "Logo: skipped.\n";
    } elseif (!is_file($webp) || filemtime($webp) < filemtime($png)) {
        $img = imagecreatefrompng($png);
        imagesavealpha($img, true);
        imagewebp($img, $webp, 90);
        printf("Logo: %s written (%.1f KB, the PNG is %.1f KB).\n", basename($webp), filesize($webp) / 1024, filesize($png) / 1024);
    } else {
        echo "Logo: up to date.\n";
    }
}

// 3. Minified CSS and JavaScript
if (in_array($only, ['all', 'css'], true)) {
    $src = KOPII_ROOT . '/assets/css/app.css';
    $css = (string) file_get_contents($src);
    $min = minify_css($css);
    file_put_contents(KOPII_ROOT . '/assets/css/app.min.css', $min);
    printf("CSS: %.1f KB -> %.1f KB (%.1f KB gzipped).\n", strlen($css) / 1024, strlen($min) / 1024, strlen(gzencode($min, 6)) / 1024);
}
if (in_array($only, ['all', 'js'], true)) {
    $src = KOPII_ROOT . '/assets/js/app.js';
    $js  = (string) file_get_contents($src);
    $min = minify_js($js);
    file_put_contents(KOPII_ROOT . '/assets/js/app.min.js', $min);
    printf("JS:  %.1f KB -> %.1f KB (%.1f KB gzipped).\n", strlen($js) / 1024, strlen($min) / 1024, strlen(gzencode($min, 6)) / 1024);
}

/**
 * Safe CSS minifier: comments out, whitespace collapsed, and spaces dropped only around { } ; and after
 * commas. Spaces before ':' stay (".a :hover" and ".a:hover" mean different things), as do the spaces
 * calc() needs around + and -.
 */
function minify_css(string $css): string
{
    $css = (string) preg_replace('#/\*.*?\*/#s', '', $css);
    $css = (string) preg_replace('/\s+/', ' ', $css);
    $css = (string) preg_replace('/\s*([{};])\s*/', '$1', $css);
    $css = (string) preg_replace('/,\s+/', ',', $css);
    $css = str_replace(';}', '}', $css);
    return trim($css) . "\n";
}

/**
 * Conservative JavaScript minifier: no renaming, no rewriting. It removes comments that start a line
 * and the indentation of each line, and keeps every line break (so automatic semicolons still work).
 * Lines inside a multi-line template literal are copied unchanged.
 */
function minify_js(string $js): string
{
    $out = [];
    $inBlockComment = false;
    $inTemplate = false;
    foreach (preg_split('/\r\n|\n|\r/', $js) ?: [] as $line) {
        if ($inTemplate) {
            $out[] = $line;
            $inTemplate = substr_count((string) preg_replace('/\\\\./', '', $line), '`') % 2 === 0;
            continue;
        }
        $trim = trim($line);
        if ($inBlockComment) {
            if (str_contains($trim, '*/')) {
                $inBlockComment = false;
            }
            continue;
        }
        if (str_starts_with($trim, '/*')) {
            if (!str_contains($trim, '*/')) {
                $inBlockComment = true;
            }
            continue;
        }
        if ($trim === '' || str_starts_with($trim, '//')) {
            continue;
        }
        $out[] = $trim;
        // An odd number of backticks opens a template literal that continues on the next line.
        if (substr_count((string) preg_replace('/\\\\./', '', $trim), '`') % 2 === 1) {
            $inTemplate = true;
        }
    }
    return implode("\n", $out) . "\n";
}
