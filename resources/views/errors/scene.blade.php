@php
    $code = $code ?? 500;
    $scene = $scene ?? 'oil';
    $heading = $heading ?? 'Algo falló en el taller';
    $text = $text ?? 'El mecánico quedó debajo del camión, mirando el problema.';
    $detail = trim((string) ($exception->getMessage() ?? ''));
    $hidden = ['', 'Forbidden', 'This action is unauthorized.'];
    if ($scene === 'torch' && ! in_array($detail, $hidden, true)) {
        $text = $detail;
    }
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} · {{ config('app.name', 'Melichinkul') }}</title>
    <script>
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    </script>
    <style>
        :root { color-scheme: light; --bg: #f3f4f6; --card: #fff; --ink: #111827; --muted: #4b5563; --line: #e5e7eb; }
        html.dark { color-scheme: dark; --bg: #111827; --card: #1f2937; --ink: #f9fafb; --muted: #d1d5db; --line: #374151; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; background: var(--bg); color: var(--ink); font-family: ui-sans-serif, system-ui, sans-serif; }
        main { width: min(760px, 100%); background: var(--card); border: 1px solid var(--line); border-radius: 1rem; padding: 1.25rem 1.25rem 1.5rem; }
        .code { margin: 1rem 0 0; font-size: .8rem; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
        h1 { margin: .25rem 0 0; font-size: 1.7rem; }
        p { margin: .6rem 0 0; color: var(--muted); line-height: 1.5; }
        a { display: inline-block; margin-top: 1.1rem; padding: .6rem 1rem; border-radius: .6rem; background: #4f46e5; color: #fff; text-decoration: none; font-weight: 600; }
        img { width: 100%; height: auto; display: block; border-radius: .75rem; background: #111827; }
    </style>
</head>
<body>
<main>
    @if($scene === 'torch')
        <img src="{{ asset('images/errores/403-mecanico.jpg') }}" alt="Mecánico con un soplete encendido, listo para intentar abrir un camión blindado">
    @else
        <img src="{{ asset('images/errores/aceite-mecanico.jpg') }}" alt="Mecánico debajo de un camión blindado, bañado en aceite, y solo se le ven los ojos">
    @endif
    <p class="code">Error {{ $code }}</p>
    <h1>{{ $heading }}</h1>
    <p>{{ $text }}</p>
    <a href="{{ url('/') }}">Volver al inicio</a>
</main>
</body>
</html>
