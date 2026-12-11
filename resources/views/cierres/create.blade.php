@extends('layouts.admin')

@section('titulo', 'Cerrar caja')

@section('content')
    <div class="page-heading">
        <h3>Cerrar caja</h3>
        <p class="text-subtitle text-muted">
            Se cierran sus ventas pagadas que aún no tienen cierre. Las ventas anuladas no suman.
        </p>
    </div>

    <section class="section">
        <div class="row">
            <div class="col-12 col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Ventas pendientes de cierre</h5>
                    </div>
                    <div class="card-body">
                        <table class="table mb-0">
                            <tbody>
                                <tr>
                                    <th>Cantidad de ventas</th>
                                    <td class="text-end">{{ $totales['cantidad_ventas'] }}</td>
                                </tr>
                                @foreach ($mediosPago as $medio => $nombre)
                                    <tr>
                                        <th>{{ $nombre }}</th>
                                        <td class="text-end">${{ number_format($totales['total_' . $medio], 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                                <tr>
                                    <th>Total general</th>
                                    <td class="text-end fw-bold">${{ number_format($totales['total_general'], 0, ',', '.') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Arqueo de efectivo</h5>
                    </div>
                    <div class="card-body">

                        @if ($totales['cantidad_ventas'] == 0)
                            <div class="alert alert-light-warning mb-3">
                                No hay ventas pendientes de cierre.
                            </div>
                        @endif

                        <form method="POST" action="{{ route('cierres.store') }}" id="form-cierre">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label">Efectivo esperado</label>
                                <input type="text" class="form-control"
                                    value="${{ number_format($totales['total_efectivo'], 0, ',', '.') }}" readonly>
                            </div>

                            <div class="mb-3">
                                <label for="efectivo_contado" class="form-label">Efectivo contado <span class="text-danger">*</span></label>
                                <input type="number" name="efectivo_contado" id="efectivo_contado"
                                    class="form-control @error('efectivo_contado') is-invalid @enderror"
                                    min="0" max="99999999" step="1" value="{{ old('efectivo_contado') }}" required
                                    @disabled($totales['cantidad_ventas'] == 0)>
                                @error('efectivo_contado')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Efectivo de las ventas, sin incluir el fondo inicial de caja</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Diferencia</label>
                                <div id="diferencia" class="fw-bold">-</div>
                            </div>

                            <div class="mb-3">
                                <label for="observacion" class="form-label">
                                    Observación <span class="text-danger d-none" id="obs-requerida">*</span>
                                </label>
                                <textarea name="observacion" id="observacion" class="form-control @error('observacion') is-invalid @enderror" rows="3" maxlength="255"
                                    @disabled($totales['cantidad_ventas'] == 0)>{{ old('observacion') }}</textarea>
                                @error('observacion')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Obligatoria si hay diferencia.</small>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary" @disabled($totales['cantidad_ventas'] == 0)>
                                    Cerrar caja
                                </button>
                                <a href="{{ route('cierres.index') }}" class="btn btn-light-secondary">Volver</a>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(function () {
            const esperado = {{ (int) $totales['total_efectivo'] }};

            function formatoPesos(valor) {
                return '$' + Math.abs(valor).toLocaleString('es-CL');
            }

            // Diferencia = contado - esperado
            function calcularDiferencia() {
                const texto = $('#efectivo_contado').val();
                const $diferencia = $('#diferencia');

                $diferencia.removeClass('text-success text-danger text-warning');

                if (texto === '') {
                    $diferencia.text('-');
                    $('#observacion').prop('required', false);
                    $('#obs-requerida').addClass('d-none');
                    return;
                }

                const diferencia = parseInt(texto, 10) - esperado;

                if (diferencia > 0) {
                    $diferencia.text('Sobrante ' + formatoPesos(diferencia)).addClass('text-warning');
                } else if (diferencia < 0) {
                    $diferencia.text('Faltante ' + formatoPesos(diferencia)).addClass('text-danger');
                } else {
                    $diferencia.text('Cuadrado').addClass('text-success');
                }

                $('#observacion').prop('required', diferencia !== 0);
                $('#obs-requerida').toggleClass('d-none', diferencia === 0);
            }

            $('#efectivo_contado').on('input', calcularDiferencia);
            calcularDiferencia();

            // Confirmacion con el resumen antes de cerrar
            $('#form-cierre').on('submit', function (e) {
                e.preventDefault();

                const form = this;

                Swal.fire({
                    title: '¿Cerrar caja?',
                    text: 'Diferencia: ' + $('#diferencia').text() + '. El cierre no se puede modificar.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#435ebe',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Cerrar caja',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });
    </script>
@endpush
