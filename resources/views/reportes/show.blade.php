@extends('layouts.admin')

@section('titulo', $config['titulo'])

@section('content')
    @php
        // Parametros que llevan los botones PDF y Excel: los mismos filtros que se ven en pantalla
        $parametros = ['reporte' => $reporte];

        if (in_array('fechas', $config['filtros'])) {
            $parametros['desde'] = $filtros['desde'];
            $parametros['hasta'] = $filtros['hasta'];
        }

        if (in_array('vendedor', $config['filtros']) && $filtros['user_id']) {
            $parametros['user_id'] = $filtros['user_id'];
        }

        if (in_array('dias', $config['filtros'])) {
            $parametros['dias'] = $filtros['dias'];
        }
    @endphp

    <div class="page-heading">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div>
                <h3>{{ $config['titulo'] }}</h3>
                <p class="text-subtitle text-muted mb-0">{{ $config['descripcion'] }}</p>
            </div>
            <a href="{{ route('reportes.index') }}" class="btn btn-light-secondary">Volver a reportes</a>
        </div>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">

                @if ($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                @if (!empty($config['filtros']))
                    <form method="GET" action="{{ route('reportes.show', $reporte) }}" class="mb-3">
                        <div class="row g-2 align-items-end">
                            @if (in_array('fechas', $config['filtros']))
                                <div class="col-6 col-md-2">
                                    <label for="desde" class="form-label mb-1">Desde</label>
                                    <input type="date" name="desde" id="desde" class="form-control"
                                        value="{{ old('desde', $filtros['desde']) }}" required>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label for="hasta" class="form-label mb-1">Hasta</label>
                                    <input type="date" name="hasta" id="hasta" class="form-control"
                                        value="{{ old('hasta', $filtros['hasta']) }}" min="{{ old('desde', $filtros['desde']) }}" required>
                                </div>
                            @endif

                            @if (in_array('vendedor', $config['filtros']))
                                <div class="col-12 col-md-3">
                                    <label for="user_id" class="form-label mb-1">Vendedor</label>
                                    <select name="user_id" id="user_id" class="form-select">
                                        <option value="">Todos</option>
                                        @foreach ($vendedores as $item)
                                            <option value="{{ $item->id }}" @selected($filtros['user_id'] == $item->id)>{{ $item->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            @if (in_array('dias', $config['filtros']))
                                <div class="col-6 col-md-3">
                                    <label for="dias" class="form-label mb-1">Vencen dentro de</label>
                                    <select name="dias" id="dias" class="form-select">
                                        @foreach ($dias as $valor)
                                            <option value="{{ $valor }}" @selected($filtros['dias'] == $valor)>{{ $valor }} días</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            <div class="col-12 col-md-2">
                                <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                            </div>
                        </div>
                    </form>
                @endif

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <span class="text-muted">{{ $textoFiltros }}</span>
                    <div class="d-flex gap-2">
                        <a href="{{ route('reportes.pdf', $parametros) }}" class="btn btn-outline-danger">
                            <i class="bi bi-file-earmark-pdf"></i> PDF
                        </a>
                        <a href="{{ route('reportes.excel', $parametros) }}" class="btn btn-outline-success">
                            <i class="bi bi-file-earmark-excel"></i> Excel
                        </a>
                    </div>
                </div>

                @foreach ($tablas as $tabla)
                    @php
                        $tipos = array_values($tabla['columnas']);
                    @endphp

                    @if ($tabla['titulo'])
                        <h5 class="{{ $loop->first ? '' : 'mt-4' }}">{{ $tabla['titulo'] }}</h5>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead>
                                <tr>
                                    @foreach ($tabla['columnas'] as $nombre => $tipo)
                                        <th class="{{ in_array($tipo, ['numero', 'monto']) ? 'text-end' : '' }}">{{ $nombre }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($tabla['filas'] as $fila)
                                    <tr>
                                        @foreach ($fila as $i => $valor)
                                            @if ($tipos[$i] == 'monto')
                                                <td class="text-end">${{ number_format($valor, 0, ',', '.') }}</td>
                                            @elseif ($tipos[$i] == 'numero')
                                                <td class="text-end">{{ number_format($valor, 0, ',', '.') }}</td>
                                            @elseif ($tipos[$i] == 'semaforo')
                                                <td><span class="badge {{ $semaforo[$valor]['color'] }}">{{ $semaforo[$valor]['nombre'] }}</span></td>
                                            @else
                                                <td>{{ $valor }}</td>
                                            @endif
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ count($tabla['columnas']) }}" class="text-center text-muted py-4">
                                            No hay datos para los filtros seleccionados.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if ($tabla['total'] && count($tabla['filas']) > 0)
                                <tfoot>
                                    <tr class="fw-bold">
                                        @foreach ($tabla['total'] as $i => $valor)
                                            @if ($valor === null)
                                                <td></td>
                                            @elseif ($tipos[$i] == 'monto' && is_numeric($valor))
                                                <td class="text-end">${{ number_format($valor, 0, ',', '.') }}</td>
                                            @elseif ($tipos[$i] == 'numero' && is_numeric($valor))
                                                <td class="text-end">{{ number_format($valor, 0, ',', '.') }}</td>
                                            @else
                                                <td>{{ $valor }}</td>
                                            @endif
                                        @endforeach
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                @endforeach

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

            // "Hasta" no puede ser anterior a "desde"
            $('#desde').on('change', function () {
                $('#hasta').attr('min', $(this).val());
            });
        });
    </script>
@endpush
