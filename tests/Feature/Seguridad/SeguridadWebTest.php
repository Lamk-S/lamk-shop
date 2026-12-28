<?php

namespace Tests\Feature\Seguridad;

use App\Events\BarcodeScanned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ViewErrorBag;
use Tests\Feature\Anulacion\PreparaEscenarios;
use Tests\TestCase;

class SeguridadWebTest extends TestCase
{
    use RefreshDatabase;
    use PreparaEscenarios;

    public function test_el_escaner_queda_cerrado_si_no_hay_clave_configurada(): void
    {
        Event::fake([BarcodeScanned::class]);
        config(['escaner.token' => null]);

        $this->postJson('/api/scanner/push', ['codigo' => 'ABC'])->assertStatus(503);

        Event::assertNotDispatched(BarcodeScanned::class);
    }

    public function test_el_escaner_exige_la_clave_correcta(): void
    {
        Event::fake([BarcodeScanned::class]);
        config(['escaner.token' => 'clave-de-prueba']);
        $codigo = $this->variante()->codigo_variante;

        $this->postJson('/api/scanner/push', ['codigo' => $codigo])->assertUnauthorized();
        $this->postJson('/api/scanner/push', ['codigo' => $codigo], ['X-Scanner-Token' => 'otra'])->assertUnauthorized();
        Event::assertNotDispatched(BarcodeScanned::class);

        $this->postJson('/api/scanner/push', ['codigo' => $codigo], ['X-Scanner-Token' => 'clave-de-prueba'])->assertOk();
        Event::assertDispatched(BarcodeScanned::class);
    }

    public function test_la_consulta_de_documento_verifica_el_certificado(): void
    {
        $this->prepararRoles();
        $_ENV['APIS_PERU_TOKEN'] = $_SERVER['APIS_PERU_TOKEN'] = 'prueba';
        $verify = null;
        Http::fake(function ($request, array $opciones) use (&$verify) {
            $verify = $opciones['verify'] ?? true;

            return Http::response(['success' => true, 'dni' => '12345678']);
        });

        $this->actingAs($this->usuario('cajero'))->getJson('/api-peru/consultar?documento=12345678')->assertOk();

        $this->assertNotFalse($verify);
    }

    public function test_la_consulta_de_documento_solo_acepta_digitos(): void
    {
        $this->prepararRoles();
        $_ENV['APIS_PERU_TOKEN'] = $_SERVER['APIS_PERU_TOKEN'] = 'prueba';
        Http::fake();

        $this->actingAs($this->usuario('cajero'))->getJson('/api-peru/consultar?documento=../..%2Fx?')->assertStatus(422);

        Http::assertNothingSent();
    }

    public function test_los_avisos_no_interpretan_el_texto_como_html_ni_como_codigo(): void
    {
        session()->flash('error', 'Sin stock: \x3cimg src=x onerror=alert(1)\x3e');

        $html = view('layouts.partials.alert', ['errors' => new ViewErrorBag])->render();

        // Una barra invertida sin escapar se convertiría en "<" dentro del navegador.
        $this->assertDoesNotMatchRegularExpression('/(?<!\\\\)\\\\x3c/', $html);
        $this->assertStringContainsString('titleText', $html);
    }
}
