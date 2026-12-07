<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Throwable;

#[Fillable(['group', 'key', 'value', 'is_encrypted', 'description'])]
class Setting extends Model
{
    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
        ];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $cacheKey = "setting.v2.{$key}";

        $fetchRaw = static function () use ($key): array {
            $row = static::query()->where('key', $key)->first(['value', 'is_encrypted']);

            return $row ? [
                'found' => true,
                'value' => $row->value,
                'is_encrypted' => (bool) $row->is_encrypted,
            ] : ['found' => false, 'value' => null, 'is_encrypted' => false];
        };

        try {
            $record = Cache::remember($cacheKey, 300, $fetchRaw);
            if (! is_array($record)) {
                Cache::forget($cacheKey);
                $record = $fetchRaw();
            }
        } catch (Throwable) {
            $record = $fetchRaw();
        }

        if (! ($record['found'] ?? false) || $record['value'] === null || $record['value'] === '') {
            return $default;
        }

        if (! empty($record['is_encrypted'])) {
            try {
                return Crypt::decryptString((string) $record['value']);
            } catch (Throwable) {
                return $default;
            }
        }

        return $record['value'];
    }

    public static function setValue(
        string $key,
        mixed $value,
        string $group = 'general',
        bool $encrypt = false,
        ?string $description = null
    ): self {
        $stored = $value;
        if ($encrypt && $value !== null && $value !== '') {
            $stored = Crypt::encryptString((string) $value);
        }

        $payload = [
            'group' => $group,
            'value' => $stored !== null ? (string) $stored : null,
            'is_encrypted' => $encrypt,
        ];

        if ($description !== null) {
            $payload['description'] = $description;
        }

        $setting = static::query()->updateOrCreate(['key' => $key], $payload);
        Cache::forget("setting.{$key}");
        Cache::forget("setting.v2.{$key}");

        return $setting;
    }

    public static function hasEncryptedValue(string $key): bool
    {
        $val = static::getValue($key);

        return is_string($val) && $val !== '';
    }
}
