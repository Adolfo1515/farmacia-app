@extends('layouts.admin')

@section('titulo', 'Kardex')

@section('content')
    <div class="page-heading">
        <h3>Kardex de movimientos</h3>
        <p class="text-subtitle text-muted">Entradas y salidas de cada lote en orden cronológico. Registro de solo lectura.</p>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">

                <form method="GET" action="{{ route('kardex.index') }}" id="form-filtros" class="mb-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-4">
                            <label for="producto_id" class="form-label mb-1">Medicamento</label>
                            <select name="producto_id" id="producto_id" class="form-select">
                                <option value="">Todos</option>
                                @foreach ($productos as $item)
                                    <option value="{{ $item->id }}" @selected($productoId == $item->id)>
                                        {{ $item->codigo }} - {{ $item->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-3">
                            <label for="lote_id" class="form-label mb-1">Lote</label>
                            <select name="lote_id" id="lote_id" class="form-select" @disabled(!$productoId)>
                                <option value="">{{ $productoId ? 'Todos' : 'Elija un medicamento' }}</option>
                                @foreach ($lotes as $item)
                                    <option value="{{ $item->id }}" @selected($loteId == $item->id)>
                                        {{ $item->numero_lote }} (vence {{ $item->fecha_vencimiento->format('d-m-Y') }}, stock {{ $item->stock_actual }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="desde" class="form-label mb-1">Desde</label>
                            <input type="date" name="desde" id="desde" class="form-control" value="{{ $desde }}">
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="hasta" class="form-label mb-1">Hasta</label>
                            <input type="date" name="hasta" id="hasta" class="form-control" value="{{ $hasta }}"
                                min="{{ $desde }}">
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="tipo" class="form-label mb-1">Tipo de movimiento</label>
                            <select name="tipo" id="tipo" class="form-select">
                                <option value="">Todos</option>
                                @foreach ($tipos as $valor => $nombre)
                                    <option value="{{ $valor }}" @selected($tipo == $valor)>{{ $nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="user_id" class="form-label mb-1">Usuario</label>
                            <select name="user_id" id="user_id" class="form-select">
                                <option value="">Todos</option>
                                @foreach ($usuarios as $item)
                                    <option value="{{ $item->id }}" @selected($userId == $item->id)>{{ $item->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                            <a href="{{ route('kardex.index') }}" class="btn btn-light-secondary w-100">Limpiar</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th style="width: 150px;">Fecha y hora</th>
                                <th>Tipo</th>
                                <th>Medicamento</th>
                                <th>Lote</th>
                                <th class="text-end">Cantidad</th>
                                <th class="text-end">Saldo</th>
                                <th>Usuario</th>
                                <th>Documento</th>
                                <th>Observación</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($movimientos as $movimiento)
                                <tr>
                                    <td>{{ $movimiento->created_at->format('d/m/Y H:i:s') }}</td>
                                    <td>
                                        <span class="badge {{ $movimiento->esSalida() ? 'bg-light-danger' : 'bg-light-success' }}">
                                            {{ $movimiento->nombre_tipo }}
                                        </span>
                                    </td>
                                    <td>
                                        {{ $movimiento->producto->nombre }}
                                        <br>
                                        <small class="text-muted">{{ $movimiento->producto->codigo }}</small>
                                    </td>
                                    <td>{{ $movimiento->lote->numero_lote }}</td>
                                    <td class="text-end {{ $movimiento->esSalida() ? 'text-danger' : 'text-success' }}">
                                        {{ $movimiento->esSalida() ? '-' : '+' }}{{ $movimiento->cantidad }}
                                    </td>
                                    <td class="text-end fw-bold">{{ $movimiento->saldo }}</td>
                                    <td>{{ $movimiento->user->name ?? '—' }}</td>
                                    <td>
                                        @if ($movimiento->venta)
                                            @if (auth()->user()->tieneRol(['admin', 'vendedor']))
                                                <a href="{{ route('ventas.show', $movimiento->venta) }}">Venta {{ $movimiento->venta->folio }}</a>
                                            @else
                                                Venta {{ $movimiento->venta->folio }}
                                            @endif
                                        @elseif ($movimiento->compra)
                                            <a href="{{ route('compras.show', $movimiento->compra) }}">{{ $movimiento->compra->numero }}</a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td><small>{{ $movimiento->observacion }}</small></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">No hay movimientos para los filtros seleccionados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $movimientos->links() }}
                </div>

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
            $('#producto_id').select2({
                theme: 'bootstrap-5',
                language: 'es',
                width: '100%'
            });

            // Al cambiar el medicamento se recarga para listar sus lotes
            $('#producto_id').on('change', function () {
                $('#lote_id').val('');
                $('#form-filtros').submit();
            });
        });
    </script>
@endpush
