<?php

namespace Tests\Feature\Tesoreria;

use App\Models\MovimientoTesoreria;
use App\Models\Tesoreria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Feature\Anulacion\PreparaEscenarios;
use Tests\TestCase;

class MovimientoManualTest extends TestCase
{
    use PreparaEscenarios, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->prepararRoles();
        $this->admin = $this->usuario('administrador');
        $this->fijarTesoreria('TES-EFECTIVO', 'EFECTIVO', 100);
        $this->fijarTesoreria('TES-BANCO', 'BANCO', 500);
    }

    private function datos(string $codigo, array $cambios = []): array
    {
        return array_merge([
            'tesoreria_id' => Tesoreria::where('codigo', $codigo)->value('id'),
            'tipo' => 'INGRESO',
            'monto' => '250.50',
            'descripcion' => 'Aporte de capital',
            'numero_operacion' => 'OP-001',
            'token' => (string) Str::uuid(),
        ], $cambios);
    }

    private function enviar(array $datos, ?User $usuario = null)
    {
        return $this->actingAs($usuario ?? $this->admin)
            ->from(route('tesorerias.index'))
            ->post(route('tesorerias.movimientos.store'), $datos);
    }

    public function test_un_deposito_sube_el_saldo_y_queda_en_el_historial(): void
    {
        $this->enviar($this->datos('TES-EFECTIVO'))
            ->assertRedirect(route('tesorerias.index'))
            ->assertSessionHas('success');

        $this->assertSame(350.50, $this->saldoTesoreria('TES-EFECTIVO'));

        $movimiento = MovimientoTesoreria::sole();
        $this->assertSame('DEPOSITO', $movimiento->origen->value);
        $this->assertSame('INGRESO', $movimiento->tipo->value);
        $this->assertEquals($this->admin->id, $movimiento->user_id);
        $this->assertEquals(100, $movimiento->saldo_anterior);
        $this->assertEquals(350.50, $movimiento->saldo_posterior);
        $this->assertSame('OP-001', $movimiento->numero_operacion);
    }

    public function test_un_retiro_baja_el_saldo(): void
    {
        $this->enviar($this->datos('TES-BANCO', ['tipo' => 'EGRESO', 'monto' => '500']))
            ->assertSessionHas('success');

        $this->assertSame(0.0, $this->saldoTesoreria('TES-BANCO'));
        $this->assertSame('RETIRO', MovimientoTesoreria::sole()->origen->value);
    }

    public function test_no_se_puede_retirar_mas_de_lo_que_hay(): void
    {
        $this->enviar($this->datos('TES-EFECTIVO', ['tipo' => 'EGRESO', 'monto' => '100.01']))
            ->assertRedirect(route('tesorerias.index'))
            ->assertSessionHas('error', 'Saldo insuficiente en tesorería.');

        $this->assertSame(100.0, $this->saldoTesoreria('TES-EFECTIVO'));
        $this->assertSame(0, MovimientoTesoreria::count());
    }

    public function test_el_mismo_formulario_enviado_dos_veces_cuenta_una_sola(): void
    {
        $datos = $this->datos('TES-EFECTIVO');

        $this->enviar($datos)->assertSessionHas('success');
        $this->enviar($datos)
            ->assertSessionHas('error')
            ->assertSessionMissing('_old_input');

        $this->assertSame(350.50, $this->saldoTesoreria('TES-EFECTIVO'));
        $this->assertSame(1, MovimientoTesoreria::count());
    }

    public function test_rechaza_datos_invalidos(): void
    {
        foreach (['0', '-5', '10.999', 'abc', '1e3'] as $monto) {
            $this->enviar($this->datos('TES-EFECTIVO', ['monto' => $monto]))
                ->assertSessionHasErrors('monto');
        }

        $this->enviar($this->datos('TES-EFECTIVO', ['descripcion' => '']))
            ->assertSessionHasErrors('descripcion');
        $this->enviar($this->datos('TES-EFECTIVO', ['tipo' => 'AJUSTE']))
            ->assertSessionHasErrors('tipo');

        $inactiva = $this->datos('TES-BANCO');
        Tesoreria::where('codigo', 'TES-BANCO')->update(['estado' => 0]);
        $this->enviar($inactiva)->assertSessionHasErrors('tesoreria_id');

        $this->assertSame(0, MovimientoTesoreria::count());
    }

    public function test_solo_el_administrador_puede_registrar_movimientos(): void
    {
        foreach (['vendedor', 'cajero', 'encargado_almacen'] as $rol) {
            $this->enviar($this->datos('TES-EFECTIVO'), $this->usuario($rol))->assertForbidden();
        }

        $this->assertSame(0, MovimientoTesoreria::count());
    }

    public function test_la_pantalla_ofrece_el_formulario_y_muestra_los_errores(): void
    {
        $this->actingAs($this->admin)->get(route('tesorerias.index'))
            ->assertOk()
            ->assertSee(route('tesorerias.movimientos.store'), false)
            ->assertSee('Nuevo movimiento');

        $this->followingRedirects()
            ->enviar($this->datos('TES-EFECTIVO', ['tipo' => 'EGRESO', 'monto' => '999']))
            ->assertOk()
            ->assertSee('Saldo insuficiente en tesorería.')
            ->assertSee('value="999"', false);
    }
}
