<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenancePlanItem extends Model
{
    protected $fillable = [
        'vehicle_id',
        'name',
        'description',
        'interval_km',
        'interval_months',
        'active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'interval_km' => 'integer',
            'interval_months' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(MaintenancePlanVehicleSetting::class, 'plan_item_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(MaintenancePlanRecord::class, 'plan_item_id');
    }

    public function scopeGeneral(Builder $query): Builder
    {
        return $query->whereNull('vehicle_id');
    }

    public function isGeneral(): bool
    {
        return $this->vehicle_id === null;
    }

    public static function intervalLabel(?int $km, ?int $months): string
    {
        $parts = [];
        if ($km) {
            $parts[] = number_format($km, 0, ',', '.').' km';
        }
        if ($months) {
            $parts[] = $months === 1 ? '1 mes' : $months.' meses';
        }

        return $parts ? 'Cada '.implode(' o ', $parts) : 'Sin intervalo';
    }
}
