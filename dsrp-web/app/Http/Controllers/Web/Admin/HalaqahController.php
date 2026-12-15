<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Halaqah;
use App\Models\User;
use App\Services\DonationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HalaqahController extends Controller
{
    public function __construct(private readonly DonationService $donationService)
    {
    }

    public function index(Request $request): View
    {
        $editId = $request->integer('edit_group');

        return view('admin.halaqahs.index', [
            'halaqahs' => Halaqah::query()->with(['pembina:id,name', 'members:id,name,halaqah_id'])->orderBy('name')->get(),
            'users' => User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'role', 'halaqah_id']),
            'editHalaqah' => $editId > 0 ? Halaqah::query()->with('members:id')->find($editId) : null,
            'groupsSummary' => $this->donationService->getPembinaGroupsSummary($request->user())->keyBy('id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'pembina_id' => ['nullable', 'exists:users,id'],
            'target_amount' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['exists:users,id'],
        ]);

        $halaqah = Halaqah::query()->create([
            'name' => $validated['name'],
            'pembina_id' => $validated['pembina_id'] ?? null,
            'target_amount' => $validated['target_amount'] ?? 0,
            'description' => $validated['description'] ?? null,
        ]);

        $this->syncMembersAndPembinaRole($halaqah, $validated['member_ids'] ?? []);
        ActivityLog::record($request->user(), 'admin_create_halaqah', "Tambah Kelompok Relawan {$halaqah->name}");
        $this->donationService->clearAggregateCache();

        return redirect()->route('admin.halaqahs.index')->with('success', "Kelompok {$halaqah->name} berhasil dibuat.");
    }

    public function update(Request $request, Halaqah $halaqah): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'pembina_id' => ['nullable', 'exists:users,id'],
            'target_amount' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['exists:users,id'],
        ]);

        $previousPembinaId = $halaqah->pembina_id;

        $halaqah->update([
            'name' => $validated['name'],
            'pembina_id' => $validated['pembina_id'] ?? null,
            'target_amount' => $validated['target_amount'] ?? 0,
            'description' => $validated['description'] ?? null,
        ]);

        $this->syncMembersAndPembinaRole($halaqah, $validated['member_ids'] ?? [], $previousPembinaId);
        ActivityLog::record($request->user(), 'admin_update_halaqah', "Update Kelompok Relawan {$halaqah->name}");
        $this->donationService->clearAggregateCache();

        return redirect()->route('admin.halaqahs.index')->with('success', "Kelompok {$halaqah->name} diperbarui.");
    }

    public function destroy(Request $request, Halaqah $halaqah): RedirectResponse
    {
        $name = $halaqah->name;
        $previousPembinaId = $halaqah->pembina_id;
        User::query()->where('halaqah_id', $halaqah->id)->update(['halaqah_id' => null]);
        $halaqah->delete();
        $this->demoteOrphanedPembina($previousPembinaId);
        ActivityLog::record($request->user(), 'admin_delete_halaqah', "Hapus Kelompok Relawan {$name}");
        $this->donationService->clearAggregateCache();

        return redirect()->route('admin.halaqahs.index')->with('success', "Kelompok {$name} dihapus.");
    }

    private function syncMembersAndPembinaRole(Halaqah $halaqah, array $memberIds, ?int $previousPembinaId = null): void
    {
        if ($halaqah->pembina_id) {
            $pembina = User::query()->find($halaqah->pembina_id);
            if ($pembina && $pembina->role === User::ROLE_RELAWAN) {
                $pembina->update(['role' => User::ROLE_PEMBINA]);
            }
        }

        if ($previousPembinaId && (int) $previousPembinaId !== (int) $halaqah->pembina_id) {
            $this->demoteOrphanedPembina($previousPembinaId);
        }

        User::query()
            ->where('halaqah_id', $halaqah->id)
            ->whereNotIn('id', $memberIds)
            ->update(['halaqah_id' => null]);

        if ($memberIds !== []) {
            User::query()->whereIn('id', $memberIds)->update(['halaqah_id' => $halaqah->id]);
        }
    }

    private function demoteOrphanedPembina(?int $userId): void
    {
        if (! $userId) {
            return;
        }

        $oldPembina = User::query()->find($userId);
        if (
            $oldPembina
            && $oldPembina->role === User::ROLE_PEMBINA
            && ! Halaqah::query()->where('pembina_id', $oldPembina->id)->exists()
        ) {
            $oldPembina->update(['role' => User::ROLE_RELAWAN]);
        }
    }
}
