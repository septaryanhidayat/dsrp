<?php

namespace App\Models;

use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'title',
    'image_path',
    'link_url',
    'sort_order',
    'is_active',
])]
class HeroBanner extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getImageUrlAttribute(): ?string
    {
        return MediaUrl::resolve($this->image_path);
    }

    public function resolvedLinkUrl(): string
    {
        $link = trim((string) $this->link_url);
        if ($link === '') {
            return route('public.campaigns.index');
        }
        if (
            str_starts_with($link, 'http://')
            || str_starts_with($link, 'https://')
            || (str_starts_with($link, '/') && ! str_starts_with($link, '//'))
        ) {
            return $link;
        }

        return url('/program/' . ltrim($link, '/'));
    }
}
