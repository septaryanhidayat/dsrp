<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Halaqah;
use App\Services\GeminiAnalysisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class AiController extends Controller
{
    public function __construct(private readonly GeminiAnalysisService $gemini)
    {
    }

    public function status(): JsonResponse
    {
        return response()->json([
            'enabled' => $this->gemini->isEnabled(),
            'model' => $this->gemini->activeModel(),
        ]);
    }

    public function analyzeProof(Request $request): JsonResponse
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
                'message' => 'Bukti transfer berhasil dianalisa AI.',
                'data' => $result,
            ]);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function volunteerCoaching(Request $request): JsonResponse
    {
        try {
            $log = $this->gemini->analyzeVolunteerCoaching(
                $request->user(),
                $request->boolean('refresh')
            );

            return response()->json([
                'model' => $log->model_name,
                'created_at' => $log->created_at,
                'analysis' => $log->response_text,
            ]);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function halaqahInsight(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'halaqah_id' => ['nullable', 'exists:halaqahs,id'],
            'days' => ['nullable', 'integer', 'min:7', 'max:365'],
            'refresh' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $halaqah = ! empty($validated['halaqah_id']) ? Halaqah::query()->find($validated['halaqah_id']) : null;

        if ($halaqah && ! $user->isAdmin() && $halaqah->pembina_id !== $user->id) {
            return response()->json(['message' => 'Anda hanya dapat menganalisa kelompok relawan binaan Anda.'], 403);
        }

        if (! $halaqah && ! $user->isAdmin()) {
            $halaqah = $user->managedHalaqahs()->first();
            if (! $halaqah) {
                return response()->json(['message' => 'Tidak ditemukan kelompok relawan binaan.'], 404);
            }
        }

        try {
            $log = $this->gemini->analyzeHalaqahAndTrends(
                $user,
                $halaqah,
                (int) ($validated['days'] ?? 30),
                (bool) ($validated['refresh'] ?? false)
            );

            return response()->json([
                'model' => $log->model_name,
                'created_at' => $log->created_at,
                'summary' => $log->input_summary,
                'analysis' => $log->response_text,
            ]);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
