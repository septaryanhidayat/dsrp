<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Services\GeminiAnalysisService;
use App\Services\TripayService;
use App\Support\RichText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        private readonly GeminiAnalysisService $gemini,
        private readonly TripayService $tripay
    ) {
    }

    public function index(): View
    {
        return view('admin.settings.index', [
            'settings' => [
                'institution_name' => Setting::getValue('institution_name', 'Dompet Sosial Robbani Peduli'),
                'about_headline' => Setting::getValue('about_headline', 'Menyalurkan Amanah Kebaikan untuk Umat'),
                'about_description' => Setting::getValue('about_description', ''),
                'institution_address' => Setting::getValue('institution_address', ''),
                'institution_whatsapp' => Setting::getValue('institution_whatsapp', ''),
                'institution_bank_info' => Setting::getValue('institution_bank_info', ''),
                'default_personal_target' => Setting::getValue('default_personal_target', '2500000'),
                'global_target' => Setting::getValue('global_target', '150000000'),
                'zakat_sk_reference' => Setting::getValue('zakat_sk_reference', 'SK BAZNAS RI No. 15 Tahun 2026'),
                'zakat_monthly_nisab' => Setting::getValue('zakat_monthly_nisab', '7640144'),
                'zakat_yearly_nisab' => Setting::getValue('zakat_yearly_nisab', '91681728'),
                'zakat_gold_price_per_gram' => Setting::getValue('zakat_gold_price_per_gram', '1350000'),
                'gemini_enabled' => Setting::getValue('gemini_enabled', '0'),
                'gemini_model' => Setting::getValue('gemini_model', 'gemini-2.5-flash'),
                'gemini_daily_limit' => Setting::getValue('gemini_daily_limit', '50'),
                'tripay_enabled' => Setting::getValue('tripay_enabled', '0'),
                'tripay_mode' => Setting::getValue('tripay_mode', 'sandbox'),
                'tripay_merchant_code' => Setting::getValue('tripay_merchant_code', ''),
            ],
            'hasGeminiKey' => Setting::hasEncryptedValue('gemini_api_key'),
            'hasTripayApiKey' => Setting::hasEncryptedValue('tripay_api_key'),
            'hasTripayPrivateKey' => Setting::hasEncryptedValue('tripay_private_key'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'institution_name' => ['required', 'string', 'max:180'],
            'about_headline' => ['nullable', 'string', 'max:255'],
            'about_description' => ['nullable', 'string', 'max:3000'],
            'institution_address' => ['required', 'string', 'max:500'],
            'institution_whatsapp' => ['required', 'string', 'max:40'],
            'institution_bank_info' => ['required', 'string', 'max:255'],
            'default_personal_target' => ['required', 'integer', 'min:0'],
            'global_target' => ['required', 'integer', 'min:0'],
            'zakat_sk_reference' => ['required', 'string', 'max:150'],
            'zakat_monthly_nisab' => ['required', 'integer', 'min:0'],
            'zakat_yearly_nisab' => ['required', 'integer', 'min:0'],
            'zakat_gold_price_per_gram' => ['required', 'integer', 'min:0'],
            'gemini_model' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9._-]+$/'],
            'gemini_daily_limit' => ['required', 'integer', 'min:1', 'max:5000'],
            'gemini_api_key' => ['nullable', 'string', 'max:500'],
            'tripay_mode' => ['required', 'in:sandbox,production'],
            'tripay_merchant_code' => ['nullable', 'string', 'max:100'],
            'tripay_api_key' => ['nullable', 'string', 'max:500'],
            'tripay_private_key' => ['nullable', 'string', 'max:500'],
        ]);

        if (isset($validated['about_description'])) {
            $validated['about_description'] = RichText::sanitizeHtml($validated['about_description']);
        }

        $plainMap = [
            'general' => [
                'institution_name', 'about_headline', 'about_description', 'institution_address',
                'institution_whatsapp', 'institution_bank_info', 'default_personal_target', 'global_target',
            ],
            'zakat' => [
                'zakat_sk_reference', 'zakat_monthly_nisab',
                'zakat_yearly_nisab', 'zakat_gold_price_per_gram',
            ],
            'gemini' => ['gemini_model', 'gemini_daily_limit'],
            'tripay' => ['tripay_mode', 'tripay_merchant_code'],
        ];

        foreach ($plainMap as $group => $keys) {
            foreach ($keys as $key) {
                Setting::setValue($key, $validated[$key] ?? '', $group, false);
            }
        }

        Setting::setValue('gemini_enabled', $request->boolean('gemini_enabled') ? '1' : '0', 'gemini', false);
        Setting::setValue('tripay_enabled', $request->boolean('tripay_enabled') ? '1' : '0', 'tripay', false);

        if (! empty($validated['gemini_api_key'])) {
            Setting::setValue('gemini_api_key', trim($validated['gemini_api_key']), 'gemini', true);
        } elseif ($request->boolean('clear_gemini_key')) {
            Setting::setValue('gemini_api_key', null, 'gemini', true);
        }

        if (! empty($validated['tripay_merchant_code'])) {
            Setting::setValue('tripay_merchant_code', trim($validated['tripay_merchant_code']), 'tripay', false);
        }
        if (! empty($validated['tripay_api_key'])) {
            Setting::setValue('tripay_api_key', trim($validated['tripay_api_key']), 'tripay', true);
        }
        if (! empty($validated['tripay_private_key'])) {
            Setting::setValue('tripay_private_key', trim($validated['tripay_private_key']), 'tripay', true);
        }
        $this->tripay->clearChannelCache();

        ActivityLog::record($request->user(), 'admin_update_settings', 'Memperbarui Pengaturan Sistem, Zakat, Gemini AI & Tripay');

        return back()->with('success', 'Pengaturan sistem berhasil disimpan (API Key disimpan terenkripsi).');
    }

    public function testGemini(Request $request): JsonResponse
    {
        $overrideKey = trim((string) $request->input('api_key', ''));
        $result = $this->gemini->testConnectionAndListModels($overrideKey !== '' ? $overrideKey : null);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function testTripay(Request $request): JsonResponse
    {
        $result = $this->tripay->testConnection(
            $request->input('mode'),
            $request->input('merchant_code'),
            $request->input('api_key')
        );

        return response()->json($result, $result['ok'] ? 200 : 422);
    }
}
