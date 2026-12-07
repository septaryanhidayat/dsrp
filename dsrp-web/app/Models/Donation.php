<?php

namespace App\Models;

use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'invoice_number',
    'source_channel',
    'user_id',
    'relawan_name_snapshot',
    'campaign_id',
    'donation_date',
    'input_at',
    'sumber_donasi',
    'payment_channel_id',
    'payment_channel_name',
    'total_amount',
    'donor_name',
    'donor_phone',
    'donor_email',
    'notes',
    'proof_image_path',
    'verification_status',
    'verified_by',
    'verified_at',
    'tripay_reference',
    'tripay_payload',
    'ai_ocr_result',
    'wp_donation_id',
])]
class Donation extends Model
{
    use HasFactory;

    public const SOURCE_RELAWAN = 'relawan';
    public const SOURCE_PUBLIC_WEB = 'public_web';

    public const STATUS_PENDING = 'pending';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';

    protected function casts(): array
    {
        return [
            'donation_date' => 'date',
            'input_at' => 'datetime',
            'total_amount' => 'integer',
            'verified_at' => 'datetime',
            'tripay_payload' => 'array',
            'ai_ocr_result' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class, 'campaign_id');
    }

    public function paymentChannel(): BelongsTo
    {
        return $this->belongsTo(PaymentChannel::class, 'payment_channel_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DonationItem::class, 'donation_id');
    }

    public function aiAnalysisLogs(): HasMany
    {
        return $this->hasMany(AiAnalysisLog::class, 'donation_id');
    }

    public function getProofImageUrlAttribute(): ?string
    {
        return MediaUrl::resolve($this->proof_image_path);
    }

    public function getItemSummaryAttribute(): string
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        return $items->pluck('item_name')->unique()->implode(', ');
    }
}
