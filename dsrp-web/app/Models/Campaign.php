<?php

namespace App\Models;

use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'title',
    'slug',
    'donation_package_id',
    'summary',
    'content',
    'cover_image',
    'target_amount',
    'collected_amount',
    'start_date',
    'end_date',
    'is_featured',
    'is_active',
    'created_by',
])]
class Campaign extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'target_amount' => 'integer',
            'collected_amount' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function donationPackage(): BelongsTo
    {
        return $this->belongsTo(DonationPackage::class, 'donation_package_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class, 'campaign_id');
    }

    public function progressPercentage(): float
    {
        if ($this->target_amount <= 0) {
            return 0.0;
        }

        return round(min(100, ($this->collected_amount / $this->target_amount) * 100), 1);
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        return MediaUrl::resolve($this->cover_image);
    }
}
