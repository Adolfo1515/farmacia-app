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
        @else
            <div class="card">
                <div class="card-body">
                    <p class="mb-0">
                        Desde el menú lateral puede acceder a los módulos habilitados para su rol.
                        Los módulos de inventario y ventas se irán habilitando en las próximas etapas.
                    </p>
                </div>
            </div>
        @endif
    </section>
@endsection
