#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# DSRP cPanel Deployment & Update Script (AMAN: Tidak menyentuh public_html)
# ==============================================================================

REPO_URL="https://github.com/septaryanhidayat/dsrp.git"
PWA_ZIP_URL="https://github.com/septaryanhidayat/dsrp/releases/latest/download/dsrp-web-pwa.zip"
APP_DIR="${1:-$HOME/dsrp-ta}"
WEB_DIR="$APP_DIR/dsrp-web"
PWA_DIR="$APP_DIR/dsrp-pwa"
TOOLS_DIR="$HOME/.dsrp-tools"

echo "==> [1/6] Menyiapkan direktori di: $APP_DIR (public_html tetap aman)"
if [ ! -d "$APP_DIR/.git" ]; then
    git clone --branch main "$REPO_URL" "$APP_DIR"
else
    git -C "$APP_DIR" fetch origin main
    git -C "$APP_DIR" pull --ff-only origin main
fi

echo "==> [2/6] Mendeteksi PHP 8.3 / 8.4 di server cPanel..."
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
            PHP_BIN="$candidate"
            if [[ "$VER" == "8.4" ]]; then
                PHP_EA_PKG="ea-php84"
            elif [[ "$VER" == "8.3" ]]; then
                PHP_EA_PKG="ea-php83"
            fi
            echo "    PHP ditemukan: $PHP_BIN (versi $VER)"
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

echo "==> [4/6] Menyiapkan .env, handler PHP web & storage symlink..."
if [ ! -f "$WEB_DIR/.env" ]; then
    cp "$WEB_DIR/.env.example" "$WEB_DIR/.env"
    "$PHP_BIN" artisan key:generate --force
    echo "    File .env baru dibuat dari .env.example."
fi

# Set PHP handler pada parent dsrp-web/.htaccess agar konsisten dengan MultiPHP cPanel
if [ -n "$PHP_EA_PKG" ] && [ -d /opt/cpanel/ea-php84 -o -d /opt/cpanel/ea-php83 ]; then
    cat > "$WEB_DIR/.htaccess" <<EOF
# php -- BEGIN cPanel-generated handler, do not edit
# Set the “${PHP_EA_PKG}” package as the default “PHP” programming language.
<IfModule mime_module>
  AddHandler application/x-httpd-${PHP_EA_PKG} .php .php8 .phtml
  AddHandler application/x-httpd-${PHP_EA_PKG}___lsphp .php
</IfModule>
# php -- END cPanel-generated handler, do not edit
EOF
    echo "    Handler web PHP diatur ke $PHP_EA_PKG di $WEB_DIR/.htaccess"
fi

"$PHP_BIN" artisan storage:link >/dev/null 2>&1 || true
chmod 755 "$APP_DIR" "$WEB_DIR" "$WEB_DIR/public" || true
chmod -R 775 "$WEB_DIR/storage" "$WEB_DIR/bootstrap/cache" || true

echo "==> [5/6] Migrasi database, update konten master & optimalkan cache Laravel..."
"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan db:seed --class=MasterDataSeeder --force
if [ -f "$APP_DIR/Database/berandad_wp848.sql" ]; then
    echo "    Menarik data historis dari Database/berandad_wp848.sql..."
    "$PHP_BIN" -d memory_limit=512M artisan dsrp:migrate-wordpress --sql-file="$APP_DIR/Database/berandad_wp848.sql" || true
elif [ -f "$WEB_DIR/storage/app/berandad_wp848.sql" ]; then
    echo "    Menarik data historis dari storage/app/berandad_wp848.sql..."
    "$PHP_BIN" -d memory_limit=512M artisan dsrp:migrate-wordpress --sql-file="$WEB_DIR/storage/app/berandad_wp848.sql" || true
else
    "$PHP_BIN" -d memory_limit=512M artisan dsrp:migrate-wordpress --database=berandad_wp848 --quiet >/dev/null 2>&1 || true
fi
"$PHP_BIN" artisan optimize:clear >/dev/null 2>&1 || true
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache

echo "==> [6/6] Mengambil bundle Web PWA (opsional)..."
if command -v curl >/dev/null 2>&1 && command -v unzip >/dev/null 2>&1; then
    mkdir -p "$PWA_DIR"
    if curl -fsSL "$PWA_ZIP_URL" -o "$TOOLS_DIR/dsrp-web-pwa.zip"; then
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
        echo "    Catatan: Bundle PWA belum diunduh (opsional)."
    fi
fi

echo ""
echo "DEPLOY / PULL SELESAI!"
echo "Jika database belum dimigrasi, jalankan:"
echo "  cd $WEB_DIR && $PHP_BIN artisan migrate --seed --force"
