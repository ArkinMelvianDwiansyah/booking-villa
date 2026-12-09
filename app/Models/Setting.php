<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    public const ALL_CACHE_KEY = 'settings:all_v1';

    protected $fillable = [
        'key',
        'value',
        'is_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
        ];
    }

    /**
     * Memuat seluruh pengaturan dalam satu entri cache terpadu agar tidak memicu query N+1.
     *
     * @return array<string, mixed>
     */
    public static function allCached(): array
    {
        return Cache::remember(self::ALL_CACHE_KEY, now()->addMinutes(30), function (): array {
            $rows = static::query()->get(['key', 'value', 'is_encrypted']);
            $map = [];

            foreach ($rows as $row) {
                $value = $row->value;
                if ($row->is_encrypted && $value !== null && $value !== '') {
                    try {
                        $value = Crypt::decryptString($value);
                    } catch (\Throwable) {
                        $value = null;
                    }
                }
                $map[$row->key] = $value;
            }

            return $map;
        });
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = static::allCached();

        if (! array_key_exists($key, $all) || $all[$key] === null) {
            return $default;
        }

        return $all[$key];
    }

    public static function setValue(string $key, mixed $value, bool $encrypted = false): self
    {
        $stored = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : ($value === null ? null : (string) $value);

        if ($encrypted && $stored !== null && $stored !== '') {
            $stored = Crypt::encryptString($stored);
        }

        $setting = static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $stored, 'is_encrypted' => $encrypted]
        );

        Cache::forget(self::ALL_CACHE_KEY);
        Cache::forget("setting:{$key}");
        if (app()->bound('request')) {
            request()->attributes->remove('public.site_payload');
        }

        return $setting;
    }
}
