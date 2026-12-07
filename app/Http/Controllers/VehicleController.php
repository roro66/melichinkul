<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Exports\VehiclesExport;
use App\Services\AuditService;
use Barryvdh\DomPDF\Facade\Pdf;
use Yajra\DataTables\Facades\DataTables;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function __construct(
        protected AuditService $audit
    ) {}

    /**
     * Búsqueda por patente para el header (autocompletado). Devuelve JSON.
     */
    public function search(Request $request)
    {
        $q = $request->input('q', '');
        $q = trim($q);
        if (strlen($q) < 2) {
            return response()->json(['data' => []]);
        }
        $vehicles = Vehicle::query()
            ->where('license_plate', 'ilike', '%' . $q . '%')
            ->select('id', 'license_plate', 'brand', 'model')
            ->orderBy('license_plate')
            ->limit(10)
            ->get();
        return response()->json(['data' => $vehicles]);
    }

    public function index()
    {
        if (request()->ajax()) {
            $vehicles = Vehicle::with(['category', 'currentDriver'])->select('vehicles.*');

            // Aplicar filtros si vienen en la petición
            if (request()->has('search') && request()->get('search')['value']) {
                $search = request()->get('search')['value'];
                $vehicles->where(function ($query) use ($search) {
                    $query->where('license_plate', 'like', "%{$search}%")
                          ->orWhere('brand', 'like', "%{$search}%")
                          ->orWhere('model', 'like', "%{$search}%");
                });
            }

            // Filtro por categoría
            if (request()->has('columns') && request()->get('columns')[3]['search']['value']) {
                $categoryId = request()->get('columns')[3]['search']['value'];
                if ($categoryId) {
                    $vehicles->where('category_id', $categoryId);
                }
            }

            // Filtro por estado
            if (request()->has('columns') && request()->get('columns')[4]['search']['value']) {
                $status = request()->get('columns')[4]['search']['value'];
                if ($status) {
                    $vehicles->where('status', $status);
                }
            }

            return DataTables::of($vehicles)
                ->addColumn('category_name', function ($vehicle) {
                    return $vehicle->category->name ?? 'Sin categoría';
                })
                ->addColumn('driver_name', function ($vehicle) {
                    return $vehicle->currentDriver->full_name ?? 'Sin asignar';
                })
                ->addColumn('status_badge', function ($vehicle) {
                    $statusColors = [
                        'active' => 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300',
                        'inactive' => 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-300',
                        'maintenance' => 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-300',
                        'decommissioned' => 'bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300',
                    ];
                    $color = $statusColors[$vehicle->status] ?? $statusColors['inactive'];
                    $statusText = ucfirst($vehicle->status);
                    return "<span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {$color}'>{$statusText}</span>";
                })
                ->addColumn('actions', function ($vehicle) {
                    $fichaUrl = route('vehiculos.ficha-completa', $vehicle->id);
                    $showUrl = route('vehiculos.show', $vehicle->id);
                    $editUrl = route('vehiculos.edit', $vehicle->id);
                    return "
                        <div class='flex justify-end items-center gap-2 flex-wrap'>
                            <a href='" . e($fichaUrl) . "' 
                               class='inline-flex items-center justify-center w-8 h-8 rounded-md text-amber-700 dark:text-amber-300 bg-amber-100 dark:bg-amber-900/30 hover:bg-amber-200 dark:hover:bg-amber-900/50 transition-colors'
                               title='Ir a ver detalles'>
                                <i class='fas fa-file-alt' aria-hidden='true'></i>
                            </a>
                            <a href='" . e($showUrl) . "' 
                               class='text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300 transition-colors duration-150'
                               title='Ver detalles'>
                                <i class='fas fa-eye'></i>
                            </a>
                            <a href='" . e($editUrl) . "' 
                               class='text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300 transition-colors duration-150'
                               title='Editar'>
                                <i class='fas fa-edit'></i>
                            </a>
                            <button onclick='deleteVehicle(" . (int) $vehicle->id . ")' 
                                    class='text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300 transition-colors duration-150 cursor-pointer bg-transparent border-none'
                                    title='Eliminar'>
                                <i class='fas fa-trash-alt'></i>
                            </button>
                        </div>
                    ";
                })
                ->rawColumns(['status_badge', 'actions'])
                ->make(true);
        }

        return view('vehiculos.index');
    }

    public function destroy($id)
    {
        try {
            $vehicle = Vehicle::findOrFail($id);
            $this->audit->log(
                'delete_vehicle',
                'Vehicle',
                (int) $vehicle->id,
                'Vehículo eliminado: ' . $vehicle->license_plate . ' (' . $vehicle->brand . ' ' . $vehicle->model . ')',
                $vehicle->toArray(),
                null
            );
            $vehicle->delete();

            return response()->json([
                'success' => true,
                'message' => 'Vehículo eliminado correctamente.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false, 
                'message' => 'Error al eliminar el vehículo: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        $vehicle = Vehicle::with([
            'category',
            'currentDriver',
            'maintenances' => function($query) {
                $query->orderBy('scheduled_date', 'desc');
            },
            'maintenances.responsibleTechnician',
            'maintenances.assignedDriver',
            'certifications' => function($query) {
                $query->orderBy('expiration_date', 'asc');
            },
            'alerts' => function($query) {
                $query->where('status', '!=', 'closed')->orderBy('due_date', 'asc');
            }
        ])->findOrFail($id);

        // Calcular estadísticas de gastos
        $completedMaintenances = $vehicle->maintenances->whereIn('status', \App\Models\Maintenance::FINISHED_STATUSES);
        
        $stats = [
            'total_cost' => $completedMaintenances->sum('total_cost'),
            'preventive_cost' => $completedMaintenances->where('type', 'preventive')->sum('total_cost'),
            'corrective_cost' => $completedMaintenances->where('type', 'corrective')->sum('total_cost'),
            'inspection_cost' => $completedMaintenances->where('type', 'inspection')->sum('total_cost'),
            'parts_cost' => $completedMaintenances->sum('parts_cost'),
            'labor_cost' => $completedMaintenances->sum('labor_cost'),
            'total_count' => $completedMaintenances->count(),
            'preventive_count' => $completedMaintenances->where('type', 'preventive')->count(),
            'corrective_count' => $completedMaintenances->where('type', 'corrective')->count(),
            'inspection_count' => $completedMaintenances->where('type', 'inspection')->count(),
        ];

        // Próximos mantenimientos (programados o en proceso)
        $upcomingMaintenances = $vehicle->maintenances()
            ->whereIn('status', \App\Models\Maintenance::OPEN_STATUSES)
            ->orderBy('scheduled_date', 'asc')
            ->limit(5)
            ->get();

        $planRows = \Illuminate\Support\Facades\Schema::hasTable('maintenance_plan_items')
            ? app(\App\Services\MaintenancePlanService::class)->forVehicle($vehicle, null, true)
            : collect();
        $generalPlanItems = $planRows->filter(fn (array $row) => $row['item']->isGeneral());
        $ownPlanItems = $planRows->reject(fn (array $row) => $row['item']->isGeneral());

        return view('vehiculos.show', compact('vehicle', 'stats', 'upcomingMaintenances', 'generalPlanItems', 'ownPlanItems'));
    }

    /** Kilómetros entre alineaciones/balanceo (para calcular próxima). */
    private const ALIGNMENT_INTERVAL_KM = 20000;

    public function fichaCompleta($id)
    {
        $vehicle = Vehicle::with([
            'category',
            'currentDriver',
            'certifications' => fn ($q) => $q->orderBy('expiration_date', 'asc'),
            'maintenances' => fn ($q) => $q->orderBy('scheduled_date', 'desc')->orderBy('end_date', 'desc'),
            'maintenances.responsibleTechnician',
        ])->findOrFail($id);

        $completed = $vehicle->maintenances->whereIn('status', \App\Models\Maintenance::FINISHED_STATUSES);
        $lastMaintenance = $completed->first();
        $nextMaintenance = $vehicle->maintenances->whereIn('status', \App\Models\Maintenance::OPEN_STATUSES)->sortBy('scheduled_date')->first();

        // Último cambio de neumáticos y última alineación/balanceo (por descripción)
        $lastTireChange = $completed->first(function ($m) {
            $d = mb_strtolower($m->work_description ?? '');
            return str_contains($d, 'neumático') || str_contains($d, 'neumatico');
        });
        $lastAlignment = $completed->first(function ($m) {
            $d = mb_strtolower($m->work_description ?? '');
            return str_contains($d, 'alineación') || str_contains($d, 'alineacion') || str_contains($d, 'balanceo');
        });

        $lastTireChangeKm = $lastTireChange ? ($lastTireChange->mileage_at_maintenance ?? null) : null;
        $lastAlignmentKm = $lastAlignment ? ($lastAlignment->mileage_at_maintenance ?? null) : null;
        $currentKm = (float) ($vehicle->current_mileage ?? 0);
        $nextAlignmentKm = $lastAlignmentKm !== null
            ? $lastAlignmentKm + self::ALIGNMENT_INTERVAL_KM
            : null;

        return view('vehiculos.ficha-completa', compact(
            'vehicle',
            'lastMaintenance',
            'nextMaintenance',
            'lastTireChangeKm',
            'lastAlignmentKm',
            'nextAlignmentKm'
        ));
    }

    public function export(Request $request, $format)
    {
        // Obtener filtros de la petición
        $filters = [
            'category_id' => $request->get('category_id'),
            'status' => $request->get('status'),
            'search' => $request->get('search'),
        ];

        // Limpiar valores vacíos
        $filters = array_filter($filters, function($value) {
            return $value !== null && $value !== '';
        });

        $filename = 'vehiculos_' . date('Y-m-d_His');

        switch ($format) {
            case 'excel':
                return Excel::download(new VehiclesExport($filters), $filename . '.xlsx');
            case 'csv':
                return Excel::download(new VehiclesExport($filters), $filename . '.csv', \Maatwebsite\Excel\Excel::CSV);
            default:
                return redirect()->back()->with('error', 'Formato de exportación no válido');
        }
    }

    public function exportHistorialPdf($id)
    {
        $vehicle = Vehicle::with(['maintenances' => fn ($q) => $q->orderBy('scheduled_date', 'desc')])
            ->findOrFail($id);
        $maintenances = $vehicle->maintenances;

        $pdf = Pdf::loadView('pdf.historial-vehiculo', compact('vehicle', 'maintenances'));
        $filename = 'historial-' . $vehicle->license_plate . '-' . now()->format('Y-m-d') . '.pdf';
        return $pdf->download($filename);
    }
}
