@extends('layouts.admin')

@section('titulo', 'Usuarios')

@section('content')
    <div class="page-heading">
        <div class="d-flex justify-content-between align-items-center">
            <h3>Usuarios</h3>
            <a href="{{ route('usuarios.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Nuevo usuario
            </a>
        </div>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">

                <form method="GET" action="{{ route('usuarios.index') }}" class="mb-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" name="buscar" class="form-control" value="{{ $buscar }}"
                                    placeholder="Buscar por nombre o correo">
                            </div>
                        </div>
                        <div class="col-12 col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">Buscar</button>
                            <a href="{{ route('usuarios.index') }}" class="btn btn-light-secondary w-100">Limpiar</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th style="width: 70px;">#</th>
                                <th>Nombre</th>
                                <th>Correo</th>
                                <th>Rol</th>
                                <th>Estado</th>
                                <th style="width: 150px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($usuarios as $usuario)
                                <tr>
                                    <td>{{ $usuario->id }}</td>
                                    <td>{{ $usuario->name }}</td>
                                    <td>{{ $usuario->email }}</td>
                                    <td>{{ $usuario->nombre_rol }}</td>
                                    <td>
                                        @if ($usuario->estado)
                                            <span class="badge bg-success">Activo</span>
                                        @else
                                            <span class="badge bg-secondary">Inactivo</span>
                                        @endif
                                    </td>
                                    <td class="d-flex gap-1">
                                        <a href="{{ route('usuarios.edit', $usuario) }}" class="btn btn-sm btn-success"
                                            title="Editar">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        @if ($usuario->id != auth()->id())
                                            <form action="{{ route('usuarios.estado', $usuario) }}" method="POST"
                                                data-confirmar="{{ $usuario->estado ? 'El usuario no podrá iniciar sesión.' : 'El usuario podrá volver a iniciar sesión.' }}">
                                                @csrf
                                                @method('PATCH')

                                                @if ($usuario->estado)
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Desactivar">
                                                        <i class="bi bi-person-x"></i>
                                                    </button>
                                                @else
                                                    <button type="submit" class="btn btn-sm btn-primary" title="Activar">
                                                        <i class="bi bi-person-check"></i>
                                                    </button>
                                                @endif
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No hay usuarios registrados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $usuarios->links() }}
                </div>

            </div>
        </div>
    </section>
@endsection
