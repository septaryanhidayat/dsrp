<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Campaign;
use App\Models\DonationPackage;
use App\Models\HeroBanner;
use App\Models\PaymentChannel;
use App\Models\Setting;
use App\Services\DonationService;
use App\Support\RichText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DonationService $donationService)
    {
    }

    public function appMeta(): JsonResponse
    {
        return response()->json($this->buildAppMetaPayload());
    }

    public function summary(Request $request): JsonResponse
    {
        return response()->json($this->donationService->getDashboardSummary($request->user()));
    }

    public function leaderboard(): JsonResponse
    {
        return response()->json([
            'data' => $this->donationService->getLeaderboardData(),
        ]);
    }

    public function masterData(): JsonResponse
    {
        $banners = HeroBanner::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (HeroBanner $b) => $b->image_url)
            ->filter()
            ->values()
            ->all();

        if ($banners === []) {
            $banners = [
                asset('images/banners/banner-quran.webp'),
                asset('images/banners/banner-sumatera.webp'),
                asset('images/banners/banner-beasiswa.webp'),
                asset('images/banners/banner-ifthar.webp'),
            ];
        }

        $articles = Article::query()
            ->where('status', 'published')
            ->latest('published_at')
            ->latest('id')
            ->limit(6)
            ->get();

        $campaigns = Campaign::query()
            ->where('is_active', true)
            ->orderByDesc('is_featured')
            ->orderBy('id')
            ->limit(6)
            ->get();

        $infoCards = [];
        foreach ($campaigns as $campaign) {
            $infoCards[] = [
                'id' => $campaign->id,
                'type' => 'campaign',
                'title' => $campaign->title,
                'subtitle' => RichText::plainSummary($campaign->summary ?: $campaign->content, 95),
                'detail' => RichText::plainSummary($campaign->content ?: $campaign->summary, 420),
                'image_url' => $campaign->cover_image_url ?: asset('images/programs/sembako-bahagia.jpg'),
            ];
        }

        if (count($infoCards) < 4) {
            foreach ($articles->take(4 - count($infoCards)) as $article) {
                $infoCards[] = [
                    'id' => $article->id,
                    'type' => 'article',
                    'title' => $article->title,
                    'subtitle' => RichText::plainSummary($article->excerpt ?: $article->content, 95),
                    'detail' => RichText::plainSummary($article->content ?: $article->excerpt, 420),
                    'image_url' => $article->cover_image_url ?: asset('images/info-grafis-2026.png'),
                ];
            }
        }

        if ($infoCards === []) {
            $infoCards = [
                [
                    'id' => 1,
                    'type' => 'default',
                    'title' => 'Mari Berbagi untuk Sesama',
                    'subtitle' => 'Bantu penuhi kebutuhan pangan pokok mereka melalui paket Sembako Bahagia Rp 100.000.',
                    'detail' => 'Uluran tangan Anda melalui paket Sembako Bahagia (Rp 100.000) sangat berarti bagi keluarga pra-sejahtera.',
                    'image_url' => asset('images/programs/sembako-bahagia.jpg'),
                ],
                [
                    'id' => 2,
                    'type' => 'default',
                    'title' => 'Tunaikan Fidyah bagi Sesama',
                    'subtitle' => 'Sempurnakan kewajiban dengan memberi makan fakir miskin (Rp 45.000 / hari).',
                    'detail' => 'Bayar fidyah Anda dengan mudah dan amanah sebesar Rp 45.000 per hari.',
                    'image_url' => asset('images/programs/fidyah.jpg'),
                ],
                [
                    'id' => 3,
                    'type' => 'default',
                    'title' => 'Zakat Fitrah untuk Sesama',
                    'subtitle' => 'Sucikan hati dengan berbagi makanan pokok di bulan suci Ramadhan.',
                    'detail' => 'Salurkan zakat fitrah sebesar Rp 37.500 agar para mustahik ikut berbahagia di hari raya.',
                    'image_url' => asset('images/programs/zakat-fitrah.jpg'),
                ],
                [
                    'id' => 4,
                    'type' => 'default',
                    'title' => 'Berbagi Buka untuk Sesama',
                    'subtitle' => 'Sedekah hidangan berbuka puasa dan sahur bagi yatim, santri, dan pejuang nafkah.',
                    'detail' => 'Indahnya berbagi paket Ifthar & Sahur Berkah mulai Rp 35.000 per porsi.',
                    'image_url' => asset('images/programs/ifthar-sahur.jpg'),
                ],
            ];
        }

        return response()->json([
            'packages' => DonationPackage::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'slug', 'default_price', 'category']),
            'payment_channels' => PaymentChannel::query()
                ->where('is_active', true)
                ->where('code', '!=', 'tripay')
                ->orderBy('sort_order')
                ->get(['id', 'name', 'code', 'account_number', 'account_name', 'is_pending_status']),
            'sumber_donasi_options' => ['SDM', 'Wali Siswa', 'Eksternal'],
            'zakat_settings' => [
                'sk_reference' => Setting::getValue('zakat_sk_reference', 'SK BAZNAS RI No. 15 Tahun 2026'),
                'monthly_nisab' => (int) Setting::getValue('zakat_monthly_nisab', 7640144),
                'yearly_nisab' => (int) Setting::getValue('zakat_yearly_nisab', 91681728),
                'gold_price_per_gram' => (int) Setting::getValue('zakat_gold_price_per_gram', 1350000),
            ],
            'institution' => [
                'name' => Setting::getValue('institution_name', 'Dompet Sosial Robbani Peduli'),
                'address' => Setting::getValue('institution_address', ''),
                'whatsapp' => Setting::getValue('institution_whatsapp', ''),
                'bank_info' => Setting::getValue('institution_bank_info', ''),
            ],
            'banners' => $banners,
            'info_cards' => $infoCards,
            'articles' => $articles->map(fn (Article $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'category' => $a->category,
                'excerpt' => RichText::plainSummary($a->excerpt ?: $a->content, 110),
                'content_plain' => RichText::plainSummary($a->content ?: $a->excerpt, 500),
                'image_url' => $a->cover_image_url,
                'published_at' => optional($a->published_at)->toIso8601String(),
            ])->values()->all(),
            'faqs' => $this->donationService->getFaqs(),
            'app_meta' => $this->buildAppMetaPayload(),
        ]);
    }

    /**
     * @return array{latest_version: string, min_version: string, apk_download_url: string, release_notes: string, server_time: string}
     */
    private function buildAppMetaPayload(): array
    {
        $defaultGithubUrl = 'https://github.com/septaryanhidayat/dsrp/releases/latest/download/dsrp-relawan.apk';
        $configuredUrl = trim((string) Setting::getValue('mobile_apk_url', ''));
        $localApk = public_path('downloads/dsrp-relawan.apk');

        if (
            is_file($localApk) &&
            filesize($localApk) > 1000000 &&
            ($configuredUrl === '' || str_contains($configuredUrl, 'github.com/septaryanhidayat/dsrp'))
        ) {
            $apkDownloadUrl = asset('downloads/dsrp-relawan.apk') . '?v=' . filemtime($localApk);
        } else {
            $apkDownloadUrl = $configuredUrl !== '' ? $configuredUrl : $defaultGithubUrl;
        }

        return [
            'latest_version' => Setting::getValue('mobile_latest_version', '2.0.3'),
            'min_version' => Setting::getValue('mobile_min_version', '2.0.0'),
            'apk_download_url' => $apkDownloadUrl,
            'release_notes' => Setting::getValue('mobile_release_notes', 'Pembaruan fitur otomatis serta sinkronisasi program dan berita langsung dari dashboard admin DSRP.'),
            'server_time' => now()->toIso8601String(),
        ];
    }
}
