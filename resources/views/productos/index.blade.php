@extends('layouts.admin')

@section('titulo', 'Medicamentos')

@section('content')
    <div class="page-heading">
        <div class="d-flex justify-content-between align-items-center">
            <h3>Medicamentos</h3>
            <a href="{{ route('productos.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Nuevo medicamento
            </a>
        </div>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">

                <form method="GET" action="{{ route('productos.index') }}" class="mb-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-4">
                            <label for="buscar" class="form-label mb-1">Buscar</label>
                            <input type="text" name="buscar" id="buscar" class="form-control" value="{{ $buscar }}"
                                placeholder="Nombre, principio activo, SKU o código de barras">
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="categoria_id" class="form-label mb-1">Familia</label>
                            <select name="categoria_id" id="categoria_id" class="form-select">
                                <option value="">Todas</option>
                                @foreach ($categorias as $item)
                                    <option value="{{ $item->id }}" @selected($categoriaId == $item->id)>{{ $item->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="laboratorio_id" class="form-label mb-1">Laboratorio</label>
                            <select name="laboratorio_id" id="laboratorio_id" class="form-select">
                                <option value="">Todos</option>
                                @foreach ($laboratorios as $item)
                                    <option value="{{ $item->id }}" @selected($laboratorioId == $item->id)>{{ $item->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label for="condicion_venta" class="form-label mb-1">Condición</label>
                            <select name="condicion_venta" id="condicion_venta" class="form-select">
                                <option value="">Todas</option>
                                @foreach ($condiciones as $valor => $nombre)
                                    <option value="{{ $valor }}" @selected($condicion == $valor)>{{ $nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                            <a href="{{ route('productos.index') }}" class="btn btn-light-secondary w-100">Limpiar</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Código de barras</th>
                                <th>Nombre comercial</th>
                                <th>Principio activo</th>
                                <th>Laboratorio</th>
                                <th>Familia</th>
                                <th>Condición</th>
                                <th class="text-end">Costo neto</th>
                                <th class="text-end">Precio</th>
                                <th class="text-end">Stock</th>
                                <th class="text-end">Stock mín.</th>
                                <th>Estado</th>
                                <th style="width: 100px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($productos as $producto)
                                <tr>
                                    <td>{{ $producto->codigo }}</td>
                                    <td>{{ $producto->codigo_barra }}</td>
                                    <td>
                                        {{ $producto->nombre }}
                                        <br>
                                        <small class="text-muted">{{ $producto->concentracion }} {{ $producto->forma_farmaceutica }}</small>
                                    </td>
                                    <td>{{ $producto->principio_activo }}</td>
                                    <td>{{ $producto->laboratorio->nombre }}</td>
                                    <td>{{ $producto->categoria->nombre }}</td>
                                    <td>
                                        <span class="badge {{ $producto->color_condicion }}">{{ $producto->nombre_condicion }}</span>
                                    </td>
                                    <td class="text-end">${{ number_format($producto->costo_neto, 0, ',', '.') }}</td>
                                    <td class="text-end">${{ number_format($producto->precio_venta, 0, ',', '.') }}</td>
                                    <td class="text-end">{{ $producto->stock_disponible }}</td>
                                    <td class="text-end">{{ $producto->stock_minimo }}</td>
                                    <td>
                                        @if ($producto->estado)
                                            <span class="badge bg-success">Activo</span>
                                        @else
                                            <span class="badge bg-secondary">Inactivo</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a href="{{ route('productos.edit', $producto) }}" class="btn btn-sm btn-success"
                                                title="Editar">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>

                                            <form action="{{ route('productos.estado', $producto) }}" method="POST"
                                                data-confirmar="{{ $producto->estado ? 'El medicamento dejará de mostrarse como disponible. Su historial se conserva.' : 'El medicamento volverá a estar disponible en el catálogo.' }}">
                                                @csrf
                                                @method('PATCH')

                                                @if ($producto->estado)
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Desactivar">
                                                        <i class="bi bi-x-circle"></i>
                                                    </button>
                                                @else
                                                    <button type="submit" class="btn btn-sm btn-primary" title="Activar">
                                                        <i class="bi bi-check-circle"></i>
                                                    </button>
                                                @endif
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="13" class="text-center text-muted py-4">No hay medicamentos registrados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $productos->links() }}
                </div>

            </div>
        </div>
    </section>
@endsection
