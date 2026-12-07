#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# DSRP cPanel Deployment & Update Script (AMAN: Tidak menyentuh public_html)
# Lokasi default repo: ~/dsrp-ta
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
            echo "    PHP ditemukan: $PHP_BIN (versi $VER)"
            break
        fi
    fi
done

if [ -z "$PHP_BIN" ]; then
    echo "ERROR: PHP 8.3/8.4 tidak ditemukan di cPanel Terminal."
    echo "Aktifkan PHP 8.4 di cPanel -> MultiPHP Manager / Select PHP Version."
    exit 1
fi

cd "$WEB_DIR"

echo "==> [3/6] Menyiapkan Composer (via PHP $VER) & install dependensi Laravel..."
mkdir -p "$TOOLS_DIR"
if [ ! -f "$TOOLS_DIR/composer.phar" ]; then
    "$PHP_BIN" -r "copy('https://getcomposer.org/installer', '$TOOLS_DIR/composer-setup.php');"
    "$PHP_BIN" "$TOOLS_DIR/composer-setup.php" --install-dir="$TOOLS_DIR" --filename=composer.phar --quiet
    rm -f "$TOOLS_DIR/composer-setup.php"
fi
"$PHP_BIN" "$TOOLS_DIR/composer.phar" install --no-dev --prefer-dist --optimize-autoloader --no-interaction

echo "==> [4/6] Menyiapkan .env, APP_KEY & storage symlink..."
if [ ! -f "$WEB_DIR/.env" ]; then
    cp "$WEB_DIR/.env.example" "$WEB_DIR/.env"
    "$PHP_BIN" artisan key:generate --force
    echo "    File .env baru dibuat dari .env.example."
fi

"$PHP_BIN" artisan storage:link >/dev/null 2>&1 || true
chmod -R 775 "$WEB_DIR/storage" "$WEB_DIR/bootstrap/cache" || true

echo "==> [5/6] Mengoptimalkan cache Laravel..."
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache

echo "==> [6/6] Mengambil bundle Web PWA (untuk subdomain mobile view jika dibutuhkan)..."
if command -v curl >/dev/null 2>&1 && command -v unzip >/dev/null 2>&1; then
    mkdir -p "$PWA_DIR"
    if curl -fsSL "$PWA_ZIP_URL" -o "$TOOLS_DIR/dsrp-web-pwa.zip"; then
        rm -rf "$PWA_DIR"/*
        unzip -oq "$TOOLS_DIR/dsrp-web-pwa.zip" -d "$PWA_DIR"
        echo "    Bundle Flutter Web PWA terpasang di: $PWA_DIR"
    else
        echo "    Catatan: Bundle PWA belum diunduh (opsional)."
    fi
fi

echo ""
echo "DEPLOY / PULL SELESAI! (Folder public_html tidak tersentuh sama sekali)"
echo "------------------------------------------------------------------------"
echo "Jika ini instalasi pertama:"
echo "1. Edit $WEB_DIR/.env (isi APP_URL, DB_DATABASE, DB_USERNAME, DB_PASSWORD cPanel)"
echo "2. Jalankan migrasi & seeder:"
echo "   cd $WEB_DIR && $PHP_BIN artisan migrate --seed --force"
echo "3. Di cPanel -> Domains:"
echo "   - Arahkan subdomain Web/API (mis. ta.domain.com) ke: $WEB_DIR/public"
echo "   - Pastikan PHP subdomain diset ke PHP 8.4 di cPanel -> MultiPHP Manager"
echo "   - (Opsional) Arahkan subdomain PWA iOS (mis. app.domain.com) ke: $PWA_DIR"
