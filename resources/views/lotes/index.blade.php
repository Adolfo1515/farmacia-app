@extends('layouts.admin')

@section('titulo', 'Inventario por lotes')

@section('content')
    <div class="page-heading">
        <h3>Inventario por lotes</h3>
        <p class="text-subtitle text-muted">
            Semáforo de vencimiento:
            @foreach ($semaforo as $item)
                <span class="badge {{ $item['color'] }}">{{ $item['nombre'] }}</span> {{ $item['texto'] }}@if (!$loop->last) &middot; @endif
            @endforeach
        </p>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">

                @if ($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                <form method="GET" action="{{ route('lotes.index') }}" class="mb-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-5">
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
                        <div class="col-6 col-md-2">
                            <label for="color" class="form-label mb-1">Semáforo</label>
                            <select name="color" id="color" class="form-select">
                                <option value="">Todos</option>
                                @foreach ($semaforo as $valor => $item)
                                    <option value="{{ $valor }}" @selected($color == $valor)>{{ $item['nombre'] }} ({{ $item['texto'] }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="estado" class="form-label mb-1">Estado</label>
                            <select name="estado" id="estado" class="form-select">
                                <option value="">Con stock (sin agotados)</option>
                                @foreach ($estados as $valor => $nombre)
                                    <option value="{{ $valor }}" @selected($estado == $valor)>{{ $nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                            <a href="{{ route('lotes.index') }}" class="btn btn-light-secondary w-100">Limpiar</a>
                        </div>
                    </div>
                    <small class="text-muted d-block mt-2">
                        Los lotes que llegan a stock 0 quedan agotados y no se listan por defecto. Para verlos elija el estado Agotado.
                    </small>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Medicamento</th>
                                <th>Laboratorio</th>
                                <th>N° lote</th>
                                <th>Orden</th>
                                <th>Vencimiento</th>
                                <th class="text-end">Días</th>
                                <th>Semáforo</th>
                                <th class="text-end">Stock</th>
                                <th>Estado</th>
                                <th style="width: 140px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($lotes as $lote)
                                <tr>
                                    <td>
                                        {{ $lote->producto->nombre }}
                                        <br>
                                        <small class="text-muted">{{ $lote->producto->codigo }}</small>
                                        ·
                                        <small>
                                            <a href="{{ route('kardex.index', ['producto_id' => $lote->producto_id]) }}"
                                                title="Kardex del medicamento con todos sus lotes">Ver kardex</a>
                                        </small>
                                    </td>
                                    <td>{{ $lote->producto->laboratorio->nombre }}</td>
                                    <td>{{ $lote->numero_lote }}</td>
                                    <td>
                                        @if ($lote->compra)
                                            <a href="{{ route('compras.show', $lote->compra) }}">{{ $lote->compra->numero }}</a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>{{ $lote->fecha_vencimiento->format('d-m-Y') }}</td>
                                    <td class="text-end">{{ $lote->dias_para_vencer }}</td>
                                    <td>
                                        @if ($lote->estaVencido())
                                            <span class="badge bg-dark">Vencido</span>
                                        @else
                                            <span class="badge {{ $semaforo[$lote->semaforo]['color'] }}">{{ $semaforo[$lote->semaforo]['nombre'] }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end">{{ $lote->stock_actual }}</td>
                                    <td>
                                        <span class="badge {{ $lote->color_estado }}">{{ $lote->nombre_estado }}</span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a href="{{ route('kardex.index', ['producto_id' => $lote->producto_id, 'lote_id' => $lote->id]) }}"
                                                class="btn btn-sm btn-light-secondary" title="Ver kardex del lote">
                                                <i class="bi bi-list-columns-reverse"></i>
                                            </a>
                                            @if (auth()->user()->esAdmin())
                                                <a href="{{ route('ajustes.create', ['lote_id' => $lote->id]) }}"
                                                    class="btn btn-sm btn-light-primary" title="Ajuste o merma">
                                                    <i class="bi bi-sliders"></i>
                                                </a>
                                            @endif
                                        @if ($lote->estado == 'cuarentena' && !$lote->estaVencido())
                                            <form action="{{ route('lotes.cuarentena', $lote) }}" method="POST"
                                                data-confirmar="El lote {{ $lote->numero_lote }} volverá a sumar al stock disponible.">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-success" title="Liberar de cuarentena">
                                                    <i class="bi bi-shield-check"></i>
                                                </button>
                                            </form>
                                        @elseif ($lote->estado == 'activo' && !$lote->estaVencido())
                                            <form action="{{ route('lotes.cuarentena', $lote) }}" method="POST" class="form-cuarentena"
                                                data-lote="{{ $lote->numero_lote }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="motivo">
                                                <button type="submit" class="btn btn-sm btn-warning" title="Marcar en cuarentena">
                                                    <i class="bi bi-shield-exclamation"></i>
                                                </button>
                                            </form>
                                        @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center text-muted py-4">No hay lotes para los filtros seleccionados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $lotes->links() }}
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

            // Para marcar en cuarentena se pide el motivo, que queda en la bitacora
            $('.form-cuarentena').on('submit', function (e) {
                e.preventDefault();

                const form = this;

                Swal.fire({
                    title: 'Cuarentena del lote ' + $(form).data('lote'),
                    text: 'Sus unidades dejarán de sumar al stock disponible hasta que sea liberado.',
                    input: 'text',
                    inputPlaceholder: 'Motivo',
                    inputAttributes: { maxlength: 200 },
                    showCancelButton: true,
                    confirmButtonColor: '#435ebe',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Marcar en cuarentena',
                    cancelButtonText: 'Cancelar',
                    inputValidator: (valor) => {
                        if (!valor || !valor.trim()) {
                            return 'Debe indicar el motivo.';
                        }
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        $(form).find('input[name="motivo"]').val(result.value.trim());
                        form.submit();
                    }
                });
            });
        });
    </script>
@endpush
