<?php

namespace App\Support\Settings;

use App\Models\Setting;
use App\Support\SchemaState;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use InvalidArgumentException;
use Throwable;

class SettingsRepository
{
    /**
     * Get a setting value by 'group.key' notation.
     */
    public function get(string $key, mixed $default = null, ?int $vendorId = null, ?int $userId = null): mixed
    {
        [$group, $name] = $this->parseKey($key);
        $values = $this->group($group, $vendorId, $userId);

        return array_key_exists($name, $values) ? $values[$name] : $default;
    }

    /**
     * Load all settings in a group for a given vendor/user scope (cached).
     *
     * @return array<string, mixed>
     */
    public function group(string $group, ?int $vendorId = null, ?int $userId = null): array
    {
        try {
            if (! SchemaState::hasTable('settings')) {
                return [];
            }
        } catch (Throwable) {
            return [];
        }

        return Cache::memo()->rememberForever($this->cacheKey($group, $vendorId, $userId), function () use ($group, $vendorId, $userId): array {
            $query = Setting::query()->where('group', $group);
            $vendorId === null ? $query->whereNull('vendor_id') : $query->where('vendor_id', $vendorId);
            $userId === null ? $query->whereNull('user_id') : $query->where('user_id', $userId);

            $result = [];

            foreach ($query->get() as $setting) {
                $value = $setting->value;

                if ($setting->is_encrypted && is_string($value) && $value !== '') {
                    try {
                        $value = json_decode(Crypt::decryptString($value), true);
                    } catch (DecryptException) {
                        $value = null;
                    }
                }

                $result[$setting->key] = $value;
            }

            return $result;
        });
    }

    /**
     * Persist a setting value and invalidate its group cache.
     */
    public function set(string $key, mixed $value, ?int $vendorId = null, ?int $userId = null, bool $encrypt = false): void
    {
        [$group, $name] = $this->parseKey($key);

        $query = Setting::query()
            ->where('group', $group)
            ->where('key', $name);

        $vendorId === null ? $query->whereNull('vendor_id') : $query->where('vendor_id', $vendorId);
        $userId === null ? $query->whereNull('user_id') : $query->where('user_id', $userId);

        $setting = $query->first() ?? new Setting([
            'group' => $group,
            'key' => $name,
            'vendor_id' => $vendorId,
            'user_id' => $userId,
        ]);

        $shouldEncrypt = $encrypt || (bool) $setting->is_encrypted;

        $setting->is_encrypted = $shouldEncrypt;
        $setting->value = $shouldEncrypt
            ? Crypt::encryptString((string) json_encode($value))
            : $value;
        $setting->save();

        $this->forgetGroup($group, $vendorId, $userId);
    }

    /**
     * Clear the cached settings for a group and scope.
     */
    public function forgetGroup(string $group, ?int $vendorId = null, ?int $userId = null): void
    {
        Cache::memo()->forget($this->cacheKey($group, $vendorId, $userId));
    }

    /**
     * Parse a 'group.key' string into [group, key].
     *
     * @return array{0: string, 1: string}
     */
    protected function parseKey(string $key): array
    {
        if (! str_contains($key, '.')) {
            throw new InvalidArgumentException("Setting key [{$key}] must use 'group.key' notation.");
        }

        return explode('.', $key, 2);
    }

    protected function cacheKey(string $group, ?int $vendorId, ?int $userId): string
    {
        return sprintf('settings:%s:%s:%s', $group, $vendorId ?? 'global', $userId ?? 'global');
    }
}
