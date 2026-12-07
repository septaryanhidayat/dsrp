<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'analysis_type',
    'requested_by',
    'halaqah_id',
    'donation_id',
    'model_name',
    'prompt_hash',
    'input_summary',
    'response_text',
    'response_json',
    'tokens_used',
    'status',
    'error_message',
])]
class AiAnalysisLog extends Model
{
    protected function casts(): array
    {
        return [
            'input_summary' => 'array',
            'response_json' => 'array',
            'tokens_used' => 'integer',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function halaqah(): BelongsTo
    {
        return $this->belongsTo(Halaqah::class, 'halaqah_id');
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class, 'donation_id');
    }
}
