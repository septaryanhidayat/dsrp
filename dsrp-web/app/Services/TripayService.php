<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Donation;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TripayService
{
    public function isEnabled(): bool
    {
        return Setting::getValue('tripay_enabled', '0') === '1'
            && Setting::getValue('tripay_merchant_code', '') !== ''
            && Setting::hasEncryptedValue('tripay_api_key')
            && Setting::hasEncryptedValue('tripay_private_key');
    }

    public function baseUrl(): string
    {
        return Setting::getValue('tripay_mode', 'sandbox') === 'production'
            ? 'https://tripay.co.id/api'
            : 'https://tripay.co.id/api-sandbox';
    }

    public function getPaymentChannels(): array
    {
        if (! $this->isEnabled()) {
            return [];
        }

        $apiKey = (string) Setting::getValue('tripay_api_key');
        $res = Http::withToken($apiKey)->timeout(15)->get($this->baseUrl() . '/merchant/payment-channel');

        if (! $res->successful() || ! $res->json('success')) {
            return [];
        }

        return collect($res->json('data', []))
            ->filter(fn (array $ch) => ($ch['active'] ?? false) === true)
            ->values()
            ->all();
    }

    public function createTransaction(Donation $donation, string $methodCode, string $returnUrl): array
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('Tripay Payment Gateway belum diaktifkan pada Pengaturan Admin.');
        }

        $merchantCode = (string) Setting::getValue('tripay_merchant_code');
        $apiKey = (string) Setting::getValue('tripay_api_key');
        $privateKey = (string) Setting::getValue('tripay_private_key');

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
        $privateKey = (string) Setting::getValue('tripay_private_key', '');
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

        DB::transaction(function () use ($donation, $status, $payload) {
            $wasVerified = $donation->verification_status === Donation::STATUS_VERIFIED;

            $newStatus = match ($status) {
                'PAID' => Donation::STATUS_VERIFIED,
                'EXPIRED', 'FAILED', 'REFUND' => Donation::STATUS_REJECTED,
                default => Donation::STATUS_PENDING,
            };

            $donation->update([
                'verification_status' => $newStatus,
                'verified_at' => $newStatus === Donation::STATUS_VERIFIED ? now() : $donation->verified_at,
                'tripay_reference' => $payload['reference'] ?? $donation->tripay_reference,
                'tripay_payload' => $payload,
            ]);

            if (! $wasVerified && $newStatus === Donation::STATUS_VERIFIED && $donation->campaign_id) {
                $donation->campaign()->increment('collected_amount', $donation->total_amount);
            }

            ActivityLog::record(null, 'tripay_callback', "Callback Tripay {$donation->invoice_number}: status {$status}");
        });

        $donationService->clearAggregateCache();

        return true;
    }
}
