<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Donation;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class TripayService
{
    public function isConfigured(): bool
    {
        return trim((string) Setting::getValue('tripay_merchant_code', '')) !== ''
            && Setting::hasEncryptedValue('tripay_api_key')
            && Setting::hasEncryptedValue('tripay_private_key');
    }

    public function isEnabled(): bool
    {
        return Setting::getValue('tripay_enabled', '0') === '1'
            && $this->isConfigured();
    }

    public function baseUrl(?string $overrideMode = null): string
    {
        $mode = $overrideMode ?: (string) Setting::getValue('tripay_mode', 'sandbox');

        return $mode === 'production'
            ? 'https://tripay.co.id/api'
            : 'https://tripay.co.id/api-sandbox';
    }

    public function clearChannelCache(): void
    {
        Cache::forget('dsrp.tripay.channels.sandbox');
        Cache::forget('dsrp.tripay.channels.production');
    }

    public function testConnection(
        ?string $overrideMode = null,
        ?string $overrideMerchantCode = null,
        ?string $overrideApiKey = null
    ): array {
        $mode = trim((string) ($overrideMode ?: Setting::getValue('tripay_mode', 'sandbox')));
        $merchantCode = trim((string) ($overrideMerchantCode ?: Setting::getValue('tripay_merchant_code', '')));
        $apiKey = trim((string) ($overrideApiKey ?: Setting::getValue('tripay_api_key', '')));

        if ($merchantCode === '' || $apiKey === '') {
            return [
                'ok' => false,
                'message' => 'Merchant Code dan Tripay API Key wajib diisi sebelum menguji koneksi.',
                'channels' => [],
            ];
        }

        try {
            $res = Http::withToken($apiKey)
                ->timeout(15)
                ->get($this->baseUrl($mode) . '/merchant/payment-channel');

            if (! $res->successful() || ! $res->json('success')) {
                $err = $res->json('message') ?? ('HTTP ' . $res->status());

                return [
                    'ok' => false,
                    'message' => "Koneksi Tripay ({$mode}) gagal: {$err}. Pastikan Mode Sandbox/Production cocok dan IP server sudah di-whitelist di Dashboard Tripay.",
                    'channels' => [],
                ];
            }

            $channels = collect($res->json('data', []))
                ->filter(fn (array $ch) => ($ch['active'] ?? false) === true)
                ->map(fn (array $ch) => [
                    'code' => $ch['code'] ?? '',
                    'name' => $ch['name'] ?? ($ch['code'] ?? ''),
                    'group' => $ch['group'] ?? '',
                ])
                ->values()
                ->all();

            return [
                'ok' => true,
                'message' => 'Terhubung ke Tripay (' . strtoupper($mode) . ")! Ditemukan " . count($channels) . ' channel pembayaran aktif.',
                'channels' => $channels,
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Gagal menghubungi server Tripay: ' . $e->getMessage(),
                'channels' => [],
            ];
        }
    }

    public function getPaymentChannels(): array
    {
        if (! $this->isEnabled()) {
            return [];
        }

        $mode = trim((string) Setting::getValue('tripay_mode', 'sandbox'));
        $cacheKey = "dsrp.tripay.channels.{$mode}";

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && $cached !== []) {
            return $cached;
        }

        $apiKey = trim((string) Setting::getValue('tripay_api_key'));
        try {
            $res = Http::withToken($apiKey)->timeout(15)->get($this->baseUrl($mode) . '/merchant/payment-channel');

            if ($res->successful() && $res->json('success')) {
                $active = collect($res->json('data', []))
                    ->filter(fn (array $ch) => ($ch['active'] ?? false) === true)
                    ->values()
                    ->all();

                if ($active !== []) {
                    Cache::put($cacheKey, $active, now()->addMinutes(5));

                    return $active;
                }
            }
        } catch (Throwable) {
            // Fall through to standard curated Tripay channels below so gateway stays selectable
        }

        return $this->fallbackChannels();
    }

    /**
     * Curated fallback Tripay channel codes when /merchant/payment-channel is temporarily unavailable.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fallbackChannels(): array
    {
        return [
            ['code' => 'QRIS', 'name' => 'QRIS (Semua E-Wallet & Mobile Banking)', 'active' => true],
            ['code' => 'BSIVA', 'name' => 'BSI Virtual Account', 'active' => true],
            ['code' => 'BRIVA', 'name' => 'BRI Virtual Account', 'active' => true],
            ['code' => 'BNIVA', 'name' => 'BNI Virtual Account', 'active' => true],
            ['code' => 'MANDIRIVA', 'name' => 'Mandiri Virtual Account', 'active' => true],
            ['code' => 'ALFAMART', 'name' => 'Alfamart', 'active' => true],
        ];
    }

    public function createTransaction(Donation $donation, string $methodCode, string $returnUrl): array
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('Tripay Payment Gateway belum diaktifkan pada Pengaturan Admin.');
        }

        $merchantCode = trim((string) Setting::getValue('tripay_merchant_code'));
        $apiKey = trim((string) Setting::getValue('tripay_api_key'));
        $privateKey = trim((string) Setting::getValue('tripay_private_key'));

        $merchantRef = $donation->invoice_number;
        $amount = (int) $donation->total_amount;
        $signature = hash_hmac('sha256', $merchantCode . $merchantRef . $amount, $privateKey);

        $orderItems = $donation->items->map(fn ($item) => [
            'sku' => 'DSRP-' . ($item->donation_package_id ?? '0'),
            'name' => $item->item_name,
            'price' => (int) $item->unit_price,
            'quantity' => (int) $item->qty,
        ])->values()->all();

        $response = Http::withToken($apiKey)
            ->timeout(20)
            ->post($this->baseUrl() . '/transaction/create', [
                'method' => $methodCode,
                'merchant_ref' => $merchantRef,
                'amount' => $amount,
                'customer_name' => $donation->donor_name,
                'customer_email' => $donation->donor_email ?: 'donatur@dsrp.or.id',
                'customer_phone' => $donation->donor_phone ?: '081200000000',
                'order_items' => $orderItems,
                'callback_url' => url('/api/tripay/callback'),
                'return_url' => $returnUrl,
                'expired_time' => now()->addHours(24)->timestamp,
                'signature' => $signature,
            ]);

        if (! $response->successful() || ! $response->json('success')) {
            throw new RuntimeException('Gagal membuat transaksi Tripay: ' . ($response->json('message') ?? 'HTTP ' . $response->status()));
        }

        $data = $response->json('data', []);
        $donation->update([
            'tripay_reference' => $data['reference'] ?? null,
            'tripay_payload' => $data,
        ]);

        return $data;
    }

    public function verifyCallbackSignature(string $rawBody, ?string $headerSignature): bool
    {
        $privateKey = trim((string) Setting::getValue('tripay_private_key', ''));
        if ($privateKey === '' || ! $headerSignature) {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $privateKey);

        return hash_equals($expected, $headerSignature);
    }

    public function handleCallback(array $payload, DonationService $donationService): bool
    {
        $merchantRef = (string) ($payload['merchant_ref'] ?? '');
        $status = strtoupper((string) ($payload['status'] ?? ''));

        $donation = Donation::query()->where('invoice_number', $merchantRef)->first();
        if (! $donation) {
            return false;
        }

        DB::transaction(function () use ($donation, $status, $payload, $donationService) {
            $locked = Donation::query()->lockForUpdate()->find($donation->id);
            if (! $locked) {
                return;
            }

            $wasCounted = $locked->isCountable();

            $newStatus = match ($status) {
                'PAID' => Donation::STATUS_VERIFIED,
                'EXPIRED', 'FAILED', 'REFUND' => Donation::STATUS_REJECTED,
                default => Donation::STATUS_PENDING,
            };

            $locked->update([
                'verification_status' => $newStatus,
                'verified_at' => $newStatus === Donation::STATUS_VERIFIED ? now() : $locked->verified_at,
                'tripay_reference' => $payload['reference'] ?? $locked->tripay_reference,
                'tripay_payload' => $payload,
            ]);

            $isNowCounted = $locked->isCountable();
            if (! $wasCounted && $isNowCounted) {
                $donationService->adjustCampaignCollected($locked->campaign_id, (int) $locked->total_amount);
            } elseif ($wasCounted && ! $isNowCounted) {
                $donationService->adjustCampaignCollected($locked->campaign_id, -(int) $locked->total_amount);
            }

            ActivityLog::record(null, 'tripay_callback', "Callback Tripay {$locked->invoice_number}: status {$status}");
        });

        $donationService->clearAggregateCache();

        return true;
    }
}
