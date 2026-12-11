<?php

namespace App\Models;

use App\Notifications\MaintenanceSupportTechnicianNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Maintenance extends Model
{
    use SoftDeletes;

    public const PRIORITIES = [
        'alta' => 'Alta',
        'media' => 'Media',
        'baja' => 'Baja',
    ];

    public const OPEN_STATUSES = [
        'recien_ingresado',
        'en_reparacion',
        'pendiente_repuestos',
        'pendiente_decision',
        'scheduled',
        'in_progress',
        'pending_approval',
    ];

    public const FINISHED_STATUSES = [
        'terminado',
        'completed',
    ];

    public const CLOSED_STATUSES = [
        'terminado',
        'completed',
        'cancelled',
        'dado_de_baja',
    ];

    /** Estados a los que puede volver el trabajo cuando se decide reparar. */
    public const REPAIR_STATUSES = [
        'pendiente_repuestos' => 'Pendiente Repuestos',
        'en_reparacion' => 'En reparación',
    ];

    protected $fillable = [
        'vehicle_id',
        'type',
        'priority',
        'status',
        'scheduled_date',
        'start_date',
        'end_date',
        'mileage_at_maintenance',
        'hours_at_maintenance',
        'entry_reason',
        'work_description',
        'initial_diagnosis',
        'work_performed',
        'parts_cost',
        'labor_cost',
        'total_cost',
        'hours_worked',
        'workshop_supplier',
        'responsible_technician_id',
        'assigned_driver_id',
        'created_by',
        'observations',
        'evidence_invoice_path',
        'evidence_photo_path',
        'approved_by_id',
        'approved_at',
        'closed_at',
        'closed_by',
        'reopened_at',
        'reopen_reason',
        'decision_reason',
        'estimated_repair_cost',
        'decision_requested_at',
        'decision_requested_by',
        'decision',
        'decision_notes',
        'decided_at',
        'decided_by',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'approved_at' => 'datetime',
            'closed_at' => 'datetime',
            'reopened_at' => 'datetime',
            'decision_requested_at' => 'datetime',
            'decided_at' => 'datetime',
            'estimated_repair_cost' => 'integer',
            'mileage_at_maintenance' => 'decimal:2',
            'hours_at_maintenance' => 'decimal:2',
            'hours_worked' => 'decimal:2',
            'parts_cost' => 'integer',
            'labor_cost' => 'integer',
            'total_cost' => 'integer',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function responsibleTechnician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_technician_id');
    }

    public function supportTechnicians(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'maintenance_support_technicians')
            ->withPivot('added_by', 'created_at');
    }

    public function allowsTechnician(User $user): bool
    {
        if ((int) $this->responsible_technician_id === (int) $user->id) {
            return true;
        }

        if (! Schema::hasTable('maintenance_support_technicians')) {
            return false;
        }

        if ($this->relationLoaded('supportTechnicians')) {
            return $this->supportTechnicians->contains(
                fn (User $tech) => (int) $tech->id === (int) $user->id
            );
        }

        return $this->supportTechnicians()->whereKey($user->id)->exists();
    }

    /**
     * @param  array<int|string>  $userIds
     * @return array{added: list<int>, removed: list<int>}
     */
    public function syncSupportTechnicians(array $userIds, ?int $addedBy = null): array
    {
        if (! Schema::hasTable('maintenance_support_technicians')) {
            return ['added' => [], 'removed' => []];
        }

        $ids = collect($userIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0 && $id !== (int) $this->responsible_technician_id)
            ->unique()
            ->values();

        $existing = $this->supportTechnicians()->pluck('users.id')->map(fn ($id) => (int) $id);
        $added = $ids->diff($existing)->values();
        $removed = $existing->diff($ids)->values();

        if ($removed->isNotEmpty()) {
            $this->supportTechnicians()->detach($removed->all());
        }

        if ($added->isNotEmpty()) {
            $attach = [];
            foreach ($added as $id) {
                $attach[$id] = [
                    'added_by' => $addedBy,
                    'created_at' => now(),
                ];
            }
            $this->supportTechnicians()->attach($attach);
        }

        $this->unsetRelation('supportTechnicians');

        return [
            'added' => $added->all(),
            'removed' => $removed->all(),
        ];
    }

    /** @param  list<int>  $userIds */
    public function notifyNewSupportTechnicians(array $userIds): void
    {
        if ($userIds === [] || $this->isClosed()) {
            return;
        }

        $this->loadMissing('vehicle', 'responsibleTechnician');

        User::query()
            ->whereIn('id', $userIds)
            ->where('active', true)
            ->get()
            ->each(fn (User $user) => $user->notify(new MaintenanceSupportTechnicianNotification($this)));
    }

    public function assignedDriver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'assigned_driver_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function spareParts(): BelongsToMany
    {
        return $this->belongsToMany(SparePart::class, 'maintenance_spare_parts')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function maintenanceSpareParts(): HasMany
    {
        return $this->hasMany(MaintenanceSparePart::class);
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(MaintenancePurchaseItem::class);
    }

    public function checklistCompletions(): HasMany
    {
        return $this->hasMany(MaintenanceChecklistCompletion::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MaintenanceAttachment::class)->orderBy('id');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function decisionRequestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decision_requested_by');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isPendingDecision(): bool
    {
        return $this->status === 'pendiente_decision';
    }

    public function priorityLabel(): string
    {
        return self::PRIORITIES[$this->priority] ?? 'Media';
    }

    public function isClosed(): bool
    {
        return in_array($this->status, self::CLOSED_STATUSES, true);
    }

    public function statusColorClasses(): string
    {
        return match ($this->status) {
            'terminado', 'completed' => 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300',
            'en_reparacion', 'in_progress' => 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-300',
            'pendiente_repuestos' => 'bg-amber-100 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300',
            'pending_approval' => 'bg-amber-100 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300',
            'pendiente_decision' => 'bg-purple-100 dark:bg-purple-900/30 text-purple-800 dark:text-purple-300',
            'cancelled', 'dado_de_baja' => 'bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300',
            default => 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-300',
        };
    }

    public function priorityColorClasses(): string
    {
        return match ($this->priority) {
            'alta' => 'bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300',
            'baja' => 'bg-sky-100 dark:bg-sky-900/30 text-sky-800 dark:text-sky-300',
            default => 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-300',
        };
    }

    public function syncCalculatedCosts(): void
    {
        if (! Schema::hasColumn('maintenance_work_logs', 'hours')) {
            return;
        }

        $labor = 0;
        $external = 0;
        $hours = 0.0;
        foreach ($this->workLogs()->get() as $log) {
            $hours += (float) $log->hours;
            $labor += $log->laborAmount();
            $external += (int) $log->external_cost;
        }

        $purchase = 0;
        if (Schema::hasTable('maintenance_purchase_items')) {
            $purchase = (int) $this->purchaseItems()->sum('line_total');
        }

        $this->forceFill([
            'hours_worked' => $hours,
            'labor_cost' => $labor,
            'parts_cost' => $external + $purchase,
            'total_cost' => $labor + $external + $purchase,
        ])->save();
    }

    public function workLogs(): HasMany
    {
        return $this->hasMany(MaintenanceWorkLog::class)->orderBy('id');
    }

    public function latestWorkLog(): HasOne
    {
        return $this->hasOne(MaintenanceWorkLog::class)->latestOfMany();
    }

    public function waitingLabel(): ?string
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('maintenance_work_logs')) {
            return null;
        }

        $log = $this->latestWorkLog;
        if ($log === null || ! $log->isWaiting()) {
            return null;
        }

        return $log->situationLabel();
    }

    /**
     * Checklist items that apply to this maintenance's type, ordered by sort_order.
     */
    public function getChecklistItemsForMaintenance(): \Illuminate\Database\Eloquent\Collection
    {
        return MaintenanceChecklistItem::where(function ($q) {
            $q->whereNull('type')->orWhere('type', $this->type);
        })->orderBy('sort_order')->orderBy('id')->get();
    }

    /**
     * Whether all required checklist items (for this maintenance type) are completed.
     */
    public function hasRequiredChecklistCompleted(): bool
    {
        $items = $this->getChecklistItemsForMaintenance();
        $required = $items->where('is_required', true);
        if ($required->isEmpty()) {
            return true;
        }
        $completedIds = $this->checklistCompletions()->pluck('maintenance_checklist_item_id')->all();
        foreach ($required as $item) {
            if (! in_array($item->id, $completedIds, true)) {
                return false;
            }
        }
        return true;
    }

    public function isCorrective(): bool
    {
        return $this->type === 'corrective';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isPendingApproval(): bool
    {
        return $this->status === 'pending_approval';
    }

    public function requiresApprovalByCost(): bool
    {
        $threshold = (int) config('maintenance.approval_threshold', 500_000);

        return $this->total_cost > $threshold;
    }

    /**
     * Whether the maintenance has at least one evidence file (invoice PDF or photo).
     * Required for closing corrective maintenances.
     */
    public function hasRequiredEvidence(): bool
    {
        return ! empty($this->evidence_invoice_path) || ! empty($this->evidence_photo_path);
    }

    /**
     * Process spare parts usage: create inventory movements (type use) and decrease stock.
     * Only processes pivot rows that do not yet have an InventoryMovement (idempotent).
     */
    public function processSparePartsUsage(): void
    {
        $pivots = $this->maintenanceSpareParts()->with('sparePart')->get();
        if ($pivots->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($pivots) {
            foreach ($pivots as $pivot) {
                $existing = InventoryMovement::where('reference_type', MaintenanceSparePart::class)
                    ->where('reference_id', $pivot->id)
                    ->exists();
                if ($existing) {
                    continue;
                }

                $qty = - (int) $pivot->quantity;
                $sparePartId = $pivot->spare_part_id;

                $stock = Stock::firstOrCreate(
                    ['spare_part_id' => $sparePartId],
                    ['quantity' => 0, 'min_stock' => null, 'location' => null]
                );
                $stock->increment('quantity', $qty);

                InventoryMovement::create([
                    'spare_part_id' => $sparePartId,
                    'type' => InventoryMovement::TYPE_USE,
                    'quantity' => $qty,
                    'reference_type' => MaintenanceSparePart::class,
                    'reference_id' => $pivot->id,
                    'user_id' => auth()->id(),
                    'notes' => 'Uso en mantenimiento #' . $this->id,
                    'movement_date' => $this->end_date ?? now()->toDateString(),
                ]);
            }
        });
    }
}
