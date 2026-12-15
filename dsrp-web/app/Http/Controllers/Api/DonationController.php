<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDonationRequest;
use App\Models\Donation;
use App\Services\DonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class DonationController extends Controller
{
    public function __construct(private readonly DonationService $donationService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $scopeAll = $user->isAdmin() && $request->boolean('all');

        $donations = Donation::query()
            ->with(['items', 'paymentChannel:id,name,code', 'user:id,name'])
            ->when(! $scopeAll, fn ($q) => $q->where('user_id', $user->id))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->string('search') . '%';
                $q->where(fn ($sub) => $sub
                    ->where('donor_name', 'like', $term)
                    ->orWhere('invoice_number', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('verification_status', $request->string('status')))
            ->latest('donation_date')
            ->latest('id')
            ->paginate((int) $request->integer('per_page', 15));

        $donations->getCollection()->transform(fn (Donation $d) => $this->appendComputedAttributes($d));

        return response()->json($donations);
    }

    public function store(StoreDonationRequest $request): JsonResponse
    {
        $donation = $this->donationService->saveRelawanDonation(
            $request->user(),
            $request->validated(),
            $request->file('proof_image')
        );

        return response()->json([
            'message' => 'Laporan donasi berhasil disimpan.',
            'data' => $this->appendComputedAttributes($donation),
        ], 201);
    }

    public function show(Request $request, Donation $donation): JsonResponse
    {
        $this->authorizeAccess($request, $donation);
        $donation->load(['items', 'paymentChannel', 'user:id,name']);

        return response()->json(['data' => $this->appendComputedAttributes($donation)]);
    }

    public function update(StoreDonationRequest $request, Donation $donation): JsonResponse
    {
        $this->authorizeAccess($request, $donation);

        $updated = $this->donationService->saveRelawanDonation(
            $request->user(),
            $request->validated(),
            $request->file('proof_image'),
            $donation
        );

        return response()->json([
            'message' => 'Laporan donasi berhasil diperbarui.',
            'data' => $this->appendComputedAttributes($updated),
        ]);
    }

    public function destroy(Request $request, Donation $donation): JsonResponse
    {
        $this->authorizeAccess($request, $donation);
        $this->donationService->deleteDonation($request->user(), $donation);

        return response()->json(['message' => 'Laporan donasi dihapus.']);
    }

    public function invoiceLink(Request $request, Donation $donation): JsonResponse
    {
        $this->authorizeAccess($request, $donation);

        $signedUrl = URL::temporarySignedRoute(
            'api.donations.invoice-signed',
            now()->addMinutes(15),
            ['donation' => $donation->id]
        );

        return response()->json(['url' => $signedUrl]);
    }

    public function invoicePdf(Request $request, Donation $donation): Response
    {
        if (! $request->hasValidSignature()) {
            $this->authorizeAccess($request, $donation);
        }

        $pdf = $this->donationService->buildInvoicePdf($donation);

        return $pdf->stream("Invoice_{$donation->invoice_number}.pdf");
    }

    private function authorizeAccess(Request $request, Donation $donation): void
    {
        $user = $request->user();
        if (! $user || (! $user->isAdmin() && (int) $donation->user_id !== (int) $user->id)) {
            abort(403, 'Anda tidak berhak mengakses transaksi ini.');
        }
    }

    private function appendComputedAttributes(Donation $donation): Donation
    {
        $donation->setAttribute('proof_image_url', $donation->proof_image_url);
        $donation->setAttribute('item_summary', $donation->item_summary);
        $donation->setAttribute('is_locked', $donation->isLockedForRelawan());

        return $donation;
    }
}
