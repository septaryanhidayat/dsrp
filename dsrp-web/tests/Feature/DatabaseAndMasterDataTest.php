<?php

namespace Tests\Feature;

use App\Models\Donation;
use App\Models\DonationPackage;
use App\Models\Halaqah;
use App\Models\PaymentChannel;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseAndMasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_data_seeder_populates_normalized_schema(): void
    {
        $this->seed(MasterDataSeeder::class);

        $this->assertSame(16, DonationPackage::query()->count());
        $this->assertSame(8, PaymentChannel::query()->count());
        $this->assertSame(4, User::query()->count());
        $this->assertSame(2, Halaqah::query()->count());
        $this->assertSame(2, Donation::query()->count());

        $pembina = User::query()->where('email', 'pembina@dsrp.or.id')->firstOrFail();
        $this->assertTrue($pembina->isPembina());
        $this->assertCount(2, $pembina->managedHalaqahs);

        $multiItemDonation = Donation::query()->with('items')->where('invoice_number', 'DSRP-261202-DEMO-2')->firstOrFail();
        $this->assertSame(145000, $multiItemDonation->total_amount);
        $this->assertCount(2, $multiItemDonation->items);
        $this->assertSame(145000, (int) $multiItemDonation->items->sum('subtotal'));
    }

    public function test_settings_encrypts_and_decrypts_sensitive_api_keys(): void
    {
        Setting::setValue('gemini_api_key', 'AIzaSyTestSecretKey12345', 'gemini', true);

        $rawValue = DB::table('settings')->where('key', 'gemini_api_key')->value('value');
        $this->assertNotSame('AIzaSyTestSecretKey12345', $rawValue);
        $this->assertSame('AIzaSyTestSecretKey12345', Setting::getValue('gemini_api_key'));
        $this->assertTrue(Setting::hasEncryptedValue('gemini_api_key'));
    }
}
