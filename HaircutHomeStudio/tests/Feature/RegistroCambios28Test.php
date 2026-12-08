<?php

namespace Tests\Feature;

use App\Models\DetalleReserva;
use App\Models\Reserva;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class RegistroCambios28Test extends TestCase
{
    use RefreshDatabase;

    private User $cliente;
    private User $otro;
    private User $staff;
    private Servicio $corte;
    private Servicio $lavado;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-11-23 09:00:00');
        config(['app.debug' => false, 'messaging.driver' => 'log']);
        $this->seed();
        $this->cliente = $this->crearCliente('QA Alba', 'alba@example.test');
        $this->otro = $this->crearCliente('QA Bruno', 'bruno@example.test');
        $this->staff = User::where('id_rol', 2)->firstOrFail();
        $this->corte = Servicio::where('nombre_servicio', 'Corte de hombre')->firstOrFail();
        $this->lavado = Servicio::where('nombre_servicio', 'Lavado')->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function crearCliente(string $nombre, string $correo): User
    {
        return User::create(['nombre_usuario' => $nombre, 'email' => $correo,
            'id_rol' => 3, 'contrasenia' => bin2hex(random_bytes(16))]);
    }

    private function pendiente(User $cliente, Servicio $servicio, int $dia): int
    {
        $reserva = Reserva::create(['id_usuario' => $cliente->getKey(), 'fecha' => sprintf('2026-12-%02d', $dia),
            'hora' => '10:30', 'id_estado_reserva' => 1, 'id_tipo_reserva' => 1]);
        DetalleReserva::create(['id_reserva' => $reserva->getKey(), 'id_servicio' => $servicio->getKey(), 'monto_total' => $servicio->precio]);

        return $reserva->getKey();
    }

    private function cita(): array
    {
        return ['servicio_id' => $this->corte->getKey(), 'fecha' => '2026-11-27', 'hora' => '10:30', 'lugar' => 'salon'];
    }

    public function test_cp056_solicitudes_se_reparten_sin_duplicados(): void
    {
        $ids = [];
        foreach (range(1, 12) as $dia) {
            $ids[] = $this->pendiente($this->cliente, $this->corte, $dia);
        }
        $this->actingAs($this->staff);
        $pagina = $this->get(route('peluquero.solicitudes.index'))->assertOk()
            ->assertSee('Página 1 de 2')->assertSee('Siguiente')->assertDontSee('← Anterior');
        $this->assertSame(1, substr_count($pagina->getContent(), 'aria-label="Páginas de resultados"'));
        $primera = $pagina->viewData('solicitudes');
        $segunda = $this->get($primera->nextPageUrl())->assertOk()
            ->assertSee('Página 2 de 2')->assertSee('Anterior')->assertDontSee('Siguiente →')->viewData('solicitudes');
        $this->assertSame(array_slice($ids, 0, 10), $primera->getCollection()->modelKeys());
        $this->assertSame(array_slice($ids, 10), $segunda->getCollection()->modelKeys());
    }

    public function test_cp057_busqueda_por_cliente_conserva_el_filtro_al_avanzar(): void
    {
        $this->pendiente($this->otro, $this->corte, 1);
        foreach (range(2, 12) as $dia) {
            $ultimo = $this->pendiente($this->cliente, $this->corte, $dia);
        }
        $pagina = $this->actingAs($this->staff)->get(route('peluquero.solicitudes.index', ['q' => 'Alba']))
            ->assertOk()->assertDontSee('QA Bruno')->viewData('solicitudes');
        $this->assertSame(11, $pagina->total());
        $this->assertStringContainsString('q=Alba', $pagina->nextPageUrl());
        $segunda = $this->get($pagina->nextPageUrl())->assertOk()->assertSee('QA Alba')->assertDontSee('QA Bruno')->viewData('solicitudes');
        $this->assertSame([$ultimo], $segunda->getCollection()->modelKeys());
    }

    public function test_cp058_busqueda_por_servicio_alcanza_filas_de_la_segunda_pagina(): void
    {
        foreach (range(1, 10) as $dia) {
            $this->pendiente($this->cliente, $this->corte, $dia);
        }
        $id = $this->pendiente($this->otro, $this->lavado, 11);
        $resultado = $this->actingAs($this->staff)->get(route('peluquero.solicitudes.index', ['q' => 'Lavado']))
            ->assertOk()->assertSee('Lavado')->assertDontSee('Corte de hombre')->viewData('solicitudes');
        $this->assertSame([$id], $resultado->getCollection()->modelKeys());
    }

    public function test_cp059_mis_reservas_pagina_y_filtra_solo_las_propias(): void
    {
        foreach (range(1, 11) as $dia) {
            $ids[] = $this->pendiente($this->cliente, $this->corte, $dia);
        }
        $this->pendiente($this->cliente, $this->lavado, 12);
        $this->pendiente($this->otro, $this->corte, 13);
        $primera = $this->actingAs($this->cliente)->get(route('reservas.index', ['q' => 'Corte']))
            ->assertOk()->assertDontSee('13/12/2026')->assertDontSee('Lavado')->viewData('reservas');
        $this->assertSame(11, $primera->total());
        $this->assertSame(array_slice(array_reverse($ids), 0, 10), $primera->getCollection()->modelKeys());
        $segunda = $this->get($primera->nextPageUrl())->assertOk()->assertSee('01/12/2026')->assertDontSee('13/12/2026')->viewData('reservas');
        $this->assertSame([$ids[0]], $segunda->getCollection()->modelKeys());
    }

    public function test_cp060_busqueda_sin_coincidencias_y_regreso_al_listado(): void
    {
        $id = $this->pendiente($this->cliente, $this->corte, 1);
        $this->actingAs($this->staff)->get(route('peluquero.solicitudes.index', ['q' => 'SinCoincidenciasQA']))
            ->assertOk()->assertSee('No hay solicitudes que coincidan')->assertSee('Quitar filtro')->assertDontSee('QA Alba');
        $lista = $this->get(route('peluquero.solicitudes.index'))->assertOk()->assertSee('QA Alba')->viewData('solicitudes');
        $this->assertSame([$id], $lista->getCollection()->modelKeys());
    }

    public function test_cp061_cita_registrada_confirmada_y_visible_para_el_cliente(): void
    {
        $this->actingAs($this->staff)->post(route('peluquero.horas.store'), $this->cita() + ['cliente' => 'registrado', 'email' => $this->cliente->email])
            ->assertSessionHasNoErrors()->assertRedirect(route('peluquero.horas.index'));
        $r = Reserva::where('id_usuario', $this->cliente->getKey())->sole();
        $this->assertSame('confirmada', $r->estado);
        $this->assertSame($this->corte->getKey(), $r->detalleReserva->id_servicio);
        $this->assertEquals($this->corte->precio, $r->detalleReserva->monto_total);
        $this->actingAs($this->cliente)->get(route('reservas.index'))->assertOk()->assertSee('27/11/2026')->assertSee('10:30');
    }

    public function test_cp062_cita_a_domicilio_sin_crear_una_cuenta(): void
    {
        $usuarios = User::count();
        $datos = array_replace($this->cita(), ['cliente' => 'invitado', 'nombre_invitado' => 'Visita QA', 'lugar' => 'domicilio']);
        $this->actingAs($this->staff)->post(route('peluquero.horas.store'), $datos)->assertSessionHasNoErrors();
        $r = Reserva::where('nombre_invitado', 'Visita QA')->sole();
        $this->assertNull($r->id_usuario);
        $this->assertSame('domicilio', $r->lugar);
        $this->assertSame('confirmada', $r->estado);
        $this->assertSame($usuarios, User::count());
        $this->get(route('peluquero.horas.index'))->assertOk()->assertSee('Visita QA');
    }

    public function test_cp063_el_bloque_ocupado_no_admite_otra_cita(): void
    {
        $datos = $this->cita() + ['cliente' => 'invitado', 'nombre_invitado' => 'Visita QA'];
        $this->actingAs($this->staff)->post(route('peluquero.horas.store'), $datos)->assertSessionHasNoErrors();
        $this->post(route('peluquero.horas.store'), $datos)->assertSessionHasErrors('hora');
        $this->actingAs($this->otro)->post(route('reservas.store'), $this->cita())->assertSessionHas('error');
        $this->assertSame(1, Reserva::whereDate('fecha', '2026-11-27')->where('hora', '10:30:00')->count());
    }

    public function test_cp064_correo_no_registrado_no_crea_reserva_ni_detalle(): void
    {
        $antes = [Reserva::count(), DetalleReserva::count()];
        $this->actingAs($this->staff)->post(route('peluquero.horas.store'), $this->cita() + ['cliente' => 'registrado', 'email' => 'ausente@example.test'])
            ->assertSessionHasErrors('email');
        $this->assertSame($antes, [Reserva::count(), DetalleReserva::count()]);
    }

    public function test_cp065_cliente_no_puede_usar_alta_de_peluquero(): void
    {
        $antes = [Reserva::count(), DetalleReserva::count()];
        $this->actingAs($this->cliente)->get(route('peluquero.horas.create'))->assertRedirect($this->cliente->rutaInicio());
        $this->post(route('peluquero.horas.store'), $this->cita() + ['cliente' => 'invitado', 'nombre_invitado' => 'Visita QA'])
            ->assertRedirect($this->cliente->rutaInicio());
        $this->assertSame($antes, [Reserva::count(), DetalleReserva::count()]);
    }

    public function test_cp066_solicitud_invalida_muestra_400(): void
    {
        Route::get('/qa/solicitud', fn () => abort(400));
        $this->get('/qa/solicitud')->assertStatus(400)->assertSee('No pudimos interpretar la solicitud')->assertSee('Volver al inicio');
    }

    public function test_cp067_enlace_roto_html_y_json(): void
    {
        $this->get('/qa-enlace-inexistente')->assertNotFound()->assertSee('No encontramos esa página')->assertSee('href="/"', false);
        $this->getJson('/qa-enlace-inexistente')->assertNotFound()->assertJsonStructure(['message'])->assertDontSee('Volver al inicio');
    }

    public function test_cp068_metodo_no_permitido_conserva_allow(): void
    {
        Route::get('/qa/lectura', fn () => 'OK');
        $this->put('/qa/lectura')->assertStatus(405)->assertHeader('Allow', 'GET, HEAD')->assertSee('Este enlace no admite esa acción');
    }

    public function test_cp069_demasiados_intentos_conserva_tiempo_de_espera(): void
    {
        Route::get('/qa/limitada', fn () => 'OK')->middleware('throttle:1,1');
        $this->get('/qa/limitada')->assertOk();
        $respuesta = $this->get('/qa/limitada')->assertStatus(429)->assertSee('Demasiados intentos seguidos')->assertHeader('Retry-After');
        $this->assertGreaterThan(0, (int) $respuesta->headers->get('Retry-After'));
    }

    public function test_cp070_fallo_interno_sin_detalles_tecnicos(): void
    {
        Route::get('/qa/fallo', fn () => throw new RuntimeException('detalle-interno-qa'));
        $this->get('/qa/fallo')->assertStatus(500)->assertSee('Ocurrió un error en el sitio')
            ->assertSee('href="/mis-reservas"', false)->assertDontSee('detalle-interno-qa');
    }
}
