<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class HttpErrorPageTest extends TestCase
{
    public function test_unknown_url_offers_a_way_home_without_redirecting_or_changing_json(): void
    {
        $this->get('/enlace-que-no-existe')->assertNotFound()
            ->assertSee('No encontramos esa página')->assertSee('href="/"', false)
            ->assertSee('Volver al inicio');

        $this->getJson('/enlace-que-no-existe')->assertNotFound()
            ->assertJsonStructure(['message'])->assertDontSee('Volver al inicio');
    }

    public function test_client_errors_keep_their_status_and_protocol_headers(): void
    {
        Route::get('/prueba-solicitud', fn () => abort(400));
        $this->get('/prueba-solicitud')->assertStatus(400)->assertSee('No pudimos interpretar la solicitud');
        $this->put('/prueba-solicitud')->assertStatus(405)->assertHeader('Allow', 'GET, HEAD')
            ->assertSee('Este enlace no admite esa acción');
    }

    public function test_unexpected_failure_shows_safe_help_in_production(): void
    {
        config(['app.debug' => false]);
        Route::get('/prueba-fallo', function () {
            throw new RuntimeException('detalle interno de prueba');
        });

        $this->get('/prueba-fallo')->assertStatus(500)->assertSee('Ocurrió un error en el sitio')
            ->assertSee('Mis reservas')->assertDontSee('detalle interno de prueba');
    }
}
