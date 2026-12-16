#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# DSRP cPanel Deployment & Update Script (AMAN: Tidak menyentuh public_html)
# Penggunaan:
#   bash ~/repositories/dsrp/deploy-cpanel.sh ~/repositories/dsrp
#   bash ~/repositories/dsrp/deploy-cpanel.sh ~/repositories/dsrp --migrate-wp
# ==============================================================================

REPO_URL="https://github.com/septaryanhidayat/dsrp.git"
PWA_ZIP_URL="https://github.com/septaryanhidayat/dsrp/releases/latest/download/dsrp-web-pwa.zip"
APK_URL="https://github.com/septaryanhidayat/dsrp/releases/latest/download/dsrp-relawan.apk"
APP_DIR="${1:-$HOME/repositories/dsrp}"
FORCE_WP_MIGRATE="${2:-}"
WEB_DIR="$APP_DIR/dsrp-web"
PWA_DIR="$APP_DIR/dsrp-pwa"
TOOLS_DIR="$HOME/.dsrp-tools"

echo "==> [1/6] Menyiapkan direktori & sinkronisasi Git di: $APP_DIR (public_html tetap aman)"
if [ ! -d "$APP_DIR/.git" ]; then
    git clone --branch main "$REPO_URL" "$APP_DIR"
else
    # Buka kunci .htaccess lokal sebelum git pull agar tidak pernah konflik dengan MultiPHP cPanel
    chmod 644 "$APP_DIR/.htaccess" "$WEB_DIR/.htaccess" "$WEB_DIR/public/.htaccess" 2>/dev/null || true
    git -C "$APP_DIR" update-index --no-skip-worktree dsrp-web/public/.htaccess 2>/dev/null || true
    git -C "$APP_DIR" checkout -- dsrp-web/public/.htaccess 2>/dev/null || true
    git -C "$APP_DIR" fetch origin main
    git -C "$APP_DIR" pull --ff-only origin main
fi

echo "==> [2/6] Mendeteksi PHP 8.4 / 8.3 di server cPanel..."
PHP_BIN=""
PHP_EA_PKG=""
for candidate in \
    /usr/local/bin/ea-php84 \
    /opt/cpanel/ea-php84/root/usr/bin/php \
    ea-php84 \
    php84 \
    /usr/local/bin/ea-php83 \
    /opt/cpanel/ea-php83/root/usr/bin/php \
    ea-php83 \
    php83 \
    php
do
    if command -v "$candidate" >/dev/null 2>&1 || [ -x "$candidate" ]; then
        if "$candidate" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' 2>/dev/null; then
            VER=$("$candidate" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')
            FULL_VER=$("$candidate" -r 'echo PHP_VERSION;')
            PHP_BIN="$candidate"
            if [[ "$VER" == "8.4" ]]; then
                PHP_EA_PKG="ea-php84"
            elif [[ "$VER" == "8.3" ]]; then
                PHP_EA_PKG="ea-php83"
            fi
            echo "    PHP ditemukan: $PHP_BIN (versi $FULL_VER)"
            break
        fi
    fi
done

if [ -z "$PHP_BIN" ]; then
    echo "ERROR: PHP 8.3/8.4 tidak ditemukan di cPanel Terminal."
    exit 1
fi

cd "$WEB_DIR"

echo "==> [3/6] Menyiapkan Composer (via PHP $VER) & install dependensi Laravel..."
mkdir -p "$TOOLS_DIR"
if [ ! -s "$TOOLS_DIR/composer.phar" ]; then
    if command -v curl >/dev/null 2>&1; then
        curl -fsSL https://getcomposer.org/download/latest-stable/composer.phar -o "$TOOLS_DIR/composer.phar"
    elif command -v wget >/dev/null 2>&1; then
        wget -qO "$TOOLS_DIR/composer.phar" https://getcomposer.org/download/latest-stable/composer.phar
    else
        "$PHP_BIN" -d allow_url_fopen=1 -r "copy('https://getcomposer.org/download/latest-stable/composer.phar', '$TOOLS_DIR/composer.phar');"
    fi
fi
"$PHP_BIN" "$TOOLS_DIR/composer.phar" install --no-dev --prefer-dist --optimize-autoloader --no-interaction

echo "==> [4/6] Menyiapkan .env produksi, handler PHP web & proteksi folder upload..."
if [ ! -f "$WEB_DIR/.env" ]; then
    cp "$WEB_DIR/.env.example" "$WEB_DIR/.env"
    sed -i 's/^APP_ENV=.*/APP_ENV=production/' "$WEB_DIR/.env" || true
    sed -i 's/^APP_DEBUG=.*/APP_DEBUG=false/' "$WEB_DIR/.env" || true
    sed -i 's|^APP_URL=.*|APP_URL=https://dsrp.or.id|' "$WEB_DIR/.env" || true
    "$PHP_BIN" artisan key:generate --force
    echo "    File .env produksi baru dibuat dari .env.example (APP_DEBUG=false)."
fi

# Pasang handler PHP 8.4 + auto-heal marker + cron penjaga setiap 1 menit (anti-reset harian cPanel)
if [ -n "$PHP_EA_PKG" ] && [ -d /opt/cpanel/ea-php84 -o -d /opt/cpanel/ea-php83 ]; then
    mkdir -p "$WEB_DIR/storage/framework"
    printf "%s\n" "$PHP_EA_PKG" > "$WEB_DIR/storage/framework/cpanel_php_pkg"
    chmod 644 "$APP_DIR/.htaccess" "$WEB_DIR/.htaccess" "$WEB_DIR/public/.htaccess" 2>/dev/null || true

    "$PHP_BIN" -r "
        require '$WEB_DIR/bootstrap/cpanel_php84_guard.php';
        dsrp_repair_htaccess_file('$APP_DIR/.htaccess', '$PHP_EA_PKG');
        dsrp_repair_htaccess_file('$WEB_DIR/.htaccess', '$PHP_EA_PKG');
        dsrp_repair_htaccess_file('$WEB_DIR/public/.htaccess', '$PHP_EA_PKG');
    "
    git -C "$APP_DIR" update-index --skip-worktree dsrp-web/public/.htaccess 2>/dev/null || true
    echo "    Handler web PHP dipasang ke $PHP_EA_PKG (izin 0644 siap auto-heal dari index.php)"

    KEEP_SCRIPT="$TOOLS_DIR/keep-php84.sh"
    cat > "$KEEP_SCRIPT" <<EOF
#!/usr/bin/env bash
"$PHP_BIN" -r "require '$WEB_DIR/bootstrap/cpanel_php84_guard.php'; dsrp_repair_htaccess_file('$APP_DIR/.htaccess', '$PHP_EA_PKG'); dsrp_repair_htaccess_file('$WEB_DIR/.htaccess', '$PHP_EA_PKG'); dsrp_repair_htaccess_file('$WEB_DIR/public/.htaccess', '$PHP_EA_PKG');" >/dev/null 2>&1 || true
EOF
    chmod 755 "$KEEP_SCRIPT" || true

    if command -v crontab >/dev/null 2>&1; then
        CRON_LINE="* * * * * /bin/bash $KEEP_SCRIPT >/dev/null 2>&1 # dsrp-keep-php84"
        EXISTING_CRON=$(crontab -l 2>/dev/null || true)
        FILTERED_CRON=$(printf "%s\n" "$EXISTING_CRON" | grep -v "dsrp-keep-php84" | grep -v "$KEEP_SCRIPT" || true)
        if [ -n "$FILTERED_CRON" ]; then
            printf "%s\n%s\n" "$FILTERED_CRON" "$CRON_LINE" | crontab - 2>/dev/null && \
                echo "    Cron penjaga PHP 8.4 aktif otomatis setiap menit (crontab user)" || \
                echo "    Catatan: Crontab dibatasi server; auto-heal di public/index.php tetap menjaga PHP 8.4 otomatis."
        else
            printf "%s\n" "$CRON_LINE" | crontab - 2>/dev/null && \
                echo "    Cron penjaga PHP 8.4 aktif otomatis setiap menit (crontab user)" || \
                echo "    Catatan: Crontab dibatasi server; auto-heal di public/index.php tetap menjaga PHP 8.4 otomatis."
        fi
    fi
fi

# Nonaktifkan eksekusi skrip di dalam direktori upload publik
mkdir -p "$WEB_DIR/storage/app/public"
cat > "$WEB_DIR/storage/app/public/.htaccess" <<'EOF'
Options -Indexes -ExecCGI
<FilesMatch "\.(php|php[0-9]?|phtml|phar|pl|py|cgi|sh|shtml|svg)$">
    <IfModule mod_authz_core.c>
        Require all denied
    </IfModule>
    <IfModule !mod_authz_core.c>
        Order allow,deny
        Deny from all
    </IfModule>
</FilesMatch>
EOF

"$PHP_BIN" artisan storage:link >/dev/null 2>&1 || true
chmod 755 "$APP_DIR" "$WEB_DIR" "$WEB_DIR/public" || true
chmod -R 775 "$WEB_DIR/storage" "$WEB_DIR/bootstrap/cache" || true

echo "==> [5/6] Migrasi database, seed master awal (tanpa menimpa data live) & optimasi cache..."
"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan db:seed --class=MasterDataSeeder --force

HAS_WP_DATA=$("$PHP_BIN" artisan tinker --execute="echo \App\Models\Donation::whereNotNull('wp_donation_id')->exists() ? '1' : '0';" 2>/dev/null | tr -d '[:space:]' || echo "1")
if [[ "$FORCE_WP_MIGRATE" == "--migrate-wp" || "$HAS_WP_DATA" == "0" ]]; then
    if [ -f "$APP_DIR/Database/berandad_wp848.sql" ]; then
        echo "    Menarik data historis awal dari Database/berandad_wp848.sql..."
        "$PHP_BIN" -d memory_limit=512M artisan dsrp:migrate-wordpress --sql-file="$APP_DIR/Database/berandad_wp848.sql" || true
    elif [ -f "$WEB_DIR/storage/app/berandad_wp848.sql" ]; then
        echo "    Menarik data historis awal dari storage/app/berandad_wp848.sql..."
        "$PHP_BIN" -d memory_limit=512M artisan dsrp:migrate-wordpress --sql-file="$WEB_DIR/storage/app/berandad_wp848.sql" || true
    fi
else
    echo "    Data historis WordPress sudah terimpor sebelumnya (dilewati agar edit profil/user live tetap aman)."
fi

"$PHP_BIN" artisan optimize:clear >/dev/null 2>&1 || true
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache

echo "==> [6/6] Menyinkronkan paket APK Android langsung di dsrp.or.id & bundle Web PWA..."
if command -v curl >/dev/null 2>&1; then
    DOWNLOADS_DIR="$WEB_DIR/public/downloads"
    mkdir -p "$DOWNLOADS_DIR"
    cat > "$DOWNLOADS_DIR/.htaccess" <<'EOF'
Options -Indexes
AddType application/vnd.android.package-archive .apk
<IfModule mod_headers.c>
  <FilesMatch "\.apk$">
    Header set Content-Type "application/vnd.android.package-archive"
    Header set Content-Disposition "attachment; filename=\"dsrp-relawan.apk\""
    Header set Cache-Control "no-cache, must-revalidate"
  </FilesMatch>
</IfModule>
EOF
    if curl -fL --retry 2 --connect-timeout 15 "$APK_URL" -o "$TOOLS_DIR/dsrp-relawan.apk.tmp" 2>/dev/null; then
        APK_SIZE=$(wc -c < "$TOOLS_DIR/dsrp-relawan.apk.tmp" | tr -d '[:space:]' || echo "0")
        if [ "${APK_SIZE:-0}" -gt 10000000 ]; then
            mv -f "$TOOLS_DIR/dsrp-relawan.apk.tmp" "$DOWNLOADS_DIR/dsrp-relawan.apk"
            chmod 644 "$DOWNLOADS_DIR/dsrp-relawan.apk" "$DOWNLOADS_DIR/.htaccess" || true
            echo "    APK Android resmi tersimpan di: $DOWNLOADS_DIR/dsrp-relawan.apk (${APK_SIZE} bytes)"
        else
            rm -f "$TOOLS_DIR/dsrp-relawan.apk.tmp"
            echo "    Catatan: Ukuran unduhan APK terlalu kecil, mempertahankan file APK sebelumnya."
        fi
    else
        rm -f "$TOOLS_DIR/dsrp-relawan.apk.tmp"
        echo "    Catatan: Gagal mengambil APK terbaru dari GitHub Releases."
    fi
fi

if command -v curl >/dev/null 2>&1 && command -v unzip >/dev/null 2>&1; then
    mkdir -p "$PWA_DIR"
    if curl -fsSL "$PWA_ZIP_URL" -o "$TOOLS_DIR/dsrp-web-pwa.zip" 2>/dev/null; then
        rm -rf "$PWA_DIR"/*
        unzip -oq "$TOOLS_DIR/dsrp-web-pwa.zip" -d "$PWA_DIR"
        cat > "$PWA_DIR/.htaccess" <<'EOF'
<IfModule mod_headers.c>
  <FilesMatch "(index\.html|flutter_service_worker\.js|version\.json|manifest\.json)$">
    Header set Cache-Control "no-cache, no-store, must-revalidate"
  </FilesMatch>
</IfModule>
EOF
        echo "    Bundle Flutter Web PWA terpasang di: $PWA_DIR"
    else
        echo "    Catatan: Bundle PWA opsional dilewati."
    fi
fi

echo ""
echo "DEPLOY / PULL SELESAI!"
