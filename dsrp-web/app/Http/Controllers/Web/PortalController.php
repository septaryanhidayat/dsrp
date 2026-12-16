<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDonationRequest;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\DonationPackage;
use App\Models\Halaqah;
use App\Models\HeroBanner;
use App\Models\PaymentChannel;
use App\Services\DonationService;
use App\Services\GeminiAnalysisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PortalController extends Controller
{
    public function __construct(
        private readonly DonationService $donationService,
        private readonly GeminiAnalysisService $gemini
    ) {
    }

    public function dashboard(Request $request): View
    {
        $summary = $this->donationService->getDashboardSummary($request->user());

        return view('portal.dashboard', [
            'summary' => $summary,
            'leaderboard' => $this->donationService->getLeaderboardData(),
            'heroBanners' => HeroBanner::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(),
            'campaigns' => Campaign::query()->where('is_active', true)->orderByDesc('is_featured')->orderBy('id')->limit(4)->get(),
            'articles' => Article::query()->where('status', 'published')->latest('published_at')->limit(2)->get(),
            'geminiEnabled' => $this->gemini->isEnabled(),
        ]);
    }

    public function createDonation(): View
    {
        return view('portal.donate-form', [
            'packages' => DonationPackage::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'channels' => PaymentChannel::query()->where('is_active', true)->where('code', '!=', 'tripay')->orderBy('sort_order')->get(),
            'donation' => null,
            'adminEditMode' => false,
            'geminiEnabled' => $this->gemini->isEnabled(),
        ]);
    }

    public function storeDonation(StoreDonationRequest $request): RedirectResponse
    {
        $this->donationService->saveRelawanDonation(
            $request->user(),
            $request->validated(),
            $request->file('proof_image')
        );

        return redirect()->route('portal.history')->with('success', 'Laporan donasi berhasil disimpan.');
    }

    public function editDonation(Request $request, Donation $donation): View
    {
        $user = $request->user();
        if (! $user->isAdmin() && ((int) $donation->user_id !== (int) $user->id || $donation->isLockedForRelawan())) {
            abort(403, 'Transaksi yang telah diverifikasi admin tidak dapat diubah.');
        }

        return view('portal.donate-form', [
            'packages' => DonationPackage::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'channels' => PaymentChannel::query()->where('is_active', true)->where('code', '!=', 'tripay')->orderBy('sort_order')->get(),
            'donation' => $donation->load(['items', 'user']),
            'adminEditMode' => $user->isAdmin() && $request->boolean('admin_edit'),
            'geminiEnabled' => $this->gemini->isEnabled(),
        ]);
    }

    public function updateDonation(StoreDonationRequest $request, Donation $donation): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && ((int) $donation->user_id !== (int) $user->id || $donation->isLockedForRelawan())) {
            abort(403, 'Transaksi yang telah diverifikasi admin tidak dapat diubah.');
        }

        $this->donationService->saveRelawanDonation(
            $user,
            $request->validated(),
            $request->file('proof_image'),
            $donation
        );

        if ($user->isAdmin() && $request->boolean('admin_edit')) {
            return redirect()->route('admin.rekap.index')->with('success', "Laporan donasi {$donation->invoice_number} berhasil diperbarui.");
        }

        return redirect()->route('portal.history')->with('success', "Laporan donasi {$donation->invoice_number} berhasil diperbarui.");
    }

    public function destroyDonation(Request $request, Donation $donation): RedirectResponse
    {
        $invoice = $donation->invoice_number;
        $this->donationService->deleteDonation($request->user(), $donation);

        return redirect()->route('portal.history')->with('success', "Laporan donasi {$invoice} berhasil dihapus.");
    }

    public function analyzeDraftProof(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'proof_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'expected_amount' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $result = $this->gemini->analyzeTransferProof(
                $request->user(),
                $request->file('proof_image'),
                $validated['expected_amount'] ?? null
            );

            return response()->json([
                'ok' => true,
                'message' => 'Bukti transfer berhasil dibaca.',
                'data' => $result,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function volunteerAiCoaching(Request $request): RedirectResponse
    {
        try {
            $log = $this->gemini->analyzeVolunteerCoaching(
                $request->user(),
                $request->boolean('refresh')
            );

            return back()
                ->with('ai_coaching', $log->response_text)
                ->with('ai_coaching_model', $log->model_name);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function history(Request $request): View
    {
        $donations = Donation::query()
            ->with('items')
            ->where('user_id', $request->user()->id)
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%' . trim((string) $request->input('search')) . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('donor_name', 'like', $term)
                        ->orWhere('invoice_number', 'like', $term)
                        ->orWhereHas('items', fn ($iq) => $iq->where('item_name', 'like', $term));
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('verification_status', $request->string('status')))
            ->latest('donation_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('portal.history', compact('donations'));
    }

    public function ranking(Request $request): View
    {
        return view('portal.ranking', [
            'leaderboard' => $this->donationService->getLeaderboardData(),
        ]);
    }

    public function profile(Request $request): View
    {
        $user = $request->user();
        $summary = $this->donationService->getDashboardSummary($user);

        return view('portal.profile', [
            'user' => $user,
            'stats' => $summary['user_stats'],
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'current_password' => ['required_with:password', 'nullable', 'current_password'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => array_key_exists('phone', $validated) ? $validated['phone'] : $user->phone,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);
        ActivityLog::record($user, 'update_profile', 'Memperbarui profil dan kredensial akun');
        $this->donationService->clearAggregateCache();

        return back()->with('success', 'Perubahan profil berhasil disimpan.');
    }

    public function uploadPhoto(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->validate([
            'profile_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($user->profile_photo_path && ! str_starts_with($user->profile_photo_path, 'http') && ! str_starts_with($user->profile_photo_path, 'images/')) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $path = $request->file('profile_photo')->store('profile-photos', 'public');
        $user->update(['profile_photo_path' => $path]);
        ActivityLog::record($user, 'upload_profile_photo', 'Mengunggah foto profil baru');
        $this->donationService->clearAggregateCache();

        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    public function deletePhoto(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->profile_photo_path && ! str_starts_with($user->profile_photo_path, 'http') && ! str_starts_with($user->profile_photo_path, 'images/')) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $user->update(['profile_photo_path' => null]);
        ActivityLog::record($user, 'delete_profile_photo', 'Menghapus foto profil akun');
        $this->donationService->clearAggregateCache();

        return back()->with('success', 'Foto profil telah dihapus.');
    }

    public function faq(): View
    {
        return view('portal.faq', [
            'faqs' => $this->donationService->getFaqs(),
        ]);
    }

    public function invoicePdf(Request $request, Donation $donation): Response
    {
        $user = $request->user();
        if (! $user->isAdmin() && (int) $donation->user_id !== (int) $user->id) {
            abort(403);
        }

        return $this->donationService->buildInvoicePdf($donation)->stream("Invoice_{$donation->invoice_number}.pdf");
    }

    public function pembina(Request $request): View
    {
        $user = $request->user();
        $groups = $this->donationService->getPembinaGroupsSummary($user);

        return view('portal.pembina', [
            'groups' => $groups,
            'geminiEnabled' => $this->gemini->isEnabled(),
        ]);
    }

    public function pembinaPdf(Request $request): Response
    {
        $groups = $this->donationService->getPembinaGroupsSummary($request->user());

        return $this->donationService->buildHalaqahReportPdf($groups)->stream('Laporan_Kelompok_Relawan_DSRP.pdf');
    }

    public function pembinaAiInsight(Request $request): RedirectResponse
    {
        $user = $request->user();
        $halaqah = null;

        if ($request->filled('halaqah_id')) {
            $halaqah = Halaqah::query()->findOrFail($request->integer('halaqah_id'));
        } elseif (! $user->isAdmin()) {
            $halaqah = $user->managedHalaqahs()->first();
        }

        if (! $user->isAdmin()) {
            if (! $halaqah || (int) $halaqah->pembina_id !== (int) $user->id) {
                abort(403, 'Anda hanya dapat menganalisa kelompok relawan binaan Anda.');
            }
        }

        try {
            $log = $this->gemini->analyzeHalaqahAndTrends(
                $user,
                $halaqah,
                30,
                $request->boolean('refresh')
            );

            return back()
                ->with('ai_insight', $log->response_text)
                ->with('ai_model', $log->model_name)
                ->with('ai_insight_scope', $halaqah?->name ?? 'Seluruh Kelompok DSRP');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
