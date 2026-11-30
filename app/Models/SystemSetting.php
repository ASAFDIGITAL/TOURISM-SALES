<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SystemSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        try {
            if (! Schema::hasTable('system_settings')) {
                return $default;
            }

            $val = static::query()->where('key', $key)->value('value');

            return $val !== null ? (string) $val : $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function setValue(string $key, ?string $value): void
    {
        if (! Schema::hasTable('system_settings')) {
            return;
        }

        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value],
        );
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $val = static::getValue($key);
        if ($val === null) {
            return $default;
        }

        return in_array(strtolower($val), ['1', 'true', 'yes', 'on'], true);
    }
}
