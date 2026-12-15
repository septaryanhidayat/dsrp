<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Donation;
use App\Models\DonationItem;
use App\Models\DonationPackage;
use App\Models\PaymentChannel;
use App\Models\Setting;
use App\Models\User;
use App\Services\DonationService;
use App\Services\GeminiAnalysisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class RekapController extends Controller
{
    public function __construct(
        private readonly DonationService $donationService,
        private readonly GeminiAnalysisService $gemini
    ) {
    }

    public function index(Request $request): View
    {
        $query = $this->buildFilteredQuery($request);

        $filteredTotal = (int) (clone $query)->sum('total_amount');
        $donations = (clone $query)
            ->with(['items', 'user:id,name', 'paymentChannel:id,name'])
            ->latest('donation_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $pendingTotal = (int) Donation::query()
            ->where('verification_status', Donation::STATUS_PENDING)
            ->sum('total_amount');

        $pendingCountableTotal = (int) Donation::query()
            ->countable()
            ->where('verification_status', Donation::STATUS_PENDING)
            ->sum('total_amount');

        $programStats = DonationItem::query()
            ->selectRaw('item_name, SUM(subtotal) as total, SUM(qty) as qty')
            ->whereHas('donation', fn ($q) => $q->countable())
            ->groupBy('item_name')
            ->orderByDesc('total')
            ->get();

        $globalTotal = $this->donationService->getGlobalTotal();
        $globalTarget = (int) Setting::getValue('global_target', 150000000);
        $realTotal = max(0, $globalTotal - $pendingCountableTotal);

        $pendingDonations = Donation::query()
            ->with('user:id,name')
            ->where('verification_status', Donation::STATUS_PENDING)
            ->latest('donation_date')
            ->latest('id')
            ->limit(50)
            ->get();

        $leaderboard = $this->donationService->getLeaderboardData();
        $activeVolunteers = $leaderboard->where('total_collected', '>', 0)->values();
        $inactiveVolunteers = $leaderboard->where('total_collected', '<=', 0)->values();

        $selectedMonth = (string) $request->input('c_month', now()->format('Y-m'));
        try {
            $monthStart = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth();
        } catch (Throwable) {
            $selectedMonth = now()->format('Y-m');
            $monthStart = now()->startOfMonth();
        }
        $monthEnd = (clone $monthStart)->endOfMonth();

        $dailyGrouped = Donation::query()
            ->countable()
            ->whereBetween('donation_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderBy('donation_date')
            ->get(['donation_date', 'total_amount'])
            ->groupBy(fn (Donation $d) => $d->donation_date->format('d/m'))
            ->map(fn ($rows) => (int) $rows->sum('total_amount'));

        $recentMonthKeys = collect(range(0, 5))
            ->map(fn (int $offset) => now()->subMonths($offset)->format('Y-m'));

        $dbMonthKeys = Donation::query()
            ->select('donation_date')
            ->orderByDesc('donation_date')
            ->get()
            ->map(fn (Donation $d) => $d->donation_date->format('Y-m'))
            ->unique();

        $monthOptions = $recentMonthKeys
            ->merge($dbMonthKeys)
            ->unique()
            ->sortDesc()
            ->take(24)
            ->values()
            ->map(function (string $ym): array {
                $m = Carbon::createFromFormat('Y-m', $ym)->startOfMonth();

                return [
                    'value' => $ym,
                    'label' => $m->translatedFormat('F Y'),
                ];
            });

        return view('admin.rekap.index', [
            'donations' => $donations,
            'filteredTotal' => $filteredTotal,
            'globalTotal' => $globalTotal,
            'globalTarget' => $globalTarget,
            'pendingTotal' => $pendingTotal,
            'realTotal' => $realTotal,
            'pendingDonations' => $pendingDonations,
            'leaderboard' => $leaderboard,
            'activeVolunteers' => $activeVolunteers,
            'inactiveVolunteers' => $inactiveVolunteers,
            'dailyChartLabels' => $dailyGrouped->keys()->values()->all(),
            'dailyChartValues' => $dailyGrouped->values()->all(),
            'selectedMonth' => $selectedMonth,
            'monthOptions' => $monthOptions,
            'programStats' => $programStats,
            'relawans' => User::query()->orderBy('name')->get(['id', 'name']),
            'packages' => DonationPackage::query()->orderBy('sort_order')->pluck('name'),
            'channels' => PaymentChannel::query()->orderBy('sort_order')->pluck('name'),
            'geminiEnabled' => $this->gemini->isEnabled(),
        ]);
    }

    public function verify(Request $request, Donation $donation): RedirectResponse
    {
        $validated = $request->validate([
            'verification_status' => ['required', 'in:pending,verified,rejected'],
        ]);

        DB::transaction(function () use ($request, $donation, $validated): void {
            $locked = Donation::query()->lockForUpdate()->findOrFail($donation->id);
            $wasCounted = $locked->isCountable();
            $amount = (int) $locked->total_amount;

            $locked->update([
                'verification_status' => $validated['verification_status'],
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            if ($locked->campaign_id) {
                $isNowCounted = $locked->isCountable();
                if (! $wasCounted && $isNowCounted) {
                    $this->donationService->adjustCampaignCollected($locked->campaign_id, $amount);
                } elseif ($wasCounted && ! $isNowCounted) {
                    $this->donationService->adjustCampaignCollected($locked->campaign_id, -$amount);
                }
            }
        });

        ActivityLog::record(
            $request->user(),
            'admin_verify_donation',
            "Ubah status donasi {$donation->invoice_number} menjadi {$validated['verification_status']}"
        );
        $this->donationService->clearAggregateCache();

        return back()->with('success', "Status transaksi {$donation->invoice_number} diperbarui.");
    }

    public function destroy(Request $request, Donation $donation): RedirectResponse
    {
        $this->donationService->deleteDonation($request->user(), $donation);

        return back()->with('success', 'Transaksi berhasil dihapus.');
    }

    public function analyzeProof(Request $request, Donation $donation): RedirectResponse
    {
        if (! $donation->proof_image_path) {
            return back()->with('error', 'Transaksi ini tidak memiliki file bukti transfer.');
        }

        if (str_starts_with($donation->proof_image_path, 'http')) {
            return back()->with('error', 'Bukti transfer berupa URL eksternal lama dan belum tersimpan lokal.');
        }

        $absolutePath = Storage::disk('public')->path($donation->proof_image_path);

        try {
            $result = $this->gemini->analyzeTransferProof(
                $request->user(),
                $absolutePath,
                $donation->total_amount,
                $donation
            );

            $matchLabel = $result['amount_matches'] === true
                ? 'COCOK'
                : ($result['amount_matches'] === false ? 'TIDAK COCOK' : 'Perlu cek manual');

            return back()->with(
                'success',
                "Analisa Gemini OCR ({$donation->invoice_number}): Terdeteksi Rp "
                . number_format((int) ($result['detected_amount'] ?? 0), 0, ',', '.')
                . " ({$result['payment_channel']}) — Status: {$matchLabel}."
            );
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $donations = $this->buildFilteredQuery($request)
            ->with(['items', 'user:id,name'])
            ->orderBy('donation_date')
            ->orderBy('id')
            ->get();

        $rows = $this->donationService->streamCsvRows($donations);

        ActivityLog::record(
            $request->user(),
            'admin_export_csv',
            'Export CSV Rekap Donasi (' . $donations->count() . ' transaksi)'
        );

        $filename = 'Rekap_Donasi_DSRP_' . now()->format('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'ID', 'Invoice', 'Waktu Input', 'Tgl Donasi', 'Relawan',
                'Sumber', 'Channel', 'Status', 'Jenis Donasi', 'Qty',
                'Harga Satuan', 'Subtotal', 'Donatur', 'HP', 'Keterangan', 'Bukti',
            ]);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    private function buildFilteredQuery(Request $request)
    {
        return Donation::query()
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->integer('user_id')))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('donation_date', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('donation_date', '<=', $request->string('date_to')))
            ->when($request->filled('sumber'), fn ($q) => $q->where('sumber_donasi', $request->string('sumber')))
            ->when($request->filled('channel'), fn ($q) => $q->where('payment_channel_name', $request->string('channel')))
            ->when($request->filled('status'), fn ($q) => $q->where('verification_status', $request->string('status')))
            ->when($request->boolean('exclude_pending'), fn ($q) => $q->where('verification_status', '!=', Donation::STATUS_PENDING))
            ->when($request->filled('package'), fn ($q) => $q->whereHas('items', fn ($iq) => $iq->where('item_name', $request->string('package'))))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->string('search') . '%';
                $q->where(fn ($sub) => $sub
                    ->where('donor_name', 'like', $term)
                    ->orWhere('invoice_number', 'like', $term));
            });
    }
}
