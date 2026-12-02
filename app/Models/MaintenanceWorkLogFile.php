<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceWorkLogFile extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'maintenance_work_log_id',
        'path',
        'original_name',
        'mime',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function workLog(): BelongsTo
    {
        return $this->belongsTo(MaintenanceWorkLog::class, 'maintenance_work_log_id');
    }
}
