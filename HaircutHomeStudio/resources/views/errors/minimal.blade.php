@php
    $status = isset($exception) ? $exception->getStatusCode() : (int) $__env->yieldContent('code', '500');
    [$title, $hint] = match ($status) {
        400 => ['No pudimos interpretar la solicitud', 'Abre la página desde el inicio e inténtalo de nuevo.'],
        401 => ['Necesitas iniciar sesión', 'Entra con tu cuenta para continuar.'],
        403 => ['No tienes acceso a esta página', 'Vuelve al inicio para ver las opciones disponibles para tu cuenta.'],
        404 => ['No encontramos esa página', 'Revisa la dirección. Si llegaste por un enlace, es posible que ya no esté disponible.'],
        405 => ['Este enlace no admite esa acción', 'Vuelve a la página del servicio y usa el botón correspondiente.'],
        410 => ['Este contenido ya no está disponible', 'El enlace ya no está vigente. Vuelve al inicio para continuar.'],
        413 => ['El archivo es demasiado grande', 'Elige un archivo más pequeño antes de volver a enviarlo.'],
        419 => ['Tu sesión expiró', 'Inicia sesión de nuevo para continuar.'],
        429 => ['Demasiados intentos seguidos', 'Espera un momento antes de volver a intentarlo.'],
        500 => ['Ocurrió un error en el sitio', 'Si estabas enviando una reserva, revisa Mis reservas antes de volver a enviarla.'],
        502, 503, 504 => ['El servicio no está disponible en este momento', 'Inténtalo de nuevo en unos minutos.'],
        default => $status >= 500
            ? ['No pudimos completar la operación', 'Inténtalo de nuevo más tarde.']
            : ['No pudimos atender esta solicitud', 'Vuelve al inicio para continuar.'],
    };
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $status }} · {{ $title }} | HairCut Home Studio</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1rem; background: #faf7f5; color: #3a2530; font: 1rem/1.55 'DM Sans', 'Segoe UI', sans-serif; }
        main { width: min(100%, 36rem); padding: clamp(1.5rem, 6vw, 3rem); border-radius: 20px; background: white; box-shadow: 0 8px 28px rgba(74, 64, 60, .08); }
        .brand { margin: 0; font: bold 1.2rem Georgia, serif; color: #5c293c; }
        .code { margin: 2rem 0 .25rem; font-size: .9rem; font-weight: bold; }
        h1 { margin: 0; font: bold clamp(1.7rem, 5vw, 2.3rem)/1.15 Georgia, serif; }
        nav { display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; margin-top: 1.5rem; }
        a { color: #5c293c; }
        nav a { padding: 11px 18px; border-radius: 12px; border: 1px solid #5c293c; font-size: .9rem; font-weight: 600; text-decoration: none; }
        nav a:hover { background: #ebe0e4; }
        .primary { color: white; background: #5c293c; }
        .primary:hover { background: #4a2030; }
        a:focus-visible { outline: 3px solid #5c293c; outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <p class="brand">HairCut Home Studio</p>
        <p class="code">Error {{ $status }}</p>
        <h1>{{ $title }}</h1>
        <p>{{ $hint }}</p>
        <nav aria-label="Opciones para continuar">
            <a class="primary" href="{{ route('home', [], false) }}">Volver al inicio</a>
            @if(in_array($status, [401, 419], true))
                <a href="{{ route('login', [], false) }}">Iniciar sesión</a>
            @elseif($status === 500)
                <a href="{{ route('reservas.index', [], false) }}">Mis reservas</a>
            @endif
        </nav>
    </main>
</body>
</html>
