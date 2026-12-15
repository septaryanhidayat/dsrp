<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Setting;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicSiteAndTripayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    public function test_public_website_pages_render_successfully(): void
    {
        $campaign = Campaign::query()->firstOrFail();
        $article = Article::query()->firstOrFail();

        $this->get('/')->assertOk()->assertSee('Dompet Sosial Robbani Peduli')->assertSee('Kado Bahagia Guru');
        $this->get('/tentang-kami')->assertOk();
        $this->get('/relawan')->assertOk()->assertSee('Galeri Kartu Pengenal Relawan');
        $this->get('/relawan-dsrp')->assertOk()->assertSee('Relawan Dompet Sosial Robbani Peduli');
        $this->get('/program')->assertOk()->assertSee($campaign->title)->assertSee('Pejuang Nafkah')->assertSee('grid-cols-2');
        $this->get('/program/' . $campaign->slug)->assertOk()->assertSee('Form Donasi Online');
        $this->get('/artikel')->assertOk()->assertSee($article->title);
        $this->get('/artikel/' . $article->slug)->assertOk();
        $this->get('/kalkulator-zakat')->assertOk()->assertSee('SK BAZNAS RI No. 15 Tahun 2026');
        $this->get('/login')->assertOk()->assertSee('Unduh APK');
        $this->get('/unduh-apk')->assertRedirect();
    }

    public function test_public_donation_with_tripay_and_webhook_callback(): void
    {
        Setting::setValue('tripay_enabled', '1', 'tripay', false);
        Setting::setValue('tripay_mode', 'sandbox', 'tripay', false);
        Setting::setValue('tripay_merchant_code', 'T0001', 'tripay', false);
        Setting::setValue('tripay_api_key', 'DEV-API-KEY', 'tripay', true);
        Setting::setValue('tripay_private_key', 'PRIVATE-SECRET-123', 'tripay', true);

        Http::fake([
            'tripay.co.id/api-sandbox/merchant/payment-channel' => Http::response([
                'success' => true,
                'data' => [['code' => 'QRIS', 'name' => 'QRIS', 'active' => true]],
            ], 200),
            'tripay.co.id/api-sandbox/transaction/create' => Http::response([
                'success' => true,
                'data' => [
                    'reference' => 'DEV-REF-001',
                    'checkout_url' => 'https://tripay.co.id/checkout/DEV-REF-001',
                ],
            ], 200),
        ]);

        $campaign = Campaign::query()->firstOrFail();
        $initialCollected = $campaign->collected_amount;

        $response = $this->post(route('public.donations.store', $campaign), [
            'amount' => 250000,
            'donor_name' => 'Donatur Online',
            'donor_phone' => '081234560000',
            'donor_email' => 'donatur@example.com',
            'payment_method' => 'tripay:QRIS',
        ]);

        $response->assertRedirect('https://tripay.co.id/checkout/DEV-REF-001');

        $donation = Donation::query()->where('tripay_reference', 'DEV-REF-001')->firstOrFail();
        $this->assertSame(Donation::STATUS_PENDING, $donation->verification_status);

        $callbackPayload = json_encode([
            'reference' => 'DEV-REF-001',
            'merchant_ref' => $donation->invoice_number,
            'status' => 'PAID',
        ]);

        // Bad signature rejected
        $this->call('POST', '/api/tripay/callback', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CALLBACK_SIGNATURE' => 'invalid-sig',
        ], $callbackPayload)->assertForbidden();

        // Valid signature accepted and updates campaign collected amount
        $validSig = hash_hmac('sha256', $callbackPayload, 'PRIVATE-SECRET-123');
        $this->call('POST', '/api/tripay/callback', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CALLBACK_SIGNATURE' => $validSig,
        ], $callbackPayload)->assertOk();

        $this->assertSame(Donation::STATUS_VERIFIED, $donation->fresh()->verification_status);
        $this->assertSame($initialCollected + 250000, $campaign->fresh()->collected_amount);
    }

    public function test_database_cache_driver_does_not_fail_with_incomplete_class_on_repeat_hits(): void
    {
        config(['cache.default' => 'database']);

        // First request warms cache; second request reads serialized cache rows with serializable_classes=false.
        for ($i = 0; $i < 2; $i++) {
            $this->get('/')->assertOk()->assertSee('Dompet Sosial Robbani Peduli');
            $this->get('/tentang-kami')->assertOk();
            $this->get('/program')->assertOk();
            $this->get('/program/zakat-maal-dsrp')->assertOk();
            $this->get('/kalkulator-zakat')->assertOk();
            $this->get('/login')->assertOk();
        }
    }

    public function test_public_volunteers_page_hides_totals_and_halaqah_and_limits_ranking_to_top_10(): void
    {
        $response = $this->get('/relawan')->assertOk();

        $response->assertSee('Ranking 10 Besar Relawan')
            ->assertSee('ID DS22-01')
            ->assertDontSee('MUDA - IKHWAN 1')
            ->assertDontSee('PRATAMA - AKHWAT 1')
            ->assertDontSee('Rp 145.000')
            ->assertDontSee('Rp 75.000')
            ->assertDontSee('Penghimpunan');
    }

    public function test_tripay_fallback_channels_and_admin_test_endpoint(): void
    {
        Setting::setValue('tripay_enabled', '1', 'tripay', false);
        Setting::setValue('tripay_mode', 'sandbox', 'tripay', false);
        Setting::setValue('tripay_merchant_code', 'T0001', 'tripay', false);
        Setting::setValue('tripay_api_key', 'DEV-API-KEY', 'tripay', true);
        Setting::setValue('tripay_private_key', 'PRIVATE-SECRET-123', 'tripay', true);

        Http::fake([
            'tripay.co.id/api-sandbox/merchant/payment-channel' => Http::sequence()
                ->push(['success' => false, 'message' => 'IP not whitelisted'], 403)
                ->push([
                    'success' => true,
                    'data' => [['code' => 'BRIVA', 'name' => 'BRI Virtual Account', 'active' => true]],
                ], 200),
        ]);

        // Even when live channel list fails (403), fallback Tripay options stay selectable on campaign page
        $campaign = Campaign::query()->firstOrFail();
        $this->get('/program/' . $campaign->slug)
            ->assertOk()
            ->assertSee('tripay:QRIS')
            ->assertSee('Bayar Otomatis Tersedia');

        $admin = \App\Models\User::query()->where('email', 'admin@dsrp.or.id')->firstOrFail();
        $this->actingAs($admin)
            ->postJson('/admin/settings/test-tripay', [])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('channels.0.code', 'BRIVA');
    }

    public function test_laravel_pwa_manifest_service_worker_and_offline_route(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('manifest.json', false)
            ->assertSee('name="theme-color" content="#1a5d1a"', false)
            ->assertSee('data-sw-url=', false);

        $relawan = \App\Models\User::query()->where('email', 'relawan@dsrp.or.id')->firstOrFail();
        $this->actingAs($relawan)
            ->get('/portal')
            ->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('Top 10 Relawan DSRP')
            ->assertSee('dsrpPromptPwaInstall', false);

        $this->get('/offline')
            ->assertOk()
            ->assertSee('Perangkat Sedang Offline')
            ->assertSee('Mode Offline');

        $manifestRes = $this->get('/manifest.json')->assertOk();
        $this->assertStringContainsString('application/manifest+json', (string) $manifestRes->headers->get('Content-Type'));
        $manifest = json_decode((string) file_get_contents(public_path('manifest.json')), true);
        $this->assertIsArray($manifest);
        $this->assertSame('standalone', $manifest['display'] ?? null);
        $this->assertSame('/', $manifest['start_url'] ?? null);
        $this->assertCount(4, $manifest['icons'] ?? []);
        $this->assertCount(4, $manifest['shortcuts'] ?? []);

        $swRes = $this->get('/sw.js')->assertOk();
        $this->assertStringContainsString('javascript', (string) $swRes->headers->get('Content-Type'));
        $swSource = (string) file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("'/portal'", $swSource);
        $this->assertStringContainsString("'/admin'", $swSource);
        $this->assertStringContainsString("'/offline'", $swSource);
    }

    public function test_manual_public_donation_proof_upload_admin_verify_and_campaign_sync(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $campaign = Campaign::query()->firstOrFail();
        $initialCollected = $campaign->collected_amount;
        $initialGlobal = app(\App\Services\DonationService::class)->getGlobalTotal();

        // 1. Submit manual public donation (starts pending, does not inflate global or campaign total)
        $res = $this->post(route('public.donations.store', $campaign), [
            'amount' => 150000,
            'donor_name' => 'Donatur Manual',
            'donor_phone' => '081299998888',
            'payment_method' => 'BSI',
        ]);

        $donation = Donation::query()->where('donor_name', 'Donatur Manual')->firstOrFail();
        $res->assertRedirect(route('public.donations.status', $donation->invoice_number));
        $this->assertSame($initialCollected, $campaign->fresh()->collected_amount);
        $this->assertSame($initialGlobal, app(\App\Services\DonationService::class)->getGlobalTotal());

        // 2. Relawan private invoices are NOT exposed on public status endpoint
        $relawanDonation = Donation::query()->where('source_channel', Donation::SOURCE_RELAWAN)->firstOrFail();
        $this->get(route('public.donations.status', $relawanDonation->invoice_number))->assertNotFound();

        // 3. Public donor uploads transfer proof on status page; full phone is masked
        $this->get(route('public.donations.status', $donation->invoice_number))
            ->assertOk()
            ->assertDontSee('081299998888');

        $this->post(route('public.donations.upload-proof', $donation->invoice_number), [
            'proof_image' => \Illuminate\Http\UploadedFile::fake()->image('bukti-manual.jpg', 400, 600),
        ])->assertRedirect(route('public.donations.status', $donation->invoice_number));

        $this->assertNotNull($donation->fresh()->proof_image_path);

        // Unverified public donation cannot download receipt PDF yet
        $this->get(route('public.donations.invoice', $donation->invoice_number))->assertForbidden();

        // 4. Admin verifies -> campaign collected_amount & global total increase; PDF receipt unlocks
        $admin = \App\Models\User::query()->where('email', 'admin@dsrp.or.id')->firstOrFail();
        $this->actingAs($admin)->patch(route('admin.rekap.verify', $donation), [
            'verification_status' => 'verified',
        ])->assertRedirect();

        $this->assertSame($initialCollected + 150000, $campaign->fresh()->collected_amount);
        $this->assertSame($initialGlobal + 150000, app(\App\Services\DonationService::class)->getGlobalTotal());
        $this->get(route('public.donations.invoice', $donation->invoice_number))->assertOk();

        // 5. Admin rejects -> campaign collected_amount rolls back cleanly
        $this->actingAs($admin)->patch(route('admin.rekap.verify', $donation), [
            'verification_status' => 'rejected',
        ])->assertRedirect();

        $this->assertSame($initialCollected, $campaign->fresh()->collected_amount);
    }
}
