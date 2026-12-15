<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Halaqah;
use App\Models\User;
use App\Services\DonationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function __construct(private readonly DonationService $donationService)
    {
    }

    public function index(Request $request): View
    {
        $users = User::query()
            ->with('halaqah:id,name')
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->string('role')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->string('search') . '%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('volunteer_code', 'like', $term));
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $editId = $request->integer('edit_user');

        return view('admin.users.index', [
            'users' => $users,
            'halaqahs' => Halaqah::query()->orderBy('name')->get(['id', 'name']),
            'editUser' => $editId > 0 ? User::query()->find($editId) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:admin,pembina,relawan'],
            'phone' => ['nullable', 'string', 'max:30'],
            'volunteer_code' => ['nullable', 'string', 'max:50'],
            'personal_target' => ['nullable', 'integer', 'min:0'],
            'halaqah_id' => ['nullable', 'exists:halaqahs,id'],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'phone' => $validated['phone'] ?? null,
            'volunteer_code' => ! empty($validated['volunteer_code']) ? trim($validated['volunteer_code']) : null,
            'personal_target' => $validated['personal_target'] ?? 2500000,
            'halaqah_id' => $validated['halaqah_id'] ?? null,
            'is_active' => true,
        ]);

        ActivityLog::record($request->user(), 'admin_create_user', "Menambah user baru {$user->name} ({$user->email})");
        $this->donationService->clearAggregateCache();

        return back()->with('success', "User {$user->name} berhasil ditambahkan.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', 'in:admin,pembina,relawan'],
            'phone' => ['nullable', 'string', 'max:30'],
            'volunteer_code' => ['nullable', 'string', 'max:50'],
            'personal_target' => ['nullable', 'integer', 'min:0'],
            'halaqah_id' => ['nullable', 'exists:halaqahs,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isActive = $request->has('is_active')
            ? $request->boolean('is_active')
            : $user->is_active;

        if ((int) $user->id === (int) $request->user()->id) {
            if (! $isActive) {
                return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }
            if ($validated['role'] !== User::ROLE_ADMIN) {
                return back()->with('error', 'Anda tidak dapat menurunkan peran akun Admin Anda sendiri.');
            }
        }

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'phone' => $validated['phone'] ?? null,
            'volunteer_code' => ! empty($validated['volunteer_code']) ? trim($validated['volunteer_code']) : null,
            'personal_target' => $validated['personal_target'] ?? 2500000,
            'halaqah_id' => $validated['halaqah_id'] ?? null,
            'is_active' => $isActive,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);
        if (! $isActive) {
            $user->tokens()->delete();
        }
        ActivityLog::record($request->user(), 'admin_update_user', "Memperbarui user {$user->name} (ID {$user->id})");
        $this->donationService->clearAggregateCache();

        return redirect()->route('admin.users.index')->with('success', "Data user {$user->name} diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $name = $user->name;
        $user->delete();
        ActivityLog::record($request->user(), 'admin_delete_user', "Menghapus user {$name}");
        $this->donationService->clearAggregateCache();

        return back()->with('success', "User {$name} dihapus.");
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        $rowIndex = 0;
        $created = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle, 1000, ',')) !== false) {
            if ($rowIndex === 0) {
                $rowIndex++;
                continue;
            }
            $rowIndex++;

            $name = trim(($row[0] ?? '') . ' ' . ($row[1] ?? ''));
            $email = trim((string) ($row[2] ?? ''));
            $password = trim((string) ($row[3] ?? 'password123'));

            if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || User::query()->where('email', $email)->exists()) {
                $skipped++;
                continue;
            }

            User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password ?: 'password123'),
                'role' => User::ROLE_RELAWAN,
                'personal_target' => 2500000,
                'is_active' => true,
            ]);
            $created++;
        }

        fclose($handle);
        ActivityLog::record($request->user(), 'admin_import_users', "Import CSV User (Sukses: {$created}, Dilewati: {$skipped})");
        $this->donationService->clearAggregateCache();

        return back()->with('success', "Import CSV selesai: {$created} user ditambahkan, {$skipped} dilewati.");
    }
}
