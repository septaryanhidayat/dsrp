# Rencana Proyek Tugas Akhir — Migrasi Full-Stack Sistem DSRP

**Dokumen Handover Diskusi (Dibuat: 4 Desember 2026)**  
File ini disiapkan agar seluruh konteks diskusi rencana Tugas Akhir dapat langsung dilanjutkan saat membuka Antigravity di PC lain.

---

## 1. Identitas & Konteks Sistem Saat Ini

- **Mahasiswa:** Septa Ryan Hidayat (NIM: `20230200074`, S1 PJJ Sistem Informasi — Universitas Siber Muhammadiyah)
- **Objek Penelitian:** Dompet Sosial Robbani Peduli (DSRP)
- **Kondisi Sistem Eksisting (WordPress Monolitik):**
  - **Website Publik WordPress:** Menggunakan tema Astra, Elementor, WooCommerce + WC Donation Platform + Tripay Payment Gateway, Super PWA, dan plugin pendukung lainnya (`wp-content/plugins/`).
  - **Aplikasi Relawan Kustom:** Dibangun di `wp-content/themes/astra/functions.php` (ekstraksi kode ada di `Modifikasi Source Code/functions-dsrp-relawan.php`, 3.287 baris) melalui shortcode `[rekap_relawan]` dan `[dsrp_kalkulator_zakat]`.
  - **Database Eksisting (`Database/struktur_database_dsrp_sanitized.sql`):**
    - `wpao_rekap_relawan` (data donasi, `detail_donasi` masih berupa JSON string `longtext`, `id_relawan`, `invoice`, `bukti_transfer`, `sumber_donasi`, `tujuan_transfer`, `jumlah_donasi`).
    - `wpao_rekap_kelompok` (data kelompok/halaqah dan `pembina_id`).
    - `wpao_rekap_logs` (catatan aktivitas pengguna).
    - `wpao_users` & `wpao_usermeta` (`dsrp_group_id`, `dsrp_profile_pic`).

---

## 2. Keputusan Arsitektur & Tech Stack Baru (Sudah Disepakati)

1. **Full Migrasi Web & Backend ke Laravel 13 + PHP 8.4 + MySQL**
   - Seluruh website publik dan sistem manajemen relawan/admin/pembina dimigrasi penuh dari WordPress ke **Laravel 13** (resmi mendukung PHP 8.3–8.5) dengan database **MySQL**.
   - **REST API** menggunakan **Laravel Sanctum** sebagai satu pintu autentikasi dan layanan data untuk aplikasi mobile.
2. **Aplikasi Mobile Relawan dengan Flutter (1 Codebase)**
   - **Android:** Di-compile langsung di Windows menjadi file `.apk`.
   - **iPhone (iOS) — Tanpa MacBook & Tanpa Akun Apple Developer:**
     - Karena Apple tidak mengizinkan instalasi `.ipa` bebas seperti `.apk` Android (opsi resmi seperti TestFlight/Ad Hoc butuh akun Apple Developer USD 99/tahun + macOS, sedangkan sideloading gratis dengan AltStore/Xcode kedaluwarsa tiap 7 hari), iPhone mengakses aplikasi melalui **Mobile View / PWA** yang tampilannya dibuat **sama persis dengan aplikasi Flutter**.
     - *Kandidat utama:* **Flutter Web (PWA)** di subdomain khusus (mis. `app.dsrp.or.id`) agar **100% memakai 1 codebase Flutter yang sama** (perlu konfirmasi final saat lanjut diskusi).
3. **Integrasi Analisa AI dengan Gemini API (Konfigurasi di Pengaturan Admin)**
   - Terdapat halaman **Pengaturan AI** pada Web Admin Laravel untuk menyimpan **Gemini API Key** (dienkripsi di database menggunakan `Crypt::encryptString()`), memilih/menguji model AI (misalnya `gemini-4-hydrogen`, `gemini-4-neon`, `gemini-3.8-flash`, atau mengambil daftar model aktif), serta tombol aktif/nonaktif & manajemen kuota/cache.
   - API Key **tidak pernah diekspos ke Flutter/client**; seluruh request ke `generativelanguage.googleapis.com` dijalankan oleh server Laravel.

---

## 3. Rencana Cakupan Fitur Sistem Baru

### A. Website Publik DSRP (Laravel Blade + Tailwind CSS)
- Profil lembaga, halaman berita/artikel penyaluran.
- Halaman program/campaign donasi online + integrasi **Tripay API & Webhook** langsung dari Laravel.
- Kalkulator Zakat (migrasi dari `[dsrp_kalkulator_zakat]` dengan parameter nisab/harga emas yang dapat diatur di Settings Admin).

### B. Panel Admin, Pembina & Pengaturan (Laravel Web)
- Manajemen User & Role (`Admin`, `Pembina`, `Relawan`).
- Manajemen Kelompok Halaqah (1 Pembina dapat membina satu atau lebih halaqah; relawan terhubung ke kelompoknya).
- Master Program Donasi & Channel Pembayaran (menggantikan array `$GLOBALS['donation_packages']` dan `$GLOBALS['payment_channels']` yang sebelumnya *hardcode*).
- Dashboard Analitik, Verifikasi Bukti Transfer (*Pending*), Rekap & Filter Transaksi, Export CSV (*auto-split* multi-item), Laporan PDF (dibuat *server-side* agar konsisten di Web & Mobile), dan Log Aktivitas.
- **Pengaturan Sistem & Integrasi Gemini AI.**

### C. Aplikasi Mobile Relawan (Flutter)
- Login & Profil Relawan (+ upload foto profil).
- Dashboard capaian pribadi, progres target, & ranking/*leaderboard*.
- Input Donasi Multi-Item + ambil/unggah foto bukti transfer dari kamera/galeri HP.
- Riwayat Laporan + Unduh/Bagikan **Invoice PDF langsung ke WhatsApp donatur**.
- Dashboard Pembina Halaqah (khusus pembina untuk memantau anggota kelompok).

### D. Normalisasi Database Target & Migrasi Data Lama
- Pemecahan `detail_donasi` (JSON) di `wpao_rekap_relawan` menjadi tabel relasional **`donations`** (header) dan **`donation_items`** (detail item).
- Struktur tabel inti yang direncanakan: `users`, `halaqahs`, `donation_packages`, `payment_channels`, `donations`, `donation_items`, `campaigns`, `articles`, `settings`, `activity_logs`, `ai_analysis_logs`.
- Pembuatan **Laravel Artisan Command** untuk migrasi data historis dan file upload bukti transfer dari WordPress ke struktur MySQL Laravel baru.

---

## 4. Poin Diskusi yang Akan Dilanjutkan

Saat melanjutkan sesi di PC lain, bahas dan putuskan 4 poin berikut:
1. **Strategi Tampilan iOS Mobile View:** Memilih antara **Flutter Web PWA (`app.dsrp.or.id`)** dari 1 codebase Flutter vs **Laravel Mobile-View PWA (Blade/Tailwind)** yang meniru desain Flutter.
2. **Skenario Fitur Analisa AI Gemini yang Dipilih:**
   - *Opsi 1:* Analisa Performa Halaqah & Tren Donasi (*Executive Summary* & rekomendasi untuk Admin/Pembina — tanpa mengirim PII donatur).
   - *Opsi 2:* Smart OCR / Validasi Bukti Transfer Multimodal (membaca nominal, bank/e-wallet, & tanggal dari foto struk untuk cek kecocokan atau autofill).
   - *Opsi 3:* Evaluasi & Rekomendasi Personal untuk Relawan.
3. **Prioritas Migrasi Web Publik:** Menentukan urutan pengerjaan modul Web Publik (Artikel, Campaign Donasi, Tripay, Kalkulator Zakat) vs Portal Relawan/Admin/API.
4. **Penyusunan Blueprint Teknis:** Menyusun ERD lengkap, Daftar Endpoint REST API, struktur folder proyek (Laravel 13 + Flutter), dan roadmap pengerjaan bertahap untuk TA.

---

## 5. Cara Melanjutkan Chat di PC Rumah

1. Salin atau sinkronkan folder proyek `G:\SIM\DSRP\TA` (termasuk file `RENCANA_TA_DSRP.md` ini, folder `Database/`, dan `Modifikasi Source Code/`) ke PC di rumah.
2. Buka folder tersebut di **Antigravity** pada PC rumah.
3. Mulai chat baru dengan pesan:
   > *"Baca file `RENCANA_TA_DSRP.md`, mari kita lanjutkan diskusi rancangan Tugas Akhir DSRP mulai dari poin 4."*
