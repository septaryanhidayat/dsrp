<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\DonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function __construct(private readonly DonationService $donationService)
    {
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::findForLogin($credentials['email']);

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json(['message' => 'Email / ID Relawan atau kata sandi salah.'], 422);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Akun Anda sedang dinonaktifkan oleh administrator.'], 403);
        }

        $token = $user->createToken($credentials['device_name'] ?? 'dsrp-mobile')->plainTextToken;
        ActivityLog::record($user, 'api_login', 'Login melalui aplikasi mobile');

        return response()->json([
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('halaqah:id,name');

        return response()->json(['user' => $this->formatUser($user)]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->currentAccessToken()?->delete();
        ActivityLog::record($user, 'api_logout', 'Logout dari aplikasi mobile');

        return response()->json(['message' => 'Logout berhasil.']);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'current_password' => ['required_with:password', 'nullable', 'current_password'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => array_key_exists('phone', $validated) ? $validated['phone'] : $user->phone,
        ]);

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();
        ActivityLog::record($user, 'update_profile', 'Memperbarui profil akun melalui API');
        $this->donationService->clearAggregateCache();

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'user' => $this->formatUser($user->fresh('halaqah:id,name')),
        ]);
    }

    public function uploadPhoto(Request $request): JsonResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $user = $request->user();
        if ($user->profile_photo_path && ! str_starts_with($user->profile_photo_path, 'http') && ! str_starts_with($user->profile_photo_path, 'images/')) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $path = $request->file('photo')->store('avatars', 'public');
        $user->update(['profile_photo_path' => $path]);
        ActivityLog::record($user, 'update_profile_photo', 'Mengganti foto profil melalui API');
        $this->donationService->clearAggregateCache();

        return response()->json([
            'message' => 'Foto profil diperbarui.',
            'user' => $this->formatUser($user->fresh('halaqah:id,name')),
        ]);
    }

    public function deletePhoto(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->profile_photo_path && ! str_starts_with($user->profile_photo_path, 'http') && ! str_starts_with($user->profile_photo_path, 'images/')) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $user->update(['profile_photo_path' => null]);
        ActivityLog::record($user, 'delete_profile_photo', 'Menghapus foto profil melalui API');
        $this->donationService->clearAggregateCache();

        return response()->json([
            'message' => 'Foto profil dihapus.',
            'user' => $this->formatUser($user->fresh('halaqah:id,name')),
        ]);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'volunteer_code' => $user->displayVolunteerCode(),
            'email' => $user->email,
            'role' => $user->role,
            'is_pembina' => $user->isPembina(),
            'phone' => $user->phone,
            'personal_target' => $user->personal_target,
            'halaqah_id' => $user->halaqah_id,
            'halaqah_name' => $user->halaqah?->name,
            'profile_photo_url' => $user->profile_photo_url,
        ];
    }
}
