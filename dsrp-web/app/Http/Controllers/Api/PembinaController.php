<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class PembinaController extends Controller
{
    public function __construct(private readonly DonationService $donationService)
    {
    }

    public function halaqahs(Request $request): JsonResponse
    {
        $groups = $this->donationService->getPembinaGroupsSummary($request->user());

        return response()->json([
            'data' => $groups,
            'report_pdf_link' => URL::temporarySignedRoute(
                'api.pembina.halaqahs.pdf-signed',
                now()->addMinutes(15),
                ['user' => $request->user()->id]
            ),
        ]);
    }

    public function reportPdf(Request $request): Response
    {
        $user = $request->user();
        if (! $user && $request->hasValidSignature()) {
            $user = \App\Models\User::query()->findOrFail($request->integer('user'));
        }

        if (! $user || ! $user->is_active || (! $user->isAdmin() && ! $user->isPembina())) {
            abort(403);
        }

        $groups = $this->donationService->getPembinaGroupsSummary($user);

        return $this->donationService->buildHalaqahReportPdf($groups)->stream('Laporan_Kelompok_Relawan_DSRP.pdf');
    }
}
