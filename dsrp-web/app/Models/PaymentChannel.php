<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'code', 'account_number', 'account_name', 'is_pending_status', 'is_active', 'sort_order'])]
class PaymentChannel extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_pending_status' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class, 'payment_channel_id');
    }
}
