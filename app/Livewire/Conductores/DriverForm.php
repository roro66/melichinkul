<?php

namespace App\Livewire\Conductores;

use App\Models\Driver;
use App\Services\LicenseAlertService;
use App\Support\ChileanValidationHelper;
use Illuminate\Validation\Rule;
use Livewire\Component;

class DriverForm extends Component
{
    public ?int $driverId = null;

    public string $rut = '';

    public string $full_name = '';

    public string $phone = '';

    public string $email = '';

    public string $license_number = '';

    public string $license_class = '';

    public string $license_issue_date = '';

    public string $license_expiration_date = '';

    public bool $active = true;

    public string $observations = '';

    protected function rules(): array
    {
        $rules = [
            'rut' => [
                'required',
                'string',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! ChileanValidationHelper::validarRut($value)) {
                        $fail(__('chile.rut', ['attribute' => 'RUT']));
                    }
                },
            ],
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'license_number' => ['nullable', 'string', 'max:50'],
            'license_class' => ['nullable', 'string', 'max:20'],
            'license_issue_date' => ['nullable', 'date'],
            'license_expiration_date' => ['nullable', 'date', 'after_or_equal:license_issue_date'],
            'active' => ['boolean'],
            'observations' => ['nullable', 'string'],
        ];

        $uniqueRut = Rule::unique('drivers', 'rut')->whereNull('deleted_at');
        if ($this->driverId) {
            $uniqueRut->ignore($this->driverId);
        }
        $rules['rut'][] = $uniqueRut;

        return $rules;
    }

    protected $messages = [
        'rut.required' => 'El RUT es obligatorio.',
        'rut.unique' => 'Este RUT ya está registrado.',
        'full_name.required' => 'El nombre completo es obligatorio.',
    ];

    public function mount(?int $id = null): void
    {
        if ($id) {
            $driver = Driver::findOrFail($id);
            $this->driverId = $driver->id;
            $this->rut = $driver->rut ?? '';
            $this->full_name = $driver->full_name ?? '';
            $this->phone = $driver->phone ?? '';
            $this->email = $driver->email ?? '';
            $this->license_number = $driver->license_number ?? '';
            $this->license_class = $driver->license_class ?? '';
            $this->license_issue_date = $driver->license_issue_date?->format('Y-m-d') ?? '';
            $this->license_expiration_date = $driver->license_expiration_date?->format('Y-m-d') ?? '';
            $this->active = $driver->active ?? true;
            $this->observations = $driver->observations ?? '';
        }
    }

    public function updatedRut($value): void
    {
        $this->rut = ChileanValidationHelper::normalizarRut($value);
    }

    public function save(): mixed
    {
        $this->rut = ChileanValidationHelper::normalizarRut($this->rut);
        $this->validate();

        $data = [
            'rut' => ChileanValidationHelper::normalizarRut($this->rut),
            'full_name' => $this->full_name,
            'phone' => $this->phone ?: null,
            'email' => $this->email ?: null,
            'license_number' => $this->license_number ?: null,
            'license_class' => $this->license_class ?: null,
            'license_issue_date' => $this->license_issue_date ?: null,
            'license_expiration_date' => $this->license_expiration_date ?: null,
            'active' => $this->active,
            'observations' => $this->observations ?: null,
        ];

        if ($this->driverId) {
            $driver = Driver::findOrFail($this->driverId);
            $previous = $driver->license_expiration_date?->toDateString();
            $driver->update($data);
            $driver->refresh();
            $changed = $previous !== $driver->license_expiration_date?->toDateString();
            $result = app(LicenseAlertService::class)->refreshDriver($driver, null, $changed);
            $message = 'Conductor actualizado correctamente.';
            if ($changed && $result['state'] === 'clear') {
                $message = 'Conductor actualizado. La licencia queda fuera del plazo de aviso y se cerraron las alertas.';
            } elseif ($changed && $result['state'] === 'ongoing') {
                $message = 'Conductor actualizado. La licencia sigue dentro de los 60 días, así que el aviso continúa.';
            }
            session()->flash('success', $message);
        } else {
            $driver = Driver::create($data);
            app(LicenseAlertService::class)->refreshDriver($driver);
            session()->flash('success', 'Conductor creado correctamente.');
        }

        return redirect()->route('conductores.index');
    }

    public function render()
    {
        return view('livewire.conductores.driver-form');
    }
}
