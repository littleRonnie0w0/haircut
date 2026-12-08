<?php

namespace Tests\Feature;

use App\Models\DetalleReserva;
use App\Models\Reserva;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StaffBookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-11-23 09:00:00');
        $this->seed();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_guest_appointment_is_confirmed_visible_and_blocks_a_second_booking(): void
    {
        $payload = $this->payload() + ['cliente' => 'invitado', 'nombre_invitado' => 'Visita sin cuenta'];
        $count = User::count();
        $this->actingAs(User::where('id_rol', 2)->firstOrFail());
        $this->get(route('peluquero.horas.create'))->assertOk();
        $this->get(route('peluquero.horas.create', $this->payload()))->assertOk()->assertSee('10:30');
        $this->post(route('peluquero.horas.store'), $payload)->assertSessionHasNoErrors()->assertRedirect(route('peluquero.horas.index'));
        $this->assertSame($count, User::count());
        $reserva = Reserva::where('nombre_invitado', 'Visita sin cuenta')->firstOrFail();
        $this->assertNull($reserva->id_usuario);
        $this->assertSame('confirmada', $reserva->estado);
        $this->assertEquals($reserva->servicio->precio, $reserva->detalleReserva->monto_total);
        $this->get(route('peluquero.horas.index'))->assertOk()->assertSee('Visita sin cuenta');
        $this->post(route('peluquero.horas.store'), $payload)->assertSessionHasErrors('hora');
        $this->actingAs(User::where('id_rol', 3)->firstOrFail())
            ->post(route('reservas.store'), $this->payload())->assertSessionHas('error');
        $this->assertSame(1, Reserva::where('fecha', $payload['fecha'])->where('hora', '10:30:00')->count());
    }

    public function test_registered_client_receives_the_booking_but_cannot_create_staff_appointments(): void
    {
        $client = User::where('id_rol', 3)->firstOrFail();
        $staff = User::where('id_rol', 2)->firstOrFail();
        $payload = $this->payload() + ['cliente' => 'registrado', 'email' => $client->email];
        $this->actingAs($staff)->post(route('peluquero.horas.store'), array_replace($payload, ['email' => $staff->email]))
            ->assertSessionHasErrors('email');
        $this->post(route('peluquero.horas.store'), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('RESERVA', ['id_usuario' => $client->getKey(), 'fecha' => $payload['fecha'], 'id_estado_reserva' => 2]);
        $this->actingAs($client)->get(route('reservas.index'))->assertOk()->assertSee('27/11/2026');
        $count = Reserva::count();
        $this->post(route('peluquero.horas.store'), array_replace($payload, ['hora' => '12:30']));
        $this->assertSame($count, Reserva::count());
    }

    public function test_both_lists_paginate_filtered_results_and_keep_customer_history_private(): void
    {
        $client = User::where('id_rol', 3)->firstOrFail();
        $staff = User::where('id_rol', 2)->firstOrFail();
        $service = Servicio::findOrFail($this->payload()['servicio_id']);
        foreach (range(1, 12) as $i) {
            $r = Reserva::create(['id_usuario' => $i === 12 ? $staff->getKey() : $client->getKey(),
                'fecha' => '2027-02-'.sprintf('%02d', $i), 'hora' => '10:30', 'id_estado_reserva' => 1, 'id_tipo_reserva' => 1]);
            DetalleReserva::create(['id_reserva' => $r->getKey(), 'id_servicio' => $service->getKey(), 'monto_total' => $service->precio]);
        }
        $this->actingAs($staff)->get(route('peluquero.solicitudes.index', ['q' => $client->nombre_usuario, 'page' => 2]))
            ->assertOk()->assertViewHas('solicitudes', fn ($list) => $list->perPage() === 10 && $list->count() > 0 && $list->every(fn ($r) => $r->id_usuario === $client->getKey()));
        $this->actingAs($client)->get(route('reservas.index', ['q' => $service->nombre, 'page' => 2]))
            ->assertOk()->assertSee('Anterior')->assertViewHas('reservas', fn ($list) => $list->currentPage() === 2 && $list->count() > 0 && $list->every(fn ($r) => $r->id_usuario === $client->getKey()));
    }

    private function payload(): array
    {
        return ['servicio_id' => Servicio::where('nombre_servicio', 'Corte de hombre')->firstOrFail()->getKey(),
            'fecha' => '2026-11-27', 'hora' => '10:30', 'lugar' => 'salon'];
    }
}
