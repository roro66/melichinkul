<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceWorkLog extends Model
{
    public $timestamps = false;

    public const SITUATIONS = [
        'en_trabajo' => 'En trabajo',
        'hecho' => 'Hecho',
        'esperando_pieza' => 'Esperando pieza',
        'pieza_encargada' => 'Pieza encargada',
        'enviada_a_reparar' => 'Pieza enviada a reparar',
        'pieza_recibida' => 'Pieza recibida',
    ];

    /** La última línea en uno de estos estados explica por qué el móvil sigue en el taller. */
    public const WAITING = [
        'esperando_pieza',
        'pieza_encargada',
        'enviada_a_reparar',
    ];

    protected $fillable = [
        'maintenance_id',
        'user_id',
        'situation',
        'body',
        'hours',
        'started_at',
        'ended_at',
        'hourly_rate',
        'spare_part_id',
        'part_note',
        'external_part',
        'external_cost',
        'external_document_path',
        'kind',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'hours' => 'decimal:2',
            'hourly_rate' => 'integer',
            'external_cost' => 'integer',
        ];
    }

    public function laborAmount(): int
    {
        return (int) round(((float) $this->hours) * (int) $this->hourly_rate);
    }

    /** Horas entre dos horas del mismo día (HH:MM). Null si la final no es posterior a la inicial. */
    public static function hoursBetween(string $start, string $end): ?float
    {
        $toMinutes = static function (string $time): ?int {
            if (! preg_match('/^([01]\d|2[0-3]):([0-5]\d)(:[0-5]\d)?$/', $time, $parts)) {
                return null;
            }

            return ((int) $parts[1]) * 60 + (int) $parts[2];
        };

        $from = $toMinutes($start);
        $to = $toMinutes($end);
        if ($from === null || $to === null || $to <= $from) {
            return null;
        }

        return round(($to - $from) / 60, 2);
    }

    public function timeRangeLabel(): ?string
    {
        if (! $this->started_at || ! $this->ended_at) {
            return null;
        }

        return substr((string) $this->started_at, 0, 5).' a '.substr((string) $this->ended_at, 0, 5);
    }

    public function isReopen(): bool
    {
        return $this->kind === 'reapertura';
    }

    public function isDecision(): bool
    {
        return $this->kind === 'decision';
    }

    public function isExternal(): bool
    {
        return $this->kind === 'externo';
    }

    public function files(): HasMany
    {
        return $this->hasMany(MaintenanceWorkLogFile::class)->orderBy('id');
    }

    public function maintenance(): BelongsTo
    {
        return $this->belongsTo(Maintenance::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sparePart(): BelongsTo
    {
        return $this->belongsTo(SparePart::class);
    }

    public function situationLabel(): string
    {
        return self::SITUATIONS[$this->situation] ?? $this->situation;
    }

    public function isWaiting(): bool
    {
        return in_array($this->situation, self::WAITING, true);
    }

    public function authorName(): string
    {
        return $this->user?->displayName() ?: 'Usuario ya no disponible';
    }

    public function partLabel(): ?string
    {
        $catalog = $this->sparePart
            ? trim($this->sparePart->code.' — '.$this->sparePart->description)
            : '';
        $note = trim((string) $this->part_note);

        if ($catalog !== '' && $note !== '') {
            return $catalog.' ('.$note.')';
        }

        if ($catalog !== '') {
            return $catalog;
        }

        return $note !== '' ? $note : null;
    }
}
