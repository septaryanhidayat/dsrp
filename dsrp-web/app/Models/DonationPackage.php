<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'default_price', 'category', 'description', 'is_active', 'sort_order'])]
class DonationPackage extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'default_price' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function donationItems(): HasMany
    {
        return $this->hasMany(DonationItem::class, 'donation_package_id');
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class, 'donation_package_id');
    }
}
