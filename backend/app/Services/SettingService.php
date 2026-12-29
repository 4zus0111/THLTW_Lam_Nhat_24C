<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingService
{
    private const CACHE_KEY = 'settings.all';

    private const DEFAULTS = [
        'shipping_fee' => 30000,
        'free_shipping_threshold' => 5000000,
        'low_stock_threshold' => 5,
        'bank_code' => '',
        'bank_account_number' => '',
        'bank_account_name' => '',
        'bank_transfer_note_prefix' => 'TECHSTORE',
    ];

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return Cache::remember(
            self::CACHE_KEY,
            now()->addMinutes(5),
            fn (): array => Setting::query()->pluck('value', 'key')->all(),
        );
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $settings = $this->all();

        if (array_key_exists($key, $settings) && $settings[$key] !== null && $settings[$key] !== '') {
            return $settings[$key];
        }

        return $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public function getInt(string $key, ?int $default = null): int
    {
        $value = $this->get($key, $default);

        return is_numeric($value) ? (int) $value : (int) ($default ?? self::DEFAULTS[$key] ?? 0);
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
