<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\DonationItem;
use App\Models\DonationPackage;
use App\Models\Halaqah;
use App\Models\PaymentChannel;
use App\Models\Setting;
use App\Models\User;
use App\Support\IndonesianNumber;
use App\Support\QrCodeGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class DonationService
{
    public function clearAggregateCache(): void
    {
        Cache::forget('dsrp.leaderboard');
        Cache::forget('dsrp.leaderboard.v2');
        Cache::forget('dsrp.leaderboard.v3');
        Cache::forget('dsrp.global_total');
    }

    public function generateInvoiceNumber(int $userId, ?Carbon $date = null): string
    {
        $date = $date ?: now();
        $prefix = $date->format('ymd');
        $hash = strtoupper(substr(md5((string) $userId), 0, 4));
        $base = "DSRP-{$prefix}-{$hash}";

        $existingCount = Donation::query()
            ->where('invoice_number', 'like', "{$base}-%")
            ->count();

        $sequence = $existingCount + 1;
        do {
            $candidate = "{$base}-{$sequence}";
            $sequence++;
        } while (Donation::query()->where('invoice_number', $candidate)->exists());

        return $candidate;
    }

    public function adjustCampaignCollected(?int $campaignId, int $delta): void
    {
        if (! $campaignId || $delta === 0) {
            return;
        }

        $campaign = Campaign::query()->lockForUpdate()->find($campaignId);
        if (! $campaign) {
            return;
        }

        $campaign->update([
            'collected_amount' => max(0, (int) $campaign->collected_amount + $delta),
        ]);
    }

    public function saveRelawanDonation(
        User $actor,
        array $payload,
        ?UploadedFile $proofFile = null,
        ?Donation $existing = null
    ): Donation {
        if ($existing && ! $actor->isAdmin()) {
            if ((int) $existing->user_id !== (int) $actor->id || $existing->isLockedForRelawan()) {
                abort(403, 'Transaksi yang telah diverifikasi admin tidak dapat diubah.');
            }
        }

        $packages = DonationPackage::query()->get()->keyBy('id');
        $packagesByName = $packages->keyBy('name');
        $channels = PaymentChannel::query()->get()->keyBy('id');

        $rawItems = $payload['items'] ?? [];
        $normalizedItems = [];
        $totalAmount = 0;

        foreach ($rawItems as $row) {
            $package = null;
            if (! empty($row['donation_package_id'])) {
                $package = $packages->get((int) $row['donation_package_id']);
            } elseif (! empty($row['item_name'])) {
                $package = $packagesByName->get($row['item_name']);
            }

            $itemName = trim((string) ($package?->name ?? $row['item_name'] ?? ''));
            $qty = max(1, (int) ($row['qty'] ?? 1));
            $unitPrice = max(0, (int) ($row['unit_price'] ?? $package?->default_price ?? 0));

            if ($itemName === '' || $unitPrice <= 0) {
                continue;
            }

            $subtotal = $unitPrice * $qty;
            $normalizedItems[] = [
                'donation_package_id' => $package?->id,
                'item_name' => $itemName,
                'unit_price' => $unitPrice,
                'qty' => $qty,
                'subtotal' => $subtotal,
            ];
            $totalAmount += $subtotal;
        }

        if ($normalizedItems === []) {
            throw new InvalidArgumentException('Minimal satu item donasi dengan nominal valid wajib diisi.');
        }

        $channel = null;
        if (! empty($payload['payment_channel_id'])) {
            $channel = $channels->get((int) $payload['payment_channel_id']);
        }
        $channelName = (string) ($channel?->name ?? $payload['payment_channel_name'] ?? 'Tunai');
        $isPending = $channel ? $channel->is_pending_status : strcasecmp($channelName, 'Pending') === 0;

        $proofPath = $existing?->proof_image_path;
        if ($proofFile) {
            if ($proofPath && ! str_starts_with($proofPath, 'http')) {
                Storage::disk('public')->delete($proofPath);
            }
            $proofPath = $proofFile->store('proofs/' . now()->format('Y/m'), 'public');
        }

        $donation = DB::transaction(function () use (
            $actor,
            $payload,
            $normalizedItems,
            $totalAmount,
            $channel,
            $channelName,
            $isPending,
            $proofPath,
            $existing
        ) {
            $donationDate = Carbon::parse($payload['donation_date'] ?? now()->toDateString());
            $requestedUserId = $actor->isAdmin() && ! empty($payload['user_id'])
                ? (int) $payload['user_id']
                : null;
            $ownerId = $requestedUserId ?? ($existing?->user_id ?? $actor->id);
            $owner = User::query()->find($ownerId) ?? $actor;

            $wasCounted = $existing ? $existing->isCountable() : false;
            $oldAmount = $existing ? (int) $existing->total_amount : 0;

            if ($isPending) {
                $verificationStatus = Donation::STATUS_PENDING;
            } elseif ($actor->isAdmin()) {
                $verificationStatus = $payload['verification_status']
                    ?? ($existing?->verification_status ?? Donation::STATUS_VERIFIED);
            } elseif ($existing && $existing->verification_status === Donation::STATUS_REJECTED) {
                $verificationStatus = Donation::STATUS_PENDING;
            } else {
                $verificationStatus = $existing?->verification_status ?? Donation::STATUS_VERIFIED;
            }

            $attributes = [
                'source_channel' => $existing?->source_channel ?? Donation::SOURCE_RELAWAN,
                'user_id' => $owner->id,
                'relawan_name_snapshot' => ($actor->isAdmin() && $requestedUserId)
                    ? $owner->name
                    : ($existing?->relawan_name_snapshot ?? $owner->name),
                'donation_date' => $donationDate->toDateString(),
                'sumber_donasi' => $payload['sumber_donasi'] ?? 'Eksternal',
                'payment_channel_id' => $channel?->id,
                'payment_channel_name' => $channelName,
                'total_amount' => $totalAmount,
                'donor_name' => trim((string) $payload['donor_name']),
                'donor_phone' => $payload['donor_phone'] ?? null,
                'donor_email' => $payload['donor_email'] ?? null,
                'notes' => $payload['notes'] ?? null,
                'proof_image_path' => $proofPath,
                'verification_status' => $verificationStatus,
            ];

            if (! $actor->isAdmin() && $existing && $existing->verification_status === Donation::STATUS_REJECTED) {
                $attributes['verified_by'] = null;
                $attributes['verified_at'] = null;
            }

            if ($existing) {
                $existing->update($attributes);
                $existing->items()->delete();
                $donation = $existing;
                $action = $actor->isAdmin() ? 'admin_update_donation' : 'update_donation';
                $desc = "Edit Donasi {$donation->invoice_number} (Donatur: {$donation->donor_name}) - Total Rp " . number_format($totalAmount, 0, ',', '.');
            } else {
                $attributes['invoice_number'] = ($actor->isAdmin() && ! empty($payload['invoice_number']))
                    ? $payload['invoice_number']
                    : $this->generateInvoiceNumber($owner->id, $donationDate);
                $attributes['input_at'] = now();
                $donation = Donation::query()->create($attributes);
                $action = 'create_donation';
                $desc = "Input Donasi {$donation->invoice_number} (Donatur: {$donation->donor_name}) - Total Rp " . number_format($totalAmount, 0, ',', '.');
            }

            if ($donation->campaign_id) {
                $isNowCounted = $donation->isCountable();
                $delta = ($isNowCounted ? $totalAmount : 0) - ($wasCounted ? $oldAmount : 0);
                $this->adjustCampaignCollected($donation->campaign_id, $delta);
            }

            foreach ($normalizedItems as $item) {
                DonationItem::query()->create([
                    'donation_id' => $donation->id,
                    ...$item,
                ]);
            }

            ActivityLog::record($actor, $action, $desc);

            return $donation->load(['items', 'paymentChannel', 'user.halaqah']);
        });

        $this->clearAggregateCache();

        return $donation;
    }

    public function deleteDonation(User $actor, Donation $donation): void
    {
        if (! $actor->isAdmin()) {
            if ((int) $donation->user_id !== (int) $actor->id || $donation->isLockedForRelawan()) {
                abort(403, 'Transaksi yang telah diverifikasi admin tidak dapat dihapus.');
            }
        }

        $invoice = $donation->invoice_number;
        $donor = $donation->donor_name;
        $proofPath = $donation->proof_image_path;

        DB::transaction(function () use ($donation): void {
            $locked = Donation::query()->lockForUpdate()->find($donation->id);
            if (! $locked) {
                return;
            }

            if ($locked->campaign_id && $locked->isCountable()) {
                $this->adjustCampaignCollected($locked->campaign_id, -(int) $locked->total_amount);
            }

            $locked->delete();
        });

        if ($proofPath && ! str_starts_with($proofPath, 'http')) {
            Storage::disk('public')->delete($proofPath);
        }

        ActivityLog::record(
            $actor,
            $actor->isAdmin() ? 'admin_delete_donation' : 'delete_donation',
            "Hapus Donasi {$invoice} (Donatur: {$donor})"
        );

        $this->clearAggregateCache();
    }

    public function getGlobalTotal(): int
    {
        return (int) Cache::remember('dsrp.global_total', 60, function (): int {
            return (int) Donation::query()
                ->countable()
                ->sum('total_amount');
        });
    }

    public function getLeaderboardData(): Collection
    {
        $buildRows = function (): array {
            $defaultTarget = (int) Setting::getValue('default_personal_target', 2500000);

            $totalsByUser = Donation::query()
                ->selectRaw('user_id, SUM(total_amount) as total_collected, COUNT(*) as transaction_count')
                ->whereNotNull('user_id')
                ->countable()
                ->groupBy('user_id')
                ->get()
                ->keyBy('user_id');

            return User::query()
                ->with('halaqah:id,name')
                ->where('is_active', true)
                ->get()
                ->map(function (User $user) use ($totalsByUser, $defaultTarget) {
                    $stats = $totalsByUser->get($user->id);
                    $collected = (int) ($stats->total_collected ?? 0);
                    $txCount = (int) ($stats->transaction_count ?? 0);
                    $target = (int) ($user->personal_target ?: $defaultTarget);
                    $percentage = $target > 0 ? round(($collected / $target) * 100, 1) : 0.0;

                    return [
                        'user_id' => $user->id,
                        'name' => $user->name,
                        'volunteer_code' => $user->displayVolunteerCode(),
                        'role' => $user->role,
                        'halaqah_name' => $user->halaqah?->name,
                        'profile_photo_url' => $user->profile_photo_url,
                        'total_collected' => $collected,
                        'transaction_count' => $txCount,
                        'target' => $target,
                        'percentage' => $percentage,
                        'status' => $collected > 0 ? 'active' : 'inactive',
                    ];
                })
                ->sortByDesc('total_collected')
                ->values()
                ->map(function (array $row, int $idx) {
                    $row['rank'] = $idx + 1;

                    return $row;
                })
                ->all();
        };

        $cached = Cache::remember('dsrp.leaderboard.v3', 60, $buildRows);
        if (! is_array($cached)) {
            Cache::forget('dsrp.leaderboard.v3');
            $cached = $buildRows();
        }

        return collect($cached);
    }

    public function getDashboardSummary(User $user): array
    {
        $leaderboard = $this->getLeaderboardData();
        $userRow = $leaderboard->firstWhere('user_id', $user->id);
        $globalTarget = (int) Setting::getValue('global_target', 150000000);
        $globalTotal = $this->getGlobalTotal();

        return [
            'user_stats' => [
                'total_collected' => $userRow['total_collected'] ?? 0,
                'transaction_count' => $userRow['transaction_count'] ?? 0,
                'target' => $userRow['target'] ?? (int) ($user->personal_target ?: 2500000),
                'percentage' => $userRow['percentage'] ?? 0.0,
                'rank' => $userRow['rank'] ?? $leaderboard->count(),
                'total_users' => $leaderboard->count(),
            ],
            'global_stats' => [
                'total_collected' => $globalTotal,
                'target' => $globalTarget,
                'percentage' => $globalTarget > 0 ? round(($globalTotal / $globalTarget) * 100, 1) : 0.0,
            ],
            'recent_donations' => Donation::query()
                ->with('items')
                ->where('user_id', $user->id)
                ->latest('donation_date')
                ->latest('id')
                ->limit(5)
                ->get(),
            'top_leaderboard' => $leaderboard->take(10)->values(),
        ];
    }

    public function getPembinaGroupsSummary(User $pembina): Collection
    {
        $defaultTarget = (int) Setting::getValue('default_personal_target', 2500000);

        $halaqahs = Halaqah::query()
            ->with(['pembina:id,name,profile_photo_path', 'members' => fn ($q) => $q->orderBy('name')])
            ->when(! $pembina->isAdmin(), fn ($q) => $q->where('pembina_id', $pembina->id))
            ->orderBy('name')
            ->get();

        $allMemberIds = $halaqahs->pluck('members')->flatten()->pluck('id')->unique()->values();

        $totalsByMember = Donation::query()
            ->selectRaw('user_id, SUM(total_amount) as total_collected, COUNT(*) as transaction_count')
            ->whereIn('user_id', $allMemberIds)
            ->countable()
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        return $halaqahs->map(function (Halaqah $halaqah) use ($totalsByMember, $defaultTarget) {
            $membersData = $halaqah->members->map(function (User $member) use ($totalsByMember, $defaultTarget, $halaqah) {
                $stats = $totalsByMember->get($member->id);
                $collected = (int) ($stats->total_collected ?? 0);
                $target = (int) ($member->personal_target ?: $defaultTarget);

                return [
                    'user_id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                    'profile_photo_url' => $member->profile_photo_url,
                    'is_pembina' => $member->id === $halaqah->pembina_id,
                    'total_collected' => $collected,
                    'transaction_count' => (int) ($stats->transaction_count ?? 0),
                    'target' => $target,
                    'percentage' => $target > 0 ? round(($collected / $target) * 100, 1) : 0.0,
                ];
            })->sortByDesc('total_collected')->values();

            $groupTotal = (int) $membersData->sum('total_collected');
            $groupTarget = $halaqah->effectiveTarget($defaultTarget);

            return [
                'id' => $halaqah->id,
                'name' => $halaqah->name,
                'pembina_name' => $halaqah->pembina?->name ?? '-',
                'pembina_photo_url' => $halaqah->pembina?->profile_photo_url,
                'member_count' => $membersData->count(),
                'total_collected' => $groupTotal,
                'target_amount' => $groupTarget,
                'percentage' => $groupTarget > 0 ? round(($groupTotal / $groupTarget) * 100, 1) : 0.0,
                'members' => $membersData,
            ];
        });
    }

    public function buildInvoicePdf(Donation $donation): DomPdfDocument
    {
        $donation->loadMissing(['items', 'user', 'paymentChannel']);
        $allPackages = DonationPackage::query()->orderBy('sort_order')->pluck('name')->all();

        $purchasedItems = [];
        foreach ($donation->items as $item) {
            $purchasedItems[$item->item_name] = ($purchasedItems[$item->item_name] ?? 0) + $item->subtotal;
            if (! in_array($item->item_name, $allPackages, true)) {
                $allPackages[] = $item->item_name;
            }
        }

        $verificationCode = $donation->verificationCode();
        $verificationUrl = $donation->verificationUrl();
        $qrCodeDataUri = QrCodeGenerator::toDataUri($verificationUrl, 4, 3, [20, 77, 23]);

        return Pdf::loadView('pdf.invoice', [
            'donation' => $donation,
            'purchasedItems' => $purchasedItems,
            'allPackages' => $allPackages,
            'terbilang' => IndonesianNumber::terbilang($donation->total_amount) . ' Rupiah',
            'institutionName' => Setting::getValue('institution_name', 'Dompet Sosial Robbani Peduli'),
            'institutionAddress' => Setting::getValue('institution_address', 'Jl. Sarjana Blok A, No. 25 Timbangan, Indralaya Utara, Ogan Ilir, 30862'),
            'institutionWa' => Setting::getValue('institution_whatsapp', '0853-8449-9599'),
            'bankInfo' => Setting::getValue('institution_bank_info', 'Bank Syariah Indonesia : 7303215284 a.n Dompet Sosial Robbani Peduli'),
            'qrCodeDataUri' => $qrCodeDataUri,
            'verificationCode' => $verificationCode,
            'verificationUrl' => $verificationUrl,
        ])->setPaper('a5', 'landscape');
    }

    public function buildHalaqahReportPdf(Collection $groupsSummary): DomPdfDocument
    {
        return Pdf::loadView('pdf.halaqah-report', [
            'groups' => $groupsSummary,
            'globalTotal' => $this->getGlobalTotal(),
            'globalTarget' => (int) Setting::getValue('global_target', 150000000),
            'institutionName' => Setting::getValue('institution_name', 'Dompet Sosial Robbani Peduli'),
            'printedAt' => now()->format('d M Y H:i'),
        ])->setPaper('a4', 'portrait');
    }

    /**
     * Build auto-split CSV rows matching legacy DSRP finance workflow.
     */
    public function streamCsvRows(Collection $donations): array
    {
        $rows = [];
        $grandTotal = 0;

        foreach ($donations as $donation) {
            $donation->loadMissing('items');
            if ($donation->items->isEmpty()) {
                $grandTotal += $donation->total_amount;
                $rows[] = [
                    $donation->id,
                    $donation->invoice_number,
                    optional($donation->input_at ?? $donation->created_at)->format('Y-m-d H:i:s'),
                    $donation->donation_date->format('Y-m-d'),
                    $donation->user?->name ?? $donation->relawan_name_snapshot ?? 'Publik',
                    $donation->sumber_donasi,
                    $donation->payment_channel_name,
                    $donation->verification_status,
                    'Donasi Umum',
                    1,
                    $donation->total_amount,
                    $donation->total_amount,
                    $donation->donor_name,
                    $donation->donor_phone,
                    $donation->notes,
                    $donation->proof_image_url,
                ];
                continue;
            }

            foreach ($donation->items as $item) {
                $grandTotal += $item->subtotal;
                $rows[] = [
                    $donation->id,
                    $donation->invoice_number,
                    optional($donation->input_at ?? $donation->created_at)->format('Y-m-d H:i:s'),
                    $donation->donation_date->format('Y-m-d'),
                    $donation->user?->name ?? $donation->relawan_name_snapshot ?? 'Publik',
                    $donation->sumber_donasi,
                    $donation->payment_channel_name,
                    $donation->verification_status,
                    $item->item_name,
                    $item->qty,
                    $item->unit_price,
                    $item->subtotal,
                    $donation->donor_name,
                    $donation->donor_phone,
                    $donation->notes,
                    $donation->proof_image_url,
                ];
            }
        }

        $rows[] = ['', '', '', '', '', '', '', '', 'TOTAL FILTER:', '', '', $grandTotal, '', '', '', ''];

        return array_map(
            fn (array $row): array => array_map([$this, 'sanitizeCsvCell'], $row),
            $rows
        );
    }

    private function sanitizeCsvCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        if (preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'" . $value;
        }

        return $value;
    }

    /**
     * Single source of truth for Portal Web & Mobile FAQ entries.
     *
     * @return array<int, array{q: string, a: string}>
     */
    public function getFaqs(): array
    {
        $rawJson = Setting::getValue('portal_faqs_json');
        if (is_string($rawJson) && trim($rawJson) !== '') {
            $decoded = json_decode($rawJson, true);
            if (is_array($decoded)) {
                $valid = array_values(array_filter(
                    $decoded,
                    static fn ($item) => is_array($item) && ! empty($item['q']) && ! empty($item['a'])
                ));
                if ($valid !== []) {
                    return array_map(
                        static fn (array $item) => [
                            'q' => (string) $item['q'],
                            'a' => (string) $item['a'],
                        ],
                        $valid
                    );
                }
            }
        }

        return [
            [
                'q' => 'Bagaimana cara input donasi bebas?',
                'a' => 'Pilih paket "Infaq / Shodaqoh" atau "Zakat Maal" pada pilihan jenis donasi, lalu ketikkan nominal donasi pada kolom Nominal.',
            ],
            [
                'q' => 'Apakah bukti transfer wajib diunggah?',
                'a' => 'Ya, bukti transfer sangat dianjurkan/wajib diunggah untuk verifikasi admin, kecuali transaksi yang ditandai sebagai Pending.',
            ],
            [
                'q' => 'Bagaimana jika saya salah input data?',
                'a' => 'Buka menu Riwayat, klik tombol Edit pada kartu transaksi yang ingin diperbaiki, ubah rinciannya, lalu simpan kembali.',
            ],
            [
                'q' => 'Kapan target global diperbarui?',
                'a' => 'Setiap kali relawan menyimpan laporan baru atau admin memverifikasi transaksi, capaian pribadi, ranking, dan target global langsung diperbarui secara real-time.',
            ],
            [
                'q' => 'Bagaimana cara mengunduh Tanda Terima (Invoice)?',
                'a' => 'Masuk ke menu Riwayat lalu klik tombol Invoice pada kartu transaksi untuk langsung mengunduh PDF Tanda Terima resmi.',
            ],
        ];
    }
}
