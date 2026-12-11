@extends('layouts.admin')

@section('titulo', 'Recepcionar orden ' . $compra->numero)

@section('content')
    <div class="page-heading">
        <h3>Recepcionar orden {{ $compra->numero }}</h3>
        <p class="text-subtitle text-muted">
            {{ $compra->proveedor->razon_social }} · Orden del {{ $compra->fecha->format('d-m-Y') }}.
            Registre el documento y los datos del lote de cada medicamento. El vencimiento debe ser posterior a hoy y la cantidad recibida no puede superar la pedida.
        </p>
    </div>

    <section class="section">
        <form action="{{ route('compras.recepcionar', $compra) }}" method="POST"
            data-confirmar="Se crearán los lotes, aumentará el stock y la orden quedará recibida. Esta acción no se puede deshacer.">
            @csrf

            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Documento</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label for="tipo_documento">Tipo de documento (*)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-receipt"></i></span>
                                    <select name="tipo_documento" id="tipo_documento"
                                        class="form-select @error('tipo_documento') is-invalid @enderror" required>
                                        <option value="">Seleccione...</option>
                                        @foreach ($documentos as $valor => $nombre)
                                            <option value="{{ $valor }}" @selected(old('tipo_documento') == $valor)>{{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @error('tipo_documento')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label for="numero_documento">Folio (*)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-hash"></i></span>
                                    <input type="text" name="numero_documento" id="numero_documento" maxlength="30"
                                        class="form-control @error('numero_documento') is-invalid @enderror"
                                        value="{{ old('numero_documento') }}" placeholder="Solo números"
                                        inputmode="numeric" pattern="\d{1,30}" title="Solo números" required>
                                </div>
                                @error('numero_documento')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label for="fecha_recepcion">Fecha de recepción (*)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
                                    <input type="date" name="fecha_recepcion" id="fecha_recepcion" max="{{ date('Y-m-d') }}"
                                        class="form-control @error('fecha_recepcion') is-invalid @enderror"
                                        value="{{ old('fecha_recepcion', date('Y-m-d')) }}" required>
                                </div>
                                @error('fecha_recepcion')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Lotes recibidos</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table mb-0" id="tabla-recepcion">
                            <thead>
                                <tr>
                                    <th>Medicamento</th>
                                    <th class="text-end">Pedido</th>
                                    <th style="width: 170px;">N° lote (*)</th>
                                    <th style="width: 170px;">Vencimiento (*)</th>
                                    <th style="width: 130px;">Cant. recibida (*)</th>
                                    <th style="width: 150px;">Costo unitario (*)</th>
                                    <th style="width: 120px;" class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($compra->detalles as $detalle)
                                    @php
                                        $campo = 'lineas.' . $detalle->id;
                                    @endphp
                                    <tr>
                                        <td>
                                            {{ $detalle->producto->nombre_completo }}
                                            <br>
                                            <small class="text-muted">{{ $detalle->producto->codigo }}</small>
                                            <small class="text-muted d-block">
                                                Costo ref. ${{ number_format($detalle->producto->costo_neto, 0, ',', '.') }}
                                                · Precio venta ${{ number_format($detalle->producto->precio_venta, 0, ',', '.') }}
                                                (neto ${{ number_format($detalle->producto->precio_neto, 0, ',', '.') }})
                                            </small>
                                        </td>
                                        <td class="text-end">{{ $detalle->cantidad }}</td>
                                        <td>
                                            <input type="text" name="lineas[{{ $detalle->id }}][numero_lote]" maxlength="50"
                                                class="form-control @error($campo . '.numero_lote') is-invalid @enderror"
                                                value="{{ old($campo . '.numero_lote') }}" required>
                                            @error($campo . '.numero_lote')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </td>
                                        <td>
                                            <input type="date" name="lineas[{{ $detalle->id }}][fecha_vencimiento]"
                                                min="{{ now()->addDay()->format('Y-m-d') }}" max="{{ now()->addYears(10)->format('Y-m-d') }}" required
                                                class="form-control @error($campo . '.fecha_vencimiento') is-invalid @enderror"
                                                value="{{ old($campo . '.fecha_vencimiento') }}">
                                            @error($campo . '.fecha_vencimiento')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </td>
                                        <td>
                                            <input type="number" name="lineas[{{ $detalle->id }}][cantidad]" min="1"
                                                max="{{ $detalle->cantidad }}" step="1" required
                                                class="form-control input-cantidad @error($campo . '.cantidad') is-invalid @enderror"
                                                value="{{ old($campo . '.cantidad', $detalle->cantidad) }}">
                                            @error($campo . '.cantidad')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </td>
                                        <td>
                                            <input type="number" name="lineas[{{ $detalle->id }}][costo]" min="1"
                                                max="{{ $detalle->producto->precio_neto }}" step="1" required
                                                data-neto="{{ $detalle->producto->precio_neto }}"
                                                data-nombre="{{ $detalle->producto->nombre_completo }}"
                                                class="form-control input-costo @error($campo . '.costo') is-invalid @enderror"
                                                value="{{ old($campo . '.costo', (int) $detalle->costo_unitario) }}">
                                            @error($campo . '.costo')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </td>
                                        <td class="text-end align-middle subtotal">$0</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="6" class="text-end fw-bold">Total neto recibido</td>
                                    <td class="text-end fw-bold" id="total">$0</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mb-4">
                <a href="{{ route('compras.show', $compra) }}" class="btn btn-light-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-box-arrow-in-down"></i> Confirmar recepción
                </button>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
    <script>
        $(function () {
            function calcularTotales() {
                let total = 0;

                $('#tabla-recepcion tbody tr').each(function () {
                    const cantidad = parseInt($(this).find('.input-cantidad').val()) || 0;
                    const costo = parseInt($(this).find('.input-costo').val()) || 0;
                    const subtotal = cantidad * costo;

                    $(this).find('.subtotal').text('$' + subtotal.toLocaleString('es-CL'));
                    total += subtotal;
                });

                $('#total').text('$' + total.toLocaleString('es-CL'));
            }

            // El costo neto no puede superar el precio de venta neto del medicamento (RF-009)
            $('#tabla-recepcion').on('input', '.input-costo', function () {
                const costo = parseInt($(this).val());
                const neto = parseInt($(this).data('neto'));

                if (!isNaN(costo) && costo > neto) {
                    marcarCampo(this, 'El costo neto ($' + costo.toLocaleString('es-CL') + ') no puede superar el precio de venta neto de '
                        + $(this).data('nombre') + ' ($' + neto.toLocaleString('es-CL') + ').');
                } else {
                    marcarCampo(this, '');
                }
            });

            $('#tabla-recepcion').on('input', '.input-cantidad, .input-costo', calcularTotales);

            calcularTotales();
        });
    </script>
@endpush
