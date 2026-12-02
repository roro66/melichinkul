<?php

use App\Models\Maintenance;
use App\Models\MaintenanceAttachment;
use App\Models\MaintenancePurchaseItem;
use App\Models\MaintenanceTemplate;
use App\Models\InventoryMovement;
use App\Models\SparePart;
use App\Models\Supplier;
use App\Models\Stock;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Notifications\MaintenanceAssignedToTechnicianNotification;
use App\Notifications\MaintenanceCreatedSupervisorNotification;
use App\Notifications\MaintenancePendingApprovalNotification;
use App\Services\AuditService;
use App\Support\OverdueMaintenancePrefill;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

new class extends Component
{
    use WithFileUploads;

    public $maintenanceId = null;
    public $template_id = "";
    public $vehicle_id = "";
    public $type = "preventive";
    public $priority = "media";
    public $status = "recien_ingresado";
    public array $problemMedia = [];
    public $scheduled_date = "";
    public $start_date = "";
    public $end_date = "";
    public $mileage_at_maintenance = "";
    public $hours_at_maintenance = "";
    public $entry_reason = "";
    public $work_description = "";
    public $work_performed = "";
    public $parts_cost = 0;
    public $labor_cost = 0;
    public $total_cost = 0;
    public $hours_worked = "";
    public $workshop_supplier = "";
    public $responsible_technician_id = "";

    /** @var list<int|string> */
    public array $support_technician_ids = [];
    public $assigned_driver_id = "";
    public $observations = "";

    public string $createdByName = "";

    public string $prefillNotice = "";
    public $evidence_invoice = null;
    public $evidence_photo = null;
    public array $purchaseItems = [];

    public bool $purchaseItemsModalOpen = false;

    public bool $quickSupplierModalOpen = false;

    public ?int $quickSupplierLineIndex = null;

    public string $quickSupplierName = "";

    public string $quickSupplierRut = "";

    public string $quickSupplierContactName = "";

    public string $quickSupplierPhone = "";

    public string $quickSupplierEmail = "";

    public bool $quickSparePartModalOpen = false;

    public ?int $quickSparePartLineIndex = null;

    public string $quickSpareCode = "";

    public string $quickSpareDescription = "";

    public string $quickSpareBrand = "";

    public string $quickSpareCategory = "spare_part";

    /** @var int|string|null */
    public $quickSpareReferencePrice = null;

    protected function rules(): array
    {
        $technicianIds = User::role("technician")
            ->where("active", true)
            ->pluck("id")
            ->all();
        $technicianRule = count($technicianIds) > 0
            ? [Rule::in($technicianIds)]
            : [Rule::in([-1])];

        return [
            "vehicle_id" => ["required", "exists:vehicles,id"],
            "type" => ["required", "string", "in:preventive,corrective,inspection"],
            "priority" => ["required", "string", "in:alta,media,baja"],
            "status" => ["nullable", "string"],
            "problemMedia" => ["array", "max:6"],
            "problemMedia.*" => ["file", "mimes:jpg,jpeg,png,webp,mp4,mov,webm", "max:20480"],
            "scheduled_date" => ["required", "date"],
            "start_date" => ["nullable", "date"],
            "end_date" => ["nullable", "date"],
            "mileage_at_maintenance" => ["nullable", "numeric", "min:0"],
            "hours_at_maintenance" => ["nullable", "numeric", "min:0"],
            "entry_reason" => ["nullable", "string"],
            "work_description" => ["required", "string"],
            "work_performed" => ["nullable", "string"],
            "parts_cost" => ["nullable", "integer", "min:0"],
            "labor_cost" => ["nullable", "integer", "min:0"],
            "total_cost" => ["nullable", "integer", "min:0"],
            "hours_worked" => ["nullable", "numeric", "min:0"],
            "workshop_supplier" => ["nullable", "string", "max:255"],
            "responsible_technician_id" => array_merge(["required"], $technicianRule),
            "support_technician_ids" => ["array"],
            "support_technician_ids.*" => array_merge(["integer"], $technicianRule),
            "assigned_driver_id" => ["nullable", "exists:drivers,id"],
            "observations" => ["nullable", "string"],
            "evidence_invoice" => ["nullable", "file", "mimes:pdf,jpg,jpeg,png", "max:10240"],
            "evidence_photo" => ["nullable", "file", "mimes:pdf,jpg,jpeg,png", "max:10240"],
            "purchaseItems" => ["array"],
            "purchaseItems.*.id" => ["nullable", "integer"],
            "purchaseItems.*.spare_part_id" => ["nullable", "exists:spare_parts,id"],
            "purchaseItems.*.product_name" => ["nullable", "string", "max:255"],
            "purchaseItems.*.supplier_name" => ["nullable", "string", "max:255"],
            "purchaseItems.*.document_number" => ["nullable", "string", "max:255"],
            "purchaseItems.*.unit_price" => ["nullable", "integer", "min:0"],
            "purchaseItems.*.quantity" => ["nullable", "integer", "min:1"],
            "purchaseItems.*.document_image" => ["nullable", "file", "mimes:pdf,jpg,jpeg,png", "max:10240"],
        ];
    }

    protected $messages = [
        "vehicle_id.required" => "El vehículo es obligatorio.",
        "work_description.required" => "La descripción del trabajo es obligatoria.",
        "scheduled_date.required" => "La fecha programada es obligatoria.",
        "responsible_technician_id.required" => "Debe asignar un técnico responsable (mecánico).",
        "responsible_technician_id.in" => "Seleccione un técnico mecánico activo.",
        "evidence_invoice.max" => "El documento no debe superar 10 MB.",
        "evidence_photo.max" => "La foto no debe superar 10 MB.",
    ];

    public function mount($id = null, $vehicleId = null, $fromAlert = null)
    {
        if ($id) {
            $maintenance = Maintenance::findOrFail($id);
            $this->maintenanceId = $maintenance->id;
            $this->vehicle_id = $maintenance->vehicle_id;
            $this->type = $maintenance->type;
            $this->priority = $maintenance->priority ?: "media";
            $this->status = $maintenance->status;
            $this->scheduled_date = $maintenance->scheduled_date?->format("Y-m-d");
            $this->start_date = $maintenance->start_date?->format("Y-m-d");
            $this->end_date = $maintenance->end_date?->format("Y-m-d");
            $this->mileage_at_maintenance = $maintenance->mileage_at_maintenance;
            $this->hours_at_maintenance = $maintenance->hours_at_maintenance;
            $this->entry_reason = $maintenance->entry_reason;
            $this->work_description = $maintenance->work_description;
            $this->work_performed = $maintenance->work_performed;
            $this->parts_cost = $maintenance->parts_cost;
            $this->labor_cost = $maintenance->labor_cost;
            $this->total_cost = $maintenance->total_cost;
            $this->hours_worked = $maintenance->hours_worked;
            $this->workshop_supplier = $maintenance->workshop_supplier;
            $this->responsible_technician_id = $maintenance->responsible_technician_id;
            $this->support_technician_ids = Schema::hasTable("maintenance_support_technicians")
                ? $maintenance->supportTechnicians()->pluck("users.id")->map(fn ($id) => (int) $id)->all()
                : [];
            $this->assigned_driver_id = $maintenance->assigned_driver_id;
            $this->observations = $maintenance->observations;
            $this->createdByName = $this->hasCreatedByColumn()
                ? ($maintenance->createdBy?->displayName() ?: "No registrado")
                : "No registrado";
            if ($this->hasPurchaseItemsTable()) {
                $this->purchaseItems = $maintenance->purchaseItems()
                    ->orderBy("id")
                    ->get()
                    ->map(fn ($item) => [
                        "id" => $item->id,
                        "spare_part_id" => $item->spare_part_id,
                        "product_name" => $item->product_name,
                        "supplier_name" => $item->supplier_name,
                        "document_number" => $item->document_number,
                        "unit_price" => (int) $item->unit_price,
                        "quantity" => (int) $item->quantity,
                        "line_total" => (int) $item->line_total,
                        "document_image_path" => $item->document_image_path,
                        "document_image" => null,
                    ])->toArray();
            }
        } elseif ($vehicleId) {
            $this->vehicle_id = $vehicleId;
        }

        if (! $this->maintenanceId) {
            $this->createdByName = auth()->user()?->displayName() ?: "No registrado";
            $this->scheduled_date = now()->toDateString();
            if ($fromAlert) {
                $this->applyOverdueAlertPrefill((int) $fromAlert);
            }
        }
        if (empty($this->purchaseItems)) {
            $this->addPurchaseItemRow();
        } else {
            $this->recalculatePartsCostFromItems();
        }
    }

    private function applyOverdueAlertPrefill(int $alertId): void
    {
        $draft = OverdueMaintenancePrefill::forAlert($alertId);
        if ($draft === null) {
            return;
        }

        $this->vehicle_id = $draft["vehicle_id"];
        $this->type = $draft["type"];
        $this->priority = $draft["priority"];
        $this->scheduled_date = $draft["scheduled_date"];
        $this->entry_reason = $draft["entry_reason"];
        $this->work_description = $draft["work_description"];
        $this->workshop_supplier = $draft["workshop_supplier"];
        $this->responsible_technician_id = $draft["responsible_technician_id"];
        $this->support_technician_ids = $draft["support_technician_ids"];
        $this->assigned_driver_id = $draft["assigned_driver_id"];
        $this->observations = $draft["observations"];
        $this->prefillNotice = $draft["notice"];
    }

    public function updatedTemplateId()
    {
        if (! $this->template_id) {
            return;
        }
        $template = MaintenanceTemplate::find($this->template_id);
        if ($template) {
            if ($template->type) {
                $this->type = $template->type;
            }
            if ($template->description) {
                $this->work_description = $template->description;
            }
        }
    }

    public function updatedPartsCost()
    {
        $this->calculateTotalCost();
    }

    public function updatedLaborCost()
    {
        $this->calculateTotalCost();
    }

    public function updatedPurchaseItems($value, string $name): void
    {
        if (! preg_match('/^(\d+)\./', $name, $matches)) {
            return;
        }
        $index = (int) $matches[1];
        if (! isset($this->purchaseItems[$index])) {
            return;
        }

        if (str_ends_with($name, '.spare_part_id')) {
            $sparePartId = $this->purchaseItems[$index]["spare_part_id"] ?? null;
            if ($sparePartId) {
                $sparePart = SparePart::find($sparePartId);
                if ($sparePart) {
                    $this->purchaseItems[$index]["product_name"] = $sparePart->description ?: $sparePart->code;
                    if (empty($this->purchaseItems[$index]["unit_price"])) {
                        $this->purchaseItems[$index]["unit_price"] = (int) ($sparePart->reference_price ?? 0);
                    }
                }
            }
        }

        if (str_ends_with($name, '.unit_price') || str_ends_with($name, '.quantity') || str_ends_with($name, '.spare_part_id')) {
            $this->recalculateItemLineTotal($index);
            $this->recalculatePartsCostFromItems();
        }
    }

    public function calculateTotalCost()
    {
        $this->total_cost = ($this->parts_cost ?? 0) + ($this->labor_cost ?? 0);
    }

    public function addPurchaseItemRow(): void
    {
        $this->purchaseItems[] = [
            "id" => null,
            "spare_part_id" => null,
            "product_name" => "",
            "supplier_name" => "",
            "document_number" => "",
            "unit_price" => 0,
            "quantity" => 1,
            "line_total" => 0,
            "document_image_path" => null,
            "document_image" => null,
        ];
    }

    public function removePurchaseItemRow(int $index): void
    {
        if (! isset($this->purchaseItems[$index])) {
            return;
        }
        unset($this->purchaseItems[$index]);
        $this->purchaseItems = array_values($this->purchaseItems);
        if (empty($this->purchaseItems)) {
            $this->addPurchaseItemRow();
        }
        $this->recalculatePartsCostFromItems();
    }

    private function recalculateItemLineTotal(int $index): void
    {
        $unitPrice = (int) ($this->purchaseItems[$index]["unit_price"] ?? 0);
        $quantity = max(1, (int) ($this->purchaseItems[$index]["quantity"] ?? 1));
        $this->purchaseItems[$index]["quantity"] = $quantity;
        $this->purchaseItems[$index]["line_total"] = $unitPrice * $quantity;
    }

    private function recalculatePartsCostFromItems(): void
    {
        $partsTotal = 0;
        foreach ($this->purchaseItems as $idx => $item) {
            $this->recalculateItemLineTotal($idx);
            $partsTotal += (int) ($this->purchaseItems[$idx]["line_total"] ?? 0);
        }
        $this->parts_cost = $partsTotal;
        $this->calculateTotalCost();
    }

    public function save()
    {
        if ($this->maintenanceId && ! auth()->user()->can('maintenances.edit')) {
            abort(403, 'No tienes permiso para editar el mantenimiento completo.');
        }

        $this->validate();
        $this->validatePurchaseItemsBusinessRules();
        $this->recalculatePartsCostFromItems();

        $wasEdit = (bool) $this->maintenanceId;
        $oldAuditSnapshot = null;
        if ($wasEdit) {
            $oldAuditSnapshot = Maintenance::findOrFail($this->maintenanceId)->only($this->maintenanceAuditKeys());
        }

        foreach ($this->problemMedia as $index => $file) {
            $mime = (string) $file->getMimeType();
            $isVideo = str_starts_with($mime, "video/");
            $limit = $isVideo ? 20 * 1024 * 1024 : 8 * 1024 * 1024;
            if ($file->getSize() > $limit) {
                $this->addError("problemMedia.$index", $isVideo ? "Cada video puede pesar hasta 20 MB." : "Cada imagen puede pesar hasta 8 MB.");
            }
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $data = [
            "vehicle_id" => $this->vehicle_id,
            "type" => $this->type,
            "priority" => $this->priority,
            "scheduled_date" => $this->scheduled_date,
            "entry_reason" => $this->entry_reason ?: null,
            "work_description" => $this->work_description,
            "workshop_supplier" => $this->workshop_supplier ?: null,
            "responsible_technician_id" => $this->responsible_technician_id,
            "assigned_driver_id" => $this->assigned_driver_id ?: null,
            "observations" => $this->observations ?: null,
        ];
        if (! $this->maintenanceId) {
            $data["status"] = "recien_ingresado";
        }

        if (! $this->maintenanceId && $this->hasCreatedByColumn()) {
            $data["created_by"] = auth()->id();
        }

        if ($this->maintenanceId) {
            $maintenance = Maintenance::findOrFail($this->maintenanceId);
            $maintenance->update($data);
            session()->flash("success", "Mantenimiento actualizado correctamente.");
        } else {
            $maintenance = Maintenance::create($data);
            $maintenance->load('responsibleTechnician');
            $this->notifyOnMaintenanceCreated($maintenance);
            session()->flash("success", "Mantenimiento creado correctamente.");
        }

        $this->syncSupportTechnicians($maintenance);
        $this->storeProblemMedia($maintenance);

        $evidenceData = [];
        if ($this->evidence_invoice) {
            if ($maintenance->evidence_invoice_path && Storage::disk("public")->exists($maintenance->evidence_invoice_path)) {
                Storage::disk("public")->delete($maintenance->evidence_invoice_path);
            }
            $evidenceData["evidence_invoice_path"] = $this->evidence_invoice->store("maintenances/" . $maintenance->id, "public");
        }
        if ($this->evidence_photo) {
            if ($maintenance->evidence_photo_path && Storage::disk("public")->exists($maintenance->evidence_photo_path)) {
                Storage::disk("public")->delete($maintenance->evidence_photo_path);
            }
            $evidenceData["evidence_photo_path"] = $this->evidence_photo->store("maintenances/" . $maintenance->id, "public");
        }
        if (! empty($evidenceData)) {
            $maintenance->update($evidenceData);
        }

        $this->auditMaintenanceSaved($maintenance, $wasEdit, $oldAuditSnapshot);

        if (! $this->maintenanceId && $maintenance->id) {
            return redirect()->route("mantenimientos.show", $maintenance->id);
        }
        return redirect()->route("mantenimientos.index");
    }

    /** @return list<string> */
    private function maintenanceAuditKeys(): array
    {
        return [
            "vehicle_id", "type", "status", "scheduled_date", "start_date", "end_date",
            "mileage_at_maintenance", "hours_at_maintenance", "entry_reason", "work_description",
            "work_performed", "parts_cost", "labor_cost", "total_cost", "hours_worked",
            "workshop_supplier", "responsible_technician_id", "assigned_driver_id", "created_by", "observations",
            "evidence_invoice_path", "evidence_photo_path",
        ];
    }

    private function auditMaintenanceSaved(Maintenance $maintenance, bool $wasEdit, ?array $oldAuditSnapshot): void
    {
        $audit = app(AuditService::class);
        $keys = $this->maintenanceAuditKeys();
        $saved = Maintenance::with("vehicle")->findOrFail($maintenance->id);
        $final = $saved->only($keys);
        $plate = $saved->vehicle?->license_plate ?? "N/A";

        if ($wasEdit) {
            $diff = $audit->diffTracked($oldAuditSnapshot ?? [], $final, $keys);
            if ($diff !== null) {
                [$oldVals, $newVals] = $diff;
                $audit->log(
                    "update_maintenance",
                    "Maintenance",
                    $saved->id,
                    "Mantenimiento #{$saved->id} actualizado (vehículo: {$plate})",
                    $oldVals,
                    $newVals
                );
            }
        } else {
            $audit->log(
                "create_maintenance",
                "Maintenance",
                $saved->id,
                "Mantenimiento #{$saved->id} creado (vehículo: {$plate})",
                null,
                $final
            );
        }

        if (! $this->hasPurchaseItemsTable()) {
            return;
        }

        $lines = $saved->purchaseItems()
            ->orderBy("id")
            ->get()
            ->map(fn ($i) => [
                "id" => $i->id,
                "spare_part_id" => $i->spare_part_id,
                "product_name" => $i->product_name,
                "supplier_name" => $i->supplier_name,
                "document_number" => $i->document_number,
                "quantity" => $i->quantity,
                "unit_price" => $i->unit_price,
                "line_total" => $i->line_total,
                "has_document_image" => (bool) $i->document_image_path,
            ])
            ->values()
            ->all();

        $audit->log(
            "sync_maintenance_purchase_items",
            "Maintenance",
            $saved->id,
            "Líneas repuestos/compras sincronizadas en mantenimiento #{$saved->id} (" . count($lines) . " líneas)",
            null,
            [
                "lines" => $lines,
                "parts_cost" => (int) $saved->parts_cost,
                "total_cost" => (int) $saved->total_cost,
            ]
        );
    }

    private function notifySupervisorsPendingApproval(Maintenance $maintenance): void
    {
        $recipients = User::role(['administrator', 'supervisor'])
            ->where('active', true)
            ->get();
        foreach ($recipients as $user) {
            $user->notify(new MaintenancePendingApprovalNotification($maintenance));
        }
    }

    /** Técnico asignado + supervisores al crear mantenimiento. */
    private function notifyOnMaintenanceCreated(Maintenance $maintenance): void
    {
        $tech = User::find($maintenance->responsible_technician_id);
        if ($tech && ($tech->active ?? true)) {
            $tech->notify(new MaintenanceAssignedToTechnicianNotification($maintenance));
        }

        $supervisors = User::role('supervisor')->where('active', true)->get();
        foreach ($supervisors as $user) {
            $user->notify(new MaintenanceCreatedSupervisorNotification($maintenance));
        }
    }


    public function openQuickSupplierModal(int $lineIndex): void
    {
        if (! auth()->user()->can("suppliers.create")) {
            abort(403);
        }
        if (! isset($this->purchaseItems[$lineIndex])) {
            return;
        }
        $this->quickSupplierLineIndex = $lineIndex;
        $this->quickSupplierName = "";
        $this->quickSupplierRut = "";
        $this->quickSupplierContactName = "";
        $this->quickSupplierPhone = "";
        $this->quickSupplierEmail = "";
        $this->resetValidation([
            "quickSupplierName",
            "quickSupplierRut",
            "quickSupplierContactName",
            "quickSupplierPhone",
            "quickSupplierEmail",
        ]);
        $this->quickSupplierModalOpen = true;
    }

    public function closeQuickSupplierModal(): void
    {
        $this->quickSupplierModalOpen = false;
        $this->quickSupplierLineIndex = null;
    }

    public function saveQuickSupplier(): void
    {
        if (! auth()->user()->can("suppliers.create")) {
            abort(403);
        }
        $this->validate(
            [
                "quickSupplierName" => ["required", "string", "max:255"],
                "quickSupplierRut" => ["nullable", "string", "max:32"],
                "quickSupplierContactName" => ["nullable", "string", "max:255"],
                "quickSupplierPhone" => ["nullable", "string", "max:64"],
                "quickSupplierEmail" => ["nullable", "email", "max:255"],
            ],
            [],
            [
                "quickSupplierName" => "nombre",
                "quickSupplierRut" => "RUT",
                "quickSupplierContactName" => "contacto",
                "quickSupplierPhone" => "teléfono",
                "quickSupplierEmail" => "correo",
            ]
        );

        $supplier = Supplier::create([
            "name" => $this->quickSupplierName,
            "rut" => $this->quickSupplierRut !== "" ? $this->quickSupplierRut : null,
            "contact_name" => $this->quickSupplierContactName !== "" ? $this->quickSupplierContactName : null,
            "phone" => $this->quickSupplierPhone !== "" ? $this->quickSupplierPhone : null,
            "email" => $this->quickSupplierEmail !== "" ? $this->quickSupplierEmail : null,
            "active" => true,
        ]);

        $idx = $this->quickSupplierLineIndex;
        if ($idx !== null && isset($this->purchaseItems[$idx])) {
            $this->purchaseItems[$idx]["supplier_name"] = $supplier->name;
        }

        $this->closeQuickSupplierModal();
    }

    public function openQuickSparePartModal(int $lineIndex): void
    {
        if (! auth()->user()->can("spare_parts.create")) {
            abort(403);
        }
        if (! isset($this->purchaseItems[$lineIndex])) {
            return;
        }
        $this->quickSparePartLineIndex = $lineIndex;
        $this->quickSpareCode = "";
        $this->quickSpareDescription = "";
        $this->quickSpareBrand = "";
        $this->quickSpareCategory = "spare_part";
        $this->quickSpareReferencePrice = null;
        $this->resetValidation([
            "quickSpareCode",
            "quickSpareDescription",
            "quickSpareBrand",
            "quickSpareCategory",
            "quickSpareReferencePrice",
        ]);
        $this->quickSparePartModalOpen = true;
    }

    public function closeQuickSparePartModal(): void
    {
        $this->quickSparePartModalOpen = false;
        $this->quickSparePartLineIndex = null;
    }

    public function saveQuickSparePart(): void
    {
        if (! auth()->user()->can("spare_parts.create")) {
            abort(403);
        }
        $this->validate(
            [
                "quickSpareCode" => ["required", "string", "max:64", "unique:spare_parts,code"],
                "quickSpareDescription" => ["required", "string", "max:255"],
                "quickSpareBrand" => ["nullable", "string", "max:255"],
                "quickSpareCategory" => ["required", "string", Rule::in(array_keys(SparePart::CATEGORIES))],
                "quickSpareReferencePrice" => ["nullable", "integer", "min:0"],
            ],
            [],
            [
                "quickSpareCode" => "código",
                "quickSpareDescription" => "descripción",
                "quickSpareBrand" => "marca",
                "quickSpareCategory" => "categoría",
                "quickSpareReferencePrice" => "precio referencia",
            ]
        );

        $spare = SparePart::create([
            "code" => $this->quickSpareCode,
            "description" => $this->quickSpareDescription,
            "brand" => $this->quickSpareBrand !== "" ? $this->quickSpareBrand : null,
            "category" => $this->quickSpareCategory,
            "reference_price" => (int) ($this->quickSpareReferencePrice ?? 0),
            "has_expiration" => false,
            "active" => true,
        ]);

        Stock::firstOrCreate(
            ["spare_part_id" => $spare->id],
            ["quantity" => 0, "min_stock" => null, "location" => null]
        );

        $idx = $this->quickSparePartLineIndex;
        if ($idx !== null && isset($this->purchaseItems[$idx])) {
            $this->purchaseItems[$idx]["spare_part_id"] = $spare->id;
            $this->purchaseItems[$idx]["product_name"] = $spare->description ?: $spare->code;
            if (empty($this->purchaseItems[$idx]["unit_price"])) {
                $this->purchaseItems[$idx]["unit_price"] = (int) ($spare->reference_price ?? 0);
            }
            $this->recalculateItemLineTotal($idx);
            $this->recalculatePartsCostFromItems();
        }

        $this->closeQuickSparePartModal();
    }

    public function render()
    {
        $vehicles = Vehicle::where("status", "!=", "decommissioned")->orderBy("license_plate")->get();
        $technicians = User::role('technician')->where('active', true)->orderBy('name')->get();
        $drivers = Driver::where("active", true)->orderBy("full_name")->get();
        $templates = MaintenanceTemplate::orderBy('name')->get();
        $maintenance = null;
        if ($this->maintenanceId) {
            $maintenance = Maintenance::find($this->maintenanceId);
            if ($maintenance && Schema::hasTable("maintenance_attachments")) {
                $maintenance->load("attachments");
            }
        }
        $spareParts = SparePart::where("active", true)->orderBy("code")->get();

        return view("livewire.mantenimientos.maintenance-form", [
            "vehicles" => $vehicles,
            "technicians" => $technicians,
            "hasSupportTechnicians" => Schema::hasTable("maintenance_support_technicians"),
            "drivers" => $drivers,
            "templates" => $templates,
            "maintenance" => $maintenance,
            "spareParts" => $spareParts,
            "suppliers" => Supplier::where("active", true)->orderBy("name")->get(),
            "sparePartCategories" => SparePart::CATEGORIES,
        ]);
    }

    /**
     * Fila plantilla: quantity=1 por defecto sin otros datos; no debe disparar validación de compra.
     */
    private function purchaseItemRowIsMeaningful(array $item): bool
    {
        $sparePartId = $item["spare_part_id"] ?? null;
        $productName = trim((string) ($item["product_name"] ?? ""));
        $supplierName = trim((string) ($item["supplier_name"] ?? ""));
        $documentNumber = trim((string) ($item["document_number"] ?? ""));
        $unitPrice = (int) ($item["unit_price"] ?? 0);
        $quantity = (int) ($item["quantity"] ?? 0);
        $hasImage = ! empty($item["document_image"]) || ! empty($item["document_image_path"]);

        if (
            ! $sparePartId
            && $productName === ""
            && $supplierName === ""
            && $documentNumber === ""
            && $unitPrice <= 0
            && ! $hasImage
            && $quantity === 1
        ) {
            return false;
        }

        return true;
    }

    private function validatePurchaseItemsBusinessRules(): void
    {
        foreach ($this->purchaseItems as $idx => $item) {
            if (! $this->purchaseItemRowIsMeaningful($item)) {
                continue;
            }
            $sparePartId = $item["spare_part_id"] ?? null;
            $productName = trim((string) ($item["product_name"] ?? ""));
            $supplierName = trim((string) ($item["supplier_name"] ?? ""));
            $documentNumber = trim((string) ($item["document_number"] ?? ""));
            $unitPrice = (int) ($item["unit_price"] ?? 0);
            $quantity = (int) ($item["quantity"] ?? 0);
            if (! $sparePartId && $productName === "") {
                $this->addError("purchaseItems.$idx.product_name", "Debe seleccionar repuesto de bodega o indicar un producto manual.");
            }
            if ($supplierName === "") {
                $this->addError("purchaseItems.$idx.supplier_name", "Proveedor obligatorio.");
            }
            if ($documentNumber === "") {
                $this->addError("purchaseItems.$idx.document_number", "Número de documento obligatorio.");
            }
            if ($quantity < 1) {
                $this->addError("purchaseItems.$idx.quantity", "La cantidad debe ser al menos 1.");
            }
        }

        if (! empty($this->getErrorBag()->toArray())) {
            $this->purchaseItemsModalOpen = true;
            throw \Illuminate\Validation\ValidationException::withMessages($this->getErrorBag()->toArray());
        }
    }

    private function syncPurchaseItems(Maintenance $maintenance): void
    {
        DB::transaction(function () use ($maintenance) {
            $lines = collect($this->purchaseItems)
                ->filter(fn ($item) => $this->purchaseItemRowIsMeaningful($item))
                ->values()
                ->all();

            $existingItems = $maintenance->purchaseItems()->get()->keyBy("id");
            $incomingIds = collect($lines)->pluck("id")->filter()->map(fn ($id) => (int) $id)->all();
            $deleteIds = $existingItems->keys()->diff($incomingIds);

            foreach ($deleteIds as $deleteId) {
                $toDelete = $existingItems->get($deleteId);
                if ($toDelete && $toDelete->document_image_path && Storage::disk("public")->exists($toDelete->document_image_path)) {
                    Storage::disk("public")->delete($toDelete->document_image_path);
                }
            }

            $this->rollbackPurchaseStockMovements($maintenance);
            $maintenance->purchaseItems()->whereIn("id", $deleteIds)->delete();

            $this->purchaseItems = $lines;
            foreach ($this->purchaseItems as $idx => $line) {
                $lineTotal = (int) ($line["line_total"] ?? 0);
                $lineData = [
                    "spare_part_id" => $line["spare_part_id"] ?: null,
                    "product_name" => trim((string) ($line["product_name"] ?? "")),
                    "supplier_name" => trim((string) ($line["supplier_name"] ?? "")),
                    "document_number" => trim((string) ($line["document_number"] ?? "")),
                    "unit_price" => (int) ($line["unit_price"] ?? 0),
                    "quantity" => max(1, (int) ($line["quantity"] ?? 1)),
                    "line_total" => $lineTotal,
                ];

                $purchaseItem = null;
                $itemId = (int) ($line["id"] ?? 0);
                if ($itemId && $existingItems->has($itemId)) {
                    $purchaseItem = $existingItems->get($itemId);
                    $purchaseItem->update($lineData);
                } else {
                    $purchaseItem = $maintenance->purchaseItems()->create($lineData);
                }

                if (! empty($line["document_image"])) {
                    if ($purchaseItem->document_image_path && Storage::disk("public")->exists($purchaseItem->document_image_path)) {
                        Storage::disk("public")->delete($purchaseItem->document_image_path);
                    }
                    $purchaseItem->update([
                        "document_image_path" => $line["document_image"]->store("maintenances/" . $maintenance->id . "/purchase-items", "public"),
                    ]);
                }

                $this->purchaseItems[$idx]["id"] = $purchaseItem->id;
                $this->purchaseItems[$idx]["document_image_path"] = $purchaseItem->document_image_path;
            }

            $this->applyPurchaseStockMovements($maintenance);
        });
    }

    private function rollbackPurchaseStockMovements(Maintenance $maintenance): void
    {
        $purchaseItemIds = $maintenance->purchaseItems()->pluck("id")->all();
        if (empty($purchaseItemIds)) {
            return;
        }

        $movements = InventoryMovement::where("reference_type", MaintenancePurchaseItem::class)
            ->whereIn("reference_id", $purchaseItemIds)
            ->get();

        foreach ($movements as $movement) {
            $stock = Stock::firstOrCreate(
                ["spare_part_id" => $movement->spare_part_id],
                ["quantity" => 0, "min_stock" => null, "location" => null]
            );
            $stock->increment("quantity", -1 * (int) $movement->quantity);
            $movement->delete();
        }
    }

    private function applyPurchaseStockMovements(Maintenance $maintenance): void
    {
        $itemsWithStock = $maintenance->purchaseItems()
            ->whereNotNull("spare_part_id")
            ->where("quantity", ">", 0)
            ->get();

        foreach ($itemsWithStock as $item) {
            $qty = -1 * (int) $item->quantity;
            $stock = Stock::firstOrCreate(
                ["spare_part_id" => $item->spare_part_id],
                ["quantity" => 0, "min_stock" => null, "location" => null]
            );
            $stock->increment("quantity", $qty);

            InventoryMovement::create([
                "spare_part_id" => $item->spare_part_id,
                "type" => InventoryMovement::TYPE_USE,
                "quantity" => $qty,
                "reference_type" => MaintenancePurchaseItem::class,
                "reference_id" => $item->id,
                "user_id" => auth()->id(),
                "notes" => "Uso registrado en edición de mantenimiento #" . $maintenance->id,
                "movement_date" => now()->toDateString(),
            ]);
        }
    }

    private function storeProblemMedia(Maintenance $maintenance): void
    {
        if (! Schema::hasTable("maintenance_attachments") || $this->problemMedia === []) {
            return;
        }

        foreach ($this->problemMedia as $file) {
            $mime = (string) $file->getMimeType();
            $kind = str_starts_with($mime, "video/") ? "video" : "image";
            $path = $file->store("maintenances/".$maintenance->id."/problema", "public");
            MaintenanceAttachment::create([
                "maintenance_id" => $maintenance->id,
                "user_id" => auth()->id(),
                "path" => $path,
                "original_name" => $file->getClientOriginalName(),
                "mime" => $mime,
                "kind" => $kind,
                "created_at" => now(),
            ]);
        }

        $this->problemMedia = [];
    }

    private function syncSupportTechnicians(Maintenance $maintenance): void
    {
        $changes = $maintenance->syncSupportTechnicians($this->support_technician_ids, auth()->id());
        if ($changes["added"] === [] && $changes["removed"] === []) {
            return;
        }

        app(AuditService::class)->log(
            "sync_maintenance_support_technicians",
            "Maintenance",
            $maintenance->id,
            "Mecánicos de apoyo actualizados en mantenimiento #".$maintenance->id,
            null,
            $changes
        );
        $maintenance->notifyNewSupportTechnicians($changes["added"]);
    }

    private function hasCreatedByColumn(): bool
    {
        try {
            return Schema::hasColumn("maintenances", "created_by");
        } catch (\Throwable) {
            return false;
        }
    }

    private function hasPurchaseItemsTable(): bool
    {
        try {
            return Schema::hasTable("maintenance_purchase_items");
        } catch (\Throwable) {
            return false;
        }
    }
};
?>
