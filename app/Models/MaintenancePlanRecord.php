<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenancePlanRecord extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'vehicle_id',
        'plan_item_id',
        'done_on',
        'mileage',
        'maintenance_id',
        'recorded_by',
        'notes',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'done_on' => 'date',
            'mileage' => 'decimal:2',
            'created_at' => 'datetime',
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

    public function maintenance(): BelongsTo
    {
        return $this->belongsTo(Maintenance::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
