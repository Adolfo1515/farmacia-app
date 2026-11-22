@extends('layouts.admin')

@section('titulo', 'Órdenes de compra')

@section('content')
    <div class="page-heading">
        <div class="d-flex justify-content-between align-items-center">
            <h3>Órdenes de compra</h3>
            <a href="{{ route('compras.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Nueva orden
            </a>
        </div>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">

                <form method="GET" action="{{ route('compras.index') }}" class="mb-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-3">
                            <label for="buscar" class="form-label mb-1">Buscar</label>
                            <input type="text" name="buscar" id="buscar" class="form-control" value="{{ $buscar }}"
                                placeholder="N° de orden o folio">
                        </div>
                        <div class="col-6 col-md-4">
                            <label for="proveedor_id" class="form-label mb-1">Proveedor</label>
                            <select name="proveedor_id" id="proveedor_id" class="form-select">
                                <option value="">Todos</option>
                                @foreach ($proveedores as $item)
                                    <option value="{{ $item->id }}" @selected($proveedorId == $item->id)>{{ $item->razon_social }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="estado" class="form-label mb-1">Estado</label>
                            <select name="estado" id="estado" class="form-select">
                                <option value="">Todos</option>
                                @foreach ($estados as $valor => $nombre)
                                    <option value="{{ $valor }}" @selected($estado == $valor)>{{ $nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                            <a href="{{ route('compras.index') }}" class="btn btn-light-secondary w-100">Limpiar</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>N° orden</th>
                                <th>Fecha</th>
                                <th>Proveedor</th>
                                <th>Creada por</th>
                                <th>Documento</th>
                                <th class="text-end">Total neto</th>
                                <th>Estado</th>
                                <th style="width: 160px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($compras as $compra)
                                <tr>
                                    <td>{{ $compra->numero }}</td>
                                    <td>{{ $compra->fecha->format('d-m-Y') }}</td>
                                    <td>{{ $compra->proveedor->razon_social }}</td>
                                    <td>{{ $compra->user->name }}</td>
                                    <td>
                                        @if ($compra->tipo_documento)
                                            {{ $compra->nombre_documento }} {{ $compra->numero_documento }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-end">${{ number_format($compra->total, 0, ',', '.') }}</td>
                                    <td>
                                        <span class="badge {{ $compra->color_estado }}">{{ $compra->nombre_estado }}</span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a href="{{ route('compras.show', $compra) }}" class="btn btn-sm btn-info" title="Ver detalle">
                                                <i class="bi bi-eye"></i>
                                            </a>

                                            <a href="{{ route('compras.pdf', $compra) }}" class="btn btn-sm btn-secondary" title="PDF"
                                                target="_blank">
                                                <i class="bi bi-file-earmark-pdf"></i>
                                            </a>

                                            @if ($compra->esPendiente())
                                                <a href="{{ route('compras.edit', $compra) }}" class="btn btn-sm btn-success"
                                                    title="Editar">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>

                                                <a href="{{ route('compras.recepcion', $compra) }}" class="btn btn-sm btn-primary"
                                                    title="Recepcionar">
                                                    <i class="bi bi-box-arrow-in-down"></i>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">No hay órdenes de compra registradas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $compras->links() }}
                </div>

            </div>
        </div>
    </section>
@endsection
