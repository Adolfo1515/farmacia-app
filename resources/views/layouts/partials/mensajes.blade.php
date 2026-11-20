{{-- Muestra los mensajes flash (success, error, warning, info) con SweetAlert2, igual que en farmacia --}}
@php
    $tipoMensaje = null;

    foreach (['success', 'error', 'warning', 'info'] as $tipo) {
        if (session($tipo)) {
            $tipoMensaje = $tipo;
            break;
        }
    }
@endphp

@if ($tipoMensaje)
    <script>
        Swal.fire({
            position: 'top-end',
            icon: @json($tipoMensaje),
            title: @json(session($tipoMensaje)),
            showConfirmButton: false,
            timer: 4000,
            toast: true
        });
    </script>
@endif
