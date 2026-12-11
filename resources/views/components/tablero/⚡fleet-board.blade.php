<?php

use App\Models\Maintenance;
use App\Models\MaintenanceAttachment;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Notifications\MaintenanceAssignedToTechnicianNotification;
use App\Notifications\MaintenanceCreatedSupervisorNotification;
use App\Services\AuditService;
use App\Services\FleetBoardService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public const MOVER_ROLES = ["administrator", "supervisor", "administrativo"];

    public ?int $vehicleId = null;
    public string $vehiclePlate = "";
    public string $type = "corrective";
    public string $priority = "media";
    public string $scheduled_date = "";
    public string $entry_reason = "";
    public string $work_description = "";
    public $responsible_technician_id = "";
    public array $problemMedia = [];

    public function openRequest(int $vehicleId): void
    {
        $this->assertCanMove();
        $vehicle = Vehicle::query()->whereNotIn("status", ["inactive", "decommissioned"])->find($vehicleId);
        if (! $vehicle) {
            $this->alert("Ese vehículo ya no está disponible.");
            return;
        }
        if ($vehicle->maintenances()->whereIn("status", Maintenance::OPEN_STATUSES)->exists()) {
            $this->alert("El vehículo {$vehicle->license_plate} ya tiene un mantenimiento abierto.");
            return;
        }

        $this->resetForm();
        $this->vehicleId = $vehicle->id;
        $this->vehiclePlate = (string) $vehicle->license_plate;
    }

    public function closeRequest(): void
    {
        $this->resetForm();
    }

    public function save(): void
    {
        $this->assertCanMove();
        if (! $this->vehicleId) {
            return;
        }

        $technicianIds = User::role("technician")->where("active", true)->pluck("id")->all();
        $this->validate([
            "type" => ["required", "in:preventive,corrective,inspection"],
            "priority" => ["required", Rule::in(array_keys(Maintenance::PRIORITIES))],
            "scheduled_date" => ["required", "date"],
            "entry_reason" => ["required", "string", "max:2000"],
            "work_description" => ["required", "string", "max:5000"],
            "responsible_technician_id" => ["required", Rule::in($technicianIds !== [] ? $technicianIds : [-1])],
            "problemMedia" => ["array", "max:6"],
            "problemMedia.*" => ["file", "mimes:jpg,jpeg,png,webp,mp4,mov,webm", "max:20480"],
        ], [
            "entry_reason.required" => "Escribe el motivo del ingreso.",
            "work_description.required" => "Escribe qué hay que revisar o hacer.",
            "responsible_technician_id.required" => "Elige el mecánico responsable.",
            "responsible_technician_id.in" => "Elige un mecánico activo.",
            "scheduled_date.required" => "Indica la fecha.",
        ]);

        $vehicle = Vehicle::find($this->vehicleId);
        if (! $vehicle || $vehicle->maintenances()->whereIn("status", Maintenance::OPEN_STATUSES)->exists()) {
            $this->resetForm();
            $this->alert("El vehículo ya tiene un mantenimiento abierto.");
            return;
        }

        $data = [
            "vehicle_id" => $vehicle->id,
            "type" => $this->type,
            "priority" => $this->priority,
            "status" => "recien_ingresado",
            "scheduled_date" => $this->scheduled_date,
            "entry_reason" => trim($this->entry_reason),
            "work_description" => trim($this->work_description),
            "responsible_technician_id" => (int) $this->responsible_technician_id,
        ];
        if (Schema::hasColumn("maintenances", "created_by")) {
            $data["created_by"] = auth()->id();
        }

        $maintenance = Maintenance::create($data);
        $maintenance->load("vehicle", "responsibleTechnician");
        $this->storeProblemMedia($maintenance);

        app(AuditService::class)->log(
            "create_maintenance",
            "Maintenance",
            $maintenance->id,
            "Mantenimiento #{$maintenance->id} creado desde el tablero (vehículo: {$vehicle->license_plate})",
            null,
            $maintenance->only(array_keys($data))
        );

        $tech = $maintenance->responsibleTechnician;
        if ($tech && ($tech->active ?? true)) {
            $tech->notify(new MaintenanceAssignedToTechnicianNotification($maintenance));
        }
        User::role("supervisor")->where("active", true)->get()
            ->each(fn (User $user) => $user->notify(new MaintenanceCreatedSupervisorNotification($maintenance)));

        $this->resetForm();
        $message = json_encode("Mantenimiento #{$maintenance->id} creado. {$vehicle->license_plate} quedó en el taller.");
        $this->js("if (typeof swalSuccess === 'function') { swalSuccess({$message}); }");
    }

    private function storeProblemMedia(Maintenance $maintenance): void
    {
        if (! Schema::hasTable("maintenance_attachments") || $this->problemMedia === []) {
            return;
        }

        foreach ($this->problemMedia as $file) {
            $mime = (string) $file->getMimeType();
            MaintenanceAttachment::create([
                "maintenance_id" => $maintenance->id,
                "user_id" => auth()->id(),
                "path" => $file->store("maintenances/".$maintenance->id."/problema", "public"),
                "original_name" => $file->getClientOriginalName(),
                "mime" => $mime,
                "kind" => str_starts_with($mime, "video/") ? "video" : "image",
                "created_at" => now(),
            ]);
        }
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->vehicleId = null;
        $this->vehiclePlate = "";
        $this->type = "corrective";
        $this->priority = "media";
        $this->scheduled_date = now()->toDateString();
        $this->entry_reason = "";
        $this->work_description = "";
        $this->responsible_technician_id = "";
        $this->problemMedia = [];
    }

    private function canMove(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(self::MOVER_ROLES);
    }

    private function assertCanMove(): void
    {
        abort_unless($this->canMove(), 403, "Solo administración o supervisión puede enviar vehículos al taller.");
    }

    private function alert(string $text): void
    {
        $encoded = json_encode($text);
        $this->js("if (typeof swalError === 'function') { swalError({$encoded}); }");
    }

    public function render()
    {
        $cards = app(FleetBoardService::class)->cards();

        return $this->view([
            "cards" => $cards,
            "operating" => $cards->where("zone", "operacion")
                ->sortBy(fn ($card) => [array_search($card["type"], array_keys(VehicleCategory::BOARD_TYPES), true), ["rojo" => 0, "amarillo" => 1, "verde" => 2][$card["color"]], $card["plate"]])
                ->groupBy("type"),
            "workshop" => $cards->where("zone", "taller")->sortByDesc(fn ($card) => $card["maintenance"]["days"] ?? 0)->groupBy("column"),
            "counts" => $cards->countBy("color"),
            "canMove" => $this->canMove(),
            "technicians" => $this->vehicleId
                ? User::role("technician")->where("active", true)->orderBy("name")->get()
                : collect(),
        ]);
    }
};
?>

@php
    $colorLabels = ['verde' => 'Operativo', 'amarillo' => 'Operativo con aviso', 'rojo' => 'Fuera de servicio'];
    $field = 'w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white';
@endphp
<div class="fleet-board" data-fleet-board data-editable="{{ $canMove ? '1' : '0' }}" @if(! $vehicleId) wire:poll.30s @endif>
    <div class="fleet-legend">
        @foreach($colorLabels as $color => $label)
        <span class="fleet-legend-item"><span class="fleet-dot fleet-dot--{{ $color }}"></span>{{ $label }}: <strong>{{ $counts[$color] ?? 0 }}</strong></span>
        @endforeach
        <span class="fleet-legend-hint">
            @if($canMove)
                Arrastra un vehículo al taller para pedir su mantenimiento.
            @else
                Toca un vehículo para ver su ficha o su mantenimiento.
            @endif
        </span>
    </div>

    <section class="fleet-workshop" data-drop-workshop>
        <header class="fleet-zone-head">
            <h2>Taller</h2>
            <span>{{ $cards->where('zone', 'taller')->count() }} vehículos</span>
        </header>
        <div class="fleet-columns">
            @foreach(\App\Services\FleetBoardService::COLUMNS as $key => $title)
            <div class="fleet-column">
                <h3>{{ $title }} <span>{{ ($workshop[$key] ?? collect())->count() }}</span></h3>
                <div class="fleet-column-body">
                    @forelse($workshop[$key] ?? [] as $card)
                    <a href="{{ route('mantenimientos.show', $card['maintenance']['id']) }}" class="fleet-card fleet-card--{{ $card['color'] }}" wire:key="w-{{ $card['id'] }}" title="{{ implode("\n", $card['reasons']) }}">
                        @include('tablero.partials.vehicle-icon', ['type' => $card['type'], 'color' => $card['color']])
                        <span class="fleet-plate">{{ $card['plate'] }}</span>
                        <span class="fleet-meta">{{ $card['maintenance']['technician'] ?: 'Sin mecánico' }}</span>
                        <span class="fleet-meta">
                            {{ $card['maintenance']['days'] === 0 ? 'Hoy' : $card['maintenance']['days'].' '.($card['maintenance']['days'] === 1 ? 'día' : 'días') }}
                            · {{ $card['maintenance']['priority'] }}
                            @if($card['maintenance']['open_count'] > 1)
                                · {{ $card['maintenance']['open_count'] }} abiertos
                            @endif
                        </span>
                    </a>
                    @empty
                    <p class="fleet-empty">—</p>
                    @endforelse
                </div>
            </div>
            @endforeach
        </div>
        @if($canMove)
        <p class="fleet-drop-hint">Suelta aquí un vehículo para pedir su mantenimiento</p>
        @endif
    </section>

    <section class="fleet-operating">
        <header class="fleet-zone-head">
            <h2>En operación</h2>
            <span>{{ $cards->where('zone', 'operacion')->count() }} vehículos</span>
        </header>
        @forelse($operating as $type => $group)
        <h3 class="fleet-group-title">{{ \App\Models\VehicleCategory::BOARD_TYPES[$type] ?? $type }} <span>{{ $group->count() }}</span></h3>
        <div class="fleet-grid">
            @foreach($group as $card)
            <a href="{{ route('vehiculos.show', $card['id']) }}" class="fleet-card fleet-card--{{ $card['color'] }} {{ $canMove ? 'is-draggable' : '' }}" data-vehicle="{{ $card['id'] }}" wire:key="o-{{ $card['id'] }}" title="{{ $card['reasons'] ? implode("\n", $card['reasons']) : 'Sin avisos' }}">
                @include('tablero.partials.vehicle-icon', ['type' => $card['type'], 'color' => $card['color']])
                <span class="fleet-plate">{{ $card['plate'] }}</span>
                <span class="fleet-meta">{{ $card['label'] }}</span>
                @if($card['reasons'])
                <span class="fleet-meta fleet-reason">{{ $card['reasons'][0] }}@if(count($card['reasons']) > 1) (+{{ count($card['reasons']) - 1 }})@endif</span>
                @endif
            </a>
            @endforeach
        </div>
        @empty
        <p class="fleet-empty">No hay vehículos en operación.</p>
        @endforelse
    </section>

    @if($vehicleId)
    <div class="fleet-modal" role="dialog" aria-modal="true" aria-labelledby="fleet-modal-title">
        <div class="fleet-modal-backdrop" wire:click="closeRequest"></div>
        <form wire:submit="save" class="fleet-modal-panel bg-white dark:bg-gray-800 space-y-3">
            <div>
                <h2 id="fleet-modal-title" class="text-xl font-bold text-gray-900 dark:text-white">Enviar al taller: {{ $vehiclePlate }}</h2>
                <p class="text-sm text-gray-600 dark:text-gray-400">Se crea el mantenimiento como Recién ingresado y se avisa al mecánico y a los supervisores.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label for="fb-type" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tipo</label>
                    <select id="fb-type" wire:model="type" class="{{ $field }}">
                        @foreach(['corrective', 'preventive', 'inspection'] as $value)
                        <option value="{{ $value }}">{{ __('mantenimiento.types.'.$value, [], 'es') }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="fb-priority" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Prioridad</label>
                    <select id="fb-priority" wire:model="priority" class="{{ $field }}">
                        @foreach(\App\Models\Maintenance::PRIORITIES as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="fb-date" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Fecha</label>
                    <input id="fb-date" type="date" wire:model="scheduled_date" class="{{ $field }}">
                    @error('scheduled_date')<p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label for="fb-tech" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Mecánico responsable <span class="text-red-600">*</span></label>
                <select id="fb-tech" wire:model="responsible_technician_id" class="{{ $field }}">
                    <option value="">Elige un mecánico</option>
                    @foreach($technicians as $tech)
                    <option value="{{ $tech->id }}">{{ $tech->displayName() }}</option>
                    @endforeach
                </select>
                @error('responsible_technician_id')<p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="fb-reason" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Motivo del ingreso <span class="text-red-600">*</span></label>
                <textarea id="fb-reason" wire:model="entry_reason" rows="2" maxlength="2000" placeholder="Por ejemplo: ruido al pasar los cambios." class="{{ $field }}"></textarea>
                @error('entry_reason')<p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="fb-description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Qué hay que revisar o hacer <span class="text-red-600">*</span></label>
                <textarea id="fb-description" wire:model="work_description" rows="3" maxlength="5000" placeholder="Por ejemplo: revisar caja de cambios y embrague." class="{{ $field }}"></textarea>
                @error('work_description')<p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="fb-media" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Fotos o videos del problema (opcional)</label>
                <input id="fb-media" type="file" wire:model="problemMedia" multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm" class="{{ $field }}">
                <p wire:loading wire:target="problemMedia" class="text-xs text-gray-500 dark:text-gray-400">Subiendo archivos…</p>
                @error('problemMedia')<p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                @error('problemMedia.*')<p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div class="flex flex-wrap justify-end gap-2">
                <button type="button" wire:click="closeRequest" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm text-gray-700 dark:text-gray-300">Cancelar</button>
                <button type="submit" wire:loading.attr="disabled" wire:target="save,problemMedia" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg">Enviar al taller</button>
            </div>
        </form>
    </div>
    @endif
</div>
