<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenancePlanVehicleSetting extends Model
{
    protected $fillable = [
        'vehicle_id',
        'plan_item_id',
        'interval_km',
        'interval_months',
        'disabled',
    ];

    protected function casts(): array
    {
        return [
            'interval_km' => 'integer',
            'interval_months' => 'integer',
            'disabled' => 'boolean',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(MaintenancePlanItem::class, 'plan_item_id');
    }
}
