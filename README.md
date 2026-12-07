# Sistem Informasi Manajemen Relawan ZISWAF DSRP (Full Migration: Laravel 13 + Flutter)

Proyek Tugas Akhir migrasi penuh sistem **Dompet Sosial Robbani Peduli (DSRP)** dari arsitektur monolitik WordPress (`functions.php`) menjadi ekosistem *decoupled* modern berbasis **Laravel 13 (PHP 8.4 + MySQL)**, **Flutter (Android & Web PWA untuk iOS Mobile View)**, serta **Integrasi Analisa AI (Google Gemini API)**.

---

## Tautan Uji Coba (Web Test & Download APK)

| Komponen | Tautan | Keterangan |
|---|---|---|
| **Web App Relawan (PWA / iOS Mobile View)** | [https://septaryanhidayat.github.io/dsrp/](https://septaryanhidayat.github.io/dsrp/) | Dideploy otomatis ke **GitHub Pages** dari `dsrp-mobile/build/web`. Buka via Safari iPhone (*Add to Home Screen*) atau browser desktop/mobile. *(Aktifkan Settings &rarr; Pages &rarr; Source: GitHub Actions di GitHub bila baru pertama kali).* |
| **Download Android APK (Release Terbaru)** | [https://github.com/septaryanhidayat/dsrp/releases/latest/download/dsrp-relawan.apk](https://github.com/septaryanhidayat/dsrp/releases/latest/download/dsrp-relawan.apk) | File `.apk` dibuild otomatis melalui GitHub Actions (`build-android-apk`) dan tersedia di menu **Releases**. |
| **Web Backend & Portal Admin (Laravel 13)** | `http://localhost:8000` *(Lokal)* | Laravel 13 memerlukan server **PHP 8.4 + MySQL** (tidak berjalan di GitHub Pages statis). Saat di-hosting ke domain/VPS Anda, tambahkan GitHub Repository Variable `API_BASE_URL` (mis. `https://dsrp.or.id/api`) lalu jalankan ulang workflow Actions agar PWA & APK otomatis terhubung. |

> **Catatan Uji Coba:** Pada layar login aplikasi Flutter (baik Android APK maupun Web PWA), tersedia tombol **"Atur URL Server API"** sehingga Anda dapat langsung mengarahkannya ke server Laravel lokal atau hosting tanpa perlu compile ulang.

---

## Struktur Repository (Monorepo)

Proyek **Web (`dsrp-web`)** dan **Mobile (`dsrp-mobile`)** disatukan dalam **satu repository (Monorepo)** agar perubahan kontrak REST API, dokumentasi Tugas Akhir, dan build CI/CD selalu sinkron dalam satu tempat:

```text
dsrp/
├── .github/workflows/ci-cd.yml             # CI/CD: PHPUnit, Flutter Test, GitHub Pages PWA, & Release APK
├── Database/
│   └── struktur_database_dsrp_sanitized.sql # Referensi skema tabel WordPress lama (tersanitasi)
├── RENCANA_TA_DSRP.md                       # Rancangan arsitektur & catatan migrasi Tugas Akhir
├── dsrp-web/                                # Backend REST API, Web Publik, & Panel Admin (Laravel 13)
└── dsrp-mobile/                             # Aplikasi Relawan & Pembina (Flutter Android + Web PWA)
```

*(File sensitif seperti `.env`, `wp-config.php`, akun admin, arsip WordPress lama, serta dump SQL berisi data donatur asli dikecualikan secara ketat melalui `.gitignore`.)*

---

## Fitur Utama Sistem

### 1. Website Publik DSRP (`dsrp-web`)
- **Profil Lembaga & Kabar Penyaluran:** Beranda, Tentang Kami, serta manajemen Artikel/Berita penyaluran.
- **Program Campaign & Donasi Online:** Halaman campaign beserta integrasi **Tripay Payment Gateway** (API create transaction + verifikasi callback HMAC-SHA256) maupun transfer manual dengan upload bukti.
- **Kalkulator Zakat Dinamis:** Perhitungan Zakat Penghasilan, Perdagangan, Perusahaan, dan Emas dengan nilai nisab & harga emas yang dapat diubah melalui Pengaturan Admin.

### 2. Portal Admin, Keuangan & Pembina (`dsrp-web`)
- **Role-Based Access Control (RBAC):** Pemisahan hak akses `Admin`, `Pembina Halaqah`, dan `Relawan`.
- **Normalisasi Data Multi-Item:** Pemecahan transaksi multi-item menjadi tabel `donations` dan `donation_items` untuk rekap cepat dan **Export CSV Auto-Split**.
- **Manajemen Halaqah & User:** CRUD kelompok halaqah, penunjukan pembina, relasi anggota, serta import user via CSV.
- **Laporan PDF Server-Side (DomPDF):** Cetak Invoice tanda terima A5 landscape dan Laporan Capaian Halaqah A4 portrait.
- **Pengaturan & Integrasi Gemini AI:**
  - Penyimpanan **Gemini API Key** terenkripsi (`Crypt::encryptString` AES-256) di database MySQL (tidak pernah dikirim ke client/mobile).
  - Pemilihan model dinamis + tombol **Test Koneksi & Cek Model** langsung dari UI Admin.
  - **Analisa Performa Halaqah & Tren Donasi** (mengirim data agregat teranonimasi tanpa PII donatur).
  - **Smart OCR & Validasi Bukti Transfer Multimodal** untuk mencocokkan nominal struk dengan input relawan.
- **Migrasi Data WordPress:** Perintah Artisan `php artisan dsrp:migrate-wordpress` untuk memindahkan user, halaqah, transaksi, dan log dari tabel `wpao_*`.

### 3. Aplikasi Relawan Flutter (`dsrp-mobile`)
- **1 Codebase untuk Android (`.apk`) & iOS Mobile View (Web PWA):** Tampilan identik 1:1 di Android maupun Safari iPhone (*Add to Home Screen*).
- **Dashboard & Leaderboard:** Ringkasan capaian pribadi, persentase target, peringkat relawan, dan evaluasi **Coaching AI Gemini**.
- **Input Donasi Multi-Item + Smart OCR:** Tambah banyak jenis donasi dalam 1 transaksi, unggah bukti dari galeri/kamera, serta cek nominal struk via Gemini AI.
- **Riwayat & Kirim Invoice ke WhatsApp:** Unduh/bagikan Invoice PDF resmi dan kirim ringkasan tanda terima langsung ke WhatsApp donatur.
- **Dashboard Pembina Halaqah:** Pemantauan capaian anggota per kelompok, download PDF halaqah, dan insight AI khusus pembina.

---

## Panduan Deploy & Pull di Terminal cPanel (Tanpa Mengganggu `public_html`)

Jika Anda sudah memiliki hosting cPanel dengan website WordPress live di `public_html`, jalankan sistem Tugas Akhir ini di folder terpisah (`~/dsrp-ta`) dan arahkan ke **subdomain** baru (misal `ta.dsrp.or.id`):

1. Buka **cPanel &rarr; Terminal**, lalu clone dan jalankan skrip `deploy-cpanel.sh`:
   ```bash
   git clone https://github.com/septaryanhidayat/dsrp.git ~/dsrp-ta && bash ~/dsrp-ta/deploy-cpanel.sh
   ```
2. Buat database MySQL di **cPanel &rarr; MySQL Databases**, lalu isi `APP_URL`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` pada `~/dsrp-ta/dsrp-web/.env`.
3. Jalankan migrasi & seeder database:
   ```bash
   cd ~/dsrp-ta/dsrp-web && /usr/local/bin/ea-php84 artisan migrate --seed --force
   ```
   *(Ganti `/usr/local/bin/ea-php84` sesuai versi PHP 8.4 yang tampil di output langkah 1).*
4. Buka **cPanel &rarr; Domains**, buat subdomain baru (mis. `ta.dsrp.or.id`), arahkan **Document Root** ke `/home/USERNAME_CPANEL/dsrp-ta/dsrp-web/public`, dan pastikan versi PHP subdomain diset ke **PHP 8.4** di **MultiPHP Manager**.
5. Untuk **update / pull** perubahan terbaru di kemudian hari:
   ```bash
   bash ~/dsrp-ta/deploy-cpanel.sh
   ```

---

## Panduan Menjalankan Secara Lokal

### A. Backend & Web (`dsrp-web`)
Prasyarat: **PHP 8.4+**, **Composer**, **Node.js**, dan **MySQL 8.0**.

```powershell
cd dsrp-web
composer install
npm install
npm run build
copy .env.example .env
php artisan key:generate
```

1. Buat database MySQL bernama `dsrp_ta`, lalu sesuaikan `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` pada `dsrp-web/.env`.
2. Jalankan migrasi, seeder data awal, dan symlink storage:
   ```powershell
   php artisan migrate --seed
   php artisan storage:link
   php artisan serve
   ```
3. Akun demo hasil `MasterDataSeeder` (password: `password123`):
   - **Admin:** `admin@dsrp.or.id`
   - **Pembina:** `pembina@dsrp.or.id`
   - **Relawan:** `relawan@dsrp.or.id`

### B. Aplikasi Mobile & Web PWA (`dsrp-mobile`)
Prasyarat: **Flutter SDK 3.44+** (Android SDK untuk build `.apk`).

```powershell
cd dsrp-mobile
flutter pub get

# Jalankan Web PWA di browser lokal
flutter run -d edge

# Build Web PWA rilis
flutter build web --release --dart-define=API_BASE_URL=https://domain-laravel-anda.com/api

# Build Android APK rilis
flutter build apk --release --dart-define=API_BASE_URL=https://domain-laravel-anda.com/api
```

---

## Pengujian Otomatis

- **Laravel (`dsrp-web`):** `php artisan test`
- **Flutter (`dsrp-mobile`):** `flutter analyze` dan `flutter test`
