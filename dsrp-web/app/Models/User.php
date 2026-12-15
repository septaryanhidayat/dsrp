<?php

namespace App\Models;

use App\Support\MediaUrl;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'email',
    'password',
    'role',
    'phone',
    'profile_photo_path',
    'personal_target',
    'halaqah_id',
    'is_active',
    'wp_user_id',
    'volunteer_code',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_PEMBINA = 'pembina';
    public const ROLE_RELAWAN = 'relawan';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'personal_target' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPembina(): bool
    {
        return $this->role === self::ROLE_PEMBINA || $this->managedHalaqahs()->exists();
    }

    public function halaqah(): BelongsTo
    {
        return $this->belongsTo(Halaqah::class, 'halaqah_id');
    }

    public function managedHalaqahs(): HasMany
    {
        return $this->hasMany(Halaqah::class, 'pembina_id');
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class, 'user_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'user_id');
    }

    public function getProfilePhotoUrlAttribute(): ?string
    {
        return MediaUrl::resolve($this->profile_photo_path);
    }

    public function displayVolunteerCode(): string
    {
        $code = trim((string) $this->volunteer_code);
        if ($code !== '') {
            return str_starts_with(strtoupper($code), 'ID ') ? substr($code, 3) : $code;
        }

        return $this->wp_user_id
            ? ('DS-' . $this->wp_user_id)
            : ('DSRP-' . str_pad((string) $this->id, 3, '0', STR_PAD_LEFT));
    }

    public static function findForLogin(string $identifier): ?self
    {
        $raw = trim($identifier);
        if ($raw === '') {
            return null;
        }

        if (str_contains($raw, '@')) {
            return self::query()
                ->with('halaqah:id,name')
                ->whereRaw('LOWER(email) = ?', [strtolower($raw)])
                ->first();
        }

        $normalized = trim((string) (preg_replace('/^(id|kode)[\s:\-#]+/i', '', $raw) ?? $raw));
        $normalized = ltrim($normalized, '#');
        if ($normalized === '') {
            return null;
        }

        $upper = strtoupper($normalized);

        $byCode = self::query()
            ->with('halaqah:id,name')
            ->whereNotNull('volunteer_code')
            ->where(function ($query) use ($upper): void {
                $query->whereRaw('UPPER(TRIM(volunteer_code)) = ?', [$upper])
                    ->orWhereRaw('UPPER(TRIM(volunteer_code)) = ?', ['ID ' . $upper]);
            })
            ->first();

        if ($byCode) {
            return $byCode;
        }

        if (preg_match('/^DS-(\d+)$/', $upper, $matches)) {
            return self::query()
                ->with('halaqah:id,name')
                ->where('wp_user_id', (int) $matches[1])
                ->first();
        }

        if (preg_match('/^DSRP-0*(\d+)$/', $upper, $matches)) {
            return self::query()
                ->with('halaqah:id,name')
                ->where('id', (int) $matches[1])
                ->first();
        }

        return null;
    }
}
