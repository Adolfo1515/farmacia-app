<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('titulo') | {{ config('farmacia.nombre') }}</title>

    <link rel="icon" href="{{ asset('img/favicon.png') }}" type="image/png">
    <link rel="alternate icon" href="{{ asset('img/favicon.ico') }}" type="image/x-icon">
    <link rel="stylesheet" href="{{ asset('assets/compiled/css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/compiled/css/app-dark.css') }}">
</head>

<body>
    <script src="{{ asset('assets/static/js/initTheme.js') }}"></script>

    <div class="container">
        <div class="row min-vh-100 align-items-center justify-content-center">
            <div class="col-md-6 col-12 text-center">
                <p class="display-4 fw-bold text-muted mb-2">@yield('codigo')</p>
                <h1 class="h3 mb-3">@yield('titulo')</h1>
                <p class="text-muted mb-4">@yield('mensaje')</p>
                <a href="{{ url('/panel') }}" class="btn btn-primary">Volver al inicio</a>
            </div>
        </div>
    </div>
</body>

</html>
