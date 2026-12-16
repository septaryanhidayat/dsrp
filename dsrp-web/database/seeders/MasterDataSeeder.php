<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\DonationItem;
use App\Models\DonationPackage;
use App\Models\Halaqah;
use App\Models\HeroBanner;
use App\Models\PaymentChannel;
use App\Models\Setting;
use App\Models\User;
use App\Models\VolunteerCard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSettings();
        $this->seedDonationPackages();
        $this->seedPaymentChannels();
        $this->seedUsersAndHalaqahs();
        $this->seedPublicContent();
        $this->seedHeroBanners();
        $this->seedVolunteerCards();
        $this->seedSampleDonations();
    }

    private function seedSettings(): void
    {
        $defaults = [
            ['group' => 'general', 'key' => 'institution_name', 'value' => 'Dompet Sosial Robbani Peduli', 'desc' => 'Nama resmi lembaga'],
            ['group' => 'general', 'key' => 'institution_address', 'value' => 'Jl. Sarjana Blok A, No. 25 Timbangan, Indralaya Utara, Ogan Ilir, 30862, Sumatera Selatan', 'desc' => 'Alamat kantor lembaga'],
            ['group' => 'general', 'key' => 'institution_whatsapp', 'value' => '6285384499599', 'desc' => 'Nomor WhatsApp konfirmasi donasi'],
            ['group' => 'general', 'key' => 'institution_bank_info', 'value' => 'Bank Syariah Indonesia : 7303215284 a.n Dompet Sosial Robbani Peduli', 'desc' => 'Info rekening utama pada invoice'],
            ['group' => 'general', 'key' => 'default_personal_target', 'value' => '2500000', 'desc' => 'Target default per relawan (Rp)'],
            ['group' => 'general', 'key' => 'global_target', 'value' => '150000000', 'desc' => 'Target penghimpunan global (Rp)'],
            ['group' => 'zakat', 'key' => 'zakat_sk_reference', 'value' => 'SK BAZNAS RI No. 15 Tahun 2026', 'desc' => 'Dasar acuan perhitungan nisab zakat'],
            ['group' => 'zakat', 'key' => 'zakat_monthly_nisab', 'value' => '7640144', 'desc' => 'Nisab bulanan zakat penghasilan (Rp)'],
            ['group' => 'zakat', 'key' => 'zakat_yearly_nisab', 'value' => '91681728', 'desc' => 'Nisab tahunan setara 85g emas (Rp)'],
            ['group' => 'zakat', 'key' => 'zakat_gold_price_per_gram', 'value' => '1350000', 'desc' => 'Harga acuan emas per gram (Rp)'],
            ['group' => 'gemini', 'key' => 'gemini_enabled', 'value' => '0', 'desc' => 'Aktifkan fitur analisa Gemini AI'],
            ['group' => 'gemini', 'key' => 'gemini_model', 'value' => 'gemini-2.5-flash', 'desc' => 'ID model Gemini API aktif'],
            ['group' => 'gemini', 'key' => 'gemini_daily_limit', 'value' => '50', 'desc' => 'Batas panggilan analisa AI per hari'],
            ['group' => 'tripay', 'key' => 'tripay_enabled', 'value' => '0', 'desc' => 'Aktifkan payment gateway Tripay untuk donasi publik'],
            ['group' => 'tripay', 'key' => 'tripay_mode', 'value' => 'sandbox', 'desc' => 'Mode Tripay: sandbox atau production'],
            ['group' => 'tripay', 'key' => 'tripay_merchant_code', 'value' => '', 'desc' => 'Kode merchant Tripay'],
        ];

        foreach ($defaults as $item) {
            Setting::query()->firstOrCreate(
                ['key' => $item['key']],
                [
                    'group' => $item['group'],
                    'value' => $item['value'],
                    'is_encrypted' => false,
                    'description' => $item['desc'],
                ]
            );
        }

        // Migrate legacy placeholder model IDs to real Google Gemini v1beta model
        Setting::query()
            ->where('key', 'gemini_model')
            ->whereIn('value', ['gemini-4-hydrogen', 'gemini-4-neon', 'gemini-3.8-flash', 'gemini-3.6-flash', 'gemini-3.5-flash', 'gemini-3.5-flash-lite'])
            ->update(['value' => 'gemini-2.5-flash']);

        // Reserve editable About/Tentang Kami content without overwriting Admin edits
        foreach ([
            [
                'group' => 'general',
                'key' => 'about_headline',
                'value' => 'Menyalurkan Amanah Kebaikan untuk Umat',
                'desc' => 'Judul headline halaman Tentang Kami',
            ],
            [
                'group' => 'general',
                'key' => 'about_description',
                'value' => 'Dompet Sosial Robbani Peduli (DSRP) adalah lembaga sosial kemanusiaan yang menghimpun dan menyalurkan dana Zakat, Infaq, Sedekah, dan Wakaf (ZISWAF) melalui dukungan para relawan, kelompok relawan, serta mitra sinergi seperti Yakesma Sumatera Selatan demi terwujudnya pemberdayaan umat yang amanah dan transparan.',
                'desc' => 'Deskripsi profil lembaga pada halaman Tentang Kami',
            ],
        ] as $aboutItem) {
            Setting::query()->firstOrCreate(
                ['key' => $aboutItem['key']],
                [
                    'group' => $aboutItem['group'],
                    'value' => $aboutItem['value'],
                    'is_encrypted' => false,
                    'description' => $aboutItem['desc'],
                ]
            );
        }

        // Normalize legacy "kelompok halaqah" phrase in default about_description if present
        $aboutSetting = Setting::query()->where('key', 'about_description')->first();
        if ($aboutSetting && is_string($aboutSetting->value) && stripos($aboutSetting->value, 'kelompok halaqah') !== false) {
            $aboutSetting->update([
                'value' => str_ireplace('kelompok halaqah', 'kelompok relawan', $aboutSetting->value),
            ]);
        }

        // Reserve encrypted key placeholders if not yet configured
        foreach ([
            ['group' => 'gemini', 'key' => 'gemini_api_key', 'desc' => 'API Key Google Gemini (tersimpan terenkripsi)'],
            ['group' => 'tripay', 'key' => 'tripay_api_key', 'desc' => 'API Key Tripay (tersimpan terenkripsi)'],
            ['group' => 'tripay', 'key' => 'tripay_private_key', 'desc' => 'Private Key Tripay (tersimpan terenkripsi)'],
        ] as $secret) {
            Setting::query()->firstOrCreate(
                ['key' => $secret['key']],
                [
                    'group' => $secret['group'],
                    'value' => null,
                    'is_encrypted' => true,
                    'description' => $secret['desc'],
                ]
            );
        }
    }

    private function seedDonationPackages(): void
    {
        $packages = [
            ['Zakat Fitrah', 37500, 'zakat'],
            ['Fidyah', 45000, 'zakat'],
            ['Zakat Maal', 0, 'zakat'],
            ['Infaq / Shodaqoh', 0, 'infaq'],
            ['Beasiswa Penghafal Quran', 120000, 'pendidikan'],
            ['Kemuliaan Anak Yatim & Dhuafa', 250000, 'sosial'],
            ['Infaq Pembangunan Masjid', 200000, 'infaq'],
            ['Ifthar & Sahur Berkah', 35000, 'ramadhan'],
            ['Pejuang Nafkah', 300000, 'sosial'],
            ['Tebar Alat Sholat', 150000, 'program'],
            ['Sedekah Al-Quran', 150000, 'program'],
            ['Sembako Bahagia', 100000, 'sosial'],
            ['Bantuan Bencana', 25000, 'kemanusiaan'],
            ['Ifthar Palestina', 150000, 'kemanusiaan'],
            ['Paket Lebaran Palestina', 350000, 'kemanusiaan'],
            ['Kado Bahagia Guru', 300000, 'pendidikan'],
        ];

        foreach ($packages as $index => [$name, $price, $category]) {
            DonationPackage::query()->firstOrCreate(
                ['name' => $name],
                [
                    'slug' => Str::slug($name),
                    'default_price' => $price,
                    'category' => $category,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );
        }
    }

    private function seedPaymentChannels(): void
    {
        $channels = [
            ['BSI', 'bsi', '7303215284', 'Dompet Sosial Robbani Peduli', false],
            ['DANA', 'dana', '085384499599', 'Dompet Sosial Robbani Peduli', false],
            ['OVO', 'ovo', '085384499599', 'Dompet Sosial Robbani Peduli', false],
            ['GoPay', 'gopay', '085384499599', 'Dompet Sosial Robbani Peduli', false],
            ['ShopeePay', 'shopeepay', '085384499599', 'Dompet Sosial Robbani Peduli', false],
            ['Tunai', 'tunai', null, null, false],
            ['Pending', 'pending', null, null, true],
            ['Tripay Online', 'tripay', null, 'Tripay Payment Gateway', false],
        ];

        foreach ($channels as $index => [$name, $code, $accNo, $accName, $isPending]) {
            $ch = PaymentChannel::query()->firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'account_number' => $accNo,
                    'account_name' => $accName,
                    'is_pending_status' => $isPending,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );
            if ($accNo !== null && empty($ch->account_number)) {
                $ch->update(['account_number' => $accNo]);
            }
        }
    }

    private function seedUsersAndHalaqahs(): void
    {
        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@dsrp.or.id'],
            [
                'name' => 'Admin DSRP',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_ADMIN,
                'phone' => '085384499599',
                'personal_target' => 2500000,
                'is_active' => true,
            ]
        );

        $pembina = User::query()->firstOrCreate(
            ['email' => 'pembina@dsrp.or.id'],
            [
                'name' => 'Pembina Demo',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_PEMBINA,
                'phone' => '081200000001',
                'personal_target' => 2500000,
                'is_active' => true,
            ]
        );

        $halaqah1 = Halaqah::query()->firstOrCreate(
            ['name' => 'MUDA - IKHWAN 1'],
            [
                'pembina_id' => $pembina->id,
                'target_amount' => 12500000,
                'description' => 'Kelompok relawan muda ikhwan.',
            ]
        );

        $halaqah2 = Halaqah::query()->firstOrCreate(
            ['name' => 'PRATAMA - AKHWAT 1'],
            [
                'pembina_id' => $pembina->id,
                'target_amount' => 12500000,
                'description' => 'Kelompok relawan pratama akhwat.',
            ]
        );

        if (! $pembina->halaqah_id) {
            $pembina->update(['halaqah_id' => $halaqah1->id]);
        }

        User::query()->firstOrCreate(
            ['email' => 'relawan@dsrp.or.id'],
            [
                'name' => 'Relawan Demo 1',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_RELAWAN,
                'phone' => '081200000002',
                'personal_target' => 2500000,
                'halaqah_id' => $halaqah1->id,
                'is_active' => true,
            ]
        );

        User::query()->firstOrCreate(
            ['email' => 'relawan2@dsrp.or.id'],
            [
                'name' => 'Relawan Demo 2',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_RELAWAN,
                'phone' => '081200000003',
                'personal_target' => 2500000,
                'halaqah_id' => $halaqah2->id,
                'is_active' => true,
            ]
        );

        foreach ([
            'pembina@dsrp.or.id' => 'DSRP-P01',
            'relawan@dsrp.or.id' => 'DSRP-001',
            'relawan2@dsrp.or.id' => 'DSRP-002',
        ] as $email => $code) {
            User::query()->where('email', $email)->whereNull('volunteer_code')->update(['volunteer_code' => $code]);
        }
    }

    private function seedPublicContent(): void
    {
        $admin = User::query()->where('email', 'admin@dsrp.or.id')->first();
        $zakatMaal = DonationPackage::query()->where('name', 'Zakat Maal')->first();
        $beasiswa = DonationPackage::query()->where('name', 'Beasiswa Penghafal Quran')->first();
        $quran = DonationPackage::query()->where('name', 'Sedekah Al-Quran')->first();
        $sembako = DonationPackage::query()->where('name', 'Sembako Bahagia')->first();
        $ifthar = DonationPackage::query()->where('name', 'Ifthar & Sahur Berkah')->first();
        $fitrah = DonationPackage::query()->where('name', 'Zakat Fitrah')->first();
        $fidyah = DonationPackage::query()->where('name', 'Fidyah')->first();
        $pejuang = DonationPackage::query()->where('name', 'Pejuang Nafkah')->first();
        $alatSholat = DonationPackage::query()->where('name', 'Tebar Alat Sholat')->first();
        $kadoGuru = DonationPackage::query()->where('name', 'Kado Bahagia Guru')->first();
        $yatim = DonationPackage::query()->where('name', 'Kemuliaan Anak Yatim & Dhuafa')->first();
        $masjid = DonationPackage::query()->where('name', 'Infaq Pembangunan Masjid')->first();
        $bencana = DonationPackage::query()->where('name', 'Bantuan Bencana')->first();
        $iftharPalestina = DonationPackage::query()->where('name', 'Ifthar Palestina')->first();
        $lebaranPalestina = DonationPackage::query()->where('name', 'Paket Lebaran Palestina')->first();
        $infaq = DonationPackage::query()->where('name', 'Infaq / Shodaqoh')->first();

        $campaigns = [
            [
                'title' => 'Tunaikan Zakat Maal Bersama DSRP',
                'slug' => 'zakat-maal-dsrp',
                'package_id' => $zakatMaal?->id,
                'cover_image' => 'images/programs/zakat-maal.png',
                'summary' => 'Salurkan zakat maal 2,5% Anda (emas, tabungan, investasi, perniagaan) secara amanah dan transparan untuk memberdayakan mustahik.',
                'target_amount' => 15000000,
                'collected_amount' => 1299525,
                'is_featured' => true,
            ],
            [
                'title' => 'Beasiswa Penghafal Al-Quran',
                'slug' => 'beasiswa-penghafal-quran',
                'package_id' => $beasiswa?->id,
                'cover_image' => 'images/programs/beasiswa-quran.jpg',
                'summary' => 'Bantu santri penghafal Al-Quran mendapatkan biaya pendidikan dan kebutuhan harian yang layak.',
                'target_amount' => 50000000,
                'collected_amount' => 12400000,
                'is_featured' => true,
            ],
            [
                'title' => 'Tebar Sedekah Al-Quran ke Pelosok',
                'slug' => 'sedekah-al-quran-pelosok',
                'package_id' => $quran?->id,
                'cover_image' => 'images/programs/sedekah-quran.jpg',
                'summary' => 'Wujudkan mushaf Al-Quran layak baca untuk rumah tahfidz dan mushola di daerah pelosok.',
                'target_amount' => 15000000,
                'collected_amount' => 9750000,
                'is_featured' => true,
            ],
            [
                'title' => 'Kemuliaan Anak Yatim & Dhuafa',
                'slug' => 'kemuliaan-anak-yatim-dhuafa',
                'package_id' => $yatim?->id,
                'cover_image' => 'images/programs/yatim-dhuafa.jpg',
                'summary' => 'Santunan pendidikan, perlengkapan ibadah, dan kebutuhan hidup anak yatim serta dhuafa.',
                'target_amount' => 20000000,
                'collected_amount' => 14250000,
                'is_featured' => true,
            ],
            [
                'title' => 'Infaq Pembangunan Masjid & Mushola',
                'slug' => 'infaq-pembangunan-masjid',
                'package_id' => $masjid?->id,
                'cover_image' => 'images/programs/infaq-masjid.jpg',
                'summary' => 'Patungan jariyah pembangunan dan renovasi masjid layak ibadah untuk masyarakat pelosok.',
                'target_amount' => 50000000,
                'collected_amount' => 15800000,
                'is_featured' => true,
            ],
            [
                'title' => 'Sembako Bahagia Keluarga Dhuafa',
                'slug' => 'sembako-bahagia',
                'package_id' => $sembako?->id,
                'cover_image' => 'images/programs/sembako-bahagia.jpg',
                'summary' => 'Bantu penuhi kebutuhan pangan pokok keluarga dhuafa dan lansia prasejahtera di sekitar kita.',
                'target_amount' => 10000000,
                'collected_amount' => 8500000,
                'is_featured' => true,
            ],
            [
                'title' => 'Pejuang Nafkah Keluarga Pra-Sejahtera',
                'slug' => 'pejuang-nafkah',
                'package_id' => $pejuang?->id,
                'cover_image' => 'images/programs/pejuang-nafkah.jpg',
                'summary' => 'Dukungan modal usaha mikro dan bantuan pangan bagi kepala keluarga pekerja harian.',
                'target_amount' => 15000000,
                'collected_amount' => 4500000,
                'is_featured' => true,
            ],
            [
                'title' => 'Tebar Alat Sholat untuk Pelosok',
                'slug' => 'tebar-alat-sholat',
                'package_id' => $alatSholat?->id,
                'cover_image' => 'images/programs/tebar-alat-sholat.jpg',
                'summary' => 'Salurkan mukena, sarung, dan sajadah baru bagi jamaah mushola dan santri di pelosok daerah.',
                'target_amount' => 15000000,
                'collected_amount' => 4200000,
                'is_featured' => true,
            ],
            [
                'title' => 'Kado Bahagia Guru Ngaji & Pendidik',
                'slug' => 'kado-bahagia-guru',
                'package_id' => $kadoGuru?->id,
                'cover_image' => 'images/programs/kado-guru.jpg',
                'summary' => 'Apresiasi dan bingkisan kebahagiaan bagi para guru ngaji dan pendidik yang berdedikasi.',
                'target_amount' => 15000000,
                'collected_amount' => 5400000,
                'is_featured' => false,
            ],
            [
                'title' => 'Ifthar & Sahur Berkah Ramadhan',
                'slug' => 'ifthar-sahur-berkah',
                'package_id' => $ifthar?->id,
                'cover_image' => 'images/programs/ifthar-sahur.jpg',
                'summary' => 'Sedekah hidangan berbuka puasa dan sahur bagi santri tahfidz, yatim, dan pejuang nafkah.',
                'target_amount' => 20000000,
                'collected_amount' => 11200000,
                'is_featured' => false,
            ],
            [
                'title' => 'Zakat Fitrah Tepat Sasaran',
                'slug' => 'zakat-fitrah-dsrp',
                'package_id' => $fitrah?->id,
                'cover_image' => 'images/programs/zakat-fitrah.jpg',
                'summary' => 'Sucikan jiwa dengan penyaluran beras dan paket pangan zakat fitrah kepada fakir miskin.',
                'target_amount' => 35000000,
                'collected_amount' => 16500000,
                'is_featured' => false,
            ],
            [
                'title' => 'Tunaikan Fidyah bagi Kaum Dhuafa',
                'slug' => 'fidyah-dsrp',
                'package_id' => $fidyah?->id,
                'cover_image' => 'images/programs/fidyah.jpg',
                'summary' => 'Sempurnakan kewajiban fidyah dengan menyalurkan makanan siap saji untuk fakir dan lansia.',
                'target_amount' => 15000000,
                'collected_amount' => 4500000,
                'is_featured' => false,
            ],
            [
                'title' => 'Peduli Bencana & Kemanusiaan',
                'slug' => 'peduli-bencana-kemanusiaan',
                'package_id' => $bencana?->id,
                'cover_image' => 'images/programs/bantuan-bencana.jpg',
                'summary' => 'Respon cepat logistik pangan, selimut, dan bantuan medis bagi penyintas bencana alam.',
                'target_amount' => 30000000,
                'collected_amount' => 19100000,
                'is_featured' => false,
            ],
            [
                'title' => 'Ifthar Palestina — Berbagi Buka Bersama',
                'slug' => 'ifthar-palestina',
                'package_id' => $iftharPalestina?->id,
                'cover_image' => 'images/programs/ifthar-palestina.jpg',
                'summary' => 'Kirimkan hidangan berbuka puasa dan dukungan kemanusiaan untuk saudara-saudara di Palestina.',
                'target_amount' => 25000000,
                'collected_amount' => 6250000,
                'is_featured' => false,
            ],
            [
                'title' => 'Paket Lebaran & Kemanusiaan Palestina',
                'slug' => 'paket-lebaran-palestina',
                'package_id' => $lebaranPalestina?->id,
                'cover_image' => 'images/programs/lebaran-palestina.jpg',
                'summary' => 'Hadirkan kebahagiaan hari raya bagi anak-anak dan keluarga terdampak krisis di Palestina.',
                'target_amount' => 25000000,
                'collected_amount' => 5600000,
                'is_featured' => false,
            ],
            [
                'title' => 'Infaq & Shodaqoh Umum DSRP',
                'slug' => 'infaq-shodaqoh-umum',
                'package_id' => $infaq?->id,
                'cover_image' => 'images/program-ziswaf-1447h.jpeg',
                'summary' => 'Salurkan infaq dan shodaqoh terbaik Anda untuk mendukung berbagai aksi kebaikan & dakwah DSRP.',
                'target_amount' => 30000000,
                'collected_amount' => 12000000,
                'is_featured' => false,
            ],
        ];

        foreach ($campaigns as $c) {
            Campaign::query()->firstOrCreate(
                ['slug' => $c['slug']],
                [
                    'title' => $c['title'],
                    'donation_package_id' => $c['package_id'],
                    'cover_image' => $c['cover_image'],
                    'summary' => $c['summary'],
                    'content' => $c['summary'] . "\n\nDana yang terhimpun disalurkan secara berkala melalui jaringan relawan Dompet Sosial Robbani Peduli.",
                    'target_amount' => $c['target_amount'],
                    'collected_amount' => $c['collected_amount'],
                    'start_date' => now()->startOfMonth()->toDateString(),
                    'is_featured' => $c['is_featured'],
                    'is_active' => true,
                    'created_by' => $admin?->id,
                ]
            );
        }

        $articles = [
            [
                'title' => 'Penyaluran Paket Sembako Bahagia untuk Dhuafa Ogan Ilir',
                'slug' => 'penyaluran-sembako-bahagia-ogan-ilir',
                'category' => 'Penyaluran',
                'cover_image' => 'images/programs/sembako-bahagia.jpg',
                'excerpt' => 'Tim relawan DSRP menyalurkan paket sembako bagi keluarga pra-sejahtera di wilayah Indralaya Utara dan sekitarnya.',
            ],
            [
                'title' => 'Panduan Mudah Menghitung Zakat Penghasilan Sesuai SK BAZNAS 2026',
                'slug' => 'panduan-menghitung-zakat-penghasilan-2026',
                'category' => 'Edukasi ZISWAF',
                'cover_image' => 'images/programs/zakat-maal.png',
                'excerpt' => 'Ketahui batas nisab bulanan dan cara menghitung zakat penghasilan 2,5% secara tepat melalui kalkulator zakat DSRP.',
            ],
            [
                'title' => 'Gerakan Sedekah Al-Quran dan Kado Guru Ngaji Pelosok Sumatera',
                'slug' => 'sedekah-alquran-kado-guru-ngaji',
                'category' => 'Program Dakwah',
                'cover_image' => 'images/programs/kado-guru.jpg',
                'excerpt' => 'Mushaf baru dan bingkisan penghargaan disalurkan untuk para pengajar Al-Quran di rumah tahfidz binaan.',
            ],
        ];

        foreach ($articles as $a) {
            Article::query()->firstOrCreate(
                ['slug' => $a['slug']],
                [
                    'title' => $a['title'],
                    'category' => $a['category'],
                    'cover_image' => $a['cover_image'],
                    'excerpt' => $a['excerpt'],
                    'content' => $a['excerpt'] . "\n\nDompet Sosial Robbani Peduli berkomitmen menjaga transparansi dan ketepatan sasaran penyaluran dana umat.",
                    'status' => 'published',
                    'published_at' => now(),
                    'author_id' => $admin?->id,
                ]
            );
        }
    }

    private function seedSampleDonations(): void
    {
        if (Donation::query()->exists()) {
            return;
        }

        $relawan1 = User::query()->where('email', 'relawan@dsrp.or.id')->first();
        $relawan2 = User::query()->where('email', 'relawan2@dsrp.or.id')->first();
        $bsi = PaymentChannel::query()->where('code', 'bsi')->first();
        $dana = PaymentChannel::query()->where('code', 'dana')->first();

        $zakatFitrah = DonationPackage::query()->where('name', 'Zakat Fitrah')->first();
        $fidyah = DonationPackage::query()->where('name', 'Fidyah')->first();
        $infaq = DonationPackage::query()->where('name', 'Infaq / Shodaqoh')->first();

        if ($relawan1 && $bsi && $zakatFitrah) {
            $d1 = Donation::query()->create([
                'invoice_number' => 'DSRP-261201-DEMO-1',
                'source_channel' => Donation::SOURCE_RELAWAN,
                'user_id' => $relawan1->id,
                'relawan_name_snapshot' => $relawan1->name,
                'donation_date' => now()->subDays(2)->toDateString(),
                'input_at' => now()->subDays(2),
                'sumber_donasi' => 'Eksternal',
                'payment_channel_id' => $bsi->id,
                'payment_channel_name' => $bsi->name,
                'total_amount' => 75000,
                'donor_name' => 'Bapak Ahmad Muzaki',
                'donor_phone' => '081234567890',
                'notes' => 'Donasi contoh single-item',
                'verification_status' => Donation::STATUS_VERIFIED,
            ]);

            DonationItem::query()->create([
                'donation_id' => $d1->id,
                'donation_package_id' => $zakatFitrah->id,
                'item_name' => $zakatFitrah->name,
                'unit_price' => 37500,
                'qty' => 2,
                'subtotal' => 75000,
            ]);
        }

        if ($relawan2 && $dana && $fidyah && $infaq) {
            $d2 = Donation::query()->create([
                'invoice_number' => 'DSRP-261202-DEMO-2',
                'source_channel' => Donation::SOURCE_RELAWAN,
                'user_id' => $relawan2->id,
                'relawan_name_snapshot' => $relawan2->name,
                'donation_date' => now()->subDay()->toDateString(),
                'input_at' => now()->subDay(),
                'sumber_donasi' => 'Wali Siswa',
                'payment_channel_id' => $dana->id,
                'payment_channel_name' => $dana->name,
                'total_amount' => 145000,
                'donor_name' => 'Ibu Fatimah',
                'donor_phone' => '081298765432',
                'notes' => 'Donasi contoh multi-item',
                'verification_status' => Donation::STATUS_VERIFIED,
            ]);

            DonationItem::query()->create([
                'donation_id' => $d2->id,
                'donation_package_id' => $fidyah->id,
                'item_name' => $fidyah->name,
                'unit_price' => 45000,
                'qty' => 1,
                'subtotal' => 45000,
            ]);

            DonationItem::query()->create([
                'donation_id' => $d2->id,
                'donation_package_id' => $infaq->id,
                'item_name' => $infaq->name,
                'unit_price' => 100000,
                'qty' => 1,
                'subtotal' => 100000,
            ]);
        }
    }

    private function seedHeroBanners(): void
    {
        if (HeroBanner::query()->count() > 0) {
            return;
        }

        $defaults = [
            ['title' => 'Cari Berkah Sedekah Al-Quran', 'image_path' => 'images/banners/banner-quran.webp', 'link_url' => 'sedekah-al-quran-pelosok'],
            ['title' => '#PeduliSemeru Tanggap Bencana', 'image_path' => 'images/banners/banner-semeru.png', 'link_url' => 'peduli-bencana-kemanusiaan'],
            ['title' => 'Ifthar Bahagia Buka Puasa Bersama', 'image_path' => 'images/banners/banner-ifthar.webp', 'link_url' => 'ifthar-sahur-berkah'],
            ['title' => '#PeduliSumatera Banjir & Longsor', 'image_path' => 'images/banners/banner-sumatera.webp', 'link_url' => 'peduli-bencana-kemanusiaan'],
            ['title' => 'Beasiswa Anak Negeri', 'image_path' => 'images/banners/banner-beasiswa.webp', 'link_url' => 'beasiswa-penghafal-quran'],
        ];

        foreach ($defaults as $idx => $item) {
            HeroBanner::query()->create([
                'title' => $item['title'],
                'image_path' => $item['image_path'],
                'link_url' => $item['link_url'],
                'sort_order' => $idx + 1,
                'is_active' => true,
            ]);
        }
    }

    private function seedVolunteerCards(): void
    {
        $jsonPath = database_path('data/relawan-gallery.json');
        if (! is_file($jsonPath)) {
            return;
        }

        $items = json_decode((string) file_get_contents($jsonPath), true);
        if (! is_array($items)) {
            return;
        }

        if (VolunteerCard::query()->count() === 0) {
            DB::transaction(function () use ($items): void {
                foreach ($items as $idx => $item) {
                    $wpIds = $item['wp_user_ids'] ?? [];
                    VolunteerCard::query()->create([
                        'name' => $item['name'] ?? 'Relawan DSRP',
                        'slug' => $item['slug'] ?? Str::slug($item['name'] ?? 'relawan-' . ($idx + 1)),
                        'volunteer_code' => $item['volunteer_code'] ?? null,
                        'role_label' => $item['role'] ?? 'Relawan Robbani Peduli',
                        'card_image_path' => $item['card_image'] ?? null,
                        'avatar_image_path' => $item['avatar_image'] ?? null,
                        'wp_user_id' => ! empty($wpIds) ? (int) $wpIds[0] : null,
                        'sort_order' => $idx + 1,
                        'is_active' => true,
                    ]);

                    if (! empty($wpIds) && ! empty($item['volunteer_code'])) {
                        User::query()
                            ->whereIn('wp_user_id', $wpIds)
                            ->whereNull('volunteer_code')
                            ->update(['volunteer_code' => $item['volunteer_code']]);
                    }
                }
            });

            return;
        }

        // Backfill missing volunteer_code onto seeded cards & matching WP users
        foreach ($items as $item) {
            if (! empty($item['slug']) && ! empty($item['volunteer_code'])) {
                VolunteerCard::query()
                    ->where('slug', $item['slug'])
                    ->whereNull('volunteer_code')
                    ->update(['volunteer_code' => $item['volunteer_code']]);
            }
            if (! empty($item['wp_user_ids']) && ! empty($item['volunteer_code'])) {
                User::query()
                    ->whereIn('wp_user_id', $item['wp_user_ids'])
                    ->whereNull('volunteer_code')
                    ->update(['volunteer_code' => $item['volunteer_code']]);
            }
        }
    }
}
