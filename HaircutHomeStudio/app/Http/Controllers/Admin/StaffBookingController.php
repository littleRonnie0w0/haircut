<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetalleReserva;
use App\Models\Reserva;
use App\Models\Servicio;
use App\Models\User;
use App\Services\AvailabilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StaffBookingController extends Controller
{
    public function __construct(private readonly AvailabilityService $availability) {}

    public function create(Request $request): View
    {
        $datos = $request->validate([
            'servicio_id' => ['nullable', 'integer'],
            'fecha' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $servicios = Servicio::where('disponibilidad', true)->orderBy('nombre_servicio')->get();
        $servicio = $servicios->find($datos['servicio_id'] ?? null);
        $fecha = $datos['fecha'] ?? '';
        $horas = $servicio && $fecha ? $this->availability->slotsDisponibles($fecha, $servicio) : [];

        return view('admin.nueva-cita', compact('servicios', 'servicio', 'fecha', 'horas'));
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'servicio_id' => ['required', 'integer', Rule::exists('SERVICIO', 'id_servicio')->where('disponibilidad', true)],
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hora' => ['required', 'date_format:H:i'],
            'lugar' => ['required', Rule::in(['salon', 'domicilio'])],
            'cliente' => ['required', Rule::in(['registrado', 'invitado'])],
            'email' => ['exclude_unless:cliente,registrado', 'required', 'email', 'max:100'],
            'nombre_invitado' => ['exclude_unless:cliente,invitado', 'required', 'string', 'max:150'],
        ]);

        DB::transaction(function () use ($datos): void {
            $this->availability->bloquearAgenda();
            $servicio = Servicio::with('tipoServicio')->findOrFail($datos['servicio_id']);
            if (! in_array($datos['hora'], $this->availability->slotsDisponibles($datos['fecha'], $servicio), true)) {
                throw ValidationException::withMessages(['hora' => 'La hora ya no está disponible. Consulta otro horario.']);
            }
            $usuario = null;
            if ($datos['cliente'] === 'registrado') {
                $usuario = User::with('rol')->where('email', $datos['email'])->first();
                if (! $usuario?->activo || ! $usuario->esCliente()) {
                    throw ValidationException::withMessages(['email' => 'No se encontró un cliente activo con ese correo.']);
                }
            }
            $reserva = Reserva::create([
                'id_usuario' => $usuario?->getKey(),
                'nombre_invitado' => $datos['nombre_invitado'] ?? null,
                'fecha' => $datos['fecha'],
                'hora' => $datos['hora'].':00',
                'id_estado_reserva' => Reserva::idEstadoUi('confirmada'),
                'id_tipo_reserva' => $datos['lugar'] === 'domicilio' ? 2 : 1,
            ]);
            DetalleReserva::create([
                'id_reserva' => $reserva->getKey(),
                'id_servicio' => $servicio->getKey(),
                'monto_total' => $servicio->precio,
            ]);
        }, 3);

        return redirect()->route('peluquero.horas.index')->with('success', 'Cita confirmada y agregada a la agenda.');
    }
}
