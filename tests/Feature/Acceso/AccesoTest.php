<?php

namespace Tests\Feature\Acceso;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Anulacion\PreparaEscenarios;
use Tests\TestCase;

class AccesoTest extends TestCase
{
    use PreparaEscenarios, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararRoles();
    }

    private function entrar(string $email, string $password = 'password', string $ip = '10.0.0.1')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('login'))
            ->post(route('login.store'), ['email' => $email, 'password' => $password]);
    }

    private function fallar(string $email, int $veces, string $ip = '10.0.0.1'): void
    {
        foreach (range(1, $veces) as $intento) {
            $this->entrar($email, 'incorrecta-123', $ip)->assertSessionHasErrors('email');
        }
    }

    private function mensaje(): string
    {
        return session('errors')->first('email');
    }

    public function test_cinco_fallos_bloquean_el_acceso_un_minuto(): void
    {
        $usuario = $this->usuario('cajero');
        $this->fallar($usuario->email, 5);

        $this->entrar($usuario->email);
        $this->assertGuest();
        $this->assertStringContainsString('Demasiados intentos', $this->mensaje());

        $this->travel(61)->seconds();

        $this->entrar($usuario->email)->assertRedirect(route('panel'));
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_las_mayusculas_en_el_correo_no_dan_intentos_extra(): void
    {
        $usuario = $this->usuario('cajero');
        $this->fallar($usuario->email, 3);
        $this->fallar(strtoupper($usuario->email), 2);

        $this->entrar($usuario->email);
        $this->assertGuest();
    }

    public function test_entrar_bien_reinicia_la_cuenta_de_fallos(): void
    {
        $usuario = $this->usuario('cajero');

        foreach ([1, 2] as $ronda) {
            $this->fallar($usuario->email, 4);
            $this->entrar($usuario->email);
            $this->assertAuthenticatedAs($usuario);
            auth()->logout();
        }
    }

    public function test_el_bloqueo_de_una_cuenta_no_afecta_a_las_demas(): void
    {
        $bloqueado = $this->usuario('cajero');
        $otro = $this->usuario('vendedor');
        $this->fallar($bloqueado->email, 5);

        $this->entrar($otro->email);
        $this->assertAuthenticatedAs($otro);
    }

    public function test_probar_muchas_cuentas_desde_un_equipo_tambien_se_bloquea(): void
    {
        $usuario = $this->usuario('cajero');

        foreach (range(1, 20) as $n) {
            $this->fallar("nadie{$n}@lamksports.test", 1);
        }

        $this->entrar($usuario->email);
        $this->assertGuest();
        $this->assertStringContainsString('Demasiados intentos', $this->mensaje());

        $this->entrar($usuario->email, ip: '10.0.0.2');
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_en_local_se_crean_las_cuatro_cuentas_demo(): void
    {
        (new UserSeeder)->run();

        $this->assertSame(4, User::count());
    }

    public function test_en_produccion_no_se_crean_cuentas_demo(): void
    {
        $this->app['env'] = 'production';
        config(['lamkshop.admin_inicial' => ['email' => null, 'password' => null]]);

        (new UserSeeder)->run();

        $this->assertSame(0, User::count());
    }

    public function test_en_produccion_se_crea_solo_el_administrador_configurado(): void
    {
        $this->app['env'] = 'production';

        foreach (['corta', 'password', null] as $clave) {
            config(['lamkshop.admin_inicial' => ['email' => 'duena@tienda.pe', 'password' => $clave]]);
            (new UserSeeder)->run();
        }
        $this->assertSame(0, User::count());

        config(['lamkshop.admin_inicial' => ['email' => 'duena@tienda.pe', 'password' => 'una-clave-larga-2027']]);
        (new UserSeeder)->run();

        $admin = User::sole();
        $this->assertTrue($admin->hasRole('administrador'));
        $this->assertTrue(Hash::check('una-clave-larga-2027', $admin->password));

        // Repetir el seeder no pisa la contraseña que ya se haya cambiado.
        $admin->update(['password' => 'otra-clave-distinta-99']);
        (new UserSeeder)->run();

        $this->assertTrue(Hash::check('otra-clave-distinta-99', $admin->fresh()->password));

        // Tampoco falla ni la revive si esa cuenta fue eliminada.
        $admin->delete();
        (new UserSeeder)->run();

        $this->assertSoftDeleted($admin);
    }
}
