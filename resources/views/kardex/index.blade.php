@extends('layouts.admin')

@section('titulo', 'Kardex')

@section('content')
    <div class="page-heading">
        <h3>Kardex de movimientos</h3>
        <p class="text-subtitle text-muted">Entradas y salidas de cada lote con su saldo y el saldo del medicamento. Registro de solo lectura.</p>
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
                        <div class="col-6 col-md-3">
                            <label for="orden" class="form-label mb-1">Orden</label>
                            <select name="orden" id="orden" class="form-select">
                                <option value="desc" @selected($orden == 'desc')>Más recientes primero</option>
                                <option value="asc" @selected($orden == 'asc')>Cronológico (más antiguos primero)</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                            <a href="{{ route('kardex.index') }}" class="btn btn-light-secondary w-100">Limpiar</a>
                        </div>
                    </div>
                </form>

                @if ($resumen)
                    <div class="border rounded p-3 mb-3">
                        <h6 class="mb-3">{{ $producto->codigo }} - {{ $producto->nombre }}</h6>
                        <div class="row g-2 text-center">
                            <div class="col-6 col-md-3">
                                <div class="text-muted small">Stock actual</div>
                                <div class="fs-4 fw-bold">{{ $resumen['stock'] }}</div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="text-muted small">Disponible para venta</div>
                                <div class="fs-4 fw-bold">{{ $resumen['disponible'] }}</div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="text-muted small">Entradas del período</div>
                                <div class="fs-4 fw-bold text-success">{{ $resumen['entradas'] ? '+' . $resumen['entradas'] : 0 }}</div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="text-muted small">Salidas del período</div>
                                <div class="fs-4 fw-bold text-danger">{{ $resumen['salidas'] ? '-' . $resumen['salidas'] : 0 }}</div>
                            </div>
                        </div>
                        <small class="text-muted d-block mt-2">
                            El stock actual suma todos los lotes y es igual al saldo del medicamento del último movimiento.
                            @if ($resumen['disponible'] != $resumen['stock'])
                                La diferencia con lo disponible para venta son unidades en lotes vencidos o en cuarentena.
                            @endif
                        </small>
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th style="width: 110px;">Fecha</th>
                                <th>Tipo</th>
                                <th>Documento</th>
                                @if (!$producto)
                                    <th>Medicamento</th>
                                @endif
                                <th>Lote</th>
                                <th class="text-end">Entrada</th>
                                <th class="text-end">Salida</th>
                                <th class="text-end">Saldo del lote</th>
                                <th class="text-end">Saldo del medicamento</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($movimientos as $movimiento)
                                <tr>
                                    <td>
                                        {{ $movimiento->created_at->format('d/m/Y') }}
                                        <br>
                                        <small class="text-muted">{{ $movimiento->created_at->format('H:i:s') }}</small>
                                    </td>
                                    <td>
                                        <span class="badge {{ $movimiento->esSalida() ? 'bg-light-danger' : 'bg-light-success' }}">
                                            {{ $movimiento->nombre_tipo }}
                                        </span>
                                        <br>
                                        <small class="text-muted">{{ $movimiento->user->name ?? '—' }}</small>
                                        @if (!$movimiento->venta && !$movimiento->compra && $movimiento->observacion)
                                            <br>
                                            <small class="text-muted">{{ $movimiento->observacion }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($movimiento->venta)
                                            @if (auth()->user()->tieneRol(['admin', 'vendedor']))
                                                <a href="{{ route('ventas.show', $movimiento->venta) }}">Venta folio {{ $movimiento->venta->folio }}</a>
                                            @else
                                                Venta folio {{ $movimiento->venta->folio }}
                                            @endif
                                        @elseif ($movimiento->compra)
                                            <a href="{{ route('compras.show', $movimiento->compra) }}">{{ $movimiento->compra->numero }}</a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    @if (!$producto)
                                        <td>
                                            <a href="{{ route('kardex.index', ['producto_id' => $movimiento->producto_id]) }}"
                                                title="Ver kardex del medicamento">{{ $movimiento->producto->nombre }}</a>
                                            <br>
                                            <small class="text-muted">{{ $movimiento->producto->codigo }}</small>
                                        </td>
                                    @endif
                                    <td>{{ $movimiento->lote->numero_lote }}</td>
                                    <td class="text-end text-success">{{ $movimiento->esSalida() ? '' : '+' . $movimiento->cantidad }}</td>
                                    <td class="text-end text-danger">{{ $movimiento->esSalida() ? '-' . $movimiento->cantidad : '' }}</td>
                                    <td class="text-end">{{ $movimiento->saldo }}</td>
                                    <td class="text-end fw-bold">{{ $movimiento->saldo_producto }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $producto ? 8 : 9 }}" class="text-center text-muted py-4">No hay movimientos para los filtros seleccionados.</td>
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
