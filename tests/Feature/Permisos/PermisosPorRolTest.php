<?php

namespace Tests\Feature\Permisos;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Anulacion\PreparaEscenarios;
use Tests\TestCase;

class PermisosPorRolTest extends TestCase
{
    use RefreshDatabase;
    use PreparaEscenarios;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->prepararRoles();
    }

    /** Un registro en la papelera de cada módulo. Devuelve [tabla, url base, id]. */
    private function eliminado(string $modulo): array
    {
        $comunes = ['estado' => 1, 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => now()];

        $id = match ($modulo) {
            'categorias', 'marcas' => DB::table($modulo)->insertGetId(['nombre' => 'Prueba'] + $comunes),
            'tallas' => DB::table('tallas')->insertGetId(['codigo' => 'ZZ', 'nombre' => 'ZZ', 'tipo_talla' => 'ROPA'] + $comunes),
            'cajas' => DB::table('cajas')->insertGetId(['codigo' => 'CAJ-99', 'nombre' => 'Prueba', 'fondo_fijo' => 100] + $comunes),
            'users' => User::factory()->create(['deleted_at' => now()])->id,
            'clientes', 'proveedores' => DB::table($modulo)->insertGetId(['persona_id' => $this->persona()] + $comunes),
        };

        return [$modulo, "/{$modulo}/{$id}", $id];
    }

    private function persona(): int
    {
        $documento = DB::table('documentos')->insertGetId(['codigo' => 'DNI', 'tipo_documento' => 'DNI', 'estado' => 1]);

        return DB::table('personas')->insertGetId([
            'tipo_persona' => 'natural', 'documento_id' => $documento, 'numero_documento' => '11111111',
            'nombres' => 'Ana', 'apellidos' => 'Prueba', 'estado' => 1,
        ]);
    }

    public static function modulosConPapelera(): array
    {
        return [
            'usuarios' => ['users', 'cajero', 'administrador'],
            'cajas' => ['cajas', 'cajero', 'administrador'],
            'categorias' => ['categorias', 'vendedor', 'encargado_almacen'],
            'marcas' => ['marcas', 'vendedor', 'encargado_almacen'],
            'tallas' => ['tallas', 'vendedor', 'encargado_almacen'],
            'clientes' => ['clientes', 'encargado_almacen', 'cajero'],
            'proveedores' => ['proveedores', 'vendedor', 'encargado_almacen'],
        ];
    }

    #[DataProvider('modulosConPapelera')]
    public function test_restaurar_y_eliminar_definitivamente_exigen_permiso(string $modulo, string $sinPermiso, string $conPermiso): void
    {
        [$tabla, $url, $id] = $this->eliminado($modulo);
        $intruso = $this->usuario($sinPermiso);

        $this->actingAs($intruso)->patch("{$url}/restore")->assertForbidden();
        $this->actingAs($intruso)->delete("{$url}/force")->assertForbidden();
        $this->assertNotNull(DB::table($tabla)->where('id', $id)->value('deleted_at'));

        $this->actingAs($this->usuario($conPermiso))->patch("{$url}/restore")->assertRedirect();
        $this->assertNull(DB::table($tabla)->where('id', $id)->value('deleted_at'));
    }

    public function test_los_tickets_exigen_permiso(): void
    {
        $this->fijarTesoreria('TES-EFECTIVO', 'EFECTIVO', 0);
        $cajero = $this->usuario('cajero');
        $turno = $this->abrirTurno($cajero);
        $variante = $this->variante();
        $venta = $this->vender($cajero, $variante);
        $kardex = DB::table('kardex')->value('id');
        $almacen = $this->usuario('encargado_almacen');

        $this->actingAs($almacen)->get("/ventas/{$venta->id}/ticket")->assertForbidden();
        $this->actingAs($almacen)->get("/sesiones-caja/{$turno->id}/ticket")->assertForbidden();
        $this->actingAs($cajero)->get("/kardex/{$kardex}/ticket")->assertForbidden();

        $this->actingAs($cajero)->get("/ventas/{$venta->id}/ticket")->assertOk();
        $this->actingAs($cajero)->get("/sesiones-caja/{$turno->id}/ticket")->assertOk();
        $this->actingAs($almacen)->get("/kardex/{$kardex}/ticket")->assertOk();
    }

    public function test_el_detalle_de_comprobantes_exige_permiso(): void
    {
        $id = DB::table('comprobantes')->insertGetId(['tipo_comprobante' => 'TICKET', 'serie' => 'T009', 'estado' => 1]);

        $this->actingAs($this->usuario('vendedor'))->get("/comprobantes/{$id}")->assertForbidden();
    }

    public function test_almacen_no_entra_a_cuentas_por_pagar(): void
    {
        $this->actingAs($this->usuario('administrador'))->get('/cuentas-por-pagar')->assertOk();
        $this->actingAs($this->usuario('encargado_almacen'))->get('/cuentas-por-pagar')->assertForbidden();
        $almacen = $this->usuario('encargado_almacen');
        $proveedor = DB::table('proveedores')->insertGetId(['persona_id' => $this->persona(), 'estado' => 1]);
        $compra = DB::table('compras')->insertGetId(['proveedor_id' => $proveedor, 'user_id' => $almacen->id, 'fecha_emision' => now()]);
        $cuenta = DB::table('cuentas_por_pagar')->insertGetId([
            'compra_id' => $compra, 'proveedor_id' => $proveedor, 'total' => 50, 'saldo_pendiente' => 50, 'fecha_emision' => today(),
        ]);
        $this->actingAs($almacen)->post("/cuentas-por-pagar/{$cuenta}/pagos", ['metodo_pago' => 'EFECTIVO', 'monto' => 10])->assertForbidden();
        $this->assertSame(0, DB::table('pagos_compra')->count());
    }

    public function test_otro_cajero_no_puede_cerrar_un_turno_ajeno(): void
    {
        $turno = $this->abrirTurno($this->usuario('cajero'));

        $this->actingAs($this->usuario('cajero'))
            ->delete("/sesiones-caja/{$turno->id}", ['saldo_final_declarado' => 100])
            ->assertForbidden();

        $this->assertSame('ABIERTA', DB::table('sesiones_caja')->value('estado_sesion'));
    }

    public static function quienCierra(): array
    {
        return ['el dueño del turno' => [false], 'un administrador' => [true]];
    }

    #[DataProvider('quienCierra')]
    public function test_cierran_el_turno_su_dueno_o_un_administrador(bool $comoAdministrador): void
    {
        $this->fijarTesoreria('TES-EFECTIVO', 'EFECTIVO', 0);
        $dueno = $this->usuario('cajero');
        $turno = $this->abrirTurno($dueno);
        $quien = $comoAdministrador ? $this->usuario('administrador') : $dueno;

        $this->actingAs($quien)
            ->delete("/sesiones-caja/{$turno->id}", ['saldo_final_declarado' => 100])
            ->assertRedirect(route('sesiones-caja.index'));

        $this->assertSame('CERRADA', DB::table('sesiones_caja')->value('estado_sesion'));
    }

    public static function menus(): array
    {
        $caja = ['ventas.create', 'ventas.index', 'sesiones-caja.index', 'movimientos-caja.index', 'productos.index', 'producto-variantes.index', 'clientes.index'];

        return [
            'vendedor' => ['vendedor', $caja, ['Gestión Principal', 'Op. Comerciales', 'Finanzas', 'Inventario Deportivo', 'Contactos'], true],
            'cajero' => ['cajero', $caja, ['Gestión Principal', 'Op. Comerciales', 'Finanzas', 'Inventario Deportivo', 'Contactos'], true],
            'encargado_almacen' => ['encargado_almacen',
                ['compras.create', 'compras.index', 'kardex.index', 'productos.index', 'producto-variantes.index', 'categorias.index', 'marcas.index', 'tallas.index', 'proveedores.index'],
                ['Gestión Principal', 'Op. Comerciales', 'Inventario Deportivo', 'Contactos'], false],
        ];
    }

    #[DataProvider('menus')]
    public function test_cada_rol_ve_solo_su_menu(string $rol, array $rutas, array $secciones, bool $usaCaja): void
    {
        $this->actingAs($this->usuario($rol));
        $menu = view('components.navigation-menu')->render();

        preg_match_all('/href="(?!#)([^"]+)"/', $menu, $enlaces);
        preg_match_all('/sb-sidenav-menu-heading[^>]*>([^<]+)</', $menu, $titulos);

        $esperados = array_map(fn ($ruta) => route($ruta), array_merge(['panel'], $rutas, $usaCaja ? ['sesiones-caja.create'] : []));

        $this->assertEqualsCanonicalizing($esperados, array_values(array_unique($enlaces[1])));
        $this->assertSame($secciones, $titulos[1]);
        $this->assertSame($usaCaja, str_contains($menu, 'Estado de Terminal'));
    }

    #[DataProvider('menus')]
    public function test_cada_entrada_visible_abre(string $rol, array $rutas): void
    {
        $this->actingAs($this->usuario($rol));

        // Las pantallas de venta y compra necesitan datos de arranque; basta con que no nieguen el acceso.
        foreach ($rutas as $ruta) {
            $estado = $this->get(route($ruta))->getStatusCode();
            $this->assertContains($estado, [200, 302], "{$rol} no puede abrir {$ruta}: {$estado}");
        }
    }
}
