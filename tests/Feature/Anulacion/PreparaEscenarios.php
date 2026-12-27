<?php

namespace Tests\Feature\Anulacion;

use App\Models\Caja;
use App\Models\MovimientoCaja;
use App\Models\MovimientoTesoreria;
use App\Models\Producto;
use App\Models\ProductoVariante;
use App\Models\SesionCaja;
use App\Models\Talla;
use App\Models\Tesoreria;
use App\Models\User;
use App\Models\Venta;
use App\Services\VentaService;
use Database\Seeders\RolesAndPermissionsSeeder;

trait PreparaEscenarios
{
    protected function prepararRoles(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    protected function usuario(string $rol): User
    {
        $usuario = User::factory()->create();
        $usuario->assignRole($rol);

        return $usuario;
    }

    protected function abrirTurno(User $usuario): SesionCaja
    {
        $caja = Caja::factory()->create(['fondo_fijo' => 100]);

        return SesionCaja::factory()->create([
            'caja_id' => $caja->id,
            'user_id' => $usuario->id,
            'saldo_inicial' => 100,
            'saldo_final_esperado' => 100,
        ]);
    }

    protected function variante(int $stock = 20): ProductoVariante
    {
        return ProductoVariante::factory()->create([
            'producto_id' => Producto::factory()->create(['afecto_igv' => true])->id,
            'talla_id' => Talla::factory()->create()->id,
            'stock_actual' => $stock,
        ]);
    }

    /** Venta de 2 unidades a S/ 214 = S/ 428. */
    protected function vender(User $usuario, ProductoVariante $variante, array $pago = []): Venta
    {
        return app(VentaService::class)->registrar(array_merge([
            'metodo_pago' => 'EFECTIVO',
            'monto_recibido' => 428,
            'detalles' => [[
                'producto_variante_id' => $variante->id,
                'cantidad' => 2,
                'precio_unitario' => 214,
                'descuento' => 0,
            ]],
        ], $pago), $usuario);
    }

    protected function saldoTesoreria(string $codigo): float
    {
        return (float) (Tesoreria::where('codigo', $codigo)->value('saldo_actual') ?? 0);
    }

    protected function fijarTesoreria(string $codigo, string $tipo, float $saldo): void
    {
        Tesoreria::updateOrCreate(
            ['codigo' => $codigo],
            ['nombre' => $codigo, 'tipo_cuenta' => $tipo, 'saldo_actual' => $saldo, 'estado' => 1]
        );
    }

    /** Todo lo que una anulación puede tocar, para comparar antes y después. */
    protected function foto(SesionCaja $turno, ProductoVariante $variante): array
    {
        return [
            'stock' => (int) ProductoVariante::withTrashed()->find($variante->id)->stock_actual,
            'caja' => (float) $turno->fresh()->saldo_final_esperado,
            'efectivo' => $this->saldoTesoreria('TES-EFECTIVO'),
            'banco' => $this->saldoTesoreria('TES-BANCO'),
            'mov_caja' => MovimientoCaja::count(),
            'mov_tesoreria' => MovimientoTesoreria::count(),
        ];
    }
}
