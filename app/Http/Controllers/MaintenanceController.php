<?php

namespace App\Http\Controllers;

use App\Models\InventoryMovement;
use App\Models\Maintenance;
use App\Models\MaintenanceChecklistCompletion;
use App\Models\MaintenanceChecklistItem;
use App\Models\MaintenancePurchaseItem;
use App\Models\MaintenanceSparePart;
use App\Models\MaintenanceAttachment;
use App\Models\MaintenanceWorkLog;
use App\Models\MaintenanceWorkLogFile;
use App\Models\SparePart;
use App\Models\Stock;
use App\Models\User;
use App\Models\MaintenancePlanRecord;
use App\Models\VehicleMileageReading;
use App\Models\WorkshopSetting;
use App\Exports\MaintenancesExport;
use App\Services\AuditService;
use App\Notifications\MaintenancePendingDecisionNotification;
use App\Services\ExternalWorkService;
use App\Services\MaintenanceDecisionService;
use App\Services\MaintenancePlanService;
use Yajra\DataTables\Facades\DataTables;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class MaintenanceController extends Controller
{
    /** Un salto mayor al cerrar suele ser un dígito de más. */
    private const MAX_KM_JUMP_ON_CLOSE = 50000;

    private const DECISION_REQUEST_RULES = [
        'decision_reason' => ['required_if:status,pendiente_decision', 'nullable', 'string', 'max:2000'],
        'estimated_repair_cost' => ['nullable', 'string', 'max:20'],
    ];

    public function __construct(
        protected AuditService $audit,
        protected MaintenancePlanService $maintenancePlan
    ) {}

    public function calendario(Request $request)
    {
        $year = (int) $request->get('year', now()->year);
        $month = (int) $request->get('month', now()->month);
        $start = \Carbon\Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $calendarWith = ['vehicle'];
        if (Schema::hasTable('maintenance_work_logs')) {
            $calendarWith[] = 'latestWorkLog';
        }

        $maintenances = Maintenance::with($calendarWith)
            ->whereIn('status', Maintenance::OPEN_STATUSES)
            ->whereBetween('scheduled_date', [$start, $end])
            ->orderBy('scheduled_date')
            ->orderBy('id')
            ->get();

        $byDate = $maintenances->groupBy(fn ($m) => $m->scheduled_date?->format('Y-m-d'));

        $prev = $start->copy()->subMonth();
        $next = $start->copy()->addMonth();
        // Permitir navegar hasta 24 meses en el futuro para ver mantenimientos programados
        $maxFuture = now()->addMonths(24);
        $canNext = $next->lte($maxFuture);

        return view('mantenimientos.calendario', compact('start', 'byDate', 'prev', 'next', 'canNext'));
    }

    public function index()
    {
        if (request()->ajax()) {
            $indexWith = ['vehicle', 'responsibleTechnician', 'assignedDriver'];
            if (Schema::hasTable('maintenance_work_logs')) {
                $indexWith[] = 'latestWorkLog';
            }
            if (Schema::hasTable('maintenance_support_technicians')) {
                $indexWith[] = 'supportTechnicians';
            }

            $maintenances = Maintenance::with($indexWith)
                ->select('maintenances.*');

            // Aplicar búsqueda global. El número se compara como texto para aceptar 3314 o #3314.
            if (request()->has('search') && request()->get('search')['value']) {
                $search = ltrim(trim((string) request()->get('search')['value']), '#');
                if ($search !== '') {
                    $maintenances->where(function ($query) use ($search) {
                        $query->whereRaw('CAST(maintenances.id AS TEXT) LIKE ?', ['%'.$search.'%'])
                            ->orWhereHas('vehicle', function ($vehicleQuery) use ($search) {
                                $vehicleQuery->where('license_plate', 'like', "%{$search}%")
                                             ->orWhere('brand', 'like', "%{$search}%")
                                             ->orWhere('model', 'like', "%{$search}%");
                            })
                            ->orWhere('work_description', 'like', "%{$search}%")
                            ->orWhere('entry_reason', 'like', "%{$search}%");
                    });
                }
            }

            // Filtro por vehículo (columna 2: el número ocupa la 0 y la fecha la 1)
            if (request()->has('columns') && request()->get('columns')[2]['search']['value']) {
                $vehicleId = request()->get('columns')[2]['search']['value'];
                if ($vehicleId) {
                    $maintenances->where('vehicle_id', $vehicleId);
                }
            }

            // Filtro por tipo
            if (request()->has('columns') && request()->get('columns')[3]['search']['value']) {
                $type = request()->get('columns')[3]['search']['value'];
                if ($type) {
                    $maintenances->where('type', $type);
                }
            }

            // Filtro por estado
            if (request()->has('columns') && request()->get('columns')[4]['search']['value']) {
                $status = request()->get('columns')[4]['search']['value'];
                if ($status) {
                    $maintenances->where('status', $status);
                }
            }

            return DataTables::of($maintenances)
                ->filter(function () {
                    // La búsqueda global ya quedó aplicada arriba, con el número incluido.
                }, false)
                ->addColumn('vehicle_info', function ($maintenance) {
                    if ($maintenance->vehicle) {
                        return $maintenance->vehicle->license_plate . '<br><span class="text-xs text-gray-500 dark:text-gray-400">' 
                             . $maintenance->vehicle->brand . ' ' . $maintenance->vehicle->model . '</span>';
                    }
                    return '<span class="text-gray-500 dark:text-gray-400 italic">Vehículo eliminado</span>';
                })
                ->addColumn('type_badge', function ($maintenance) {
                    $typeColors = [
                        'preventive' => 'bg-blue-100 dark:bg-blue-900/30 text-blue-800 dark:text-blue-300',
                        'corrective' => 'bg-orange-100 dark:bg-orange-900/30 text-orange-800 dark:text-orange-300',
                        'inspection' => 'bg-purple-100 dark:bg-purple-900/30 text-purple-800 dark:text-purple-300',
                    ];
                    $color = $typeColors[$maintenance->type] ?? $typeColors['preventive'];
                    $typeText = __('mantenimiento.types.' . $maintenance->type, [], 'es');
                    return "<span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {$color}'>{$typeText}</span>";
                })
                ->addColumn('status_badge', function ($maintenance) {
                    $color = $maintenance->statusColorClasses();
                    $statusText = e(__('mantenimiento.statuses.' . $maintenance->status, [], 'es'));
                    $priority = e($maintenance->priorityLabel());
                    $priorityColor = $maintenance->priorityColorClasses();
                    $html = "<div class='flex flex-col items-start gap-1'><span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {$priorityColor}'>{$priority}</span><span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {$color}'>{$statusText}</span>";
                    $wait = $maintenance->waitingLabel();
                    if ($wait) {
                        $html .= "<span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300'>{$wait}</span>";
                    }

                    return $html.'</div>';
                })
                ->addColumn('formatted_cost', function ($maintenance) {
                    return '$' . number_format($maintenance->total_cost, 0, ',', '.');
                })
                ->addColumn('formatted_date', function ($maintenance) {
                    return $maintenance->scheduled_date ? $maintenance->scheduled_date->format('d/m/Y') : 'Sin fecha';
                })
                ->addColumn('actions', function ($maintenance) {
                    $user = auth()->user();
                    $html = "<div class='flex justify-end flex-wrap gap-2 items-center'>";
                    $html .= "<a href='" . route('mantenimientos.show', $maintenance->id) . "' class='text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300' title='Ver'><i class='fas fa-eye'></i></a>";
                    if ($user->can('maintenances.edit')) {
                        $html .= "<a href='" . route('mantenimientos.edit', $maintenance->id) . "' class='text-blue-600 dark:text-blue-400 hover:text-blue-900' title='Editar'><i class='fas fa-edit'></i></a>";
                    }
                    if ($user->can('maintenances.record_work')
                        && $maintenance->allowsTechnician($user)
                        && ! $maintenance->isClosed()) {
                        $html .= "<a href='" . route('mantenimientos.registrar-trabajo', $maintenance) . "' class='text-amber-600 dark:text-amber-400 hover:text-amber-800 text-xs font-medium whitespace-nowrap' title='Trabajos realizados'><i class='fas fa-wrench mr-1'></i>Trabajo</a>";
                    }
                    if ($user->can('maintenances.delete')) {
                        $html .= "<button type='button' onclick='deleteMaintenance(" . $maintenance->id . ")' class='text-red-600 dark:text-red-400 hover:text-red-900 cursor-pointer bg-transparent border-none p-0' title='Eliminar'><i class='fas fa-trash-alt'></i></button>";
                    }
                    $html .= '</div>';

                    return $html;
                })
                ->rawColumns(['vehicle_info', 'type_badge', 'status_badge', 'actions'])
                ->make(true);
        }

        return view('mantenimientos.index');
    }

    public function approve(int $id)
    {
        $maintenance = Maintenance::findOrFail($id);
        if ($maintenance->status !== 'pending_approval') {
            return redirect()->back()->with('error', 'Solo se pueden aprobar mantenimientos en estado pendiente de aprobación.');
        }
        if (! $maintenance->hasRequiredChecklistCompleted()) {
            return redirect()->back()->with('error', 'Debe completar todos los ítems obligatorios del checklist antes de aprobar.');
        }
        $oldStatus = $maintenance->status;
        $maintenance->update([
            'status' => 'completed',
            'approved_by_id' => auth()->id(),
            'approved_at' => now(),
        ]);
        $maintenance->processSparePartsUsage();

        $this->audit->log(
            'approve_maintenance',
            'Maintenance',
            $maintenance->id,
            'Mantenimiento #' . $maintenance->id . ' aprobado (vehículo: ' . ($maintenance->vehicle?->license_plate ?? 'N/A') . ', costo total: $' . number_format($maintenance->total_cost, 0, ',', '.') . ')',
            ['status' => $oldStatus],
            ['status' => 'completed', 'approved_by_id' => auth()->id()]
        );

        return redirect()->back()->with('success', 'Mantenimiento aprobado correctamente.');
    }

    public function pendingTasks(Request $request)
    {
        if (! $request->user()->can('maintenances.pending_tasks')) {
            abort(403);
        }

        $pendingWith = ['vehicle', 'responsibleTechnician'];
        if (Schema::hasTable('maintenance_work_logs')) {
            $pendingWith[] = 'latestWorkLog';
        }
        if (Schema::hasTable('maintenance_support_technicians')) {
            $pendingWith[] = 'supportTechnicians';
        }

        $query = Maintenance::with($pendingWith)
            ->whereNotIn('status', Maintenance::CLOSED_STATUSES);

        $isTechnicianOnly = $request->user()->hasRole('technician')
            && ! $request->user()->hasAnyRole(['administrator', 'supervisor', 'administrativo']);

        if ($isTechnicianOnly) {
            $userId = $request->user()->id;
            $query->where(function ($assigned) use ($userId) {
                $assigned->where('responsible_technician_id', $userId);
                if (Schema::hasTable('maintenance_support_technicians')) {
                    $assigned->orWhereHas('supportTechnicians', fn ($support) => $support->whereKey($userId));
                }
            });
        }

        $maintenances = $query
            ->orderByRaw("CASE priority WHEN 'alta' THEN 1 WHEN 'media' THEN 2 WHEN 'baja' THEN 3 ELSE 4 END")
            ->orderByRaw("CASE status WHEN 'en_reparacion' THEN 1 WHEN 'in_progress' THEN 1 WHEN 'pendiente_repuestos' THEN 1 WHEN 'recien_ingresado' THEN 2 WHEN 'scheduled' THEN 2 ELSE 3 END")
            ->orderBy('scheduled_date')
            ->orderBy('id')
            ->paginate(30)
            ->withQueryString();

        return view('mantenimientos.tareas-pendientes', compact('maintenances'));
    }

    public function showRegistrarTrabajo(Request $request, Maintenance $maintenance)
    {
        $this->assertCanViewWork($request, $maintenance);

        $workWith = [
            'maintenanceSpareParts.sparePart',
            'vehicle',
            'createdBy',
            'responsibleTechnician',
            'workLogs.user',
            'workLogs.sparePart',
        ];
        if (Schema::hasTable('maintenance_work_log_files')) {
            $workWith[] = 'workLogs.files';
        }
        if (Schema::hasTable('maintenance_support_technicians')) {
            $workWith[] = 'supportTechnicians';
        }
        if (Schema::hasTable('maintenance_attachments')) {
            $workWith[] = 'attachments';
        }
        if (Schema::hasTable('maintenance_purchase_items')) {
            $workWith[] = 'purchaseItems.sparePart';
        }
        $maintenance->load($workWith);
        $spareParts = SparePart::where('active', true)->orderBy('code')->get();

        $lastKnownMileage = $maintenance->vehicle?->lastKnownMileage() ?? 0;
        $planRows = $maintenance->vehicle && Schema::hasTable('maintenance_plan_items')
            ? $this->maintenancePlan->applicableItems($maintenance->vehicle)
            : collect();

        return view('mantenimientos.registrar-trabajo', compact('maintenance', 'spareParts', 'lastKnownMileage', 'planRows'));
    }

    public function storeRegistrarTrabajo(Request $request, Maintenance $maintenance)
    {
        $this->assertTechnicianCanRecordWork($request, $maintenance);

        $maintenance->loadMissing('vehicle');

        $validated = $request->validate([
            'work_performed' => ['nullable', 'string', 'max:65535'],
            'parts_cost' => ['nullable', 'integer', 'min:0'],
            'labor_cost' => ['nullable', 'integer', 'min:0'],
            'total_cost' => ['nullable', 'integer', 'min:0'],
            'hours_worked' => ['nullable', 'numeric', 'min:0'],
            'observations' => ['nullable', 'string', 'max:65535'],
            'evidence_invoice' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'evidence_photo' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $data = [
            'work_performed' => $validated['work_performed'] ?? null,
            'parts_cost' => (int) ($validated['parts_cost'] ?? 0),
            'labor_cost' => (int) ($validated['labor_cost'] ?? 0),
            'total_cost' => (int) ($validated['total_cost'] ?? 0),
            'hours_worked' => $validated['hours_worked'] ?? null,
            'observations' => $validated['observations'] ?? null,
        ];

        if ($request->hasFile('evidence_invoice')) {
            if ($maintenance->evidence_invoice_path && Storage::disk('public')->exists($maintenance->evidence_invoice_path)) {
                Storage::disk('public')->delete($maintenance->evidence_invoice_path);
            }
            $data['evidence_invoice_path'] = $request->file('evidence_invoice')->store('maintenances/' . $maintenance->id, 'public');
        }
        if ($request->hasFile('evidence_photo')) {
            if ($maintenance->evidence_photo_path && Storage::disk('public')->exists($maintenance->evidence_photo_path)) {
                Storage::disk('public')->delete($maintenance->evidence_photo_path);
            }
            $data['evidence_photo_path'] = $request->file('evidence_photo')->store('maintenances/' . $maintenance->id, 'public');
        }

        $keys = ['work_performed', 'parts_cost', 'labor_cost', 'total_cost', 'hours_worked', 'observations', 'evidence_invoice_path', 'evidence_photo_path'];
        $old = $maintenance->only($keys);

        $maintenance->update($data);
        $maintenance->refresh();
        $new = $maintenance->only($keys);
        $diff = $this->audit->diffTracked($old, $new, $keys);
        if ($diff !== null) {
            [$oldVals, $newVals] = $diff;
            $plate = $maintenance->vehicle?->license_plate ?? 'N/A';
            $this->audit->log(
                'record_work_maintenance',
                'Maintenance',
                $maintenance->id,
                'Registro de trabajo en mantenimiento #' . $maintenance->id . ' (vehículo: ' . $plate . ')',
                $oldVals,
                $newVals
            );
        }

        return redirect()
            ->route('mantenimientos.show', $maintenance->id)
            ->with('success', 'Datos del trabajo guardados correctamente.');
    }

    public function storeInitialDiagnosis(Request $request, Maintenance $maintenance)
    {
        $this->assertTechnicianCanRecordWork($request, $maintenance);
        if (! Schema::hasColumn('maintenances', 'initial_diagnosis')) {
            abort(404);
        }

        $validated = $request->validate([
            'initial_diagnosis' => ['nullable', 'string', 'max:5000'],
        ], [
            'initial_diagnosis.max' => 'El diagnóstico inicial no puede pasar de 5000 caracteres.',
        ]);

        $diagnosis = trim((string) ($validated['initial_diagnosis'] ?? ''));
        $old = $maintenance->initial_diagnosis;
        $maintenance->update([
            'initial_diagnosis' => $diagnosis !== '' ? $diagnosis : null,
        ]);

        $this->audit->log(
            'update_initial_diagnosis',
            'Maintenance',
            $maintenance->id,
            'Diagnóstico inicial actualizado en mantenimiento #'.$maintenance->id,
            ['initial_diagnosis' => $old],
            ['initial_diagnosis' => $maintenance->initial_diagnosis]
        );

        return redirect()
            ->route('mantenimientos.registrar-trabajo', $maintenance)
            ->with('success', 'Diagnóstico inicial guardado.');
    }

    public function storeWorkLog(Request $request, Maintenance $maintenance)
    {
        $this->assertTechnicianCanRecordWork($request, $maintenance);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'started_at' => ['required', 'date_format:H:i'],
            'ended_at' => ['required', 'date_format:H:i'],
        ], [
            'body.required' => 'Escribe la tarea.',
            'started_at.required' => 'Indica la hora inicial.',
            'started_at.date_format' => 'La hora inicial debe tener el formato HH:MM.',
            'ended_at.required' => 'Indica la hora final.',
            'ended_at.date_format' => 'La hora final debe tener el formato HH:MM.',
        ]);

        $hours = MaintenanceWorkLog::hoursBetween($validated['started_at'], $validated['ended_at']);
        if ($hours === null) {
            throw ValidationException::withMessages([
                'ended_at' => 'La hora final debe ser posterior a la hora inicial.',
            ]);
        }

        $log = MaintenanceWorkLog::create([
            'maintenance_id' => $maintenance->id,
            'user_id' => $request->user()->id,
            'situation' => null,
            'body' => trim($validated['body']),
            'hours' => $hours,
            'started_at' => $validated['started_at'],
            'ended_at' => $validated['ended_at'],
            'hourly_rate' => WorkshopSetting::hourlyRate(),
            'external_part' => null,
            'external_cost' => 0,
            'external_document_path' => null,
            'kind' => 'tarea',
            'created_at' => now(),
        ]);
        $maintenance->syncCalculatedCosts();

        $this->audit->log(
            'append_maintenance_work_log',
            'Maintenance',
            $maintenance->id,
            'Línea de trabajo agregada en mantenimiento #'.$maintenance->id,
            null,
            [
                'work_log_id' => $log->id,
                'situation' => $log->situation,
                'body' => $log->body,
                'started_at' => $log->started_at,
                'ended_at' => $log->ended_at,
                'hours' => $log->hours,
                'spare_part_id' => $log->spare_part_id,
                'part_note' => $log->part_note,
                'created_at' => $log->created_at?->toIso8601String(),
            ]
        );

        return redirect()
            ->route('mantenimientos.registrar-trabajo', $maintenance)
            ->with('success', 'Tarea agregada. No se puede editar ni borrar.');
    }

    public function storeExternalWork(Request $request, Maintenance $maintenance, ExternalWorkService $externalWork)
    {
        $this->assertTechnicianCanRecordWork($request, $maintenance);

        $validated = $request->validate([
            'job' => ['required', 'string', 'max:255'],
            'job_images' => ['required', 'array', 'min:1', 'max:8'],
            'job_images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'job.required' => 'Escribe la pieza o el trabajo externo.',
            'job_images.required' => 'Adjunta al menos una imagen.',
            'job_images.min' => 'Adjunta al menos una imagen.',
            'job_images.max' => 'Puedes adjuntar hasta 8 imágenes por línea.',
            'job_images.*.mimes' => 'La imagen debe ser JPG, PNG o WEBP.',
            'job_images.*.max' => 'Cada imagen puede pesar hasta 10 MB.',
        ]);
        $cost = $this->parseChileanAmount($request->input('job_cost'));
        if ($cost === null) {
            return redirect()->back()->withInput()->withErrors([
                'job_cost' => 'El costo debe ser un número. Ejemplo: 12990 o 12.990.',
            ]);
        }

        $log = $externalWork->add(
            $maintenance,
            $request->user(),
            $validated['job'],
            $cost,
            $request->file('job_images', [])
        );

        $this->audit->log(
            'append_external_work',
            'Maintenance',
            $maintenance->id,
            'Mano de obra externa agregada en mantenimiento #'.$maintenance->id,
            null,
            ['work_log_id' => $log->id, 'external_part' => $log->external_part, 'external_cost' => $log->external_cost]
        );

        return redirect()
            ->route('mantenimientos.registrar-trabajo', $maintenance)
            ->with('success', 'Línea de mano de obra externa agregada.');
    }

    public function updateExternalWork(Request $request, Maintenance $maintenance, MaintenanceWorkLog $log, ExternalWorkService $externalWork)
    {
        $this->assertCanManageRecords($request);
        $this->assertExternalLine($maintenance, $log);

        $validated = $request->validate([
            'part' => ['required', 'string', 'max:255'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'part.required' => 'Escribe la pieza o el trabajo externo.',
            'images.max' => 'Puedes adjuntar hasta 8 imágenes por vez.',
            'images.*.mimes' => 'La imagen debe ser JPG, PNG o WEBP.',
            'images.*.max' => 'Cada imagen puede pesar hasta 10 MB.',
        ]);
        $cost = $this->parseChileanAmount($request->input('cost'));
        if ($cost === null) {
            return redirect()->back()->withInput()->with('editing_external', $log->id)->withErrors([
                'cost' => 'El costo debe ser un número. Ejemplo: 12990 o 12.990.',
            ]);
        }

        $externalWork->update($log, $validated['part'], $cost, $request->file('images', []) ?? []);
        $this->audit->log(
            'update_external_work',
            'Maintenance',
            $maintenance->id,
            'Mano de obra externa actualizada en mantenimiento #'.$maintenance->id,
            null,
            ['work_log_id' => $log->id, 'external_part' => $validated['part'], 'external_cost' => $cost]
        );

        return redirect()
            ->route('mantenimientos.registrar-trabajo', $maintenance)
            ->with('success', 'Línea de mano de obra externa actualizada.');
    }

    public function destroyExternalWork(Request $request, Maintenance $maintenance, MaintenanceWorkLog $log, ExternalWorkService $externalWork)
    {
        $this->assertCanManageRecords($request);
        $this->assertExternalLine($maintenance, $log);
        $externalWork->delete($log);
        $this->audit->log(
            'delete_external_work',
            'Maintenance',
            $maintenance->id,
            'Mano de obra externa eliminada en mantenimiento #'.$maintenance->id,
            null,
            ['work_log_id' => $log->id]
        );

        return redirect()
            ->route('mantenimientos.registrar-trabajo', $maintenance)
            ->with('success', 'Línea de mano de obra externa eliminada.');
    }

    public function destroyExternalImage(Request $request, Maintenance $maintenance, MaintenanceWorkLog $log, MaintenanceWorkLogFile $file, ExternalWorkService $externalWork)
    {
        $this->assertCanManageRecords($request);
        $this->assertExternalLine($maintenance, $log);
        if ((int) $file->maintenance_work_log_id !== (int) $log->id) {
            abort(404);
        }
        $externalWork->deleteImage($file);

        return redirect()
            ->route('mantenimientos.registrar-trabajo', $maintenance)
            ->with('success', 'Imagen eliminada.');
    }

    public function destroyAttachment(Request $request, Maintenance $maintenance, MaintenanceAttachment $attachment, ExternalWorkService $externalWork)
    {
        $this->assertCanManageRecords($request);
        if ((int) $attachment->maintenance_id !== (int) $maintenance->id) {
            abort(404);
        }
        $externalWork->deleteAttachment($attachment);
        $this->audit->log(
            'delete_maintenance_attachment',
            'Maintenance',
            $maintenance->id,
            'Archivo del problema eliminado en mantenimiento #'.$maintenance->id,
            null,
            ['attachment_id' => $attachment->id]
        );

        return redirect()->back()->with('success', 'Archivo eliminado.');
    }

    public function updateStatus(Request $request, Maintenance $maintenance, MaintenanceDecisionService $decisions)
    {
        $this->assertTechnicianCanRecordWork($request, $maintenance);
        if ($maintenance->isPendingDecision()) {
            return redirect()
                ->route('mantenimientos.registrar-trabajo', $maintenance)
                ->with('error', 'Este mantenimiento espera la decisión de un administrador o supervisor.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:recien_ingresado,en_reparacion,pendiente_repuestos,pendiente_decision,terminado'],
            'closing_mileage' => ['required_if:status,terminado', 'nullable', 'string', 'max:20'],
            'plan_item_ids' => ['nullable', 'array'],
            'plan_item_ids.*' => ['integer'],
            ...self::DECISION_REQUEST_RULES,
        ], [
            'closing_mileage.required_if' => 'Ingrese el kilometraje del vehículo para terminar el mantenimiento.',
            'decision_reason.required_if' => 'Explique qué hay que decidir y por qué.',
        ]);

        if ($validated['status'] === 'pendiente_decision') {
            $this->markPendingDecision($request, $maintenance, $validated, $decisions);

            return redirect()
                ->route('mantenimientos.registrar-trabajo', $maintenance)
                ->with('success', 'Quedó pendiente de decisión. Se avisó a administración y supervisión.');
        }

        $status = $validated['status'];
        $data = ['status' => $status];
        if ($status === 'en_reparacion' && $maintenance->start_date === null) {
            $data['start_date'] = now()->toDateString();
        }

        $closingKm = null;
        $planItems = collect();
        if ($status === 'terminado') {
            $vehicle = $maintenance->vehicle;
            $closingKm = $this->parseChileanAmount($validated['closing_mileage'] ?? '');
            if ($closingKm === null || $closingKm <= 0) {
                throw ValidationException::withMessages(['closing_mileage' => 'Ingrese un kilometraje válido.']);
            }
            if ($vehicle) {
                $lastKnown = $vehicle->lastKnownMileage();
                if ($closingKm < $lastKnown) {
                    throw ValidationException::withMessages([
                        'closing_mileage' => 'El kilometraje no puede ser menor al último registrado ('.number_format($lastKnown, 0, ',', '.').' km).',
                    ]);
                }
                if ($lastKnown > 0 && $closingKm - $lastKnown > self::MAX_KM_JUMP_ON_CLOSE) {
                    throw ValidationException::withMessages([
                        'closing_mileage' => 'El kilometraje supera en más de '.number_format(self::MAX_KM_JUMP_ON_CLOSE, 0, ',', '.').' km al último registrado ('.number_format($lastKnown, 0, ',', '.').' km). Revise el número.',
                    ]);
                }

                $selected = array_map('intval', $validated['plan_item_ids'] ?? []);
                if ($selected !== [] && Schema::hasTable('maintenance_plan_items')) {
                    $planItems = $this->maintenancePlan->applicableItems($vehicle)
                        ->pluck('item')
                        ->filter(fn ($item) => in_array($item->id, $selected, true))
                        ->values();
                }
            }

            $data['end_date'] = now()->toDateString();
            $data['closed_at'] = now();
            $data['closed_by'] = $request->user()->id;
            $data['mileage_at_maintenance'] = $closingKm;
        }

        DB::transaction(function () use ($maintenance, $data, $closingKm, $planItems, $request) {
            $maintenance->update($data);
            $maintenance->syncCalculatedCosts();

            $vehicle = $maintenance->vehicle;
            if ($closingKm === null || ! $vehicle) {
                return;
            }

            $today = now()->startOfDay();
            VehicleMileageReading::updateOrCreate(
                ['vehicle_id' => $vehicle->id, 'recorded_at' => $today->toDateString()],
                [
                    'mileage' => $closingKm,
                    'recorded_by' => $request->user()->id,
                    'notes' => 'Cierre del mantenimiento #'.$maintenance->id,
                ]
            );
            $vehicle->update([
                'current_mileage' => $closingKm,
                'mileage_updated_at' => $today,
            ]);

            foreach ($planItems as $item) {
                $this->maintenancePlan->recordDone(
                    $vehicle,
                    $item,
                    $today,
                    (float) $closingKm,
                    $maintenance->id,
                    $request->user()->id,
                    'Mantenimiento #'.$maintenance->id
                );
            }
        });

        $auditValues = ['status' => $status];
        if ($closingKm !== null) {
            $auditValues['mileage_at_maintenance'] = $closingKm;
            $auditValues['plan_items'] = $planItems->pluck('name')->all();
        }
        $this->audit->log(
            'update_maintenance_status',
            'Maintenance',
            $maintenance->id,
            'Estado del mantenimiento #'.$maintenance->id.' cambiado a '.$status,
            null,
            $auditValues
        );

        return redirect()
            ->route('mantenimientos.registrar-trabajo', $maintenance)
            ->with('success', $status === 'terminado' ? 'Mantenimiento terminado.' : 'Estado actualizado.');
    }

    public function requestDecision(Request $request, Maintenance $maintenance, MaintenanceDecisionService $decisions)
    {
        $this->assertCanManageRecords($request);
        if ($maintenance->isClosed() || $maintenance->isPendingDecision()) {
            return redirect()->back()->with('error', 'Este mantenimiento no puede quedar pendiente de decisión.');
        }

        $validated = $request->validate([
            'decision_reason' => ['required', 'string', 'max:2000'],
            'estimated_repair_cost' => self::DECISION_REQUEST_RULES['estimated_repair_cost'],
        ], [
            'decision_reason.required' => 'Explique qué hay que decidir y por qué.',
        ]);

        $this->markPendingDecision($request, $maintenance, $validated, $decisions);

        return redirect()
            ->route('mantenimientos.show', $maintenance->id)
            ->with('success', 'Quedó pendiente de decisión. Se avisó a administración y supervisión.');
    }

    public function decide(Request $request, Maintenance $maintenance, MaintenanceDecisionService $decisions)
    {
        $this->assertCanManageRecords($request);
        if (! $maintenance->isPendingDecision()) {
            return redirect()->back()->with('error', 'Este mantenimiento no está pendiente de decisión.');
        }

        $validated = $request->validate([
            'decision' => ['required', Rule::in(array_keys(MaintenanceDecisionService::DECISIONS))],
            'repair_status' => ['required_if:decision,reparar', 'nullable', Rule::in(array_keys(Maintenance::REPAIR_STATUSES))],
            'decision_notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'repair_status.required_if' => 'Indique cómo sigue la reparación.',
        ]);

        $decisions->decide(
            $maintenance,
            $request->user(),
            $validated['decision'],
            $validated['repair_status'] ?? null,
            $validated['decision_notes'] ?? null
        );

        $this->audit->log(
            'decide_maintenance',
            'Maintenance',
            $maintenance->id,
            'Decisión en mantenimiento #'.$maintenance->id.': '.MaintenanceDecisionService::DECISIONS[$validated['decision']],
            null,
            [
                'decision' => $validated['decision'],
                'status' => $maintenance->status,
                'decision_notes' => $maintenance->decision_notes,
            ]
        );

        return redirect()
            ->route('mantenimientos.show', $maintenance->id)
            ->with('success', $validated['decision'] === 'baja'
                ? 'Vehículo dado de baja. El mantenimiento quedó cerrado.'
                : 'Decisión registrada: se repara.');
    }

    /** @param  array<string, mixed>  $validated */
    private function markPendingDecision(Request $request, Maintenance $maintenance, array $validated, MaintenanceDecisionService $decisions): void
    {
        $cost = $this->parseChileanAmount($validated['estimated_repair_cost'] ?? '');
        if ($cost === null || $cost < 0) {
            throw ValidationException::withMessages(['estimated_repair_cost' => 'Ingrese un costo válido o déjelo en blanco.']);
        }

        $decisions->request($maintenance, $request->user(), (string) $validated['decision_reason'], $cost);

        $this->audit->log(
            'request_maintenance_decision',
            'Maintenance',
            $maintenance->id,
            'Mantenimiento #'.$maintenance->id.' pendiente de decisión',
            null,
            ['decision_reason' => $maintenance->decision_reason, 'estimated_repair_cost' => $maintenance->estimated_repair_cost]
        );

        $maintenance->loadMissing('vehicle', 'decisionRequestedBy');
        User::role(['administrator', 'supervisor'])
            ->where('active', true)
            ->whereKeyNot($request->user()->id)
            ->get()
            ->each(fn (User $user) => $user->notify(new MaintenancePendingDecisionNotification($maintenance)));
    }

    public function reopen(Request $request, Maintenance $maintenance)
    {
        $user = $request->user();
        if (! $user->hasAnyRole(['administrator', 'supervisor'])) {
            abort(403, 'Solo un supervisor puede volver a abrir un mantenimiento.');
        }
        if (! in_array($maintenance->status, ['terminado', 'completed'], true)) {
            return redirect()->back()->with('error', 'Solo se puede reabrir un mantenimiento terminado.');
        }

        $validated = $request->validate([
            'reopen_reason' => ['required', 'string', 'max:2000'],
        ]);

        $maintenance->update([
            'status' => 'en_reparacion',
            'end_date' => null,
            'reopened_at' => now(),
            'reopen_reason' => trim($validated['reopen_reason']),
        ]);

        if (Schema::hasTable('maintenance_plan_records')) {
            MaintenancePlanRecord::query()->where('maintenance_id', $maintenance->id)->delete();
        }

        MaintenanceWorkLog::create([
            'maintenance_id' => $maintenance->id,
            'user_id' => $user->id,
            'body' => trim($validated['reopen_reason']),
            'hours' => 0,
            'hourly_rate' => 0,
            'kind' => 'reapertura',
            'created_at' => now(),
        ]);

        $this->audit->log(
            'reopen_maintenance',
            'Maintenance',
            $maintenance->id,
            'Mantenimiento #'.$maintenance->id.' reabierto',
            null,
            ['reopen_reason' => trim($validated['reopen_reason'])]
        );

        return redirect()
            ->route('mantenimientos.show', $maintenance->id)
            ->with('success', 'Mantenimiento reabierto. Sigue el mismo ticket.');
    }

    public function editHourlyRate(Request $request)
    {
        $this->assertCanSetHourlyRate($request);

        return view('mantenimientos.hora-hombre', [
            'rate' => WorkshopSetting::hourlyRate(),
        ]);
    }

    public function updateHourlyRate(Request $request)
    {
        $this->assertCanSetHourlyRate($request);

        $validated = $request->validate([
            'hourly_rate' => ['required', 'integer', 'min:0'],
        ]);

        WorkshopSetting::setHourlyRate((int) $validated['hourly_rate'], $request->user()->id);

        return redirect()
            ->route('mantenimientos.hora-hombre')
            ->with('success', 'Valor de la hora hombre actualizado. Las tareas nuevas usarán este valor.');
    }

    private function assertCanSetHourlyRate(Request $request): void
    {
        if (! $request->user()->hasAnyRole(['administrator', 'supervisor'])) {
            abort(403, 'Solo administración o supervisión puede fijar la hora hombre.');
        }
    }

    public function addSparePartTechnician(Request $request, Maintenance $maintenance)
    {
        $this->assertTechnicianCanRecordWork($request, $maintenance);

        $validated = $request->validate([
            'spare_part_id' => 'required|exists:spare_parts,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $existing = MaintenanceSparePart::where('maintenance_id', $maintenance->id)
            ->where('spare_part_id', $validated['spare_part_id'])
            ->first();
        if ($existing) {
            $existing->increment('quantity', $validated['quantity']);
            $pivot = $existing->fresh();
        } else {
            $pivot = MaintenanceSparePart::create([
                'maintenance_id' => $maintenance->id,
                'spare_part_id' => $validated['spare_part_id'],
                'quantity' => $validated['quantity'],
            ]);
        }

        $sp = SparePart::find($validated['spare_part_id']);
        $this->audit->log(
            'add_maintenance_spare_part',
            'Maintenance',
            $maintenance->id,
            'Repuesto (bodega) agregado por técnico en mantenimiento #' . $maintenance->id . ': ' . ($sp?->code ?? 'ID ' . $validated['spare_part_id']),
            null,
            [
                'spare_part_id' => (int) $validated['spare_part_id'],
                'code' => $sp?->code,
                'quantity_added' => (int) $validated['quantity'],
                'line_quantity' => (int) $pivot->quantity,
            ]
        );

        return redirect()
            ->route('mantenimientos.registrar-trabajo', $maintenance)
            ->with('success', 'Repuesto agregado.');
    }

    public function removeSparePartTechnician(Request $request, Maintenance $maintenance, int $pivotId)
    {
        $this->assertTechnicianCanRecordWork($request, $maintenance);

        $pivot = MaintenanceSparePart::where('maintenance_id', $maintenance->id)->where('id', $pivotId)->first();
        $oldVals = $pivot ? [
            'pivot_id' => $pivot->id,
            'spare_part_id' => $pivot->spare_part_id,
            'quantity' => $pivot->quantity,
        ] : [];

        MaintenanceSparePart::where('maintenance_id', $maintenance->id)->where('id', $pivotId)->delete();

        $this->audit->log(
            'remove_maintenance_spare_part',
            'Maintenance',
            $maintenance->id,
            'Repuesto (bodega) quitado por técnico en mantenimiento #' . $maintenance->id,
            $oldVals ?: null,
            null
        );

        return redirect()
            ->route('mantenimientos.registrar-trabajo', $maintenance)
            ->with('success', 'Repuesto quitado.');
    }

    public function addPurchasedPartTechnician(Request $request, Maintenance $maintenance)
    {
        $this->assertTechnicianCanRecordWork($request, $maintenance);

        $validated = $request->validate([
            'spare_part_id' => ['nullable', 'exists:spare_parts,id'],
            'product_name' => ['nullable', 'string', 'max:255'],
            'supplier_name' => ['required', 'string', 'max:255'],
            'document_number' => ['required', 'string', 'max:255'],
            'unit_price' => ['required', 'integer', 'min:0'],
            'quantity' => ['required', 'integer', 'min:1'],
            'document_image' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $sparePartId = $validated['spare_part_id'] ?? null;
        $sparePartId = $sparePartId !== null && $sparePartId !== '' ? (int) $sparePartId : null;
        $productName = trim((string) ($validated['product_name'] ?? ''));
        if ($productName === '' && $sparePartId) {
            $part = SparePart::find($sparePartId);
            $productName = trim((string) ($part?->description ?: $part?->code));
        }
        if ($productName === '') {
            return redirect()->back()->withInput()->withErrors([
                'product_name' => 'Elige un repuesto de bodega o escribe el nombre de lo comprado.',
            ]);
        }

        $item = DB::transaction(function () use ($request, $maintenance, $validated, $sparePartId, $productName) {
            $item = $maintenance->purchaseItems()->create([
                'spare_part_id' => $sparePartId,
                'product_name' => $productName,
                'supplier_name' => trim($validated['supplier_name']),
                'document_number' => trim($validated['document_number']),
                'unit_price' => (int) $validated['unit_price'],
                'quantity' => (int) $validated['quantity'],
            ]);

            if ($request->hasFile('document_image')) {
                $item->update([
                    'document_image_path' => $request->file('document_image')->store('maintenances/'.$maintenance->id.'/purchase-items', 'public'),
                ]);
            }

            if ($sparePartId) {
                $this->recordPurchaseStockUse($maintenance, $item);
            }

            return $item;
        });

        $maintenance->syncCalculatedCosts();

        $this->audit->log(
            'add_maintenance_purchase_item',
            'Maintenance',
            $maintenance->id,
            'Repuesto comprado agregado en mantenimiento #'.$maintenance->id.': '.$item->product_name,
            null,
            [
                'purchase_item_id' => $item->id,
                'product_name' => $item->product_name,
                'supplier_name' => $item->supplier_name,
                'document_number' => $item->document_number,
                'quantity' => (int) $item->quantity,
                'line_total' => (int) $item->line_total,
            ]
        );

        return redirect()
            ->route('mantenimientos.registrar-trabajo', $maintenance)
            ->with('success', 'Repuesto comprado agregado.');
    }

    public function removePurchasedPartTechnician(Request $request, Maintenance $maintenance, MaintenancePurchaseItem $purchaseItem)
    {
        $this->assertTechnicianCanRecordWork($request, $maintenance);
        abort_unless((int) $purchaseItem->maintenance_id === (int) $maintenance->id, 404);

        DB::transaction(function () use ($purchaseItem) {
            $this->reversePurchaseStockUse($purchaseItem);
            if ($purchaseItem->document_image_path && Storage::disk('public')->exists($purchaseItem->document_image_path)) {
                Storage::disk('public')->delete($purchaseItem->document_image_path);
            }
            $purchaseItem->delete();
        });

        $maintenance->syncCalculatedCosts();

        $this->audit->log(
            'remove_maintenance_purchase_item',
            'Maintenance',
            $maintenance->id,
            'Repuesto comprado quitado del mantenimiento #'.$maintenance->id,
            ['purchase_item_id' => $purchaseItem->id, 'product_name' => $purchaseItem->product_name],
            null
        );

        return redirect()
            ->route('mantenimientos.registrar-trabajo', $maintenance)
            ->with('success', 'Repuesto comprado quitado.');
    }

    private function parseChileanAmount(mixed $raw): ?int
    {
        $value = trim((string) $raw);
        if ($value === '') {
            return 0;
        }

        $value = preg_replace('/[^\d,.\-]/', '', $value) ?? '';
        if ($value === '' || $value === '-') {
            return null;
        }

        $comma = strrpos($value, ',');
        $dot = strrpos($value, '.');
        if ($comma !== false && $dot !== false) {
            if ($comma > $dot) {
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                $value = str_replace(',', '', $value);
            }
        } elseif ($comma !== false) {
            $value = preg_match('/^\d{1,3}(,\d{3})+$/', $value)
                ? str_replace(',', '', $value)
                : str_replace(',', '.', $value);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $value)) {
            $value = str_replace('.', '', $value);
        }

        if (! is_numeric($value)) {
            return null;
        }

        $amount = round((float) $value);
        if ($amount < 0 || $amount > 2000000000) {
            return null;
        }

        return (int) $amount;
    }

    private function recordPurchaseStockUse(Maintenance $maintenance, MaintenancePurchaseItem $item): void
    {
        $qty = -1 * (int) $item->quantity;
        $stock = Stock::firstOrCreate(
            ['spare_part_id' => $item->spare_part_id],
            ['quantity' => 0, 'min_stock' => null, 'location' => null]
        );
        $stock->increment('quantity', $qty);

        InventoryMovement::create([
            'spare_part_id' => $item->spare_part_id,
            'type' => InventoryMovement::TYPE_USE,
            'quantity' => $qty,
            'reference_type' => MaintenancePurchaseItem::class,
            'reference_id' => $item->id,
            'user_id' => auth()->id(),
            'notes' => 'Uso registrado en mantenimiento #'.$maintenance->id,
            'movement_date' => now()->toDateString(),
        ]);
    }

    private function reversePurchaseStockUse(MaintenancePurchaseItem $item): void
    {
        $movements = InventoryMovement::where('reference_type', MaintenancePurchaseItem::class)
            ->where('reference_id', $item->id)
            ->get();

        foreach ($movements as $movement) {
            $stock = Stock::firstOrCreate(
                ['spare_part_id' => $movement->spare_part_id],
                ['quantity' => 0, 'min_stock' => null, 'location' => null]
            );
            $stock->increment('quantity', -1 * (int) $movement->quantity);
            $movement->delete();
        }
    }

    private function assertCanManageRecords(Request $request): void
    {
        if (! $request->user()->hasAnyRole(['administrator', 'supervisor'])) {
            abort(403, 'Solo un administrador o un supervisor puede modificar este registro.');
        }
    }

    private function assertExternalLine(Maintenance $maintenance, MaintenanceWorkLog $log): void
    {
        if ((int) $log->maintenance_id !== (int) $maintenance->id || ! $log->isExternal()) {
            abort(404);
        }
    }

    private function assertTechnicianCanRecordWork(Request $request, Maintenance $maintenance): void
    {
        if (! $request->user()->can('maintenances.record_work')) {
            abort(403);
        }
        if ($maintenance->isClosed()) {
            abort(403, 'Este mantenimiento ya está cerrado.');
        }
        if (! $maintenance->allowsTechnician($request->user())) {
            abort(403, 'Solo un mecánico asignado a esta tarea puede registrar los trabajos realizados.');
        }
    }

    private function assertCanViewWork(Request $request, Maintenance $maintenance): void
    {
        if (! $request->user()->can('maintenances.record_work') && ! $request->user()->can('maintenances.view')) {
            abort(403);
        }
        if ($request->user()->can('maintenances.record_work') && ! $request->user()->hasAnyRole(['administrator', 'supervisor', 'administrativo'])) {
            if (! $maintenance->allowsTechnician($request->user())) {
                abort(403, 'Solo un mecánico asignado a esta tarea puede registrar los trabajos realizados.');
            }
        }
    }

    public function updateSupportTechnicians(Request $request, Maintenance $maintenance)
    {
        if (! $request->user()->can('maintenances.edit')) {
            abort(403);
        }

        $technicianIds = User::role('technician')->where('active', true)->pluck('id')->all();
        $validated = $request->validate([
            'support_technician_ids' => ['array'],
            'support_technician_ids.*' => ['integer', Rule::in($technicianIds !== [] ? $technicianIds : [-1])],
        ]);

        $changes = $maintenance->syncSupportTechnicians(
            $validated['support_technician_ids'] ?? [],
            $request->user()->id
        );

        if ($changes['added'] !== [] || $changes['removed'] !== []) {
            $this->audit->log(
                'sync_maintenance_support_technicians',
                'Maintenance',
                $maintenance->id,
                'Mecánicos de apoyo actualizados en mantenimiento #'.$maintenance->id,
                null,
                $changes
            );
        }

        $maintenance->notifyNewSupportTechnicians($changes['added']);

        return redirect()
            ->route('mantenimientos.show', $maintenance->id)
            ->with('success', 'Mecánicos de apoyo actualizados.');
    }

    public function destroy($id)
    {
        if (! auth()->user()->can('maintenances.delete')) {
            abort(403);
        }
        try {
            $maintenance = Maintenance::with('vehicle')->findOrFail($id);
            $vehicleInfo = $maintenance->vehicle ? $maintenance->vehicle->license_plate : 'N/A';
            $this->audit->log(
                'delete_maintenance',
                'Maintenance',
                $maintenance->id,
                'Mantenimiento #' . $maintenance->id . ' eliminado (vehículo: ' . $vehicleInfo . ', tipo: ' . $maintenance->type . ')',
                $maintenance->toArray(),
                null
            );
            $maintenance->delete();

            return response()->json([
                'success' => true,
                'message' => 'Mantenimiento eliminado correctamente.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el mantenimiento: ' . $e->getMessage()
            ], 500);
        }
    }

    public function addSparePart(Request $request, int $id)
    {
        $maintenance = Maintenance::findOrFail($id);
        if ($maintenance->isClosed()) {
            return redirect()->back()->with('error', 'No se pueden agregar repuestos a un mantenimiento completado o cancelado.');
        }

        $validated = $request->validate([
            'spare_part_id' => 'required|exists:spare_parts,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $existing = MaintenanceSparePart::where('maintenance_id', $id)
            ->where('spare_part_id', $validated['spare_part_id'])
            ->first();
        if ($existing) {
            $existing->increment('quantity', $validated['quantity']);
            $pivot = $existing->fresh();
        } else {
            $pivot = MaintenanceSparePart::create([
                'maintenance_id' => $id,
                'spare_part_id' => $validated['spare_part_id'],
                'quantity' => $validated['quantity'],
            ]);
        }

        $sp = SparePart::find($validated['spare_part_id']);
        $this->audit->log(
            'add_maintenance_spare_part',
            'Maintenance',
            $id,
            'Repuesto (bodega) agregado en mantenimiento #' . $id . ': ' . ($sp?->code ?? 'ID ' . $validated['spare_part_id']),
            null,
            [
                'spare_part_id' => (int) $validated['spare_part_id'],
                'code' => $sp?->code,
                'quantity_added' => (int) $validated['quantity'],
                'line_quantity' => (int) $pivot->quantity,
            ]
        );

        return redirect()->back()->with('success', 'Repuesto agregado al mantenimiento.');
    }

    public function removeSparePart(int $id, int $pivotId)
    {
        $maintenance = Maintenance::findOrFail($id);
        if ($maintenance->isClosed()) {
            return redirect()->back()->with('error', 'No se pueden quitar repuestos de un mantenimiento completado o cancelado.');
        }

        $pivot = MaintenanceSparePart::where('maintenance_id', $id)->where('id', $pivotId)->first();
        $oldVals = $pivot ? [
            'pivot_id' => $pivot->id,
            'spare_part_id' => $pivot->spare_part_id,
            'quantity' => $pivot->quantity,
        ] : [];

        MaintenanceSparePart::where('maintenance_id', $id)->where('id', $pivotId)->delete();

        $this->audit->log(
            'remove_maintenance_spare_part',
            'Maintenance',
            $id,
            'Repuesto (bodega) quitado del mantenimiento #' . $id,
            $oldVals ?: null,
            null
        );

        return redirect()->back()->with('success', 'Repuesto quitado del mantenimiento.');
    }

    public function toggleChecklistItem(int $id, int $itemId)
    {
        $maintenance = Maintenance::findOrFail($id);
        if ($maintenance->isClosed()) {
            return redirect()->back()->with('error', 'No se puede modificar el checklist de un mantenimiento completado o cancelado.');
        }

        $item = MaintenanceChecklistItem::findOrFail($itemId);
        if (! $item->appliesToType($maintenance->type)) {
            return redirect()->back()->with('error', 'Ese ítem no aplica al tipo de este mantenimiento.');
        }

        $completion = MaintenanceChecklistCompletion::where('maintenance_id', $id)
            ->where('maintenance_checklist_item_id', $itemId)
            ->first();

        if ($completion) {
            $completion->delete();
            $this->audit->log(
                'uncheck_maintenance_checklist',
                'Maintenance',
                $id,
                'Checklist desmarcado en mantenimiento #' . $id . ': ' . $item->name,
                ['maintenance_checklist_item_id' => $itemId, 'name' => $item->name],
                null
            );

            return redirect()->back()->with('success', 'Ítem desmarcado.');
        }

        MaintenanceChecklistCompletion::create([
            'maintenance_id' => $id,
            'maintenance_checklist_item_id' => $itemId,
            'completed_at' => now(),
            'completed_by_id' => auth()->id(),
        ]);

        $this->audit->log(
            'check_maintenance_checklist',
            'Maintenance',
            $id,
            'Checklist marcado en mantenimiento #' . $id . ': ' . $item->name,
            null,
            ['maintenance_checklist_item_id' => $itemId, 'name' => $item->name]
        );

        return redirect()->back()->with('success', 'Ítem marcado como completado.');
    }

    public function export(Request $request, $format)
    {
        $filters = [
            'vehicle_id' => $request->get('vehicle_id'),
            'type' => $request->get('type'),
            'status' => $request->get('status'),
            'search' => $request->get('search'),
        ];

        $filters = array_filter($filters, function($value) {
            return $value !== null && $value !== '';
        });

        $filename = 'mantenimientos_' . date('Y-m-d_His');

        switch ($format) {
            case 'excel':
                return Excel::download(new MaintenancesExport($filters), $filename . '.xlsx');
            case 'csv':
                return Excel::download(new MaintenancesExport($filters), $filename . '.csv', \Maatwebsite\Excel\Excel::CSV);
            default:
                return redirect()->back()->with('error', 'Formato de exportación no válido');
        }
    }
}
