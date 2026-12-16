<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\DonationItem;
use App\Models\DonationPackage;
use App\Models\HeroBanner;
use App\Models\PaymentChannel;
use App\Models\Setting;
use App\Models\User;
use App\Models\VolunteerCard;
use App\Services\DonationService;
use App\Services\TripayService;
use App\Support\MediaUrl;
use App\Support\QrCodeGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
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
        $banners = HeroBanner::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $gallery = $this->loadRelawanGallery();

        return view('public.home', [
            'banners' => $banners,
            'campaigns' => Campaign::query()->where('is_active', true)->orderByDesc('is_featured')->orderBy('id')->get(),
            'articles' => Article::query()->where('status', 'published')->latest('published_at')->limit(3)->get(),
            'globalTotal' => $this->donationService->getGlobalTotal(),
            'globalTarget' => (int) Setting::getValue('global_target', 150000000),
            'institutionName' => Setting::getValue('institution_name', 'Dompet Sosial Robbani Peduli'),
            'institutionWhatsapp' => Setting::getValue('institution_whatsapp', '6285384499599'),
            'volunteersPreview' => array_slice($gallery, 0, 12),
            'volunteerTotalCount' => count($gallery),
        ]);
    }

    public function about(): View
    {
        $gallery = $this->loadRelawanGallery();
        $progImgPath = Setting::getValue('about_program_card_image', 'images/program-ziswaf-1447h.jpeg');
        $stratImgPath = Setting::getValue('about_strategy_card_image', 'images/info-grafis-2026.png');

        return view('public.about', [
            'institutionName' => Setting::getValue('institution_name', 'Dompet Sosial Robbani Peduli'),
            'aboutHeadline' => Setting::getValue('about_headline', 'Menyalurkan Amanah Kebaikan untuk Umat'),
            'aboutDescription' => str_ireplace('kelompok halaqah', 'kelompok relawan', (string) Setting::getValue('about_description', 'Dompet Sosial Robbani Peduli (DSRP) adalah lembaga sosial kemanusiaan yang menghimpun dan menyalurkan dana Zakat, Infaq, Sedekah, dan Wakaf (ZISWAF) melalui dukungan para relawan, kelompok relawan, serta mitra sinergi seperti Yakesma Sumatera Selatan demi terwujudnya pemberdayaan umat yang amanah dan transparan.')),
            'institutionAddress' => Setting::getValue('institution_address', ''),
            'institutionWhatsapp' => Setting::getValue('institution_whatsapp', ''),
            'institutionBank' => Setting::getValue('institution_bank_info', ''),
            'volunteersPreview' => array_slice($gallery, 0, 12),
            'volunteerTotalCount' => count($gallery),
            'programCard' => [
                'enabled' => Setting::getValue('about_program_card_enabled', '1') !== '0',
                'title' => Setting::getValue('about_program_card_title', 'Daftar Program ZISWAF DSRP 1447 H'),
                'description' => (string) Setting::getValue('about_program_card_description', ''),
                'image_url' => MediaUrl::resolve($progImgPath) ?: asset('images/program-ziswaf-1447h.jpeg'),
            ],
            'strategyCard' => [
                'enabled' => Setting::getValue('about_strategy_card_enabled', '1') !== '0',
                'title' => Setting::getValue('about_strategy_card_title', 'Strategi Pemenangan ZISWAF'),
                'description' => (string) Setting::getValue('about_strategy_card_description', ''),
                'image_url' => MediaUrl::resolve($stratImgPath) ?: asset('images/info-grafis-2026.png'),
            ],
        ]);
    }

    public function volunteers(): View
    {
        $gallery = $this->loadRelawanGallery();

        $avatarByCode = [];
        foreach ($gallery as $card) {
            if (! empty($card['volunteer_code'])) {
                $avatarByCode[strtoupper($card['volunteer_code'])] = $card['avatar_image_url'] ?? $card['card_image_url'] ?? null;
            }
        }

        // Strict public privacy: Top 10 ranking only, NO Rupiah totals & NO halaqah names
        $topLeaderboard = $this->donationService->getLeaderboardData()
            ->filter(fn (array $r) => ($r['total_collected'] ?? 0) > 0)
            ->take(10)
            ->values()
            ->map(function (array $row) use ($avatarByCode): array {
                $rawCode = (string) ($row['volunteer_code'] ?? '');
                $normalizedCode = str_starts_with(strtoupper($rawCode), 'ID ') ? substr($rawCode, 3) : $rawCode;
                $photo = $row['profile_photo_url'] ?: ($avatarByCode[strtoupper($normalizedCode)] ?? null);

                return [
                    'rank' => $row['rank'],
                    'name' => $row['name'],
                    'volunteer_code' => $normalizedCode,
                    'formatted_code' => $normalizedCode !== '' ? ('ID ' . $normalizedCode) : ('ID DSRP-' . str_pad((string) $row['user_id'], 3, '0', STR_PAD_LEFT)),
                    'profile_photo_url' => $photo,
                ];
            });

        return view('public.volunteers', [
            'cards' => $gallery,
            'topLeaderboard' => $topLeaderboard,
            'activeUserCount' => User::query()->where('is_active', true)->count(),
        ]);
    }

    /**
     * Loads official Relawan DSRP cards (DB-managed first, JSON manifest fallback) without exposing private fields.
     *
     * @return array<int, array<string, mixed>>
     */
    private function loadRelawanGallery(): array
    {
        $dbCards = VolunteerCard::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($dbCards->isNotEmpty()) {
            return $dbCards->map(fn (VolunteerCard $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'volunteer_code' => $c->volunteer_code ?: ($c->wp_user_id ? ('DS-' . $c->wp_user_id) : ('DSRP-' . str_pad((string) $c->id, 2, '0', STR_PAD_LEFT))),
                'formatted_code' => $c->formattedCode(),
                'role' => $c->role_label,
                'card_image_url' => $c->card_image_url,
                'avatar_image_url' => $c->avatar_image_url,
            ])->all();
        }

        $path = database_path('data/relawan-gallery.json');
        if (! is_file($path)) {
            return [];
        }

        $items = json_decode((string) file_get_contents($path), true);
        if (! is_array($items)) {
            return [];
        }

        return array_map(function (array $item, int $idx): array {
            $code = (string) ($item['volunteer_code'] ?? '');
            if ($code === '') {
                $wpIds = $item['wp_user_ids'] ?? [];
                $code = ! empty($wpIds) ? ('DS-' . (int) $wpIds[0]) : ('DSRP-' . str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT));
            }

            return [
                'id' => $idx + 1,
                'name' => $item['name'] ?? 'Relawan DSRP',
                'volunteer_code' => $code,
                'formatted_code' => str_starts_with(strtoupper($code), 'ID ') ? $code : ('ID ' . $code),
                'role' => $item['role'] ?? 'Relawan Robbani Peduli',
                'card_image_url' => ! empty($item['card_image']) ? asset($item['card_image']) : null,
                'avatar_image_url' => ! empty($item['avatar_image']) ? asset($item['avatar_image']) : (! empty($item['card_image']) ? asset($item['card_image']) : null),
            ];
        }, $items, array_keys($items));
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
            ->orderBy('id')
            ->paginate(16)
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
        abort_unless($campaign->is_active, 404);

        $validated = $request->validate([
            'donor_name' => ['required', 'string', 'max:180'],
            'donor_phone' => ['required', 'string', 'max:40'],
            'donor_email' => ['nullable', 'email', 'max:150'],
            'amount' => ['required', 'integer', 'min:10000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', 'string', 'max:60'],
            'proof_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $useTripay = str_starts_with($validated['payment_method'], 'tripay:') && $this->tripayService->isEnabled();
        $tripayMethod = $useTripay ? substr($validated['payment_method'], 7) : null;
        $manualChannel = ! $useTripay
            ? PaymentChannel::query()
                ->where('is_active', true)
                ->where('name', $validated['payment_method'])
                ->first()
            : null;

        $proofPath = $request->hasFile('proof_image')
            ? $request->file('proof_image')->store('proofs/' . now()->format('Y/m'), 'public')
            : null;

        $donation = DB::transaction(function () use ($campaign, $validated, $useTripay, $tripayMethod, $manualChannel, $proofPath) {
            $invoice = 'WEB-' . now()->format('ymdHis') . '-' . random_int(100, 999);
            $channelName = $useTripay ? ('Tripay-' . $tripayMethod) : ($manualChannel?->name ?? $validated['payment_method']);
            $packageName = $campaign->donationPackage?->name ?? $campaign->title;

            $donation = Donation::query()->create([
                'invoice_number' => $invoice,
                'source_channel' => Donation::SOURCE_PUBLIC_WEB,
                'campaign_id' => $campaign->id,
                'donation_date' => now()->toDateString(),
                'input_at' => now(),
                'sumber_donasi' => 'Publik Web',
                'payment_channel_id' => $manualChannel?->id,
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
            ->with(['items', 'campaign', 'paymentChannel'])
            ->where('invoice_number', $invoiceNumber)
            ->where('source_channel', Donation::SOURCE_PUBLIC_WEB)
            ->firstOrFail();

        return view('public.campaigns.status', [
            'donation' => $donation,
            'bankInfo' => Setting::getValue('institution_bank_info', 'Bank Syariah Indonesia : 7303215284 a.n Dompet Sosial Robbani Peduli'),
            'whatsapp' => Setting::getValue('institution_whatsapp', '6285384499599'),
            'manualChannels' => PaymentChannel::query()
                ->where('is_active', true)
                ->where('is_pending_status', false)
                ->where('code', '!=', 'tripay')
                ->whereNotNull('account_number')
                ->orderBy('sort_order')
                ->get(),
        ]);
    }

    public function uploadPublicProof(Request $request, string $invoiceNumber): RedirectResponse
    {
        $donation = Donation::query()
            ->where('invoice_number', $invoiceNumber)
            ->where('source_channel', Donation::SOURCE_PUBLIC_WEB)
            ->firstOrFail();

        if ($donation->verification_status === Donation::STATUS_VERIFIED) {
            return redirect()
                ->route('public.donations.status', $donation->invoice_number)
                ->with('error', 'Donasi ini telah terverifikasi sehingga bukti transfer tidak perlu diubah.');
        }

        $request->validate([
            'proof_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($donation->proof_image_path && ! str_starts_with($donation->proof_image_path, 'http')) {
            Storage::disk('public')->delete($donation->proof_image_path);
        }

        $path = $request->file('proof_image')->store('proofs/' . now()->format('Y/m'), 'public');
        $donation->update([
            'proof_image_path' => $path,
            'verification_status' => Donation::STATUS_PENDING,
        ]);

        ActivityLog::record(null, 'public_upload_proof', "Unggah bukti transfer donasi publik {$donation->invoice_number}");

        return redirect()
            ->route('public.donations.status', $donation->invoice_number)
            ->with('success', 'Bukti transfer berhasil diunggah dan sedang menunggu verifikasi admin.');
    }

    public function publicInvoicePdf(string $invoiceNumber): Response
    {
        $donation = Donation::query()
            ->where('invoice_number', $invoiceNumber)
            ->where('source_channel', Donation::SOURCE_PUBLIC_WEB)
            ->firstOrFail();

        abort_unless(
            $donation->verification_status === Donation::STATUS_VERIFIED,
            403,
            'Tanda terima resmi tersedia setelah donasi diverifikasi oleh admin.'
        );

        return $this->donationService
            ->buildInvoicePdf($donation)
            ->stream("Invoice_{$donation->invoice_number}.pdf");
    }

    public function verifyInvoice(Request $request, string $invoiceNumber): View
    {
        $donation = Donation::query()
            ->with(['items', 'user:id,name,volunteer_code'])
            ->where('invoice_number', $invoiceNumber)
            ->first();

        $providedCode = (string) $request->query('kode', '');
        $isValid = $donation !== null && $donation->hasValidVerificationCode($providedCode);

        $maskedPhone = '-';
        if ($isValid && ! empty($donation->donor_phone)) {
            $digits = preg_replace('/[^0-9]/', '', (string) $donation->donor_phone) ?: '';
            if (strlen($digits) >= 7) {
                $maskedPhone = substr($digits, 0, 4) . '••••' . substr($digits, -3);
            } else {
                $maskedPhone = '••••';
            }
        }

        return view('public.verify-invoice', [
            'isValid' => $isValid,
            'invoiceNumber' => $invoiceNumber,
            'donation' => $isValid ? $donation : null,
            'maskedPhone' => $maskedPhone,
            'qrDataUri' => $isValid ? QrCodeGenerator::toDataUri($donation->verificationUrl(), 5, 2, [20, 77, 23]) : null,
            'institutionName' => Setting::getValue('institution_name', 'Dompet Sosial Robbani Peduli'),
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
        $zakatCampaign = Campaign::query()
            ->where('is_active', true)
            ->where(function ($q): void {
                $q->where('slug', 'zakat-maal-dsrp')
                    ->orWhere('title', 'like', '%Zakat%');
            })
            ->orderByRaw("CASE WHEN slug = 'zakat-maal-dsrp' THEN 0 ELSE 1 END")
            ->first();

        return view('public.zakat', [
            'skReference' => Setting::getValue('zakat_sk_reference', 'SK BAZNAS RI No. 15 Tahun 2026'),
            'monthlyNisab' => (int) Setting::getValue('zakat_monthly_nisab', 7640144),
            'yearlyNisab' => (int) Setting::getValue('zakat_yearly_nisab', 91681728),
            'goldPrice' => (int) Setting::getValue('zakat_gold_price_per_gram', 1350000),
            'whatsapp' => Setting::getValue('institution_whatsapp', '6285384499599'),
            'zakatCampaign' => $zakatCampaign,
        ]);
    }

    public function downloadApk(): RedirectResponse
    {
        $localApk = public_path('downloads/dsrp-relawan.apk');
        if (is_file($localApk) && filesize($localApk) > 1000000) {
            return redirect()->away(asset('downloads/dsrp-relawan.apk') . '?v=' . filemtime($localApk));
        }

        $fallbackUrl = Setting::getValue(
            'mobile_apk_url',
            'https://github.com/septaryanhidayat/dsrp/releases/latest/download/dsrp-relawan.apk'
        );

        return redirect()->away($fallbackUrl);
    }

    public function offline(): View
    {
        return view('offline');
    }

    public function manifest(): BinaryFileResponse
    {
        return response()->file(public_path('manifest.json'), [
            'Content-Type' => 'application/manifest+json; charset=utf-8',
        ]);
    }

    public function serviceWorker(): BinaryFileResponse
    {
        return response()->file(public_path('sw.js'), [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }
}
