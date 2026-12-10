<?php

namespace Tests\Feature;

use App\Models\Donation;
use App\Models\DonationPackage;
use App\Models\PaymentChannel;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiAndGeminiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    public function test_relawan_can_login_submit_multi_item_donation_and_download_pdf(): void
    {
        Storage::fake('public');

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'relawan@dsrp.or.id',
            'password' => 'password123',
        ])->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'name', 'role', 'halaqah_name']]);

        $token = $loginResponse->json('token');
        $fidyah = DonationPackage::query()->where('name', 'Fidyah')->firstOrFail();
        $infaq = DonationPackage::query()->where('name', 'Infaq / Shodaqoh')->firstOrFail();
        $bsi = PaymentChannel::query()->where('code', 'bsi')->firstOrFail();

        $createResponse = $this->withToken($token)->postJson('/api/donations', [
            'donation_date' => '2026-12-07',
            'sumber_donasi' => 'Eksternal',
            'payment_channel_id' => $bsi->id,
            'donor_name' => 'Bapak Hasan',
            'donor_phone' => '081311223344',
            'proof_image' => UploadedFile::fake()->image('bukti.jpg', 400, 600),
            'items' => [
                ['donation_package_id' => $fidyah->id, 'unit_price' => 45000, 'qty' => 2],
                ['donation_package_id' => $infaq->id, 'unit_price' => 100000, 'qty' => 1],
            ],
        ])->assertCreated();

        $donationId = $createResponse->json('data.id');
        $this->assertSame(190000, $createResponse->json('data.total_amount'));
        $this->assertCount(2, $createResponse->json('data.items'));

        // Verify server-side DomPDF invoice generation
        $pdfResponse = $this->withToken($token)->get("/api/donations/{$donationId}/invoice-pdf");
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));

        // Verify signed link works without auth header (for iOS Safari PWA)
        $signedUrl = $this->withToken($token)->getJson("/api/donations/{$donationId}/invoice-link")
            ->assertOk()
            ->json('url');
        $this->get($signedUrl)->assertOk();

        // Verify another relawan cannot view this transaction
        $this->app['auth']->forgetGuards();
        $otherRelawan = User::query()->where('email', 'relawan2@dsrp.or.id')->firstOrFail();
        $otherToken = $otherRelawan->createToken('test-other')->plainTextToken;
        $this->withToken($otherToken)
            ->getJson("/api/donations/{$donationId}")
            ->assertForbidden();
    }

    public function test_pembina_access_control_and_halaqah_summary(): void
    {
        $relawan = User::query()->where('email', 'relawan@dsrp.or.id')->firstOrFail();
        $pembina = User::query()->where('email', 'pembina@dsrp.or.id')->firstOrFail();

        $this->actingAs($relawan, 'sanctum')
            ->getJson('/api/pembina/halaqahs')
            ->assertForbidden();

        $this->actingAs($pembina, 'sanctum')
            ->getJson('/api/pembina/halaqahs')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_gemini_halaqah_insight_and_multimodal_proof_ocr(): void
    {
        Setting::setValue('gemini_enabled', '1', 'gemini', false);
        Setting::setValue('gemini_api_key', 'fake-gemini-key', 'gemini', true);
        Setting::setValue('gemini_model', 'gemini-4-hydrogen', 'gemini', false);

        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models/gemini-4-hydrogen:generateContent*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => "Ringkasan Eksekutif:\nTotal capaian stabil."]]],
                    ]],
                    'usageMetadata' => ['totalTokenCount' => 120],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [[
                            'text' => json_encode([
                                'detected_amount' => 145000,
                                'payment_channel' => 'DANA',
                                'transfer_date' => '2026-12-07',
                                'sender_name' => 'Fatimah',
                                'confidence' => 'high',
                                'summary' => 'Transfer DANA Rp 145.000 terdeteksi.',
                            ]),
                        ]]],
                    ]],
                    'usageMetadata' => ['totalTokenCount' => 210],
                ], 200),
        ]);

        $pembina = User::query()->where('email', 'pembina@dsrp.or.id')->firstOrFail();

        $insightRes = $this->actingAs($pembina, 'sanctum')
            ->postJson('/api/ai/halaqah-insight', ['days' => 30])
            ->assertOk();

        $this->assertStringContainsString('Ringkasan Eksekutif', $insightRes->json('analysis'));

        // Verify donor PII is NOT sent to Gemini prompt
        Http::assertSent(function ($request) {
            $body = json_encode($request->data());

            return ! str_contains($body, '081298765432') && ! str_contains($body, 'Ibu Fatimah');
        });

        $relawan = User::query()->where('email', 'relawan@dsrp.or.id')->firstOrFail();
        $ocrRes = $this->actingAs($relawan, 'sanctum')
            ->post('/api/ai/analyze-proof', [
                'proof_image' => UploadedFile::fake()->image('struk.jpg', 300, 500),
                'expected_amount' => 145000,
            ])
            ->assertOk();

        $this->assertSame(145000, $ocrRes->json('data.detected_amount'));
        $this->assertTrue($ocrRes->json('data.amount_matches'));
    }

    public function test_gemini_automatically_falls_back_when_primary_model_returns_503_high_demand(): void
    {
        Setting::setValue('gemini_enabled', '1', 'gemini', false);
        Setting::setValue('gemini_api_key', 'fake-gemini-key', 'gemini', true);
        Setting::setValue('gemini_model', 'gemini-4-hydrogen', 'gemini', false);

        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models/gemini-4-hydrogen:generateContent*' => Http::response([
                'error' => [
                    'code' => 503,
                    'message' => 'This model is currently experiencing high demand. Spikes in demand are usually temporary. Please try again later.',
                    'status' => 'UNAVAILABLE',
                ],
            ], 503),
            'generativelanguage.googleapis.com/v1beta/models/gemini-3.6-flash:generateContent*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Analisa berhasil via fallback gemini-3.6-flash.']]],
                ]],
                'usageMetadata' => ['totalTokenCount' => 95],
            ], 200),
        ]);

        $pembina = User::query()->where('email', 'pembina@dsrp.or.id')->firstOrFail();

        $res = $this->actingAs($pembina, 'sanctum')
            ->postJson('/api/ai/halaqah-insight', ['days' => 30, 'refresh' => true])
            ->assertOk();

        $this->assertSame('gemini-3.6-flash', $res->json('model'));
        $this->assertStringContainsString('fallback gemini-3.6-flash', $res->json('analysis'));
    }

    public function test_public_app_meta_and_dynamic_master_data(): void
    {
        $this->getJson('/api/app-meta')
            ->assertOk()
            ->assertJsonStructure(['latest_version', 'min_version', 'apk_download_url', 'release_notes', 'server_time']);

        $relawan = User::query()->where('email', 'relawan@dsrp.or.id')->firstOrFail();

        $master = $this->actingAs($relawan, 'sanctum')
            ->getJson('/api/master-data')
            ->assertOk()
            ->assertJsonStructure([
                'packages',
                'payment_channels',
                'banners',
                'info_cards',
                'articles',
                'faqs',
                'app_meta',
            ]);

        $this->assertNotEmpty($master->json('info_cards'));
        $this->assertNotEmpty($master->json('faqs'));
    }

    public function test_dashboard_api_returns_top_10_leaderboard_entries(): void
    {
        $admin = User::query()->where('email', 'admin@dsrp.or.id')->firstOrFail();
        $halaqah = \App\Models\Halaqah::query()->firstOrFail();

        for ($i = 1; $i <= 12; $i++) {
            User::factory()->create([
                'name' => "Relawan Dummy {$i}",
                'email' => "dummy{$i}@dsrp.or.id",
                'role' => User::ROLE_RELAWAN,
                'halaqah_id' => $halaqah->id,
                'is_active' => true,
            ]);
        }

        \Illuminate\Support\Facades\Cache::forget('dsrp.leaderboard.v3');

        $res = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertOk();

        $this->assertCount(10, $res->json('top_leaderboard'));
    }
}
