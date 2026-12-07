@extends('layouts.admin')

@section('titulo', 'Ventas realizadas')

@section('content')
    <div class="page-heading">
        <div class="d-flex justify-content-between align-items-center">
            <h3>Ventas realizadas</h3>
            <a href="{{ route('ventas.create') }}" class="btn btn-primary">
                <i class="bi bi-cart-plus"></i> Nueva venta
            </a>
        </div>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">

                <form method="GET" action="{{ route('ventas.index') }}" class="mb-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-6 col-md-2">
                            <label for="desde" class="form-label mb-1">Desde</label>
                            <input type="date" name="desde" id="desde" class="form-control" value="{{ $desde }}">
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="hasta" class="form-label mb-1">Hasta</label>
                            <input type="date" name="hasta" id="hasta" class="form-control" value="{{ $hasta }}"
                                min="{{ $desde }}">
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="folio" class="form-label mb-1">Folio</label>
                            <input type="number" name="folio" id="folio" class="form-control" value="{{ $folio }}" min="1" step="1"
                                placeholder="N° de folio">
                        </div>
                        @if ($esAdmin)
                            <div class="col-6 col-md-3">
                                <label for="user_id" class="form-label mb-1">Vendedor</label>
                                <select name="user_id" id="user_id" class="form-select">
                                    <option value="">Todos</option>
                                    @foreach ($vendedores as $item)
                                        <option value="{{ $item->id }}" @selected($userId == $item->id)>{{ $item->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col-12 col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                            <a href="{{ route('ventas.index') }}" class="btn btn-light-secondary w-100">Limpiar</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Folio</th>
                                <th>Fecha</th>
                                <th>Vendedor</th>
                                <th>Cliente</th>
                                <th>Medio de pago</th>
                                <th class="text-end">Total</th>
                                <th>Estado</th>
                                <th style="width: 150px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($ventas as $venta)
                                <tr>
                                    <td>{{ $venta->folio }}</td>
                                    <td>{{ $venta->fecha->format('d-m-Y H:i') }}</td>
                                    <td>{{ $venta->user->name }}</td>
                                    <td>
                                        @if ($venta->cliente)
                                            {{ $venta->cliente->nombre }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>{{ $venta->nombre_medio_pago }}</td>
                                    <td class="text-end">${{ number_format($venta->total, 0, ',', '.') }}</td>
                                    <td>
                                        <span class="badge {{ $venta->color_estado }}">{{ $venta->nombre_estado }}</span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a href="{{ route('ventas.show', $venta) }}" class="btn btn-sm btn-info" title="Ver detalle">
                                                <i class="bi bi-eye"></i>
                                            </a>

                                            <a href="{{ route('ventas.comprobante', $venta) }}" class="btn btn-sm btn-secondary"
                                                title="Reimprimir comprobante" target="_blank">
                                                <i class="bi bi-printer"></i>
                                            </a>

                                            @if ($esAdmin && !$venta->estaAnulada())
                                                <form action="{{ route('ventas.anular', $venta) }}" method="POST" class="form-anular"
                                                    data-folio="{{ $venta->folio }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="motivo">
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Anular">
                                                        <i class="bi bi-x-circle"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">No hay ventas registradas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $ventas->links() }}
                </div>

            </div>
        </div>
    </section>
@endsection

@push('scripts')
    @include('ventas._script_anular')
@endpush
