<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class CpanelPhp84GuardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        require_once dirname(__DIR__, 2) . '/bootstrap/cpanel_php84_guard.php';
    }

    public function test_repairs_cpanel_nightly_ea_php82_overwrite_preserving_laravel_rules(): void
    {
        $cpanelOverwritten = <<<'HTACCESS'
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>

<IfModule mod_headers.c>
    Header always set X-Content-Type-Options "nosniff"
</IfModule>

# php -- BEGIN cPanel-generated handler, do not edit
# Set the “ea-php82” package as the default “PHP” programming language.
<IfModule mime_module>
  AddHandler application/x-httpd-ea-php82___lsphp .php .php8 .phtml
</IfModule>
# php -- END cPanel-generated handler, do not edit
HTACCESS;

        $healed = dsrp_repair_htaccess_content($cpanelOverwritten, 'ea-php84');

        $this->assertStringContainsString('RewriteRule ^ index.php [L]', $healed);
        $this->assertStringContainsString('X-Content-Type-Options "nosniff"', $healed);
        $this->assertStringNotContainsString('ea-php82', $healed);
        $this->assertStringNotContainsString('cPanel-generated handler', $healed);
        $this->assertStringContainsString('AddHandler application/x-httpd-ea-php84 .php .php8 .phtml', $healed);
        $this->assertStringContainsString('AddHandler application/x-httpd-ea-php84___lsphp .php', $healed);

        // Idempotent when executed repeatedly (cron every minute or multiple requests)
        $this->assertSame($healed, dsrp_repair_htaccess_content($healed, 'ea-php84'));
    }

    public function test_atomic_file_repair_unlocks_read_only_htaccess_and_is_idempotent(): void
    {
        $tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'dsrp_ht_test_' . uniqid();
        mkdir($tempDir, 0777, true);
        $htFile = $tempDir . DIRECTORY_SEPARATOR . '.htaccess';

        file_put_contents($htFile, "# php -- BEGIN cPanel-generated handler, do not edit\n<IfModule mime_module>\n  AddHandler application/x-httpd-ea-php82___lsphp .php .php8 .phtml\n</IfModule>\n# php -- END cPanel-generated handler, do not edit\n");

        try {
            $this->assertTrue(dsrp_repair_htaccess_file($htFile, 'ea-php84'));
            $firstContent = (string) file_get_contents($htFile);

            $this->assertStringNotContainsString('ea-php82', $firstContent);
            $this->assertStringContainsString('application/x-httpd-ea-php84___lsphp .php', $firstContent);

            // Second call makes zero modifications
            $this->assertTrue(dsrp_repair_htaccess_file($htFile, 'ea-php84'));
            $this->assertSame($firstContent, (string) file_get_contents($htFile));
        } finally {
            @chmod($htFile, 0666);
            @unlink($htFile);
            @rmdir($tempDir);
        }
    }
}
