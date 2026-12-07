<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Request;

#[Fillable(['user_id', 'username', 'action', 'description', 'ip_address', 'logged_at'])]
class ActivityLog extends Model
{
    protected function casts(): array
    {
        return [
            'logged_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function record(?User $user, string $action, string $description): self
    {
        return static::query()->create([
            'user_id' => $user?->id,
            'username' => $user?->name ?? 'System',
            'action' => $action,
            'description' => $description,
            'ip_address' => Request::ip(),
            'logged_at' => now(),
        ]);
    }
}
