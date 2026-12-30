<?php

namespace Tests\Feature\CuentasPorPagar;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Documento;
use App\Models\PagoCompra;
use App\Models\Persona;
use App\Models\Proveedor;
use App\Models\User;
use App\Services\CompraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Anulacion\PreparaEscenarios;
use Tests\TestCase;

class PagoProveedorTest extends TestCase
{
    use RefreshDatabase, PreparaEscenarios;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->prepararRoles();
        $this->admin = $this->usuario('administrador');
        $this->fijarTesoreria('TES-EFECTIVO', 'EFECTIVO', 1000);
        $this->fijarTesoreria('TES-BANCO', 'BANCO', 1000);
    }

    private function persona(string $tipo): Persona
    {
        $documento = Documento::firstOrCreate(['codigo' => 'RUC'], ['tipo_documento' => 'RUC', 'estado' => 1]);

        return Persona::create([
            'tipo_persona' => $tipo,
            'documento_id' => $documento->id,
            'numero_documento' => (string) random_int(20000000000, 20999999999),
            'razon_social' => 'Persona de prueba',
            'estado' => 1,
        ]);
    }

    /** Compra al crédito de 10 unidades a S/ 50 + IGV = S/ 590, sin pago inicial. */
    private function comprarAlCredito(): Compra
    {
        $proveedor = Proveedor::create(['persona_id' => $this->persona('juridica')->id, 'estado' => 1]);

        return app(CompraService::class)->registrar([
            'proveedor_id' => $proveedor->id,
            'metodo_pago' => 'CREDITO',
            'detalles' => [['producto_variante_id' => $this->variante(0)->id, 'cantidad' => 10, 'costo_unitario' => 50]],
        ], $this->admin);
    }

    /** Envía exactamente los campos que mandan los formularios de la interfaz. */
    private function pagar(Compra $compra, float $monto, string $metodo = 'EFECTIVO', ?string $desde = null)
    {
        return $this->actingAs($this->admin)
            ->from($desde ?? route('cuentas-por-pagar.index'))
            ->post(route('cuentas-por-pagar.pagos.store', $compra->cuentaPorPagar), [
                'metodo_pago' => $metodo,
                'monto' => $monto,
                'referencia_operacion' => '',
                'observacion' => '',
            ]);
    }

    public function test_la_lista_abre_y_ofrece_pagar(): void
    {
        $this->comprarAlCredito();

        $this->actingAs($this->admin)->get(route('cuentas-por-pagar.index'))
            ->assertOk()
            ->assertSee('PENDIENTE')
            ->assertSee('data-bs-target="#pagarCuentaModal"', false);
    }

    public function test_el_detalle_de_la_compra_ofrece_abonar(): void
    {
        $compra = $this->comprarAlCredito();

        $this->actingAs($this->admin)->get(route('compras.show', $compra))
            ->assertOk()
            ->assertSee('data-bs-target="#pagoCompraModal"', false);
    }

    public function test_un_abono_y_luego_el_saldo_completan_la_deuda(): void
    {
        $compra = $this->comprarAlCredito();

        $this->pagar($compra, 190)->assertSessionHasNoErrors();

        $this->assertSame('PARCIAL', $compra->cuentaPorPagar->fresh()->estado->value);
        $this->assertSame(400.0, (float) $compra->fresh()->saldo_pendiente);
        $this->assertSame(810.0, $this->saldoTesoreria('TES-EFECTIVO'));

        $this->pagar($compra, 400, 'TRANSFERENCIA')->assertSessionHasNoErrors();

        $this->assertSame('PAGADA', $compra->fresh()->estado_pago->value);
        $this->assertSame(600.0, $this->saldoTesoreria('TES-BANCO'));
        $this->actingAs($this->admin)->get(route('cuentas-por-pagar.index'))
            ->assertOk()
            ->assertDontSee('data-bs-target="#pagarCuentaModal"', false);
    }

    public function test_sin_saldo_en_tesoreria_no_queda_ningun_pago_registrado(): void
    {
        $compra = $this->comprarAlCredito();
        $this->fijarTesoreria('TES-EFECTIVO', 'EFECTIVO', 50);

        $this->pagar($compra, 100)->assertSessionHasErrors('error');

        $this->assertSame(0, PagoCompra::count());
        $this->assertSame(590.0, (float) $compra->cuentaPorPagar->fresh()->saldo_pendiente);
        $this->assertSame(50.0, $this->saldoTesoreria('TES-EFECTIVO'));
    }

    public static function pantallas(): array
    {
        return ['lista' => ['cuentas-por-pagar.index'], 'detalle' => ['compras.show']];
    }

    #[DataProvider('pantallas')]
    public function test_un_monto_mayor_al_saldo_se_rechaza_con_un_mensaje_visible(string $pantalla): void
    {
        $compra = $this->comprarAlCredito();
        $url = $pantalla === 'compras.show' ? route($pantalla, $compra) : route($pantalla);

        $this->followingRedirects();
        $this->pagar($compra, 1000, 'EFECTIVO', $url)
            ->assertSee('El monto no puede superar el saldo pendiente.');

        $this->assertSame(0, PagoCompra::count());
    }

    public function test_no_se_puede_pagar_con_credito_ni_mixto(): void
    {
        $compra = $this->comprarAlCredito();

        foreach (['CREDITO', 'MIXTO'] as $metodo) {
            $this->pagar($compra, 100, $metodo)->assertSessionHasErrors('metodo_pago');
        }

        $this->assertSame(0, PagoCompra::count());
    }

    public static function directorios(): array
    {
        return [
            'clientes' => [Cliente::class, 'clientes.forceDelete', 'vendedor'],
            'clientes, cajero' => [Cliente::class, 'clientes.forceDelete', 'cajero'],
            'proveedores' => [Proveedor::class, 'proveedores.forceDelete', 'encargado_almacen'],
        ];
    }

    #[DataProvider('directorios')]
    public function test_solo_el_administrador_elimina_definitivamente(string $modelo, string $ruta, string $rol): void
    {
        $registro = $modelo::create(['persona_id' => $this->persona('natural')->id, 'estado' => 1]);
        $registro->delete();

        $this->actingAs($this->usuario($rol))->delete(route($ruta, $registro->id))->assertForbidden();
        $this->assertNotNull($modelo::withTrashed()->find($registro->id));

        $this->actingAs($this->admin)->delete(route($ruta, $registro->id))->assertRedirect();
        $this->assertNull($modelo::withTrashed()->find($registro->id));
    }
}
