@extends('layouts.admin')

@section('titulo', 'Bitácora')

@section('content')
    <div class="page-heading">
        <h3>Bitácora de auditoría</h3>
        <p class="text-subtitle text-muted">Registro de solo lectura. Los eventos no se pueden editar ni eliminar.</p>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">

                <form method="GET" action="{{ route('bitacora.index') }}" class="mb-3">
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
                        <div class="col-12 col-md-3">
                            <label for="user_id" class="form-label mb-1">Usuario</label>
                            <select name="user_id" id="user_id" class="form-select">
                                <option value="">Todos</option>
                                @foreach ($usuarios as $item)
                                    <option value="{{ $item->id }}" @selected($userId == $item->id)>{{ $item->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-2">
                            <label for="accion" class="form-label mb-1">Acción</label>
                            <select name="accion" id="accion" class="form-select">
                                <option value="">Todas</option>
                                @foreach ($acciones as $valor => $nombre)
                                    <option value="{{ $valor }}" @selected($accion == $valor)>{{ $nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                            <a href="{{ route('bitacora.index') }}" class="btn btn-light-secondary w-100">Limpiar</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th style="width: 150px;">Fecha y hora</th>
                                <th>Usuario</th>
                                <th>Acción</th>
                                <th>Detalle</th>
                                <th style="width: 130px;">IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($registros as $registro)
                                <tr>
                                    <td>{{ $registro->created_at->format('d/m/Y H:i:s') }}</td>
                                    <td>{{ $registro->user->name ?? '—' }}</td>
                                    <td>
                                        @if ($registro->accion == 'login_fallido')
                                            <span class="badge bg-danger">{{ $registro->nombre_accion }}</span>
                                        @else
                                            <span class="badge bg-light-primary">{{ $registro->nombre_accion }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $registro->descripcion }}</td>
                                    <td>{{ $registro->ip }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">No hay eventos para los filtros seleccionados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $registros->links() }}
                </div>

            </div>
        </div>
    </section>
@endsection
