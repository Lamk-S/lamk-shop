<?php

namespace Tests\Feature\Montos;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Comprobante;
use App\Models\Documento;
use App\Models\Persona;
use App\Models\ProductoVariante;
use App\Models\Proveedor;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Anulacion\PreparaEscenarios;
use Tests\TestCase;

class MontosServidorTest extends TestCase
{
    use PreparaEscenarios, RefreshDatabase;

    private User $admin;

    private User $vendedor;

    private ProductoVariante $variante;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->prepararRoles();
        $this->admin = $this->usuario('administrador');
        $this->vendedor = $this->usuario('vendedor');
        $this->abrirTurno($this->admin);
        $this->abrirTurno($this->vendedor);
        $this->fijarTesoreria('TES-EFECTIVO', 'EFECTIVO', 10000);
        $this->fijarTesoreria('TES-BANCO', 'BANCO', 10000);

        $this->variante = $this->variante();
        $this->variante->producto->update(['precio_venta' => 100]);
    }

    /** Venta de 2 unidades a S/ 100 = S/ 200, con el dinero justo o de sobra. */
    private function vende(array $linea = [], array $cambios = [], ?User $usuario = null)
    {
        return $this->actingAs($usuario ?? $this->vendedor)
            ->from(route('ventas.create'))
            ->post(route('ventas.store'), array_merge([
                'metodo_pago' => 'EFECTIVO',
                'monto_recibido' => 200,
                'detalles' => [array_merge([
                    'producto_variante_id' => $this->variante->id,
                    'cantidad' => 2,
                    'precio_unitario' => 100,
                    'descuento' => 0,
                ], $linea)],
            ], $cambios));
    }

    private function persona(string $codigo, string $tipo = 'natural'): Persona
    {
        $documento = Documento::firstOrCreate(['codigo' => $codigo], ['tipo_documento' => $codigo, 'estado' => 1]);

        return Persona::create([
            'tipo_persona' => $tipo,
            'documento_id' => $documento->id,
            'numero_documento' => (string) random_int(10000000, 99999999),
            'razon_social' => 'Persona de prueba',
            'estado' => 1,
        ]);
    }

    private function cliente(string $codigo): Cliente
    {
        return Cliente::create(['persona_id' => $this->persona($codigo)->id, 'estado' => 1]);
    }

    /** Compra de 3 líneas; con IGV el total exacto es S/ 35.52. */
    private function compra(array $cambios = [], array $linea = [], string $documento = 'RUC')
    {
        $proveedor = Proveedor::create(['persona_id' => $this->persona($documento, 'juridica')->id, 'estado' => 1]);

        $detalles = collect(range(1, 3))->map(fn () => array_merge([
            'producto_variante_id' => $this->variante(0)->id,
            'cantidad' => 1,
            'costo_unitario' => '10.03',
            'descuento' => 0,
        ], $linea))->all();

        return $this->actingAs($this->admin)
            ->from(route('compras.create'))
            ->post(route('compras.store'), array_merge([
                'proveedor_id' => $proveedor->id,
                'metodo_pago' => 'EFECTIVO',
                'detalles' => $detalles,
            ], $cambios));
    }

    private function mixta(float $monto, string $metodo = 'EFECTIVO'): array
    {
        return ['metodo_pago' => 'MIXTO', 'pagos' => [['metodo_pago' => $metodo, 'monto' => $monto]]];
    }

    public function test_una_venta_a_precio_de_catalogo_se_registra(): void
    {
        $this->vende()->assertSessionHasNoErrors();

        $this->assertEquals(200, Venta::sole()->total);
    }

    public function test_no_se_acepta_un_precio_distinto_al_del_catalogo(): void
    {
        $this->vende(['precio_unitario' => 1])
            ->assertSessionHasErrors('detalles.0.precio_unitario');

        $this->assertSame(0, Venta::count());
    }

    public function test_el_vendedor_descuenta_hasta_el_10_por_ciento(): void
    {
        $this->vende(['descuento' => '20.01'])->assertSessionHasErrors('detalles.0.descuento');
        $this->assertSame(0, Venta::count());

        $this->vende(['descuento' => '20.00'])->assertSessionHasNoErrors();
        $this->assertEquals(180, Venta::sole()->total);
    }

    public function test_el_administrador_descuenta_mas_pero_nunca_mas_que_la_linea(): void
    {
        $this->vende(['descuento' => '200.01'], usuario: $this->admin)
            ->assertSessionHasErrors('detalles.0.descuento');
        $this->assertSame(0, Venta::count());

        $this->vende(['descuento' => 100], usuario: $this->admin)->assertSessionHasNoErrors();
        $this->assertEquals(100, Venta::sole()->total);
    }

    public function test_una_venta_no_admite_credito_ni_otra_moneda_ni_tres_decimales(): void
    {
        $this->vende(cambios: ['metodo_pago' => 'CREDITO'])->assertSessionHasErrors('metodo_pago');
        $this->vende(cambios: ['metodo_pago' => 'MIXTO', 'pagos' => [['metodo_pago' => 'CREDITO', 'monto' => 200]]])
            ->assertSessionHasErrors('pagos.0.metodo_pago');
        $this->vende(cambios: ['moneda' => 'USD'])->assertSessionHasErrors('moneda');
        $this->vende(['descuento' => '1.005'])->assertSessionHasErrors('detalles.0.descuento');

        $this->assertSame(0, Venta::count());
    }

    public function test_la_factura_exige_un_cliente_con_ruc(): void
    {
        $factura = Comprobante::create([
            'tipo_comprobante' => 'FACTURA', 'serie' => 'F001', 'uso_comprobante' => 'VENTA',
            'correlativo_actual' => 0, 'ambiente' => 'SIMULADO', 'estado' => 1,
        ]);

        $this->vende(cambios: ['comprobante_id' => $factura->id])->assertSessionHasErrors('cliente_id');
        $this->vende(cambios: ['comprobante_id' => $factura->id, 'cliente_id' => $this->cliente('DNI')->id])
            ->assertSessionHasErrors('cliente_id');
        $this->assertSame(0, Venta::count());

        $this->vende(cambios: ['comprobante_id' => $factura->id, 'cliente_id' => $this->cliente('RUC')->id])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Venta::count());
    }

    public function test_una_compra_no_puede_pagar_mas_que_su_total(): void
    {
        $this->compra($this->mixta(35.53))->assertSessionHasErrors('pagos');
        $this->assertSame(0, Compra::count());
        $this->assertSame(10000.0, $this->saldoTesoreria('TES-EFECTIVO'));

        $this->compra($this->mixta(35.52))->assertSessionHasNoErrors();
        $this->assertEquals(35.52, Compra::sole()->total);
        $this->assertEquals(0, Compra::sole()->saldo_pendiente);
    }

    public function test_una_compra_rechaza_montos_y_datos_imposibles(): void
    {
        $this->compra(linea: ['descuento' => 11])->assertSessionHasErrors('detalles.0.descuento');
        $this->compra(linea: ['costo_unitario' => '10.005'])->assertSessionHasErrors('detalles.0.costo_unitario');
        $this->compra(['moneda' => 'USD'])->assertSessionHasErrors('moneda');
        $this->compra($this->mixta(10, 'CREDITO'))->assertSessionHasErrors('pagos.0.metodo_pago');
        $this->compra(documento: 'DNI')->assertSessionHasErrors('proveedor_id');

        $this->assertSame(0, Compra::count());
    }

    public function test_las_pantallas_no_ofrecen_dolares_y_la_venta_avisa_el_limite(): void
    {
        $this->actingAs($this->admin)->get(route('compras.create'))
            ->assertOk()
            ->assertDontSee('USD');

        $this->actingAs($this->vendedor)->get(route('ventas.create'))
            ->assertOk()
            ->assertSee('const DESCUENTO_MAXIMO = 0.1;', false);
        $this->actingAs($this->admin)->get(route('ventas.create'))
            ->assertSee('const DESCUENTO_MAXIMO = 1;', false);
    }
}
