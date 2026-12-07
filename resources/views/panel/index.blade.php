@extends('layouts.admin')

@section('titulo', 'Panel principal')

@section('content')
    <div class="page-heading">
        <h3>Bienvenido, {{ $usuario->name }}</h3>
        <p class="text-subtitle text-muted">Rol: {{ $usuario->nombre_rol }}</p>
    </div>

    <section class="section">
        @if ($usuario->esAdmin())
            <div class="row">
                <div class="col-6 col-lg-3 col-md-6">
                    <div class="card">
                        <div class="card-body px-4 py-4-5">
                            <div class="d-flex align-items-center gap-3">
                                <div class="stats-icon purple">
                                    <i class="bi bi-people-fill text-white"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted font-semibold mb-1">Usuarios</h6>
                                    <h6 class="font-extrabold mb-0">{{ $totalUsuarios }}</h6>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3 col-md-6">
                    <div class="card">
                        <div class="card-body px-4 py-4-5">
                            <div class="d-flex align-items-center gap-3">
                                <div class="stats-icon green">
                                    <i class="bi bi-person-check-fill text-white"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted font-semibold mb-1">Activos</h6>
                                    <h6 class="font-extrabold mb-0">{{ $usuariosActivos }}</h6>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        @endif

        @if ($verInventario)
            <h5 class="mb-3">Semáforo de vencimientos</h5>
            <div class="row">
                @foreach ($semaforo as $color => $item)
                    <div class="col-6 col-lg-3 col-md-6">
                        <a href="{{ route('lotes.index', ['color' => $color, 'estado' => 'activo']) }}" class="card text-reset">
                            <div class="card-body px-4 py-4-5">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted font-semibold mb-1">
                                            <span class="badge {{ $item['color'] }}">{{ $item['nombre'] }}</span>
                                        </h6>
                                        <small class="text-muted">{{ $item['texto'] }}</small>
                                    </div>
                                    <h4 class="font-extrabold mb-0">{{ $lotesPorColor[$color] }}</h4>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
            <p class="text-muted">
                Lotes activos con stock por días para vencer.
                Vencidos con stock: <a href="{{ route('lotes.index', ['estado' => 'vencido']) }}">{{ $lotesVencidos }}</a>
                &middot; En cuarentena: <a href="{{ route('lotes.index', ['estado' => 'cuarentena']) }}">{{ $lotesCuarentena }}</a>
            </p>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">Stock crítico</h4>
                    <span class="badge bg-danger">{{ $stockCritico->count() }}</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>SKU</th>
                                    <th>Medicamento</th>
                                    <th>Laboratorio</th>
                                    <th class="text-end">Stock disponible</th>
                                    <th class="text-end">Stock mínimo</th>
                                    <th class="text-end">En cuarentena</th>
                                    <th class="text-end">Vencido</th>
                                    <th>Situación</th>
                                    <th style="width: 80px;">Lotes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($stockCritico as $producto)
                                    <tr>
                                        <td>{{ $producto->codigo }}</td>
                                        <td>
                                            {{ $producto->nombre }}
                                            <br>
                                            <small class="text-muted">{{ $producto->concentracion }} {{ $producto->forma_farmaceutica }}</small>
                                        </td>
                                        <td>{{ $producto->laboratorio->nombre }}</td>
                                        <td class="text-end text-danger fw-bold">{{ $producto->stock_disponible }}</td>
                                        <td class="text-end">{{ $producto->stock_minimo }}</td>
                                        <td class="text-end">{{ (int) $producto->stock_cuarentena }}</td>
                                        <td class="text-end">{{ (int) $producto->stock_vencido }}</td>
                                        <td>
                                            @if ($producto->stock_disponible == 0)
                                                <span class="badge bg-danger">Sin stock</span>
                                            @else
                                                <span class="badge bg-warning">Bajo mínimo</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('lotes.index', ['producto_id' => $producto->id]) }}"
                                                class="btn btn-sm btn-info" title="Ver lotes">
                                                <i class="bi bi-box-seam"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-4">No hay medicamentos con stock crítico.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">Medicamentos con lotes en cuarentena</h4>
                    <a href="{{ route('lotes.index', ['estado' => 'cuarentena']) }}" class="btn btn-sm btn-light-primary">Ver lotes</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>Lote</th>
                                    <th>Medicamento</th>
                                    <th>Vencimiento</th>
                                    <th class="text-end">Unidades</th>
                                    <th style="width: 80px;">Lotes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($lotesEnCuarentena as $lote)
                                    <tr>
                                        <td>{{ $lote->numero_lote }}</td>
                                        <td>
                                            {{ $lote->producto->nombre }}
                                            <br>
                                            <small class="text-muted">{{ $lote->producto->codigo }}</small>
                                        </td>
                                        <td>{{ $lote->fecha_vencimiento->format('d/m/Y') }}</td>
                                        <td class="text-end">{{ $lote->stock_actual }}</td>
                                        <td>
                                            <a href="{{ route('lotes.index', ['producto_id' => $lote->producto_id, 'estado' => 'cuarentena']) }}"
                                                class="btn btn-sm btn-info" title="Ver lotes">
                                                <i class="bi bi-box-seam"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">No hay lotes en cuarentena.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        @if ($usuario->esAdmin())
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">Últimos eventos de la bitácora</h4>
                    <a href="{{ route('bitacora.index') }}" class="btn btn-sm btn-light-primary">Ver todo</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Usuario</th>
                                    <th>Acción</th>
                                    <th>Detalle</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($ultimosEventos as $evento)
                                    <tr>
                                        <td>{{ $evento->created_at->format('d/m/Y H:i') }}</td>
                                        <td>{{ $evento->user->name ?? '—' }}</td>
                                        <td>{{ $evento->nombre_accion }}</td>
                                        <td>{{ $evento->descripcion }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">No hay eventos registrados.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        @if (!$verInventario)
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('ventas.create') }}" class="btn btn-primary">
                            <i class="bi bi-cart-plus"></i> Nueva venta
                        </a>
                        <a href="{{ route('ventas.index') }}" class="btn btn-light-primary">
                            <i class="bi bi-receipt"></i> Ventas
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </section>
@endsection
