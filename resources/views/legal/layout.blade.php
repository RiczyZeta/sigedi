<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="index,follow">
    <title>@yield('titulo') · {{ config('legal.sistema') }}</title>
    <meta name="description" content="@yield('descripcion')">
    <style>
        :root {
            --azul: #14407a;
            --azul-oscuro: #0d2b54;
            --fondo: #f4f6fa;
            --texto: #1f2933;
            --suave: #52606d;
            --borde: #d9e0ea;
            --acento: #e8f0fb;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
            background: var(--fondo);
            color: var(--texto);
            line-height: 1.65;
        }
        header.sitio {
            background: var(--azul-oscuro);
            color: #fff;
            padding: 18px 20px;
        }
        header.sitio .wrap {
            max-width: 860px;
            margin: 0 auto;
            display: flex;
            flex-wrap: wrap;
            gap: 10px 24px;
            align-items: center;
            justify-content: space-between;
        }
        header.sitio .marca { font-weight: 700; font-size: 1.15rem; letter-spacing: .5px; }
        header.sitio .marca small { display: block; font-weight: 400; font-size: .78rem; opacity: .8; letter-spacing: 0; }
        nav a { color: #cfe0f7; text-decoration: none; margin-right: 18px; font-size: .95rem; }
        nav a:last-child { margin-right: 0; }
        nav a:hover, nav a.activo { color: #fff; text-decoration: underline; }
        main {
            max-width: 860px;
            margin: 28px auto;
            background: #fff;
            border: 1px solid var(--borde);
            border-radius: 10px;
            padding: 32px 34px;
        }
        h1 { color: var(--azul-oscuro); font-size: 1.7rem; margin: 0 0 6px; line-height: 1.25; }
        h2 {
            color: var(--azul);
            font-size: 1.2rem;
            margin: 30px 0 8px;
            padding-bottom: 6px;
            border-bottom: 1px solid var(--borde);
        }
        h3 { font-size: 1rem; margin: 18px 0 4px; color: var(--azul-oscuro); }
        p { margin: 8px 0; }
        ul, ol { margin: 8px 0 8px 22px; padding: 0; }
        li { margin: 4px 0; }
        a { color: var(--azul); }
        .meta { color: var(--suave); font-size: .9rem; margin-bottom: 18px; }
        .resumen {
            background: var(--acento);
            border-left: 4px solid var(--azul);
            padding: 12px 16px;
            border-radius: 6px;
            margin: 18px 0;
        }
        .aviso {
            background: #fff8e6;
            border-left: 4px solid #d99a00;
            padding: 12px 16px;
            border-radius: 6px;
            margin: 18px 0;
        }
        .tabla { width: 100%; border-collapse: collapse; margin: 12px 0; font-size: .95rem; }
        .tabla th, .tabla td { border: 1px solid var(--borde); padding: 8px 10px; text-align: left; vertical-align: top; }
        .tabla th { background: var(--acento); color: var(--azul-oscuro); }
        .boton {
            display: inline-block;
            background: var(--azul);
            color: #fff !important;
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 6px;
            font-weight: 600;
        }
        .boton:hover { background: var(--azul-oscuro); }
        footer.sitio {
            max-width: 860px;
            margin: 0 auto 30px;
            padding: 0 20px;
            color: var(--suave);
            font-size: .85rem;
            text-align: center;
        }
        @@media (max-width: 600px) {
            main { margin: 14px 10px; padding: 20px 16px; }
            h1 { font-size: 1.4rem; }
            .tabla th, .tabla td { padding: 6px; font-size: .88rem; }
        }
    </style>
</head>
<body>
    <header class="sitio">
        <div class="wrap">
            <div class="marca">
                {{ config('legal.sistema') }}
                <small>Gestión de dispositivos e incidencias</small>
            </div>
            <nav aria-label="Páginas legales">
                <a href="{{ url('/') }}">&larr; Volver al sistema</a>
                <a href="{{ route('legal.privacidad') }}" class="@yield('nav_privacidad')">Política de privacidad</a>
                <a href="{{ route('legal.eliminacion') }}" class="@yield('nav_eliminacion')">Eliminación de datos</a>
                <a href="{{ route('legal.terminos') }}" class="@yield('nav_terminos')">Términos de servicio</a>
            </nav>
        </div>
    </header>

    <main>
        @yield('contenido')
    </main>

    <footer class="sitio">
        {{ config('legal.sistema') }} · {{ config('legal.pais') }}<br>
        Contacto: <a href="mailto:{{ config('legal.correo') }}">{{ config('legal.correo') }}</a>
    </footer>
</body>
</html>
