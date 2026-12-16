<?php

namespace App\Models;

use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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

    public function scopeCountable(Builder $query): Builder
    {
        return $query
            ->where('verification_status', '!=', self::STATUS_REJECTED)
            ->where(function (Builder $sub): void {
                $sub->where('source_channel', '!=', self::SOURCE_PUBLIC_WEB)
                    ->orWhere('verification_status', self::STATUS_VERIFIED);
            });
    }

    public function isCountable(): bool
    {
        if ($this->verification_status === self::STATUS_REJECTED) {
            return false;
        }

        if ($this->source_channel === self::SOURCE_PUBLIC_WEB) {
            return $this->verification_status === self::STATUS_VERIFIED;
        }

        return true;
    }

    public function isLockedForRelawan(): bool
    {
        return $this->source_channel === self::SOURCE_PUBLIC_WEB
            || ($this->verification_status === self::STATUS_VERIFIED && $this->verified_by !== null);
    }

    public function verificationCode(): string
    {
        $payload = "dsrp-invoice-v1|{$this->id}|{$this->invoice_number}|{$this->total_amount}";

        return substr(hash_hmac('sha256', $payload, (string) config('app.key')), 0, 16);
    }

    public function hasValidVerificationCode(?string $code): bool
    {
        if (! is_string($code) || trim($code) === '') {
            return false;
        }

        return hash_equals($this->verificationCode(), strtolower(trim($code)));
    }

    public function verificationUrl(): string
    {
        return route('public.donations.verify', [
            'invoiceNumber' => $this->invoice_number,
            'kode' => $this->verificationCode(),
        ]);
    }
}
