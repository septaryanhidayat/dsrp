<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\DonationItem;
use App\Models\DonationPackage;
use App\Models\PaymentChannel;
use App\Models\Setting;
use App\Models\User;
use App\Services\DonationService;
use App\Services\TripayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class PublicSiteController extends Controller
{
    public function __construct(
        private readonly DonationService $donationService,
        private readonly TripayService $tripayService
    ) {
    }

    public function home(): View
    {
        return view('public.home', [
            'campaigns' => Campaign::query()->where('is_active', true)->orderByDesc('is_featured')->orderBy('id')->limit(8)->get(),
            'articles' => Article::query()->where('status', 'published')->latest('published_at')->limit(3)->get(),
            'globalTotal' => $this->donationService->getGlobalTotal(),
            'globalTarget' => (int) Setting::getValue('global_target', 150000000),
            'institutionName' => Setting::getValue('institution_name', 'Dompet Sosial Robbani Peduli'),
            'institutionWhatsapp' => Setting::getValue('institution_whatsapp', '6285384499599'),
            'volunteersPreview' => array_slice($this->loadRelawanGallery(), 0, 12),
            'volunteerTotalCount' => count($this->loadRelawanGallery()),
        ]);
    }

    public function about(): View
    {
        $gallery = $this->loadRelawanGallery();

        return view('public.about', [
            'institutionName' => Setting::getValue('institution_name', 'Dompet Sosial Robbani Peduli'),
            'institutionAddress' => Setting::getValue('institution_address', ''),
            'institutionWhatsapp' => Setting::getValue('institution_whatsapp', ''),
            'institutionBank' => Setting::getValue('institution_bank_info', ''),
            'volunteersPreview' => array_slice($gallery, 0, 12),
            'volunteerTotalCount' => count($gallery),
        ]);
    }

    public function volunteers(): View
    {
        $gallery = $this->loadRelawanGallery();
        $leaderboard = $this->donationService->getLeaderboardData()
            ->filter(fn (array $r) => ($r['total_collected'] ?? 0) > 0)
            ->values();

        return view('public.volunteers', [
            'cards' => $gallery,
            'topLeaderboard' => $leaderboard->take(12),
            'activeUserCount' => User::query()->where('is_active', true)->count(),
            'globalTotal' => $this->donationService->getGlobalTotal(),
        ]);
    }

    /**
     * Loads the curated official Relawan ID card manifest enriched with linked portal users.
     *
     * @return array<int, array<string, mixed>>
     */
    private function loadRelawanGallery(): array
    {
        $path = database_path('data/relawan-gallery.json');
        if (! is_file($path)) {
            return [];
        }

        $items = json_decode((string) file_get_contents($path), true);
        if (! is_array($items)) {
            return [];
        }

        $usersByWpId = User::query()
            ->with('halaqah:id,name')
            ->whereNotNull('wp_user_id')
            ->where('is_active', true)
            ->get()
            ->keyBy('wp_user_id');

        return array_map(function (array $item) use ($usersByWpId) {
            $matchedUser = null;
            foreach ($item['wp_user_ids'] ?? [] as $wpId) {
                if ($usersByWpId->has((int) $wpId)) {
                    $matchedUser = $usersByWpId->get((int) $wpId);
                    break;
                }
            }

            $item['halaqah_name'] = $matchedUser?->halaqah?->name;
            $item['has_portal_account'] = $matchedUser !== null;

            return $item;
        }, $items);
    }

    public function campaigns(Request $request): View
    {
        $campaigns = Campaign::query()
            ->where('is_active', true)
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim((string) $request->input('search')) . '%';
                $q->where(fn ($sub) => $sub->where('title', 'like', $term)->orWhere('summary', 'like', $term));
            })
            ->when($request->filled('category'), function ($q) use ($request) {
                $cat = (string) $request->input('category');
                $q->whereHas('donationPackage', fn ($pq) => $pq->where('category', $cat));
            })
            ->orderByDesc('is_featured')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('public.campaigns.index', compact('campaigns'));
    }

    public function campaignShow(Campaign $campaign): View
    {
        abort_unless($campaign->is_active, 404);

        return view('public.campaigns.show', [
            'campaign' => $campaign->load('donationPackage'),
            'tripayEnabled' => $this->tripayService->isEnabled(),
            'tripayChannels' => $this->tripayService->getPaymentChannels(),
            'manualChannels' => PaymentChannel::query()
                ->where('is_active', true)
                ->where('is_pending_status', false)
                ->where('code', '!=', 'tripay')
                ->orderBy('sort_order')
                ->get(),
        ]);
    }

    public function storePublicDonation(Request $request, Campaign $campaign): RedirectResponse
    {
        $validated = $request->validate([
            'donor_name' => ['required', 'string', 'max:180'],
            'donor_phone' => ['required', 'string', 'max:40'],
            'donor_email' => ['nullable', 'email', 'max:150'],
            'amount' => ['required', 'integer', 'min:10000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', 'string', 'max:60'],
            'proof_image' => ['nullable', 'image', 'max:5120'],
        ]);

        $useTripay = str_starts_with($validated['payment_method'], 'tripay:') && $this->tripayService->isEnabled();
        $tripayMethod = $useTripay ? substr($validated['payment_method'], 7) : null;

        $proofPath = $request->hasFile('proof_image')
            ? $request->file('proof_image')->store('proofs/' . now()->format('Y/m'), 'public')
            : null;

        $donation = DB::transaction(function () use ($campaign, $validated, $useTripay, $tripayMethod, $proofPath) {
            $invoice = 'WEB-' . now()->format('ymdHis') . '-' . random_int(100, 999);
            $channelName = $useTripay ? ('Tripay-' . $tripayMethod) : $validated['payment_method'];
            $packageName = $campaign->donationPackage?->name ?? $campaign->title;

            $donation = Donation::query()->create([
                'invoice_number' => $invoice,
                'source_channel' => Donation::SOURCE_PUBLIC_WEB,
                'campaign_id' => $campaign->id,
                'donation_date' => now()->toDateString(),
                'input_at' => now(),
                'sumber_donasi' => 'Publik Web',
                'payment_channel_name' => $channelName,
                'total_amount' => (int) $validated['amount'],
                'donor_name' => $validated['donor_name'],
                'donor_phone' => $validated['donor_phone'],
                'donor_email' => $validated['donor_email'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'proof_image_path' => $proofPath,
                'verification_status' => Donation::STATUS_PENDING,
            ]);

            DonationItem::query()->create([
                'donation_id' => $donation->id,
                'donation_package_id' => $campaign->donation_package_id,
                'item_name' => $packageName,
                'unit_price' => (int) $validated['amount'],
                'qty' => 1,
                'subtotal' => (int) $validated['amount'],
            ]);

            ActivityLog::record(null, 'public_donation', "Donasi publik {$invoice} sebesar Rp " . number_format($donation->total_amount, 0, ',', '.'));

            return $donation->load('items');
        });

        if ($useTripay && $tripayMethod) {
            try {
                $tx = $this->tripayService->createTransaction(
                    $donation,
                    $tripayMethod,
                    route('public.donations.status', $donation->invoice_number)
                );

                if (! empty($tx['checkout_url'])) {
                    return redirect()->away($tx['checkout_url']);
                }
            } catch (Throwable $e) {
                return redirect()
                    ->route('public.donations.status', $donation->invoice_number)
                    ->with('error', $e->getMessage());
            }
        }

        return redirect()
            ->route('public.donations.status', $donation->invoice_number)
            ->with('success', 'Terima kasih! Catatan donasi Anda diterima dan sedang menunggu konfirmasi.');
    }

    public function donationStatus(string $invoiceNumber): View
    {
        $donation = Donation::query()
            ->with(['items', 'campaign'])
            ->where('invoice_number', $invoiceNumber)
            ->firstOrFail();

        return view('public.campaigns.status', [
            'donation' => $donation,
            'bankInfo' => Setting::getValue('institution_bank_info', 'Bank Syariah Indonesia : 7303215284 a.n Dompet Sosial Robbani Peduli'),
            'whatsapp' => Setting::getValue('institution_whatsapp', '6285384499599'),
        ]);
    }

    public function tripayCallback(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = $request->header('X-Callback-Signature');

        if (! $this->tripayService->verifyCallbackSignature($rawBody, $signature)) {
            return response()->json(['success' => false, 'message' => 'Invalid signature'], 403);
        }

        $handled = $this->tripayService->handleCallback($request->json()->all(), $this->donationService);

        return response()->json(['success' => $handled], $handled ? 200 : 404);
    }

    public function articles(): View
    {
        $articles = Article::query()
            ->where('status', 'published')
            ->latest('published_at')
            ->paginate(9);

        return view('public.articles.index', compact('articles'));
    }

    public function articleShow(Article $article): View
    {
        abort_unless($article->status === 'published', 404);

        return view('public.articles.show', compact('article'));
    }

    public function zakatCalculator(): View
    {
        return view('public.zakat', [
            'skReference' => Setting::getValue('zakat_sk_reference', 'SK BAZNAS RI No. 15 Tahun 2026'),
            'monthlyNisab' => (int) Setting::getValue('zakat_monthly_nisab', 7640144),
            'yearlyNisab' => (int) Setting::getValue('zakat_yearly_nisab', 91681728),
            'goldPrice' => (int) Setting::getValue('zakat_gold_price_per_gram', 1350000),
            'whatsapp' => Setting::getValue('institution_whatsapp', '6285384499599'),
            'zakatCampaign' => Campaign::query()->where('slug', 'zakat-maal-dsrp')->where('is_active', true)->first(),
        ]);
    }
}
