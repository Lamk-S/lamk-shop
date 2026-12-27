<?php

namespace Tests\Feature\Anulacion;

use App\Enums\EstadoDocumentoCompra;
use App\Enums\EstadoPago;
use App\Models\Compra;
use App\Models\Documento;
use App\Models\MovimientoTesoreria;
use App\Models\Persona;
use App\Models\ProductoVariante;
use App\Models\Proveedor;
use App\Models\User;
use App\Services\CompraService;
use App\Services\CuentasPorPagarService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AnulacionCompraTest extends TestCase
{
    use RefreshDatabase, PreparaEscenarios;

    private User $almacen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->prepararRoles();
        $this->almacen = $this->usuario('encargado_almacen');
        $this->fijarTesoreria('TES-EFECTIVO', 'EFECTIVO', 1000);
        $this->fijarTesoreria('TES-BANCO', 'BANCO', 1000);
    }

    /** Compra de 10 unidades a S/ 50 + IGV = S/ 590. */
    private function comprar(ProductoVariante $variante, string $metodo): Compra
    {
        $documento = Documento::firstOrCreate(['codigo' => 'RUC'], ['tipo_documento' => 'RUC', 'estado' => 1]);
        $persona = Persona::create([
            'tipo_persona' => 'juridica',
            'documento_id' => $documento->id,
            'numero_documento' => (string) random_int(20000000000, 20999999999),
            'razon_social' => 'Proveedor de prueba',
            'estado' => 1,
        ]);
        $proveedor = Proveedor::create(['persona_id' => $persona->id, 'estado' => 1]);

        return app(CompraService::class)->registrar([
            'proveedor_id' => $proveedor->id,
            'metodo_pago' => $metodo,
            'detalles' => [['producto_variante_id' => $variante->id, 'cantidad' => 10, 'costo_unitario' => 50]],
        ], $this->almacen);
    }

    private function anular(Compra $compra): void
    {
        app(CompraService::class)->anular($compra, 'Mercadería equivocada', $this->almacen);
    }

    public static function medios(): array
    {
        return ['efectivo' => ['EFECTIVO', 'TES-EFECTIVO'], 'transferencia' => ['TRANSFERENCIA', 'TES-BANCO']];
    }

    #[DataProvider('medios')]
    public function test_una_compra_pagada_devuelve_dinero_y_stock(string $metodo, string $cuenta): void
    {
        $variante = $this->variante(0);
        $compra = $this->comprar($variante, $metodo);
        $this->assertEquals(410, $this->saldoTesoreria($cuenta));

        $this->anular($compra);

        $this->assertEquals(1000, $this->saldoTesoreria($cuenta));
        $this->assertEquals(0, $variante->fresh()->stock_actual);
        $compra->refresh();
        $this->assertSame(EstadoDocumentoCompra::ANULADA, $compra->estado_documento);
        $this->assertSame(EstadoPago::ANULADA, $compra->cuentaPorPagar->estado);
        $this->assertEquals(0, $compra->pagos()->where('estado', 1)->count());
        $this->assertSame(EstadoPago::ANULADA, $compra->estado_pago);
        $this->assertEquals(0, $compra->monto_pagado);
        $this->assertEquals(0, $compra->saldo_pendiente);
    }

    public function test_una_compra_al_credito_devuelve_solo_los_pagos_parciales(): void
    {
        $compra = $this->comprar($this->variante(0), 'CREDITO');
        $pagos = app(CuentasPorPagarService::class);
        $pagos->registrarPago($compra->cuentaPorPagar, ['metodo_pago' => 'EFECTIVO', 'monto' => 100], $this->almacen);
        $pagos->registrarPago($compra->cuentaPorPagar->fresh(), ['metodo_pago' => 'YAPE', 'monto' => 50], $this->almacen);

        $this->anular($compra);

        $this->assertEquals(1000, $this->saldoTesoreria('TES-EFECTIVO'));
        $this->assertEquals(1000, $this->saldoTesoreria('TES-BANCO'));
    }

    public function test_anular_dos_veces_no_devuelve_el_dinero_dos_veces(): void
    {
        $compra = $this->comprar($this->variante(0), 'EFECTIVO');
        $this->anular($compra);
        $movimientos = MovimientoTesoreria::count();

        $this->anular($compra);

        $this->assertEquals($movimientos, MovimientoTesoreria::count());
        $this->assertEquals(1000, $this->saldoTesoreria('TES-EFECTIVO'));
    }

    public function test_si_la_mercaderia_ya_se_vendio_se_rechaza_y_nada_cambia(): void
    {
        $variante = $this->variante(0);
        $compra = $this->comprar($variante, 'EFECTIVO');
        $variante->fresh()->update(['stock_actual' => 4]);
        $movimientos = MovimientoTesoreria::count();

        try {
            $this->anular($compra);
            $this->fail('La anulación debió rechazarse.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('no tiene stock suficiente', $e->getMessage());
        }

        $this->assertEquals(4, $variante->fresh()->stock_actual);
        $this->assertEquals(410, $this->saldoTesoreria('TES-EFECTIVO'));
        $this->assertEquals($movimientos, MovimientoTesoreria::count());
        $this->assertSame(EstadoDocumentoCompra::RECEPCIONADA, $compra->fresh()->estado_documento);
    }

    public function test_se_puede_anular_aunque_la_variante_se_haya_eliminado(): void
    {
        $variante = $this->variante(0);
        $compra = $this->comprar($variante, 'EFECTIVO');
        $variante->fresh()->delete();

        $this->anular($compra);

        $this->assertEquals(0, ProductoVariante::withTrashed()->find($variante->id)->stock_actual);
    }

    public function test_el_historial_pide_el_motivo_y_permite_anular(): void
    {
        $compra = $this->comprar($this->variante(0), 'EFECTIVO');

        $this->actingAs($this->almacen)->get(route('compras.index'))
            ->assertOk()
            ->assertSee('<textarea class="form-control bg-light" name="motivo_anulacion"', false)
            ->assertSee('data-url="' . route('compras.destroy', $compra) . '"', false);

        $this->actingAs($this->almacen)
            ->delete(route('compras.destroy', $compra), ['motivo_anulacion' => 'Duplicada'])
            ->assertRedirect(route('compras.index'))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->almacen)->get(route('compras.index'))
            ->assertOk()
            ->assertDontSee('data-url="' . route('compras.destroy', $compra) . '"', false);
    }
}
