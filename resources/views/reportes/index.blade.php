@extends('layouts.admin')

@section('titulo', 'Reportes')

@section('content')
    @php
        // Reporte elegido en la lista: el que se esta viendo o el primero que puede ver el usuario
        $elegido = old('reporte', $reporte ?? array_key_first($reportes));
    @endphp

    <div class="page-heading">
        <h3>Reportes</h3>
        <p class="text-subtitle text-muted">Elija el reporte y sus filtros, y véalo en pantalla o descárguelo en PDF o Excel.</p>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">

                @if ($errors->any())
                    <div class="alert alert-light-danger py-2">{{ $errors->first() }}</div>
                @endif

                {{-- Un solo formulario: cada boton envia lo que esta seleccionado (RF-023) --}}
                <form method="GET" action="{{ route('reportes.index') }}" id="form-reporte">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-4">
                            <label for="reporte" class="form-label mb-1">Reporte</label>
                            <select name="reporte" id="reporte" class="form-select" required>
                                @foreach ($reportes as $clave => $item)
                                    <option value="{{ $clave }}" data-filtros="{{ implode(',', $item['filtros']) }}"
                                        data-descripcion="{{ $item['descripcion'] }}" @selected($elegido == $clave)>
                                        {{ $item['titulo'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-6 col-md-2 filtro" data-filtro="fechas">
                            <label for="desde" class="form-label mb-1">Desde</label>
                            <input type="date" name="desde" id="desde" required
                                class="form-control @error('desde') is-invalid @enderror"
                                value="{{ old('desde', $filtros['desde']) }}">
                        </div>
                        <div class="col-6 col-md-2 filtro" data-filtro="fechas">
                            <label for="hasta" class="form-label mb-1">Hasta</label>
                            <input type="date" name="hasta" id="hasta" required
                                class="form-control @error('hasta') is-invalid @enderror"
                                value="{{ old('hasta', $filtros['hasta']) }}" min="{{ old('desde', $filtros['desde']) }}">
                        </div>

                        <div class="col-12 col-md-3 filtro" data-filtro="vendedor">
                            <label for="user_id" class="form-label mb-1">Vendedor</label>
                            <select name="user_id" id="user_id" class="form-select">
                                <option value="">Todos</option>
                                @foreach ($vendedores as $item)
                                    <option value="{{ $item->id }}" @selected(old('user_id', $filtros['user_id']) == $item->id)>{{ $item->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-6 col-md-3 filtro" data-filtro="dias">
                            <label for="dias" class="form-label mb-1">Vencen dentro de</label>
                            <select name="dias" id="dias" class="form-select">
                                @foreach ($dias as $valor)
                                    <option value="{{ $valor }}" @selected(old('dias', $filtros['dias']) == $valor)>{{ $valor }} días</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row g-2 align-items-center mt-1 mb-3">
                        <div class="col-12 col-md">
                            <small class="text-muted" id="descripcion-reporte">
                                {{ $reportes[$elegido]['descripcion'] ?? '' }}
                            </small>
                            @error('hasta')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12 col-md-auto d-flex gap-2">
                            <button type="submit" name="accion" value="ver" class="btn btn-primary">
                                <i class="bi bi-eye"></i> Ver
                            </button>
                            <button type="submit" name="accion" value="pdf" class="btn btn-outline-danger">
                                <i class="bi bi-file-earmark-pdf"></i> PDF
                            </button>
                            <button type="submit" name="accion" value="excel" class="btn btn-outline-success">
                                <i class="bi bi-file-earmark-excel"></i> Excel
                            </button>
                        </div>
                    </div>
                </form>

                @if ($reporte)
                    @include('reportes.show')
                @endif

            </div>
        </div>
    </section>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/extensions/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/extensions/select2/css/select2-bootstrap-5-theme.min.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('assets/extensions/select2/js/select2.min.js') }}"></script>
    <script src="{{ asset('assets/extensions/select2/js/i18n/es.js') }}"></script>
    <script>
        $(function () {
            $('#user_id').select2({
                theme: 'bootstrap-5',
                language: 'es',
                width: '100%'
            });

            // Muestra solo los filtros del reporte elegido. Los ocultos se deshabilitan para no enviarlos
            function mostrarFiltros() {
                const opcion = $('#reporte option:selected');
                const filtros = String(opcion.data('filtros') || '').split(',');

                $('.filtro').each(function () {
                    const visible = filtros.indexOf($(this).data('filtro')) !== -1;

                    $(this).toggle(visible);
                    $(this).find('input, select').prop('disabled', !visible);
                });

                $('#descripcion-reporte').text(opcion.data('descripcion'));
            }

            $('#reporte').on('change', mostrarFiltros);

            mostrarFiltros();
        });
    </script>
@endpush
