@extends('layouts.admin')

@section('titulo', 'Buscar medicamento')

@section('content')
    <div class="page-heading">
        <h3>Buscar medicamento</h3>
        <p class="text-subtitle text-muted">Por nombre comercial, principio activo, SKU, código de barras, laboratorio, familia o condición de venta. Se listan también las alternativas con el mismo principio activo.</p>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">

                <form method="GET" action="{{ route('productos.buscar') }}" class="mb-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-8">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" name="buscar" id="buscar" class="form-control" value="{{ $buscar }}" maxlength="150"
                                    placeholder="Ej. Paracetamol, Kitadol o 7800000000000" autofocus>
                            </div>
                        </div>
                        <div class="col-12 col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">Buscar</button>
                            <a href="{{ route('productos.buscar') }}" class="btn btn-light-secondary w-100">Limpiar</a>
                        </div>
                    </div>
                </form>

                @if ($buscar != '')
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>Nombre comercial</th>
                                    <th>Principio activo</th>
                                    <th>Laboratorio</th>
                                    <th>Condición de venta</th>
                                    <th class="text-end">Precio</th>
                                    <th class="text-end">Stock disponible</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($productos as $producto)
                                    <tr>
                                        <td>
                                            {{ $producto->nombre }}
                                            @if (!in_array($producto->id, $encontrados))
                                                <span class="badge bg-light-primary">Alternativa</span>
                                            @endif
                                            <br>
                                            <small class="text-muted">{{ $producto->concentracion }} {{ $producto->forma_farmaceutica }} · {{ $producto->codigo_barra }}</small>
                                        </td>
                                        <td>{{ $producto->principio_activo }}</td>
                                        <td>{{ $producto->laboratorio->nombre }}</td>
                                        <td>
                                            <span class="badge {{ $producto->color_condicion }}">{{ $producto->nombre_condicion }}</span>
                                        </td>
                                        <td class="text-end">${{ number_format($producto->precio_venta, 0, ',', '.') }}</td>
                                        <td class="text-end">{{ $producto->stock_disponible }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">No se encontraron medicamentos para "{{ $buscar }}".</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif

            </div>
        </div>
    </section>
@endsection
