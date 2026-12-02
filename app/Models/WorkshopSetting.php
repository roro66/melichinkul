<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class WorkshopSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'updated_by',
    ];

    public static function hourlyRate(): int
    {
        if (! Schema::hasTable('workshop_settings')) {
            return 0;
        }

        return (int) static::query()->where('key', 'hourly_labor_rate')->value('value');
    }

    public static function setHourlyRate(int $rate, ?int $userId = null): void
    {
        static::query()->updateOrCreate(
            ['key' => 'hourly_labor_rate'],
            ['value' => (string) max(0, $rate), 'updated_by' => $userId]
        );
    }
}
