<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\DonationPackage;
use App\Models\Halaqah;
use App\Models\HeroBanner;
use App\Models\PaymentChannel;
use App\Models\Setting;
use App\Models\User;
use App\Models\VolunteerCard;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminAndPortalWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    public function test_role_based_access_on_portal_and_admin_routes(): void
    {
        $relawan = User::query()->where('email', 'relawan@dsrp.or.id')->firstOrFail();
        $pembina = User::query()->where('email', 'pembina@dsrp.or.id')->firstOrFail();
        $admin = User::query()->where('email', 'admin@dsrp.or.id')->firstOrFail();

        $this->actingAs($relawan)->get('/portal')->assertOk()->assertSee('Informasi Terkini');
        $this->actingAs($relawan)->get('/portal/donasi/baru')->assertOk();
        $this->actingAs($relawan)->get('/portal/riwayat')->assertOk();
        $this->actingAs($relawan)->get('/portal/ranking')->assertOk()->assertSee('Papan Peringkat');
        $this->actingAs($relawan)->get('/portal/profil')->assertOk()->assertSee('SIMPAN PERUBAHAN');
        $this->actingAs($relawan)->get('/portal/faq')->assertOk()->assertSee('Pertanyaan Sering Diajukan');
        $this->actingAs($relawan)->get('/portal/pembina')->assertForbidden();
        $this->actingAs($relawan)->get('/admin/rekap')->assertForbidden();

        $this->actingAs($pembina)->get('/portal/pembina')->assertOk();
        $this->actingAs($pembina)->get('/admin/settings')->assertForbidden();

        $halaqah = Halaqah::query()->firstOrFail();

        $this->actingAs($admin)->get('/admin/rekap')->assertOk()->assertSee('PROGRESS PENGHIMPUNAN');
        $this->actingAs($admin)->get('/admin/users?edit_user=' . $relawan->id)->assertOk();
        $this->actingAs($admin)->get('/admin/halaqahs?edit_group=' . $halaqah->id)->assertOk();
        $this->actingAs($admin)->get('/admin/master')->assertOk();
        $this->actingAs($admin)->get('/admin/ai-insights')->assertOk();
        $this->actingAs($admin)->get('/admin/logs')->assertOk();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
    }

    public function test_admin_can_export_auto_split_csv(): void
    {
        $admin = User::query()->where('email', 'admin@dsrp.or.id')->firstOrFail();

        $response = $this->actingAs($admin)->get('/admin/rekap/export-csv');
        $response->assertOk();
        $csv = $response->streamedContent();

        // Multi-item sample donation has Fidyah (45000) and Infaq / Shodaqoh (100000) on separate rows
        $this->assertStringContainsString('Fidyah', $csv);
        $this->assertStringContainsString('Infaq / Shodaqoh', $csv);
        $this->assertStringContainsString('TOTAL FILTER:', $csv);
    }

    public function test_admin_can_save_encrypted_gemini_settings_and_test_connection(): void
    {
        $admin = User::query()->where('email', 'admin@dsrp.or.id')->firstOrFail();

        $this->actingAs($admin)->post('/admin/settings', [
            'institution_name' => 'Dompet Sosial Robbani Peduli',
            'institution_address' => 'Indralaya Utara',
            'institution_whatsapp' => '6285384499599',
            'institution_bank_info' => 'BSI 7303215284',
            'default_personal_target' => 2500000,
            'global_target' => 150000000,
            'zakat_sk_reference' => 'SK BAZNAS RI No. 15 Tahun 2026',
            'zakat_monthly_nisab' => 7640144,
            'zakat_yearly_nisab' => 91681728,
            'zakat_gold_price_per_gram' => 1350000,
            'gemini_enabled' => '1',
            'gemini_model' => 'gemini-4-hydrogen',
            'gemini_daily_limit' => 100,
            'gemini_api_key' => 'AIzaNewKeyFromSettings999',
            'tripay_mode' => 'sandbox',
            'tripay_merchant_code' => 'T1234',
        ])->assertRedirect();

        $rawDbKey = DB::table('settings')->where('key', 'gemini_api_key')->value('value');
        $this->assertNotSame('AIzaNewKeyFromSettings999', $rawDbKey);
        $this->assertSame('AIzaNewKeyFromSettings999', Setting::getValue('gemini_api_key'));

        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models*' => Http::response([
                'models' => [
                    [
                        'name' => 'models/gemini-4-hydrogen',
                        'displayName' => 'Gemini 4 Hydrogen',
                        'supportedGenerationMethods' => ['generateContent'],
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->postJson('/admin/settings/test-gemini', [])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('models.0.id', 'gemini-4-hydrogen');
    }

    public function test_relawan_can_edit_donation_and_update_profile(): void
    {
        $relawan = User::query()->where('email', 'relawan@dsrp.or.id')->firstOrFail();
        $donation = Donation::query()->where('user_id', $relawan->id)->firstOrFail();
        $package = DonationPackage::query()->where('name', 'Fidyah')->firstOrFail();
        $channel = PaymentChannel::query()->where('code', 'bsi')->firstOrFail();

        $this->actingAs($relawan)->get(route('portal.donations.edit', $donation))->assertOk();

        $this->actingAs($relawan)->put(route('portal.donations.update', $donation), [
            'donation_date' => now()->toDateString(),
            'sumber_donasi' => 'Wali Siswa',
            'payment_channel_id' => $channel->id,
            'donor_name' => 'Bapak Ahmad Muzaki Edited',
            'donor_phone' => '081234567890',
            'items' => [
                [
                    'donation_package_id' => $package->id,
                    'qty' => 2,
                    'unit_price' => 45000,
                ],
            ],
        ])->assertRedirect(route('portal.history'));

        $this->assertSame('Bapak Ahmad Muzaki Edited', $donation->fresh()->donor_name);
        $this->assertSame(90000, $donation->fresh()->total_amount);

        $this->actingAs($relawan)->post(route('portal.profile.update'), [
            'name' => 'Relawan Demo Updated',
            'email' => $relawan->email,
            'phone' => '089999999999',
        ])->assertRedirect();

        $this->assertSame('Relawan Demo Updated', $relawan->fresh()->name);
    }

    public function test_wordpress_sql_importer_migrates_users_groups_photos_and_donations(): void
    {
        $sqlPath = storage_path('framework/testing/wp_fixture.sql');
        @mkdir(dirname($sqlPath), 0777, true);

        $fixture = <<<'SQL'
INSERT INTO `wpao_users` VALUES
(501, 'budi_relawan', 'x', 'budi', 'budi.wp@example.test', '', '2025-01-01 00:00:00', '', 0, 'Budi Relawan WP'),
(502, 'ani_pembina', 'x', 'ani', 'ani.wp@example.test', '', '2025-01-01 00:00:00', '', 0, 'Ani Pembina WP');

INSERT INTO `wpao_usermeta` VALUES
(1, 501, 'wpao_capabilities', 'a:1:{s:10:"subscriber";b:1;}'),
(2, 501, 'dsrp_group_id', '77'),
(3, 501, 'dsrp_profile_pic', 'https://dsrp.or.id/wp-content/uploads/2025/05/budi.jpg'),
(4, 502, 'wpao_capabilities', 'a:1:{s:10:"subscriber";b:1;}'),
(5, 502, 'dsrp_group_id', '77');

INSERT INTO `wpao_rekap_kelompok` VALUES
(77, 'MUDA - IKHWAN 1', 502, 'Ani Pembina WP', '2025-02-01 08:00:00');

INSERT INTO `wpao_rekap_relawan` VALUES
(901, '2025-11-15', '501', 'Budi Relawan WP', 'Zakat Fitrah, Fidyah', 120000, 'DSRP-WP-901', 'Donatur Sintetis', '081111111111', 'Catatan lama', NULL, 'Eksternal', '2025-11-15 09:00:00', 'BSI', '[{"jenis":"Zakat Fitrah","harga_satuan":37500,"qty":2,"subtotal":75000},{"jenis":"Fidyah","harga_satuan":45000,"qty":1,"subtotal":45000}]');
SQL;
        file_put_contents($sqlPath, $fixture);

        try {
            $this->artisan('dsrp:migrate-wordpress', [
                '--sql-file' => $sqlPath,
                '--default-password' => 'secret123',
            ])->assertSuccessful();

            $budi = User::query()->where('wp_user_id', 501)->firstOrFail();
            $ani = User::query()->where('wp_user_id', 502)->firstOrFail();

            $this->assertSame('Budi Relawan WP', $budi->name);
            $this->assertSame('https://dsrp.or.id/wp-content/uploads/2025/05/budi.jpg', $budi->profile_photo_path);
            $this->assertSame(User::ROLE_PEMBINA, $ani->role);
            $this->assertNotNull($budi->halaqah_id);

            $migratedDonation = Donation::query()->where('wp_donation_id', 901)->with('items')->firstOrFail();
            $this->assertSame(120000, $migratedDonation->total_amount);
            $this->assertCount(2, $migratedDonation->items);
        } finally {
            @unlink($sqlPath);
        }
    }

    public function test_admin_has_full_crud_for_all_website_content(): void
    {
        $admin = User::query()->where('email', 'admin@dsrp.or.id')->firstOrFail();

        // Package CRUD
        $this->actingAs($admin)->post(route('admin.master.packages.store'), [
            'name' => 'Paket Uji Test',
            'default_price' => 50000,
            'category' => 'sosial',
        ])->assertRedirect();
        $package = DonationPackage::query()->where('name', 'Paket Uji Test')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.master.packages.update', $package), [
            'name' => 'Paket Uji Diubah',
            'default_price' => 75000,
            'category' => 'pendidikan',
            'is_active' => '1',
        ])->assertRedirect();
        $this->assertSame('Paket Uji Diubah', $package->fresh()->name);
        $this->actingAs($admin)->delete(route('admin.master.packages.destroy', $package))->assertRedirect();
        $this->assertDatabaseMissing('donation_packages', ['id' => $package->id]);

        // Channel CRUD
        $this->actingAs($admin)->post(route('admin.master.channels.store'), [
            'name' => 'Bank Test Syariah',
            'code' => 'bts',
            'account_number' => '123456789',
        ])->assertRedirect();
        $channel = PaymentChannel::query()->where('code', 'bts')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.master.channels.update', $channel), [
            'name' => 'Bank Test Syariah Updated',
            'code' => 'bts',
            'account_number' => '987654321',
            'is_active' => '1',
        ])->assertRedirect();
        $this->assertSame('987654321', $channel->fresh()->account_number);
        $this->actingAs($admin)->delete(route('admin.master.channels.destroy', $channel))->assertRedirect();

        // Campaign CRUD
        $this->actingAs($admin)->post(route('admin.master.campaigns.store'), [
            'title' => 'Campaign Test Baru',
            'target_amount' => 10000000,
            'summary' => 'Ringkasan',
        ])->assertRedirect();
        $campaign = Campaign::query()->where('title', 'Campaign Test Baru')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.master.campaigns.update', $campaign), [
            'title' => 'Campaign Test Diubah',
            'target_amount' => 20000000,
            'is_active' => '1',
        ])->assertRedirect();
        $this->assertSame(20000000, $campaign->fresh()->target_amount);
        $this->actingAs($admin)->delete(route('admin.master.campaigns.destroy', $campaign))->assertRedirect();

        // Article CRUD
        $this->actingAs($admin)->post(route('admin.master.articles.store'), [
            'title' => 'Artikel Test',
            'category' => 'Berita',
            'content' => 'Isi berita uji coba.',
        ])->assertRedirect();
        $article = Article::query()->where('title', 'Artikel Test')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.master.articles.update', $article), [
            'title' => 'Artikel Test Diubah',
            'category' => 'Program',
            'content' => 'Isi terbaru.',
            'status' => 'published',
        ])->assertRedirect();
        $this->assertSame('Artikel Test Diubah', $article->fresh()->title);
        $this->actingAs($admin)->delete(route('admin.master.articles.destroy', $article))->assertRedirect();

        // VolunteerCard CRUD & Banner update + About update
        $card = VolunteerCard::query()->firstOrFail();
        $this->actingAs($admin)->put(route('admin.master.volunteers.update', $card), [
            'name' => $card->name,
            'volunteer_code' => 'DS99-99',
            'role_label' => 'Relawan Uji',
            'is_active' => '1',
        ])->assertRedirect();
        $this->assertSame('DS99-99', $card->fresh()->volunteer_code);

        $banner = HeroBanner::query()->firstOrFail();
        $this->actingAs($admin)->put(route('admin.master.banners.update', $banner), [
            'title' => 'Banner Updated Test',
            'link_url' => 'zakat-maal-dsrp',
            'is_active' => '1',
        ])->assertRedirect();
        $this->assertSame('Banner Updated Test', $banner->fresh()->title);

        $this->actingAs($admin)->patch(route('admin.master.about.update'), [
            'institution_name' => 'Dompet Sosial Robbani Peduli',
            'about_headline' => 'Headline Diubah Admin',
            'about_description' => 'Deskripsi terbaru tentang DSRP.',
            'institution_address' => 'Indralaya Utara',
            'institution_whatsapp' => '6285384499599',
            'institution_bank_info' => 'BSI 7303215284',
        ])->assertRedirect();
        $this->get('/tentang-kami')->assertOk()->assertSee('Headline Diubah Admin');
    }

    public function test_rich_text_formatting_and_ai_markdown_rendering(): void
    {
        $admin = User::query()->where('email', 'admin@dsrp.or.id')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.master.articles.store'), [
            'title' => 'Artikel Rich Format',
            'category' => 'Edukasi',
            'content' => '<p style="text-align: center;"><strong>Tebal</strong> <em>Miring</em> <u>Garis Bawah</u></p><script>alert(1)</script>',
        ])->assertRedirect();

        $article = Article::query()->where('title', 'Artikel Rich Format')->firstOrFail();
        $this->assertStringNotContainsString('<script>', $article->content);
        $this->assertStringContainsString('text-align: center;', $article->content);

        $this->get(route('public.articles.show', $article))
            ->assertOk()
            ->assertSee('<strong>Tebal</strong>', false)
            ->assertSee('<u>Garis Bawah</u>', false)
            ->assertDontSee('<script>', false);

        $renderedAi = \App\Support\RichText::renderAiMarkdown("## Ringkasan Eksekutif\n**Total:** Rp 1.000.000\n* Poin pertama");
        $this->assertStringContainsString('<h2>Ringkasan Eksekutif</h2>', $renderedAi);
        $this->assertStringContainsString('<strong>Total:</strong>', $renderedAi);
        $this->assertStringNotContainsString('##', $renderedAi);
        $this->assertStringNotContainsString('**', $renderedAi);

        // Event handler attributes & javascript: links are stripped by DOM sanitizer
        $sanitized = \App\Support\RichText::sanitizeHtml('<div onclick="alert(1)" style="color:red; text-align:right"><a href="javascript:alert(2)">Klik</a></div>');
        $this->assertStringNotContainsString('onclick', $sanitized);
        $this->assertStringNotContainsString('javascript:', $sanitized);
        $this->assertStringContainsString('text-align: right;', $sanitized);
    }

    public function test_csv_formula_injection_is_escaped_and_admin_can_deactivate_user(): void
    {
        $admin = User::query()->where('email', 'admin@dsrp.or.id')->firstOrFail();
        $relawan = User::query()->where('email', 'relawan2@dsrp.or.id')->firstOrFail();

        $donation = Donation::query()->create([
            'invoice_number' => 'DSRP-CSV-01',
            'source_channel' => Donation::SOURCE_RELAWAN,
            'user_id' => $relawan->id,
            'donation_date' => now()->toDateString(),
            'sumber_donasi' => 'Eksternal',
            'payment_channel_name' => 'Tunai',
            'total_amount' => 50000,
            'donor_name' => '=CMD|\' /C calc\'!A0',
            'verification_status' => Donation::STATUS_VERIFIED,
        ]);

        $csv = $this->actingAs($admin)->get('/admin/rekap/export-csv')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=CMD|", $csv);
        $donation->delete();

        // Admin unchecking is_active (hidden input 0) deactivates the user
        $this->actingAs($admin)->put(route('admin.users.update', $relawan), [
            'name' => $relawan->name,
            'email' => $relawan->email,
            'role' => 'relawan',
            'personal_target' => 2500000,
            'is_active' => '0',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertFalse($relawan->fresh()->is_active);

        // Deactivated web user is logged out & redirected on /portal
        $this->actingAs($relawan->fresh())->get('/portal')->assertRedirect(route('login'));
    }

    public function test_invoice_qr_verification_and_group_name_privacy_rules(): void
    {
        $relawan = User::query()->where('email', 'relawan@dsrp.or.id')->firstOrFail();
        $pembina = User::query()->where('email', 'pembina@dsrp.or.id')->firstOrFail();
        $admin = User::query()->where('email', 'admin@dsrp.or.id')->firstOrFail();
        $donation = Donation::query()->where('user_id', $relawan->id)->firstOrFail();

        // 1. QR Code generator produces valid PNG/SVG data URI & Finder patterns
        $matrix = \App\Support\QrCodeGenerator::encodeMatrix($donation->verificationUrl());
        $this->assertGreaterThanOrEqual(29, count($matrix));
        $this->assertTrue($matrix[0][0]);
        $this->assertTrue($matrix[3][3]);
        $dataUri = \App\Support\QrCodeGenerator::toDataUri($donation->verificationUrl());
        $this->assertStringStartsWith('data:image/', $dataUri);

        // 2. Invoice PDF embeds QR validation and removes old "(Digital)" placeholder
        $invoiceHtml = view('pdf.invoice', [
            'donation' => $donation->load(['items', 'user']),
            'purchasedItems' => [],
            'allPackages' => ['Zakat Fitrah'],
            'terbilang' => 'Tujuh Puluh Lima Ribu Rupiah',
            'institutionName' => 'Dompet Sosial Robbani Peduli',
            'institutionAddress' => 'Indralaya Utara',
            'institutionWa' => '085384499599',
            'bankInfo' => 'BSI 7303215284',
            'qrCodeDataUri' => $dataUri,
            'verificationCode' => $donation->verificationCode(),
        ])->render();
        $this->assertStringContainsString('Scan Cek Keaslian', $invoiceHtml);
        $this->assertStringNotContainsString('(Digital)', $invoiceHtml);

        // 3. Public QR verification endpoint validates HMAC signature & masks donor phone
        $this->get($donation->verificationUrl())
            ->assertOk()
            ->assertSee('TANDA TERIMA ASLI')
            ->assertSee($donation->invoice_number)
            ->assertDontSee($donation->donor_phone)
            ->assertDontSee('MUDA - IKHWAN 1');

        $this->get(route('public.donations.verify', ['invoiceNumber' => $donation->invoice_number, 'kode' => 'forged0000']))
            ->assertOk()
            ->assertSee('Kuitansi Tidak Valid');

        // 4. Relawan portal hides group names (MUDA / PRATAMA) and "Halaqah" terminology
        $this->actingAs($relawan)
            ->get('/portal')
            ->assertOk()
            ->assertSee('Input Data')
            ->assertDontSee('MUDA - IKHWAN 1')
            ->assertDontSee('PRATAMA - AKHWAT 1');

        $this->actingAs($relawan)
            ->get('/portal/ranking')
            ->assertOk()
            ->assertDontSee('MUDA - IKHWAN 1')
            ->assertDontSee('PRATAMA - AKHWAT 1');

        $this->actingAs($relawan)
            ->get('/portal/profil')
            ->assertOk()
            ->assertDontSee('MUDA - IKHWAN 1');

        // 5. Pembina & Admin group pages DO show group names under "Kelompok Relawan"
        $this->actingAs($pembina)
            ->get('/portal/pembina')
            ->assertOk()
            ->assertSee('Monitor Kelompok Relawan')
            ->assertSee('MUDA - IKHWAN 1')
            ->assertDontSee('Halaqah');

        $this->actingAs($admin)
            ->get('/admin/halaqahs')
            ->assertOk()
            ->assertSee('Manajemen Kelompok Relawan')
            ->assertSee('MUDA - IKHWAN 1')
            ->assertDontSee('Manajemen Halaqah');
    }

    public function test_portal_ai_card_renders_once_with_countdown_and_about_cards_are_editable(): void
    {
        $admin = User::query()->where('email', 'admin@dsrp.or.id')->firstOrFail();
        $pembina = User::query()->where('email', 'pembina@dsrp.or.id')->firstOrFail();

        \App\Models\Setting::setValue('gemini_enabled', '1', 'gemini', false);
        \App\Models\Setting::setValue('gemini_api_key', 'TEST-GEMINI-KEY', 'gemini', true);

        // 1. Portal dashboard renders AI coaching card ONCE (no duplicate) + countdown loader attributes
        $dashboardHtml = $this->actingAs($pembina)->get('/portal')->assertOk()->getContent();
        $this->assertSame(1, substr_count((string) $dashboardHtml, 'Evaluasi &amp; Saran Strategi Saya'));
        $this->assertStringContainsString('id="dsrp-ai-loader"', (string) $dashboardHtml);
        $this->assertStringContainsString('data-ai-loader="1"', (string) $dashboardHtml);

        // Pembina group monitoring page also renders AI block once with countdown loader
        $pembinaHtml = $this->actingAs($pembina)->get('/portal/pembina')->assertOk()->getContent();
        $this->assertSame(1, substr_count((string) $pembinaHtml, 'Analisa Cerdas Kelompok'));
        $this->assertStringContainsString('data-ai-loader="1"', (string) $pembinaHtml);

        // 2. Admin can edit Daftar Program ZISWAF & Strategi Pemenangan ZISWAF titles, descriptions, and images
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->actingAs($admin)->patch(route('admin.master.about.update'), [
            'about_cards_present' => '1',
            'institution_name' => 'Dompet Sosial Robbani Peduli',
            'about_headline' => 'Menyalurkan Amanah Kebaikan',
            'about_description' => '<p>Profil resmi DSRP.</p>',
            'institution_address' => 'Indralaya Utara, Ogan Ilir',
            'institution_whatsapp' => '6285384499599',
            'institution_bank_info' => 'BSI 7303215284',
            'about_program_card_enabled' => '1',
            'about_program_card_title' => 'Daftar Program ZISWAF DSRP 1448 H Terbaru',
            'about_program_card_description' => '<p><strong>16 Program Kebaikan</strong> unggulan umat.</p>',
            'about_program_card_image_file' => \Illuminate\Http\UploadedFile::fake()->image('poster-program-baru.png', 600, 800),
            'about_strategy_card_enabled' => '1',
            'about_strategy_card_title' => 'Strategi Optimalisasi ZISWAF 2027',
            'about_strategy_card_description' => '<p>Sinergi relawan dan digitalisasi layanan.</p>',
            'about_strategy_card_image_file' => \Illuminate\Http\UploadedFile::fake()->image('infografis-strategi.jpg', 800, 600),
        ])->assertRedirect(route('admin.master.index', ['tab' => 'about']));

        $this->get('/tentang-kami')
            ->assertOk()
            ->assertSee('Daftar Program ZISWAF DSRP 1448 H Terbaru')
            ->assertSee('<strong>16 Program Kebaikan</strong>', false)
            ->assertSee('Strategi Optimalisasi ZISWAF 2027')
            ->assertSee('Sinergi relawan dan digitalisasi layanan.');
    }
}
