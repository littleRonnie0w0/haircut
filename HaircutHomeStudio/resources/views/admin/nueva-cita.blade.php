@extends('layouts.app', ['title' => 'Agregar cita', 'section' => 'admin', 'page' => 'horas'])

@section('content')
<section class="avail staff-booking">
    <header class="avail-intro catalog-toolbar">
        <div>
            <p class="hours-kicker">Agenda del peluquero</p>
            <h2>Agregar cita</h2>
        </div>
        <a class="btn btn-secondary" href="{{ route('peluquero.horas.index') }}">← Volver a Horas</a>
    </header>
    <form class="avail-card" method="get" action="{{ route('peluquero.horas.create') }}#horarios">
        <p class="hours-kicker">Paso 1 de 2</p>
        <h3>Servicio y fecha</h3>
        <p class="hint">Elige el servicio y el día para ver los bloques disponibles.</p>
        <div class="avail-times">
        <div class="field"><label for="servicio">Servicio</label>
            <select id="servicio" name="servicio_id" required>
                <option value="">Selecciona un servicio</option>
                @foreach($servicios as $item)
                    <option value="{{ $item->getKey() }}" @selected($servicio?->is($item))>{{ $item->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="field"><label for="fecha">Fecha</label>
            <input type="date" id="fecha" name="fecha" min="{{ today()->toDateString() }}" value="{{ $fecha }}" required>
        </div>
        </div>
        <div class="actions"><button type="submit" class="btn btn-primary">Consultar horas disponibles</button></div>
    </form>
    @if($servicio && $fecha)
        <section id="horarios" class="avail-card">
        <p class="hours-kicker">Paso 2 de 2</p>
        <h3>Horario y cliente</h3>
        <p class="hint">{{ $servicio->nombre }} · {{ \Carbon\CarbonImmutable::parse($fecha)->format('d/m/Y') }}</p>
        @if(!$horas)
            <p class="book-step-empty">No quedan bloques para este servicio. Prueba con otra fecha.</p>
        @else
            <form method="post" action="{{ route('peluquero.horas.store') }}" data-staff-booking>
                @csrf
                <input type="hidden" name="servicio_id" value="{{ $servicio->getKey() }}">
                <input type="hidden" name="fecha" value="{{ $fecha }}">
                <div class="avail-times">
                <div class="field"><label for="hora">Hora disponible</label>
                    <select id="hora" name="hora" required>
                        <option value="">Selecciona la hora</option>
                        @foreach($horas as $hora)<option @selected(old('hora') === $hora)>{{ $hora }}</option>@endforeach
                    </select>
                </div>
                <div class="field"><label for="lugar">Lugar</label><select id="lugar" name="lugar">
                    <option value="salon">En el salón</option><option value="domicilio" @selected(old('lugar') === 'domicilio')>A domicilio</option>
                </select></div>
                </div>
                <fieldset><legend>¿Para quién es la cita?</legend>
                    <div class="chip-grid">
                        <label class="chip"><input type="radio" name="cliente" value="registrado" aria-controls="campo-registrado" @checked(old('cliente', 'registrado') === 'registrado')><span>Cliente registrado</span></label>
                        <label class="chip"><input type="radio" name="cliente" value="invitado" aria-controls="campo-invitado" @checked(old('cliente') === 'invitado')><span>Cliente sin cuenta</span></label>
                    </div>
                    <div class="field" id="campo-registrado" data-client-field="registrado"><label for="email">Correo de la cuenta</label><input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="100" placeholder="correo@ejemplo.cl"></div>
                    <div class="field" id="campo-invitado" data-client-field="invitado"><label for="nombre_invitado">Nombre del cliente sin cuenta</label><input id="nombre_invitado" type="text" name="nombre_invitado" maxlength="150" value="{{ old('nombre_invitado') }}" placeholder="Nombre y apellido"></div>
                </fieldset>
                <p class="hint">La cita quedará confirmada en la agenda. Si el cliente no tiene cuenta, solo se guardará su nombre.</p>
                <div class="actions"><button type="submit" class="btn btn-primary">Confirmar cita</button></div>
            </form>
        @endif
        </section>
    @endif
</section>
@endsection
