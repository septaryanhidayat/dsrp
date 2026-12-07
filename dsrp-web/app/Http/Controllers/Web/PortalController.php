<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDonationRequest;
use App\Models\Donation;
use App\Models\DonationPackage;
use App\Models\Halaqah;
use App\Models\PaymentChannel;
use App\Services\DonationService;
use App\Services\GeminiAnalysisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        ]);
    }

    public function createDonation(): View
    {
        return view('portal.donate-form', [
            'packages' => DonationPackage::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'channels' => PaymentChannel::query()->where('is_active', true)->where('code', '!=', 'tripay')->orderBy('sort_order')->get(),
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
