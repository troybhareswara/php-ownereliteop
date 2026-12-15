<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Setting extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'key_name',
        'value',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $setting): void {
            if (empty($setting->id)) {
                $setting->id = 'c'.Str::lower(Str::ulid()->toBase32());
            }
        });
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = static::query()->where('key_name', $key)->first();

        return $setting ? $setting->value : $default;
    }

    public static function setValue(string $key, string $value): self
    {
        $setting = static::query()->where('key_name', $key)->first();
        if ($setting) {
            $setting->update(['value' => $value]);

            return $setting;
        }

        return static::create([
            'key_name' => $key,
            'value' => $value,
        ]);
    }

    public static function usdRate(): int
    {
        $rate = (int) static::getValue('usd_rate', config('app.usd_rate', 17500));

        return $rate > 0 ? $rate : 17500;
    }
}
