@extends('layouts.admin')

@section('titulo', 'Orden ' . $compra->numero)

@section('content')
    <div class="page-heading">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3>
                Orden {{ $compra->numero }}
                <span class="badge {{ $compra->color_estado }} fs-6 align-middle">{{ $compra->nombre_estado }}</span>
            </h3>

            <div class="d-flex gap-2">
                <a href="{{ route('compras.index') }}" class="btn btn-light-secondary">Volver</a>

                <a href="{{ route('compras.pdf', $compra) }}" class="btn btn-secondary" target="_blank">
                    <i class="bi bi-file-earmark-pdf"></i> PDF
                </a>

                @if ($compra->esPendiente())
                    <a href="{{ route('compras.edit', $compra) }}" class="btn btn-success">
                        <i class="bi bi-pencil-square"></i> Editar
                    </a>

                    <form action="{{ route('compras.anular', $compra) }}" method="POST"
                        data-confirmar="La orden quedará anulada y no podrá recepcionarse ni editarse.">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-x-circle"></i> Anular
                        </button>
                    </form>

                    <a href="{{ route('compras.recepcion', $compra) }}" class="btn btn-primary">
                        <i class="bi bi-box-arrow-in-down"></i> Recepcionar
                    </a>
                @endif
            </div>
        </div>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <th style="width: 160px;">Proveedor</th>
                                <td>{{ $compra->proveedor->razon_social }}</td>
                            </tr>
                            <tr>
                                <th>RUT</th>
                                <td>{{ $compra->proveedor->rut_formateado }}</td>
                            </tr>
                            <tr>
                                <th>Fecha de la orden</th>
                                <td>{{ $compra->fecha->format('d-m-Y') }}</td>
                            </tr>
                            <tr>
                                <th>Creada por</th>
                                <td>{{ $compra->user->name }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <th style="width: 160px;">Documento</th>
                                <td>{{ $compra->tipo_documento ? $compra->nombre_documento . ' ' . $compra->numero_documento : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Fecha de recepción</th>
                                <td>{{ $compra->fecha_recepcion ? $compra->fecha_recepcion->format('d-m-Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <th>Observación</th>
                                <td>{{ $compra->observacion ?: '-' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Detalle de la orden</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Medicamento</th>
                                <th>Laboratorio</th>
                                <th class="text-end">Cantidad</th>
                                <th class="text-end">Costo unitario</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($compra->detalles as $detalle)
                                <tr>
                                    <td>{{ $detalle->producto->codigo }}</td>
                                    <td>{{ $detalle->producto->nombre }} {{ $detalle->producto->concentracion }}</td>
                                    <td>{{ $detalle->producto->laboratorio->nombre }}</td>
                                    <td class="text-end">{{ $detalle->cantidad }}</td>
                                    <td class="text-end">${{ number_format($detalle->costo_unitario, 0, ',', '.') }}</td>
                                    <td class="text-end">${{ number_format($detalle->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="5" class="text-end fw-bold">Total neto pedido</td>
                                <td class="text-end fw-bold">${{ number_format($compra->detalles->sum('subtotal'), 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        @if ($compra->estado == \App\Models\Compra::ESTADO_RECIBIDA)
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Lotes recepcionados</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>Medicamento</th>
                                    <th>N° lote</th>
                                    <th>Vencimiento</th>
                                    <th class="text-end">Cantidad recibida</th>
                                    <th class="text-end">Costo unitario</th>
                                    <th class="text-end">Stock actual</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($compra->lotes as $lote)
                                    <tr>
                                        <td>{{ $lote->producto->nombre }} {{ $lote->producto->concentracion }}</td>
                                        <td>{{ $lote->numero_lote }}</td>
                                        <td>{{ $lote->fecha_vencimiento->format('d-m-Y') }}</td>
                                        <td class="text-end">{{ $lote->cantidad_inicial }}</td>
                                        <td class="text-end">${{ number_format($lote->costo_unitario, 0, ',', '.') }}</td>
                                        <td class="text-end">{{ $lote->stock_actual }}</td>
                                        <td>{{ $lote->nombre_estado }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="7" class="text-end fw-bold">
                                        Total neto recibido: ${{ number_format($compra->total, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </section>
@endsection
