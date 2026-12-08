<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * @param  array<string, string>  $attributes
     */
    public static function store(string $key, ?string $value, array $attributes = []): void
    {
        self::query()->updateOrCreate(['key' => $key], ['value' => $value] + $attributes);
    }

    public static function valueFor(string $key): ?string
    {
        $setting = self::query()->where('key', $key)->first();

        return $setting?->value;
    }
}
