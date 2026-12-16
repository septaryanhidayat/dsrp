<?php

/**
 * Self-healing cPanel PHP 8.4 (.htaccess) guard.
 *
 * On shared cPanel servers where MultiPHP Manager is unavailable, cPanel's
 * nightly root maintenance (upcp) resets public/.htaccess back to the account
 * default PHP handler (e.g. ea-php82). Because this file uses plain PHP 7.4+
 * syntax and runs BEFORE vendor/autoload.php (Composer platform_check.php),
 * any request that lands on PHP < 8.4.1 immediately restores the ea-php84
 * handler in .htaccess and transparently replays the request via HTTP 307.
 */

if (! function_exists('dsrp_repair_htaccess_content')) {
    function dsrp_repair_htaccess_content(string $content, string $eaPkg = 'ea-php84'): string
    {
        $clean = str_replace(["\r\n", "\r"], "\n", $content);

        // 1. Remove full cPanel-generated PHP handler blocks (e.g. ea-php81 / ea-php82)
        $clean = (string) preg_replace(
            '/\n*#\s*php\s*--\s*BEGIN cPanel-generated handler[\s\S]*?#\s*php\s*--\s*END cPanel-generated handler[^\n]*\n*/i',
            "\n",
            $clean
        );

        // 2. Remove previous DSRP forced or "Set the ea-phpXX package" comment + IfModule blocks
        $clean = (string) preg_replace(
            '/\n*#\s*(?:Force|Set the)[^\n]*ea-php[0-9]+[^\n]*\n*<IfModule\s+mime_module>[\s\S]*?<\/IfModule>\n*/i',
            "\n",
            $clean
        );

        // 3. Remove any standalone <IfModule mime_module> block containing x-httpd-ea-php handlers
        $clean = (string) preg_replace(
            '/\n*<IfModule\s+mime_module>\s*(?:Add(?:Handler|Type)\s+application\/x-httpd-ea-php[^\n]+\n\s*)+<\/IfModule>\n*/i',
            "\n",
            $clean
        );

        // 4. Remove any leftover orphan BEGIN/END cPanel handler comment lines
        $clean = (string) preg_replace(
            '/^[ \t]*#\s*php\s*--\s*(?:BEGIN|END) cPanel-generated handler[^\n]*\n?/im',
            '',
            $clean
        );

        $clean = rtrim($clean);

        $handlerBlock = "# Set the \"{$eaPkg}\" package as the default \"PHP\" programming language.\n"
            . "<IfModule mime_module>\n"
            . "  AddHandler application/x-httpd-{$eaPkg} .php .php8 .phtml\n"
            . "  AddHandler application/x-httpd-{$eaPkg}___lsphp .php\n"
            . "</IfModule>\n";

        return $clean === ''
            ? $handlerBlock
            : $clean . "\n\n" . $handlerBlock;
    }
}

if (! function_exists('dsrp_repair_htaccess_file')) {
    function dsrp_repair_htaccess_file(string $path, string $eaPkg = 'ea-php84'): bool
    {
        $existing = is_file($path) ? (string) @file_get_contents($path) : '';
        $normalizedExisting = str_replace(["\r\n", "\r"], "\n", $existing);
        $expected = dsrp_repair_htaccess_content($normalizedExisting, $eaPkg);

        if ($existing !== '' && $normalizedExisting === $expected) {
            return true;
        }

        if (is_file($path)) {
            @chmod($path, 0644);
        }

        $tmpPath = $path . '.dsrp_tmp_' . getmypid() . '_' . mt_rand(1000, 9999);
        $written = @file_put_contents($tmpPath, $expected, LOCK_EX);
        if ($written !== false) {
            @chmod($tmpPath, 0644);
            if (! @rename($tmpPath, $path)) {
                @unlink($tmpPath);
                if (@file_put_contents($path, $expected, LOCK_EX) === false) {
                    return false;
                }
            }
        } else {
            @unlink($tmpPath);
            if (@file_put_contents($path, $expected, LOCK_EX) === false) {
                return false;
            }
        }

        @chmod($path, 0644);
        // Advance mtime by 1s so LiteSpeed / Apache invalidates its stat cache immediately
        @touch($path, time() + 1);
        clearstatcache(true, $path);

        return true;
    }
}

if (! function_exists('dsrp_detect_cpanel_ea_pkg')) {
    function dsrp_detect_cpanel_ea_pkg(string $baseDir): ?string
    {
        // 1. open_basedir-safe marker written by deploy-cpanel.sh inside storage/framework
        $markerFile = $baseDir . '/storage/framework/cpanel_php_pkg';
        if (is_file($markerFile)) {
            $pkg = trim((string) @file_get_contents($markerFile));
            if (preg_match('/^ea-php8[4-9]$/', $pkg)) {
                return $pkg;
            }
        }

        // 2. Linux cPanel home path or EasyApache directory detection
        if (
            strpos($baseDir, '/home/') === 0 ||
            @is_dir('/opt/cpanel/ea-php84') ||
            @is_file('/usr/local/bin/ea-php84')
        ) {
            return 'ea-php84';
        }

        return null;
    }
}

if (PHP_VERSION_ID < 80401 && PHP_SAPI !== 'cli') {
    $dsrpBaseDir = dirname(__DIR__);
    $dsrpEaPkg = dsrp_detect_cpanel_ea_pkg($dsrpBaseDir);

    if ($dsrpEaPkg !== null) {
        $healedPublic = dsrp_repair_htaccess_file($dsrpBaseDir . '/public/.htaccess', $dsrpEaPkg);
        dsrp_repair_htaccess_file($dsrpBaseDir . '/.htaccess', $dsrpEaPkg);

        $parentRepoDir = dirname($dsrpBaseDir);
        if (is_file($parentRepoDir . '/.htaccess')) {
            dsrp_repair_htaccess_file($parentRepoDir . '/.htaccess', $dsrpEaPkg);
        }

        $alreadyRetried = isset($_GET['_php84']) || isset($_COOKIE['_dsrp_php84_retry']);

        if ($healedPublic && ! $alreadyRetried && ! headers_sent()) {
            // Allow LiteSpeed 120ms to pick up the updated .htaccess mtime
            usleep(120000);

            setcookie('_dsrp_php84_retry', '1', time() + 10, '/');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');

            $uri = $_SERVER['REQUEST_URI'] ?? '/';
            $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
            $isJsonOrApi = strpos($uri, '/api/') === 0 || strpos($accept, 'application/json') !== false;

            if ($isJsonOrApi) {
                $sep = strpos($uri, '?') === false ? '?' : '&';
                $target = $uri . $sep . '_php84=1';
            } else {
                $target = $uri;
            }

            header('Location: ' . $target, true, 307);
            exit;
        }

        if (! headers_sent()) {
            http_response_code(503);
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Retry-After: 1');

            $uri = $_SERVER['REQUEST_URI'] ?? '/';
            $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
            if (strpos($uri, '/api/') === 0 || strpos($accept, 'application/json') !== false) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'message' => 'Layanan DSRP sedang menyinkronkan PHP 8.4 otomatis. Silakan ulangi permintaan sesaat lagi.',
                ]);
            } else {
                header('Content-Type: text/html; charset=utf-8');
                $cleanUri = (string) preg_replace('/([?&])_php84=1(&|$)/', '$1', $uri);
                $cleanUri = rtrim($cleanUri, '?&');
                if ($cleanUri === '') {
                    $cleanUri = '/';
                }
                $safeUri = htmlspecialchars($cleanUri, ENT_QUOTES, 'UTF-8');
                echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">'
                    . '<meta name="viewport" content="width=device-width,initial-scale=1">'
                    . '<meta http-equiv="refresh" content="1;url=' . $safeUri . '">'
                    . '<title>Menyiapkan Layanan DSRP...</title></head>'
                    . '<body style="font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;background:#f8faf8;color:#144d17;">'
                    . '<div style="text-align:center;padding:24px;"><strong>Menyiapkan layanan DSRP...</strong><br>'
                    . '<small style="color:#64748b;">Halaman akan dimuat otomatis dalam 1 detik.</small></div></body></html>';
            }
            exit;
        }
    }
}
