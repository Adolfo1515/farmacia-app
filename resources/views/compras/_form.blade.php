{{-- Campos compartidos por crear y editar. $compra puede ser null al crear. --}}
@php
    // Lineas a mostrar: lo enviado si fallo la validacion, el detalle guardado al editar o una linea vacia
    if (old('detalle')) {
        $lineas = old('detalle');
    } elseif ($compra) {
        $lineas = $compra->detalles->map(function ($detalle) {
            return [
                'producto_id' => $detalle->producto_id,
                'cantidad' => $detalle->cantidad,
                'costo' => (int) $detalle->costo_unitario,
            ];
        })->all();
    } else {
        $lineas = [['producto_id' => '', 'cantidad' => 1, 'costo' => '']];
    }
@endphp

<div class="row">
    <div class="col-md-6">
        <div class="form-group mb-3">
            <label for="proveedor_id">Proveedor (*)</label>
            <select name="proveedor_id" id="proveedor_id" class="form-select @error('proveedor_id') is-invalid @enderror" required>
                <option value="">Seleccione...</option>
                @foreach ($proveedores as $proveedor)
                    <option value="{{ $proveedor->id }}" @selected(old('proveedor_id', $compra->proveedor_id ?? '') == $proveedor->id)>
                        {{ $proveedor->rut_formateado }} - {{ $proveedor->razon_social }}{{ $proveedor->estado ? '' : ' (inactivo)' }}
                    </option>
                @endforeach
            </select>
            @error('proveedor_id')
                <small class="text-danger">{{ $message }}</small>
            @enderror
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group mb-3">
            <label for="fecha">Fecha de la orden (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
                <input type="date" name="fecha" id="fecha" class="form-control @error('fecha') is-invalid @enderror"
                    min="{{ now()->subYear()->format('Y-m-d') }}" max="{{ now()->addYear()->format('Y-m-d') }}" required
                    value="{{ old('fecha', isset($compra) ? $compra->fecha->format('Y-m-d') : date('Y-m-d')) }}">
            </div>
            @error('fecha')
                <small class="text-danger">{{ $message }}</small>
            @enderror
        </div>
    </div>
</div>

<div class="form-group mb-3">
    <label for="observacion">Observación</label>
    <textarea name="observacion" id="observacion" rows="2" class="form-control @error('observacion') is-invalid @enderror"
        placeholder="Condiciones de entrega, contacto, etc." maxlength="1000">{{ old('observacion', $compra->observacion ?? '') }}</textarea>
    @error('observacion')
        <small class="text-danger">{{ $message }}</small>
    @enderror
</div>

<h6 class="text-muted mb-3 mt-2">Detalle</h6>

@error('detalle')
    <div class="alert alert-light-danger py-2">{{ $message }}</div>
@enderror

<div class="table-responsive">
    <table class="table mb-0" id="tabla-detalle">
        <thead>
            <tr>
                <th>Medicamento (*)</th>
                <th style="width: 130px;">Cantidad (*)</th>
                <th style="width: 160px;">Costo unitario (*)</th>
                <th style="width: 140px;" class="text-end">Subtotal</th>
                <th style="width: 50px;"></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lineas as $i => $linea)
                <tr>
                    <td>
                        <select name="detalle[{{ $i }}][producto_id]" class="form-select select-producto" required>
                            <option value="">Seleccione...</option>
                            @foreach ($productos as $producto)
                                <option value="{{ $producto->id }}" data-costo="{{ (int) $producto->costo_neto }}"
                                    @selected(($linea['producto_id'] ?? '') == $producto->id)>
                                    {{ $producto->codigo }} - {{ $producto->nombre }} {{ $producto->concentracion }}{{ $producto->estado ? '' : ' (inactivo)' }}
                                </option>
                            @endforeach
                        </select>
                        @error('detalle.' . $i . '.producto_id')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </td>
                    <td>
                        <input type="number" name="detalle[{{ $i }}][cantidad]" class="form-control input-cantidad" min="1"
                            max="100000" step="1" required value="{{ $linea['cantidad'] ?? '' }}">
                        @error('detalle.' . $i . '.cantidad')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </td>
                    <td>
                        <input type="number" name="detalle[{{ $i }}][costo]" class="form-control input-costo" min="1"
                            max="9999999" step="1" required value="{{ $linea['costo'] ?? '' }}" placeholder="Neto">
                        @error('detalle.' . $i . '.costo')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </td>
                    <td class="text-end align-middle subtotal">$0</td>
                    <td class="align-middle">
                        <button type="button" class="btn btn-sm btn-danger btn-quitar" title="Quitar">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="text-end fw-bold">Total neto</td>
                <td class="text-end fw-bold" id="total">$0</td>
                <td></td>
            </tr>
        </tfoot>
    </table>
</div>

<button type="button" class="btn btn-light-primary mt-2 mb-4" id="btn-agregar">
    <i class="bi bi-plus-circle"></i> Agregar medicamento
</button>

{{-- Fila modelo para agregar lineas nuevas. __i__ se reemplaza por el indice --}}
<template id="fila-modelo">
    <tr>
        <td>
            <select name="detalle[__i__][producto_id]" class="form-select select-producto" required>
                <option value="">Seleccione...</option>
                @foreach ($productos as $producto)
                    <option value="{{ $producto->id }}" data-costo="{{ (int) $producto->costo_neto }}">
                        {{ $producto->codigo }} - {{ $producto->nombre }} {{ $producto->concentracion }}{{ $producto->estado ? '' : ' (inactivo)' }}
                    </option>
                @endforeach
            </select>
        </td>
        <td>
            <input type="number" name="detalle[__i__][cantidad]" class="form-control input-cantidad" min="1" max="100000" step="1" value="1" required>
        </td>
        <td>
            <input type="number" name="detalle[__i__][costo]" class="form-control input-costo" min="1" max="9999999" step="1" placeholder="Neto" required>
        </td>
        <td class="text-end align-middle subtotal">$0</td>
        <td class="align-middle">
            <button type="button" class="btn btn-sm btn-danger btn-quitar" title="Quitar">
                <i class="bi bi-trash"></i>
            </button>
        </td>
    </tr>
</template>

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/extensions/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/extensions/select2/css/select2-bootstrap-5-theme.min.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('assets/extensions/select2/js/select2.min.js') }}"></script>
    <script src="{{ asset('assets/extensions/select2/js/i18n/es.js') }}"></script>
    <script>
        $(function () {
            let indice = {{ count($lineas) ? max(array_keys($lineas)) + 1 : 0 }};

            function iniciarSelect2(elemento) {
                $(elemento).select2({
                    theme: 'bootstrap-5',
                    language: 'es',
                    width: '100%',
                    placeholder: 'Seleccione...'
                });
            }

            function formatoPesos(valor) {
                return '$' + Math.round(valor).toLocaleString('es-CL');
            }

            function calcularTotales() {
                let total = 0;

                $('#tabla-detalle tbody tr').each(function () {
                    const cantidad = parseInt($(this).find('.input-cantidad').val()) || 0;
                    const costo = parseInt($(this).find('.input-costo').val()) || 0;
                    const subtotal = cantidad * costo;

                    $(this).find('.subtotal').text(formatoPesos(subtotal));
                    total += subtotal;
                });

                $('#total').text(formatoPesos(total));
            }

            iniciarSelect2('#proveedor_id');
            $('#tabla-detalle tbody .select-producto').each(function () {
                iniciarSelect2(this);
            });

            $('#btn-agregar').on('click', function () {
                const html = $('#fila-modelo').html().replace(/__i__/g, indice);
                const fila = $(html);

                $('#tabla-detalle tbody').append(fila);
                iniciarSelect2(fila.find('.select-producto'));
                indice++;
            });

            $('#tabla-detalle').on('click', '.btn-quitar', function () {
                if ($('#tabla-detalle tbody tr').length == 1) {
                    Swal.fire({ icon: 'info', title: 'La orden debe tener al menos un medicamento.' });
                    return;
                }

                $(this).closest('tr').remove();
                calcularTotales();
            });

            // Al elegir el medicamento se propone su costo neto del catalogo
            $('#tabla-detalle').on('change', '.select-producto', function () {
                const costo = $(this).find('option:selected').data('costo');
                const inputCosto = $(this).closest('tr').find('.input-costo');

                if (costo !== undefined) {
                    inputCosto.val(costo);
                }

                calcularTotales();
            });

            $('#tabla-detalle').on('input', '.input-cantidad, .input-costo', calcularTotales);

            calcularTotales();
        });
    </script>
@endpush
