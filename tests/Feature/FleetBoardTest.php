<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Maintenance;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\FleetBoardService;
use Tests\TestCase;

class FleetBoardTest extends TestCase
{
    public function test_el_tipo_de_dibujo_sale_del_nombre_de_la_categoria(): void
    {
        $this->assertSame('furgon', VehicleCategory::guessBoardType('Partner'));
        $this->assertSame('furgon', VehicleCategory::guessBoardType('Berlingo'));
        $this->assertSame('furgon', VehicleCategory::guessBoardType('Combo'));
        $this->assertSame('camioneta', VehicleCategory::guessBoardType('F150'));
        $this->assertSame('camion', VehicleCategory::guessBoardType('Camion'));
        $this->assertSame('camion', VehicleCategory::guessBoardType('Grúa Chevrolet Chica'));
        $this->assertSame('camion', VehicleCategory::guessBoardType('Grúa Foton'));
        $this->assertSame('minicargador', VehicleCategory::guessBoardType('Minicargador'));

        $category = new VehicleCategory(['name' => 'Partner', 'board_type' => 'camioneta']);
        $this->assertSame('camioneta', $category->boardType());
    }

    public function test_sin_avisos_es_verde_y_esta_en_operacion(): void
    {
        $card = $this->card([], []);

        $this->assertSame('verde', $card['color']);
        $this->assertSame('operacion', $card['zone']);
        $this->assertNull($card['column']);
        $this->assertSame('Partner', $card['label']);
    }

    public function test_recien_ingresado_va_al_taller_en_amarillo(): void
    {
        $card = $this->card([$this->maintenance(10, 'recien_ingresado')], []);

        $this->assertSame('amarillo', $card['color']);
        $this->assertSame('taller', $card['zone']);
        $this->assertSame('recien_ingresado', $card['column']);
    }

    public function test_en_reparacion_o_esperando_es_rojo_y_manda_el_estado_mas_avanzado(): void
    {
        $card = $this->card([
            $this->maintenance(10, 'recien_ingresado'),
            $this->maintenance(11, 'pendiente_repuestos'),
        ], []);

        $this->assertSame('rojo', $card['color']);
        $this->assertSame('pendiente_repuestos', $card['column']);
        $this->assertSame(11, $card['maintenance']['id']);
        $this->assertSame(2, $card['maintenance']['open_count']);
        $this->assertSame('rojo', $this->card([$this->maintenance(12, 'pendiente_decision')], [])['color']);
        $this->assertSame('en_reparacion', $this->card([$this->maintenance(13, 'in_progress')], [])['column']);
    }

    public function test_avisos_de_documentos_y_plan(): void
    {
        $this->assertSame('rojo', $this->card([], [$this->alert('documento_circulacion_vencido', 'SOAP vencido')])['color']);
        $this->assertSame('amarillo', $this->card([], [$this->alert('documento_circulacion_por_vencer', 'SOAP por vencer')])['color']);

        $card = $this->card([], [$this->alert('mantencion_vencida', 'Cambio de aceite vencido')]);
        $this->assertSame('amarillo', $card['color']);
        $this->assertSame('operacion', $card['zone']);
        $this->assertSame(['Cambio de aceite vencido'], $card['reasons']);
    }

    public function test_sin_categoria_el_dibujo_sale_de_marca_y_modelo(): void
    {
        $vehicle = new Vehicle(['license_plate' => 'KCRX-30', 'brand' => 'FORD', 'model' => 'F150', 'status' => 'active']);
        $vehicle->id = 2;
        $vehicle->setRelation('category', null);

        $card = app(FleetBoardService::class)->card($vehicle, collect(), collect());

        $this->assertSame('camioneta', $card['type']);
    }

    private function card(array $maintenances, array $alerts): array
    {
        $vehicle = new Vehicle(['license_plate' => 'ABCD-11', 'brand' => 'Partner', 'model' => 'Partner', 'status' => 'active']);
        $vehicle->id = 1;
        $vehicle->setRelation('category', new VehicleCategory(['name' => 'Partner']));

        return app(FleetBoardService::class)->card($vehicle, collect($maintenances), collect($alerts));
    }

    private function maintenance(int $id, string $status): Maintenance
    {
        $maintenance = new Maintenance(['status' => $status, 'priority' => 'media']);
        $maintenance->id = $id;
        $maintenance->created_at = now()->subDays(3);
        $maintenance->setRelation('responsibleTechnician', null);

        return $maintenance;
    }

    private function alert(string $type, string $title): Alert
    {
        return new Alert(['type' => $type, 'title' => $title]);
    }
}
