@extends('layouts.admin')

@section('titulo', 'Venta folio ' . $venta->folio)

@section('content')
    <div class="page-heading">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3>
                Venta folio N° {{ $venta->folio }}
                <span class="badge {{ $venta->color_estado }} fs-6 align-middle">{{ $venta->nombre_estado }}</span>
            </h3>

            <div class="d-flex gap-2">
                <a href="{{ route('ventas.index') }}" class="btn btn-light-secondary">Volver</a>

                <a href="{{ route('ventas.comprobante', $venta) }}" class="btn btn-secondary" target="_blank">
                    <i class="bi bi-printer"></i> Comprobante
                </a>

                @if (auth()->user()->esAdmin() && !$venta->estaAnulada())
                    <form action="{{ route('ventas.anular', $venta) }}" method="POST" class="form-anular"
                        data-folio="{{ $venta->folio }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="motivo">
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-x-circle"></i> Anular venta
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <section class="section">
        @error('motivo')
            <div class="alert alert-danger">{{ $message }}</div>
        @enderror

        @if ($venta->estaAnulada())
            <div class="alert alert-light-danger">
                <strong>Venta anulada.</strong> Motivo: {{ $venta->motivo_anulacion }}
            </div>
        @endif

        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <th style="width: 160px;">Fecha</th>
                                <td>{{ $venta->fecha->format('d-m-Y H:i') }}</td>
                            </tr>
                            <tr>
                                <th>Vendedor</th>
                                <td>{{ $venta->user->name }}</td>
                            </tr>
                            <tr>
                                <th>Cliente</th>
                                <td>{{ $venta->cliente ? $venta->cliente->rut_formateado . ' - ' . $venta->cliente->nombre : '-' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <th style="width: 160px;">Medio de pago</th>
                                <td>{{ $venta->nombre_medio_pago }}</td>
                            </tr>
                            @if ($venta->monto_recibido !== null)
                                <tr>
                                    <th>Monto recibido</th>
                                    <td>${{ number_format($venta->monto_recibido, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <th>Vuelto</th>
                                    <td>${{ number_format($venta->vuelto, 0, ',', '.') }}</td>
                                </tr>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Detalle de la venta</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Medicamento</th>
                                <th>Lote</th>
                                <th>Vencimiento</th>
                                <th>N° receta</th>
                                <th class="text-end">Cantidad</th>
                                <th class="text-end">Precio</th>
                                <th class="text-end">Subtotal</th>
                                @if (auth()->user()->esAdmin())
                                    <th style="width: 110px;"></th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($venta->detalles as $detalle)
                                <tr>
                                    <td>{{ $detalle->producto->codigo }}</td>
                                    <td>{{ $detalle->producto->nombre }}</td>
                                    <td>{{ $detalle->lote->numero_lote }}</td>
                                    <td>{{ $detalle->lote->fecha_vencimiento->format('d-m-Y') }}</td>
                                    <td>{{ $detalle->numero_receta ?: '-' }}</td>
                                    <td class="text-end">{{ $detalle->cantidad }}</td>
                                    <td class="text-end">${{ number_format($detalle->precio_unitario, 0, ',', '.') }}</td>
                                    <td class="text-end">${{ number_format($detalle->subtotal, 0, ',', '.') }}</td>
                                    @if (auth()->user()->esAdmin())
                                        <td class="text-end">
                                            <a href="{{ route('kardex.index', ['producto_id' => $detalle->producto_id]) }}"
                                                class="btn btn-sm btn-light-secondary" title="Ver kardex del medicamento">
                                                <i class="bi bi-list-columns-reverse"></i> Ver kardex
                                            </a>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="7" class="text-end">Neto</td>
                                <td class="text-end">${{ number_format($venta->neto, 0, ',', '.') }}</td>
                                @if (auth()->user()->esAdmin())
                                    <td></td>
                                @endif
                            </tr>
                            <tr>
                                <td colspan="7" class="text-end">IVA (19%)</td>
                                <td class="text-end">${{ number_format($venta->iva, 0, ',', '.') }}</td>
                                @if (auth()->user()->esAdmin())
                                    <td></td>
                                @endif
                            </tr>
                            <tr>
                                <td colspan="7" class="text-end fw-bold">Total</td>
                                <td class="text-end fw-bold">${{ number_format($venta->total, 0, ',', '.') }}</td>
                                @if (auth()->user()->esAdmin())
                                    <td></td>
                                @endif
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    @include('ventas._script_anular')
@endpush
