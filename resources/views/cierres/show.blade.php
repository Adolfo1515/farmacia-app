@extends('layouts.admin')

@section('titulo', 'Cierre de caja N° ' . $cierre->id)

@section('content')
    @php
        $anuladas = $cierre->ventas->filter(function ($venta) {
            return $venta->estaAnulada();
        });
    @endphp

    <div class="page-heading">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3>
                Cierre de caja N° {{ $cierre->id }}
                <span class="badge {{ $cierre->color_diferencia }} fs-6 align-middle">{{ $cierre->tipo_diferencia }}</span>
            </h3>

            <div class="d-flex gap-2">
                <a href="{{ route('cierres.index') }}" class="btn btn-light-secondary">Volver</a>
                <a href="{{ route('cierres.pdf', $cierre) }}" class="btn btn-secondary" target="_blank">
                    <i class="bi bi-file-earmark-pdf"></i> PDF
                </a>
            </div>
        </div>
    </div>

    <section class="section">
        @if ($anuladas->count() > 0)
            <div class="alert alert-light-warning">
                {{ $anuladas->count() }} {{ $anuladas->count() == 1 ? 'venta fue anulada' : 'ventas fueron anuladas' }}
                después del cierre. Los totales del cierre no cambian.
            </div>
        @endif

        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <th style="width: 180px;">Fecha de cierre</th>
                                <td>{{ $cierre->fecha_cierre->format('d-m-Y H:i') }}</td>
                            </tr>
                            <tr>
                                <th>Usuario</th>
                                <td>{{ $cierre->user->name }}</td>
                            </tr>
                            <tr>
                                <th>Cantidad de ventas</th>
                                <td>{{ $cierre->cantidad_ventas }}</td>
                            </tr>
                            @foreach ($mediosPago as $medio => $nombre)
                                <tr>
                                    <th>{{ $nombre }}</th>
                                    <td>${{ number_format($cierre->totalMedio($medio), 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                            <tr>
                                <th>Total general</th>
                                <td class="fw-bold">${{ number_format($cierre->total_general, 0, ',', '.') }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <th style="width: 180px;">Efectivo esperado</th>
                                <td>${{ number_format($cierre->total_efectivo, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <th>Efectivo contado</th>
                                <td>${{ number_format($cierre->efectivo_contado, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <th>Diferencia</th>
                                <td>
                                    {{ $cierre->tipo_diferencia }}
                                    @if ($cierre->diferencia != 0)
                                        ${{ number_format(abs($cierre->diferencia), 0, ',', '.') }}
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Observación</th>
                                <td>{{ $cierre->observacion ?: '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Ventas del cierre</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Folio</th>
                                <th>Fecha</th>
                                <th>Cliente</th>
                                <th>Medio de pago</th>
                                <th class="text-end">Total</th>
                                <th>Estado</th>
                                <th style="width: 60px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cierre->ventas->sortBy('folio') as $venta)
                                <tr>
                                    <td>{{ $venta->folio }}</td>
                                    <td>{{ $venta->fecha->format('d-m-Y H:i') }}</td>
                                    <td>{{ $venta->cliente ? $venta->cliente->nombre : '-' }}</td>
                                    <td>{{ $venta->nombre_medio_pago }}</td>
                                    <td class="text-end">${{ number_format($venta->total, 0, ',', '.') }}</td>
                                    <td>
                                        @if ($venta->estaAnulada())
                                            <span class="badge bg-danger">Anulada después del cierre</span>
                                        @else
                                            <span class="badge {{ $venta->color_estado }}">{{ $venta->nombre_estado }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('ventas.show', $venta) }}" class="btn btn-sm btn-info" title="Ver venta">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection
