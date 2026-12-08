<?php

namespace App\Models;

use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name',
    'slug',
    'volunteer_code',
    'role_label',
    'card_image_path',
    'avatar_image_path',
    'wp_user_id',
    'sort_order',
    'is_active',
])]
class VolunteerCard extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'wp_user_id' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getCardImageUrlAttribute(): ?string
    {
        return MediaUrl::resolve($this->card_image_path);
    }

    public function getAvatarImageUrlAttribute(): ?string
    {
        return MediaUrl::resolve($this->avatar_image_path ?: $this->card_image_path);
    }

    public function formattedCode(): string
    {
        $code = trim((string) $this->volunteer_code);
        if ($code === '') {
            return $this->wp_user_id ? ('ID DS-' . $this->wp_user_id) : ('ID DSRP-' . str_pad((string) $this->id, 2, '0', STR_PAD_LEFT));
        }

        return str_starts_with(strtoupper($code), 'ID ') ? $code : ('ID ' . $code);
    }
}
