<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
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

        $this->actingAs($relawan)->get('/portal')->assertOk();
        $this->actingAs($relawan)->get('/portal/pembina')->assertForbidden();
        $this->actingAs($relawan)->get('/admin/rekap')->assertForbidden();

        $this->actingAs($pembina)->get('/portal/pembina')->assertOk();
        $this->actingAs($pembina)->get('/admin/settings')->assertForbidden();

        $this->actingAs($admin)->get('/admin/rekap')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/halaqahs')->assertOk();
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
}
