<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiAnalysisLog;
use App\Models\Halaqah;
use App\Services\GeminiAnalysisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class AiInsightController extends Controller
{
    public function __construct(private readonly GeminiAnalysisService $gemini)
    {
    }

    public function index(): View
    {
        return view('admin.ai.index', [
            'geminiEnabled' => $this->gemini->isEnabled(),
            'activeModel' => $this->gemini->activeModel(),
            'halaqahs' => Halaqah::query()->orderBy('name')->get(['id', 'name']),
            'logs' => AiAnalysisLog::query()
                ->with(['requester:id,name', 'halaqah:id,name', 'donation:id,invoice_number'])
                ->latest('id')
                ->paginate(12),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'halaqah_id' => ['nullable', 'exists:halaqahs,id'],
            'days' => ['required', 'integer', 'in:7,30,90'],
            'refresh' => ['nullable', 'boolean'],
        ]);

        $halaqah = ! empty($validated['halaqah_id'])
            ? Halaqah::query()->find($validated['halaqah_id'])
            : null;

        try {
            $log = $this->gemini->analyzeHalaqahAndTrends(
                $request->user(),
                $halaqah,
                (int) $validated['days'],
                $request->boolean('refresh')
            );

            return back()->with('success', "Analisa AI berhasil dibuat menggunakan model {$log->model_name}.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
