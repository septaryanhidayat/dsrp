<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DonationPackage;
use App\Models\PaymentChannel;
use App\Models\Setting;
use App\Services\DonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DonationService $donationService)
    {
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
            'institution' => [
                'name' => Setting::getValue('institution_name', 'Dompet Sosial Robbani Peduli'),
                'address' => Setting::getValue('institution_address', ''),
                'whatsapp' => Setting::getValue('institution_whatsapp', ''),
                'bank_info' => Setting::getValue('institution_bank_info', ''),
            ],
        ]);
    }
}
