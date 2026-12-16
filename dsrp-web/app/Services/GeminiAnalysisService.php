<?php

namespace App\Services;

use App\Models\AiAnalysisLog;
use App\Models\Donation;
use App\Models\DonationItem;
use App\Models\Halaqah;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiAnalysisService
{
    private const BASE_URL = 'https://generativelanguage.googleapis.com/v1beta';
    private const DEFAULT_MODEL = 'gemini-2.5-flash';
    private const FALLBACK_MODELS = [
        'gemini-2.5-flash',
        'gemini-2.5-flash-lite',
        'gemini-2.0-flash',
        'gemini-flash-latest',
        'gemini-flash-lite-latest',
    ];

    public function isEnabled(): bool
    {
        return Setting::getValue('gemini_enabled', '0') === '1'
            && Setting::hasEncryptedValue('gemini_api_key');
    }

    public function activeModel(): string
    {
        $configured = trim((string) Setting::getValue('gemini_model', self::DEFAULT_MODEL));

        return $configured !== '' ? $configured : self::DEFAULT_MODEL;
    }

    public function testConnectionAndListModels(?string $overrideApiKey = null): array
    {
        $apiKey = $overrideApiKey ?: (string) Setting::getValue('gemini_api_key', '');
        if ($apiKey === '') {
            return [
                'ok' => false,
                'message' => 'API Key Gemini belum diisi pada Pengaturan AI.',
                'models' => [],
            ];
        }

        $response = Http::withHeaders(['x-goog-api-key' => $apiKey])
            ->timeout(20)
            ->get(self::BASE_URL . '/models');

        if (! $response->successful()) {
            $err = $response->json('error.message') ?? ('HTTP ' . $response->status());

            return [
                'ok' => false,
                'message' => 'Koneksi ke Gemini API gagal: ' . $err,
                'models' => [],
            ];
        }

        $models = collect($response->json('models', []))
            ->filter(fn (array $m) => in_array('generateContent', $m['supportedGenerationMethods'] ?? [], true))
            ->map(function (array $m) {
                $id = str_replace('models/', '', (string) ($m['name'] ?? ''));

                return [
                    'id' => $id,
                    'display_name' => $m['displayName'] ?? $id,
                ];
            })
            ->values()
            ->all();

        return [
            'ok' => true,
            'message' => 'Koneksi berhasil! Ditemukan ' . count($models) . ' model Gemini yang mendukung generateContent.',
            'models' => $models,
        ];
    }

    public function analyzeHalaqahAndTrends(
        User $requester,
        ?Halaqah $halaqah = null,
        int $days = 30,
        bool $forceRefresh = false
    ): AiAnalysisLog {
        $this->ensureReadyAndWithinQuota();

        $since = now()->subDays($days)->toDateString();
        $donationQuery = Donation::query()
            ->where('donation_date', '>=', $since)
            ->countable();

        $memberIds = null;
        if ($halaqah) {
            $memberIds = $halaqah->members()->pluck('id');
            $donationQuery->whereIn('user_id', $memberIds);
        }

        $totalAmount = (int) (clone $donationQuery)->sum('total_amount');
        $txCount = (int) (clone $donationQuery)->count();
        $pendingCount = (int) Donation::query()
            ->where('donation_date', '>=', $since)
            ->when($memberIds !== null, fn ($q) => $q->whereIn('user_id', $memberIds))
            ->where('verification_status', Donation::STATUS_PENDING)
            ->count();

        $topPrograms = DonationItem::query()
            ->selectRaw('item_name, SUM(subtotal) as total, SUM(qty) as total_qty')
            ->whereHas('donation', function ($q) use ($since, $memberIds) {
                $q->where('donation_date', '>=', $since)
                    ->countable();
                if ($memberIds !== null) {
                    $q->whereIn('user_id', $memberIds);
                }
            })
            ->groupBy('item_name')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn ($r) => [
                'program' => $r->item_name,
                'total_rp' => (int) $r->total,
                'qty' => (int) $r->total_qty,
            ])
            ->values()
            ->all();

        $channelBreakdown = (clone $donationQuery)
            ->selectRaw('payment_channel_name, SUM(total_amount) as total, COUNT(*) as count')
            ->groupBy('payment_channel_name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => [
                'channel' => $r->payment_channel_name,
                'total_rp' => (int) $r->total,
                'transactions' => (int) $r->count,
            ])
            ->values()
            ->all();

        $halaqahBreakdown = Halaqah::query()
            ->with('members:id,halaqah_id,personal_target')
            ->when($halaqah, fn ($q) => $q->where('id', $halaqah->id))
            ->get()
            ->map(function (Halaqah $h) use ($since) {
                $ids = $h->members->pluck('id');
                $collected = (int) Donation::query()
                    ->whereIn('user_id', $ids)
                    ->where('donation_date', '>=', $since)
                    ->countable()
                    ->sum('total_amount');

                $activeCount = (int) Donation::query()
                    ->whereIn('user_id', $ids)
                    ->where('donation_date', '>=', $since)
                    ->countable()
                    ->distinct('user_id')
                    ->count('user_id');

                return [
                    'kelompok_relawan' => $h->name,
                    'jumlah_anggota' => $ids->count(),
                    'relawan_aktif' => $activeCount,
                    'capaian_rp' => $collected,
                    'target_rp' => $h->effectiveTarget(),
                ];
            })
            ->values()
            ->all();

        // Strictly anonymized aggregate summary (no donor PII sent to external LLM)
        $summary = [
            'periode_hari' => $days,
            'tanggal_mulai' => $since,
            'cakupan' => $halaqah ? ('Kelompok Relawan: ' . $halaqah->name) : 'Seluruh Lembaga DSRP',
            'total_donasi_rp' => $totalAmount,
            'jumlah_transaksi' => $txCount,
            'transaksi_pending' => $pendingCount,
            'distribusi_program' => $topPrograms,
            'kanal_pembayaran' => $channelBreakdown,
            'performa_kelompok_relawan' => $halaqahBreakdown,
        ];

        $model = $this->activeModel();
        $promptHash = hash('sha256', 'halaqah_summary|' . $model . '|' . json_encode($summary));

        if (! $forceRefresh) {
            $cached = AiAnalysisLog::query()
                ->where('prompt_hash', $promptHash)
                ->where('status', 'success')
                ->where('created_at', '>=', now()->subHours(6))
                ->latest('id')
                ->first();

            if ($cached) {
                return $cached;
            }
        }

        $systemPrompt = 'Anda adalah analis strategi penghimpunan ZISWAF profesional untuk Dompet Sosial Robbani Peduli (DSRP). '
            . 'Berikan analisa dalam Bahasa Indonesia yang ringkas, rapi, terstruktur, berbasis angka faktual dari data JSON, '
            . 'mencakup: 1) Ringkasan Eksekutif, 2) Evaluasi Kinerja Kelompok Relawan & Keaktifan Relawan, '
            . '3) Program & Kanal Pembayaran Potensial, dan 4) Rekomendasi Aksi Konkret untuk Pembina/Admin. '
            . 'Gunakan istilah "Kelompok Relawan" (jangan gunakan istilah "Halaqah"). '
            . 'Hindari penggunaan simbol pagar (#) berlebihan; cukup pakai penomoran angka dan poin singkat yang bersih.';

        $userPrompt = "Analisa data agregat penghimpunan ZISWAF DSRP berikut:\n" . json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return $this->executeAndLog(
            type: 'halaqah_summary',
            requester: $requester,
            promptHash: $promptHash,
            inputSummary: $summary,
            contents: [['parts' => [['text' => $userPrompt]]]],
            systemInstruction: $systemPrompt,
            halaqahId: $halaqah?->id
        );
    }

    public function analyzeVolunteerCoaching(User $volunteer, bool $forceRefresh = false): AiAnalysisLog
    {
        $this->ensureReadyAndWithinQuota();

        $since = now()->subDays(30)->toDateString();
        $collected30d = (int) Donation::query()
            ->where('user_id', $volunteer->id)
            ->where('donation_date', '>=', $since)
            ->where('verification_status', '!=', Donation::STATUS_REJECTED)
            ->sum('total_amount');

        $totalAllTime = (int) Donation::query()
            ->where('user_id', $volunteer->id)
            ->where('verification_status', '!=', Donation::STATUS_REJECTED)
            ->sum('total_amount');

        $favoritePrograms = DonationItem::query()
            ->selectRaw('item_name, SUM(subtotal) as total, COUNT(*) as freq')
            ->whereHas('donation', fn ($q) => $q->where('user_id', $volunteer->id)->countable())
            ->groupBy('item_name')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($r) => ['program' => $r->item_name, 'total_rp' => (int) $r->total, 'frekuensi' => (int) $r->freq])
            ->values()
            ->all();

        $summary = [
            'relawan' => $volunteer->name,
            'target_pribadi_rp' => (int) $volunteer->personal_target,
            'capaian_total_rp' => $totalAllTime,
            'capaian_30_hari_rp' => $collected30d,
            'program_andalan' => $favoritePrograms,
        ];

        $model = $this->activeModel();
        $promptHash = hash('sha256', 'volunteer_coaching|' . $volunteer->id . '|' . $model . '|' . json_encode($summary));

        if (! $forceRefresh) {
            $cached = AiAnalysisLog::query()
                ->where('prompt_hash', $promptHash)
                ->where('status', 'success')
                ->where('created_at', '>=', now()->subHours(6))
                ->latest('id')
                ->first();

            if ($cached) {
                return $cached;
            }
        }

        $systemPrompt = 'Anda adalah mentor fundraising ZISWAF yang suportif dan islami di DSRP. '
            . 'Berikan evaluasi singkat capaian relawan dan 3 langkah praktis untuk mencapai/melampaui targetnya dalam Bahasa Indonesia yang bersih tanpa simbol pagar (#) berlebihan.';

        $userPrompt = "Berikut ringkasan performa relawan:\n" . json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return $this->executeAndLog(
            type: 'volunteer_coaching',
            requester: $volunteer,
            promptHash: $promptHash,
            inputSummary: $summary,
            contents: [['parts' => [['text' => $userPrompt]]]],
            systemInstruction: $systemPrompt,
            halaqahId: $volunteer->halaqah_id
        );
    }

    public function analyzeTransferProof(
        User $requester,
        UploadedFile|string $imageSource,
        ?int $expectedAmount = null,
        ?Donation $donation = null
    ): array {
        $this->ensureReadyAndWithinQuota();

        if ($imageSource instanceof UploadedFile) {
            $bytes = file_get_contents($imageSource->getRealPath());
            $mime = $imageSource->getMimeType() ?: 'image/jpeg';
        } else {
            if (! is_file($imageSource)) {
                throw new RuntimeException('File bukti transfer tidak ditemukan untuk dianalisa AI.');
            }
            $bytes = file_get_contents($imageSource);
            $mime = mime_content_type($imageSource) ?: 'image/jpeg';
        }

        $base64 = base64_encode((string) $bytes);
        $model = $this->activeModel();
        $promptHash = hash('sha256', 'transfer_ocr|' . $model . '|' . sha1((string) $bytes) . '|' . ($expectedAmount ?? 'none'));

        $cached = AiAnalysisLog::query()
            ->where('prompt_hash', $promptHash)
            ->where('status', 'success')
            ->whereNotNull('response_json')
            ->where('created_at', '>=', now()->subHours(6))
            ->latest('id')
            ->first();

        $prompt = 'Ekstrak informasi dari gambar bukti transfer pembayaran di Indonesia berikut. '
            . 'Kembalikan HANYA JSON valid tanpa markdown dengan struktur: '
            . '{"detected_amount": integer_or_null, "payment_channel": "BSI|DANA|OVO|GoPay|ShopeePay|Lainnya|null", '
            . '"transfer_date": "YYYY-MM-DD or null", "sender_name": "string or null", '
            . '"confidence": "high|medium|low", "summary": "ringkasan singkat Bahasa Indonesia"}.';

        $log = $cached ?: $this->executeAndLog(
            type: 'transfer_ocr',
            requester: $requester,
            promptHash: $promptHash,
            inputSummary: [
                'expected_amount' => $expectedAmount,
                'donation_id' => $donation?->id,
                'mime' => $mime,
            ],
            contents: [[
                'parts' => [
                    ['text' => $prompt],
                    [
                        'inline_data' => [
                            'mime_type' => $mime,
                            'data' => $base64,
                        ],
                    ],
                ],
            ]],
            systemInstruction: 'Anda adalah sistem OCR verifikasi bukti transfer keuangan ZISWAF yang presisi.',
            donationId: $donation?->id,
            expectJson: true
        );

        $parsed = $log->response_json ?? [];
        $detected = isset($parsed['detected_amount']) && is_numeric($parsed['detected_amount'])
            ? (int) $parsed['detected_amount']
            : null;

        $amountMatches = null;
        if ($expectedAmount !== null && $detected !== null) {
            $amountMatches = $expectedAmount === $detected;
        }

        $result = [
            'log_id' => $log->id,
            'model' => $log->model_name,
            'detected_amount' => $detected,
            'payment_channel' => $parsed['payment_channel'] ?? null,
            'transfer_date' => $parsed['transfer_date'] ?? null,
            'sender_name' => $parsed['sender_name'] ?? null,
            'confidence' => $parsed['confidence'] ?? 'low',
            'summary' => $parsed['summary'] ?? $log->response_text,
            'expected_amount' => $expectedAmount,
            'amount_matches' => $amountMatches,
        ];

        if ($donation) {
            $donation->update(['ai_ocr_result' => $result]);
        }

        return $result;
    }

    private function ensureReadyAndWithinQuota(): void
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('Fitur Analisa Gemini AI belum diaktifkan atau API Key belum dikonfigurasi di Pengaturan Admin.');
        }

        $dailyLimit = max(1, (int) Setting::getValue('gemini_daily_limit', 50));
        $usedToday = AiAnalysisLog::query()
            ->whereDate('created_at', now()->toDateString())
            ->where('status', 'success')
            ->count();

        if ($usedToday >= $dailyLimit) {
            throw new RuntimeException("Batas harian penggunaan AI ({$dailyLimit} kali/hari) telah tercapai. Admin dapat menaikkan batas di Pengaturan AI.");
        }
    }

    private function executeAndLog(
        string $type,
        User $requester,
        string $promptHash,
        array $inputSummary,
        array $contents,
        string $systemInstruction,
        ?int $halaqahId = null,
        ?int $donationId = null,
        bool $expectJson = false
    ): AiAnalysisLog {
        $apiKey = (string) Setting::getValue('gemini_api_key', '');
        $primaryModel = $this->activeModel();
        $candidateModels = array_values(array_unique(array_filter(array_merge([$primaryModel], self::FALLBACK_MODELS))));

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemInstruction]],
            ],
            'contents' => $contents,
            'generationConfig' => array_filter([
                'temperature' => $expectJson ? 0.1 : 0.4,
                'maxOutputTokens' => 4096,
                'responseMimeType' => $expectJson ? 'application/json' : null,
            ]),
        ];

        $response = null;
        $usedModel = $primaryModel;
        $lastError = 'Tidak ada respons dari Gemini API.';
        $errorsByModel = [];

        foreach ($candidateModels as $idx => $candidateModel) {
            if ($idx > 0 && ! app()->runningUnitTests()) {
                usleep(200000);
            }

            try {
                $attempt = Http::withHeaders(['x-goog-api-key' => $apiKey])
                    ->timeout(45)
                    ->post(
                        self::BASE_URL . "/models/{$candidateModel}:generateContent",
                        $payload
                    );
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
                $errorsByModel[] = "{$candidateModel}: {$lastError}";
                continue;
            }

            if ($attempt->successful()) {
                $response = $attempt;
                $usedModel = $candidateModel;
                break;
            }

            $status = $attempt->status();
            $errMsg = $attempt->json('error.message') ?? ('HTTP ' . $status);
            $lastError = $errMsg;
            $errorsByModel[] = "{$candidateModel}: {$errMsg}";

            // Stop immediately only on invalid credentials / malformed request (except model-level issues)
            $isRetryableOrFallback = in_array($status, [404, 429, 500, 502, 503, 504], true)
                || str_contains(strtolower($errMsg), 'high demand')
                || str_contains(strtolower($errMsg), 'overloaded')
                || str_contains(strtolower($errMsg), 'quota');

            if (! $isRetryableOrFallback) {
                break;
            }
        }

        if ($response === null || ! $response->successful()) {
            AiAnalysisLog::query()->create([
                'analysis_type' => $type,
                'requested_by' => $requester->id,
                'halaqah_id' => $halaqahId,
                'donation_id' => $donationId,
                'model_name' => $primaryModel,
                'prompt_hash' => $promptHash,
                'input_summary' => $inputSummary,
                'status' => 'failed',
                'error_message' => mb_substr(implode(' | ', $errorsByModel) ?: $lastError, 0, 1000),
            ]);

            throw new RuntimeException('Gagal memanggil Gemini API: ' . $lastError);
        }

        $text = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
        $tokens = (int) data_get($response->json(), 'usageMetadata.totalTokenCount', 0);

        $decodedJson = null;
        if ($expectJson) {
            $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($text));
            $candidate = json_decode((string) $cleaned, true);
            if (is_array($candidate)) {
                $decodedJson = $candidate;
            } else {
                AiAnalysisLog::query()->create([
                    'analysis_type' => $type,
                    'requested_by' => $requester->id,
                    'halaqah_id' => $halaqahId,
                    'donation_id' => $donationId,
                    'model_name' => $usedModel,
                    'prompt_hash' => $promptHash,
                    'input_summary' => $inputSummary,
                    'response_text' => $text,
                    'tokens_used' => $tokens ?: null,
                    'status' => 'failed',
                    'error_message' => 'Respons model tidak berformat JSON valid.',
                ]);

                throw new RuntimeException('Format hasil baca bukti transfer belum valid. Silakan coba lagi.');
            }
        }

        return AiAnalysisLog::query()->create([
            'analysis_type' => $type,
            'requested_by' => $requester->id,
            'halaqah_id' => $halaqahId,
            'donation_id' => $donationId,
            'model_name' => $usedModel,
            'prompt_hash' => $promptHash,
            'input_summary' => $inputSummary,
            'response_text' => $text,
            'response_json' => $decodedJson,
            'tokens_used' => $tokens ?: null,
            'status' => 'success',
        ]);
    }
}
