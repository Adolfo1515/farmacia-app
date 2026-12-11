@extends('layouts.admin')

@section('titulo', 'Ajustes y mermas')

@section('content')
    <div class="page-heading">
        <h3>Ajustes de inventario y mermas</h3>
        <p class="text-subtitle text-muted">
            Cada ajuste actualiza el stock del lote, queda en el kardex y en la bitácora. No se puede deshacer ni dejar stock negativo.
        </p>
    </div>

    <section class="section">
        <div class="row">
            <div class="col-12 col-lg-8">
                <div class="card">
                    <div class="card-body">

                        <form method="POST" action="{{ route('ajustes.store') }}" id="form-ajuste">
                            @csrf

                            <div class="mb-3">
                                <label for="lote_id" class="form-label">Lote <span class="text-danger">*</span></label>
                                <select name="lote_id" id="lote_id" class="form-select @error('lote_id') is-invalid @enderror" required>
                                    <option value="">Seleccione un lote</option>
                                    @foreach ($lotes as $item)
                                        <option value="{{ $item->id }}" data-stock="{{ $item->stock_actual }}"
                                            @selected(old('lote_id', $loteId) == $item->id)>
                                            {{ $item->producto->codigo }} - {{ $item->producto->nombre }} · Lote {{ $item->numero_lote }}
                                            · vence {{ $item->fecha_vencimiento->format('d-m-Y') }} · {{ $item->nombre_estado }} · stock {{ $item->stock_actual }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('lote_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Stock actual del lote: <strong id="stock-actual">-</strong></small>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="tipo" class="form-label">Tipo <span class="text-danger">*</span></label>
                                    <select name="tipo" id="tipo" class="form-select @error('tipo') is-invalid @enderror" required>
                                        <option value="">Seleccione</option>
                                        @foreach ($tipos as $valor => $nombre)
                                            <option value="{{ $valor }}" @selected(old('tipo') == $valor)>{{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                    @error('tipo')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="cantidad" class="form-label">Cantidad <span class="text-danger">*</span></label>
                                    <input type="number" name="cantidad" id="cantidad" class="form-control @error('cantidad') is-invalid @enderror" min="1" max="100000" step="1"
                                        value="{{ old('cantidad') }}" required>
                                    @error('cantidad')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="justificacion" class="form-label">Justificación <span class="text-danger">*</span></label>
                                <textarea name="justificacion" id="justificacion" class="form-control @error('justificacion') is-invalid @enderror" rows="3" maxlength="255"
                                    required>{{ old('justificacion') }}</textarea>
                                @error('justificacion')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">Registrar ajuste</button>
                                <a href="{{ route('lotes.index') }}" class="btn btn-light-secondary">Volver al inventario</a>
                            </div>
                        </form>

                    </div>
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
            $('#lote_id').select2({
                theme: 'bootstrap-5',
                language: 'es',
                width: '100%'
            });

            function mostrarStock() {
                const stock = $('#lote_id option:selected').data('stock');
                $('#stock-actual').text(stock !== undefined ? stock : '-');
            }

            $('#lote_id').on('change', mostrarStock);
            mostrarStock();

            // Confirmacion con el resumen antes de registrar
            $('#form-ajuste').on('submit', function (e) {
                e.preventDefault();

                const form = this;
                const tipo = $('#tipo option:selected').text();
                const cantidad = $('#cantidad').val();

                Swal.fire({
                    title: '¿Registrar ajuste?',
                    text: tipo + ' de ' + cantidad + ' unidades. Esta acción no se puede deshacer.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#435ebe',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Registrar',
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
