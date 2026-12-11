<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleCategory extends Model
{
    /** Dibujo con que aparece el vehículo en el tablero. */
    public const BOARD_TYPES = [
        "furgon" => "Furgón",
        "camioneta" => "Camioneta",
        "camion" => "Camión con pluma",
        "minicargador" => "Minicargador",
    ];

    protected $fillable = [
        "board_type",
        "name",
        "slug",
        "description",
        "main_counter",
        "default_criticality",
        "requires_certifications",
        "requires_special_certifications",
        "active",
    ];

    protected function casts(): array
    {
        return [
            "requires_certifications" => "boolean",
            "requires_special_certifications" => "boolean",
            "active" => "boolean",
        ];
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, "category_id");
    }

    public function boardType(): string
    {
        return array_key_exists((string) $this->board_type, self::BOARD_TYPES)
            ? $this->board_type
            : self::guessBoardType((string) $this->name);
    }

    public static function guessBoardType(string $name): string
    {
        $name = mb_strtolower($name);

        return match (true) {
            str_contains($name, "minicargador") => "minicargador",
            str_contains($name, "camion"), str_contains($name, "camión"), str_contains($name, "grua"), str_contains($name, "grúa") => "camion",
            (bool) preg_match('/f-?150|hilux|l200|ranger|navara|amarok|dmax|d-max|camioneta|pick/u', $name) => "camioneta",
            default => "furgon",
        };
    }
}
