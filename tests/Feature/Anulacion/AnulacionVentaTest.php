<?php

namespace Tests\Feature\Anulacion;

use App\Enums\EstadoDocumentoVenta;
use App\Models\Venta;
use App\Services\CajaService;
use App\Services\VentaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AnulacionVentaTest extends TestCase
{
    use RefreshDatabase, PreparaEscenarios;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->prepararRoles();
    }

    private function anular(Venta $venta, $usuario): void
    {
        app(VentaService::class)->anular($venta, 'Error al cobrar', $usuario);
    }

    public static function formasDePago(): array
    {
        return [
            'efectivo con vuelto' => [['monto_recibido' => 450]],
            'efectivo exacto' => [[]],
            'tarjeta' => [['metodo_pago' => 'TARJETA']],
            'yape' => [['metodo_pago' => 'YAPE']],
            'mixto' => [['metodo_pago' => 'MIXTO', 'pagos' => [
                ['metodo_pago' => 'EFECTIVO', 'monto' => 200],
                ['metodo_pago' => 'YAPE', 'monto' => 228],
            ]]],
        ];
    }

    #[DataProvider('formasDePago')]
    public function test_en_turno_abierto_todo_vuelve_a_como_estaba(array $pago): void
    {
        $cajero = $this->usuario('cajero');
        $turno = $this->abrirTurno($cajero);
        $variante = $this->variante();
        $antes = $this->foto($turno, $variante);

        $venta = $this->vender($cajero, $variante, $pago);
        $this->anular($venta, $cajero);
        $despues = $this->foto($turno, $variante);

        foreach (['stock', 'caja', 'efectivo', 'banco'] as $clave) {
            $this->assertEquals($antes[$clave], $despues[$clave], $clave);
        }
        $venta->refresh();
        $this->assertSame(EstadoDocumentoVenta::ANULADA, $venta->estado_documento);
        $this->assertSame('Error al cobrar', $venta->motivo_anulacion);
    }

    public function test_con_el_turno_cerrado_el_efectivo_sale_de_tesoreria_por_el_neto(): void
    {
        $cajero = $this->usuario('cajero');
        $turno = $this->abrirTurno($cajero);
        $variante = $this->variante();
        $venta = $this->vender($cajero, $variante, ['monto_recibido' => 450]);
        app(CajaService::class)->cerrarCaja($turno, 528, null, $cajero);
        $this->fijarTesoreria('TES-EFECTIVO', 'EFECTIVO', 1000);
        $antes = $this->foto($turno, $variante);

        $this->anular($venta, $cajero);
        $despues = $this->foto($turno, $variante);

        $this->assertEquals(572, $despues['efectivo']);
        $this->assertEquals($antes['caja'], $despues['caja']);
        $this->assertEquals($antes['mov_caja'], $despues['mov_caja']);
        $this->assertEquals(20, $despues['stock']);
    }

    public function test_sin_saldo_en_tesoreria_se_rechaza_y_nada_cambia(): void
    {
        $cajero = $this->usuario('cajero');
        $turno = $this->abrirTurno($cajero);
        $variante = $this->variante();
        $venta = $this->vender($cajero, $variante);
        app(CajaService::class)->cerrarCaja($turno, 528, null, $cajero);
        $this->fijarTesoreria('TES-EFECTIVO', 'EFECTIVO', 10);
        $antes = $this->foto($turno, $variante);

        try {
            $this->anular($venta, $cajero);
            $this->fail('La anulación debió rechazarse.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Saldo insuficiente en tesorería.', $e->getMessage());
        }

        $this->assertEquals($antes, $this->foto($turno, $variante));
        $this->assertSame(EstadoDocumentoVenta::EMITIDA, $venta->fresh()->estado_documento);
    }

    public function test_anular_dos_veces_no_crea_movimientos_nuevos(): void
    {
        $cajero = $this->usuario('cajero');
        $turno = $this->abrirTurno($cajero);
        $variante = $this->variante();
        $venta = $this->vender($cajero, $variante, ['metodo_pago' => 'TARJETA']);
        $this->anular($venta, $cajero);
        $antes = $this->foto($turno, $variante);

        $this->anular($venta, $cajero);

        $this->assertEquals($antes, $this->foto($turno, $variante));
    }

    public function test_se_puede_anular_aunque_la_variante_se_haya_eliminado(): void
    {
        $cajero = $this->usuario('cajero');
        $turno = $this->abrirTurno($cajero);
        $variante = $this->variante();
        $venta = $this->vender($cajero, $variante);
        $variante->delete();

        $this->anular($venta, $cajero);

        $this->assertEquals(20, $this->foto($turno, $variante)['stock']);
    }

    private function pedirAnulacion(Venta $venta, $usuario, array $datos = ['motivo_anulacion' => 'Cliente desistió'])
    {
        return $this->actingAs($usuario)
            ->from(route('ventas.show', $venta))
            ->delete(route('ventas.destroy', $venta), $datos);
    }

    public function test_otro_cajero_no_puede_anular_una_venta_de_un_turno_abierto(): void
    {
        $duenio = $this->usuario('cajero');
        $turno = $this->abrirTurno($duenio);
        $variante = $this->variante();
        $venta = $this->vender($duenio, $variante);
        $antes = $this->foto($turno, $variante);

        $this->pedirAnulacion($venta, $this->usuario('cajero'))->assertSessionHasErrors('error');

        $this->assertEquals($antes, $this->foto($turno, $variante));
        $this->assertSame(EstadoDocumentoVenta::EMITIDA, $venta->fresh()->estado_documento);
    }

    public function test_el_rechazo_se_muestra_en_pantalla(): void
    {
        $duenio = $this->usuario('cajero');
        $this->abrirTurno($duenio);
        $venta = $this->vender($duenio, $this->variante());

        $this->followingRedirects();
        $this->pedirAnulacion($venta, $this->usuario('cajero'))
            ->assertOk()
            ->assertSee('Solo quien abrió el turno o un administrador');
    }

    public function test_el_duenio_del_turno_y_el_administrador_si_pueden(): void
    {
        $duenio = $this->usuario('cajero');
        $this->abrirTurno($duenio);
        $variante = $this->variante();

        foreach ([$duenio, $this->usuario('administrador')] as $usuario) {
            $venta = $this->vender($duenio, $variante);
            $this->pedirAnulacion($venta, $usuario)
                ->assertRedirect(route('ventas.index'))
                ->assertSessionHasNoErrors();
            $this->assertSame(EstadoDocumentoVenta::ANULADA, $venta->fresh()->estado_documento);
        }
    }

    public function test_con_el_turno_cerrado_basta_el_permiso_de_anular(): void
    {
        $duenio = $this->usuario('cajero');
        $turno = $this->abrirTurno($duenio);
        $venta = $this->vender($duenio, $this->variante());
        app(CajaService::class)->cerrarCaja($turno, 528, null, $duenio);

        $this->pedirAnulacion($venta, $this->usuario('cajero'))->assertSessionHasNoErrors();

        $this->assertSame(EstadoDocumentoVenta::ANULADA, $venta->fresh()->estado_documento);
    }

    public function test_sin_motivo_o_sin_permiso_se_rechaza(): void
    {
        $cajero = $this->usuario('cajero');
        $this->abrirTurno($cajero);
        $venta = $this->vender($cajero, $this->variante());

        $this->pedirAnulacion($venta, $cajero, [])->assertSessionHasErrors('motivo_anulacion');
        $this->pedirAnulacion($venta, $this->usuario('vendedor'))->assertForbidden();

        $this->assertSame(EstadoDocumentoVenta::EMITIDA, $venta->fresh()->estado_documento);
    }

    public function test_el_historial_pide_el_motivo_y_usa_la_ruta_con_nombre(): void
    {
        $cajero = $this->usuario('cajero');
        $this->abrirTurno($cajero);
        $venta = $this->vender($cajero, $this->variante());

        $this->actingAs($cajero)->get(route('ventas.index'))
            ->assertOk()
            ->assertSee('<textarea class="form-control bg-light" name="motivo_anulacion"', false)
            ->assertSee('data-url="' . route('ventas.destroy', $venta) . '"', false)
            ->assertDontSee('Anulada desde el historial por el usuario');
    }

    public function test_el_boton_de_anular_no_aparece_si_no_corresponde(): void
    {
        $duenio = $this->usuario('cajero');
        $this->abrirTurno($duenio);
        $venta = $this->vender($duenio, $this->variante());
        $boton = 'data-url="' . route('ventas.destroy', $venta) . '"';

        $otro = $this->usuario('cajero');
        $this->actingAs($otro)->get(route('ventas.index'))->assertOk()->assertDontSee($boton, false);
        $this->actingAs($otro)->get(route('ventas.show', $venta))->assertOk()->assertDontSee('anularVentaModal');

        $this->anular($venta, $duenio);
        $this->actingAs($duenio)->get(route('ventas.index'))->assertOk()
            ->assertDontSee($boton, false)
            ->assertSee('bg-danger bg-opacity-10', false);
        $this->actingAs($duenio)->get(route('ventas.show', $venta))->assertOk()
            ->assertDontSee('anularVentaModal')
            ->assertSee('Venta Anulada');
    }
}
