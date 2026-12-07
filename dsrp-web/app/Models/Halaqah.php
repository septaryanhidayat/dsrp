<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'pembina_id', 'target_amount', 'description', 'wp_group_id'])]
class Halaqah extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'target_amount' => 'integer',
        ];
    }

    public function pembina(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembina_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(User::class, 'halaqah_id');
    }

    public function aiAnalysisLogs(): HasMany
    {
        return $this->hasMany(AiAnalysisLog::class, 'halaqah_id');
    }

    /**
     * Use explicit group target when set, otherwise sum of active member targets.
     */
    public function effectiveTarget(int $defaultMemberTarget = 2500000): int
    {
        if ($this->target_amount > 0) {
            return $this->target_amount;
        }

        $members = $this->relationLoaded('members') ? $this->members : $this->members()->get();
        if ($members->isEmpty()) {
            return $defaultMemberTarget;
        }

        return (int) $members->sum(fn (User $member) => $member->personal_target ?: $defaultMemberTarget);
    }
}
