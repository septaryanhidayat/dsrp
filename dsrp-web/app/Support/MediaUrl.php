<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

final class MediaUrl
{
    public static function resolve(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $trimmed = ltrim($path, '/');
        if (str_starts_with($trimmed, 'images/')) {
            return asset($trimmed);
        }

        return Storage::disk('public')->url($path);
    }
}
