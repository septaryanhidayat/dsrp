<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDonationRequest;
use App\Models\ActivityLog;
use App\Models\Donation;
use App\Models\DonationPackage;
use App\Models\Halaqah;
use App\Models\HeroBanner;
use App\Models\PaymentChannel;
use App\Services\DonationService;
use App\Services\GeminiAnalysisService;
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
        ]);
    }

    public function createDonation(): View
    {
        return view('portal.donate-form', [
            'packages' => DonationPackage::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'channels' => PaymentChannel::query()->where('is_active', true)->where('code', '!=', 'tripay')->orderBy('sort_order')->get(),
            'donation' => null,
            'adminEditMode' => false,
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
        if (! $user->isAdmin() && (int) $donation->user_id !== (int) $user->id) {
            abort(403);
        }

        return view('portal.donate-form', [
            'packages' => DonationPackage::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'channels' => PaymentChannel::query()->where('is_active', true)->where('code', '!=', 'tripay')->orderBy('sort_order')->get(),
            'donation' => $donation->load(['items', 'user']),
            'adminEditMode' => $user->isAdmin() && $request->boolean('admin_edit'),
        ]);
    }

    public function updateDonation(StoreDonationRequest $request, Donation $donation): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && (int) $donation->user_id !== (int) $user->id) {
            abort(403);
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

    public function history(Request $request): View
    {
        $donations = Donation::query()
            ->with('items')
            ->where('user_id', $request->user()->id)
            ->latest('donation_date')
            ->latest('id')
            ->paginate(15);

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
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? $user->phone,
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
            'profile_photo' => ['required', 'image', 'max:4096'],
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

        return $this->donationService->buildHalaqahReportPdf($groups)->stream('Laporan_Halaqah_DSRP.pdf');
    }

    public function pembinaAiInsight(Request $request): RedirectResponse
    {
        $halaqah = $request->filled('halaqah_id')
            ? Halaqah::query()->find($request->integer('halaqah_id'))
            : $request->user()->managedHalaqahs()->first();

        if ($halaqah && ! $request->user()->isAdmin() && $halaqah->pembina_id !== $request->user()->id) {
            abort(403);
        }

        try {
            $log = $this->gemini->analyzeHalaqahAndTrends(
                $request->user(),
                $halaqah,
                30,
                $request->boolean('refresh')
            );

            return back()->with('ai_insight', $log->response_text)->with('ai_model', $log->model_name);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
