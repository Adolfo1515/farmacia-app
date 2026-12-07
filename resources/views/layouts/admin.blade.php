<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('titulo', 'Panel') | {{ config('farmacia.nombre') }}</title>

    <link rel="icon" href="{{ asset('img/favicon.png') }}" type="image/png">
    <link rel="alternate icon" href="{{ asset('img/favicon.ico') }}" type="image/x-icon">

    <link rel="stylesheet" href="{{ asset('assets/compiled/css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/compiled/css/app-dark.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/compiled/css/iconly.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/farmacia.css') }}">

    @stack('styles')
</head>

<body>
    <script src="{{ asset('assets/static/js/initTheme.js') }}"></script>

    <div id="app">

        <!-- Menu lateral -->
        @include('layouts.partials.sidebar')

        <div id="main">
            <!-- Encabezado -->
            @include('layouts.partials.header')

            <div class="page-content">
                @yield('content')
            </div>

            <footer>
                <div class="footer clearfix mb-0 text-muted">
                    <div class="float-start">
                        <p>{{ date('Y') }} &copy; {{ config('farmacia.nombre') }}</p>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <script src="{{ asset('assets/static/js/components/dark.js') }}"></script>
    <script src="{{ asset('assets/extensions/perfect-scrollbar/perfect-scrollbar.min.js') }}"></script>
    <script src="{{ asset('assets/compiled/js/app.js') }}"></script>
    <script src="{{ asset('assets/extensions/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/extensions/sweetalert2/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('assets/js/formatos.js') }}"></script>

    <!-- Mensajes flash -->
    @include('layouts.partials.mensajes')

    <script>
        // Confirmacion antes de enviar formularios marcados con data-confirmar
        $(document).on('submit', 'form[data-confirmar]', function (e) {
            e.preventDefault();

            const form = this;

            Swal.fire({
                title: '¿Está seguro?',
                text: $(form).data('confirmar'),
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#435ebe',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, continuar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });

        // Al cumplirse el tiempo de inactividad se recarga la pagina para volver al login (RF-001)
        setTimeout(function () {
            window.location.reload();
        }, {{ (int) config('session.lifetime') * 60 * 1000 + 5000 }});
    </script>

    @stack('scripts')
</body>

</html>
