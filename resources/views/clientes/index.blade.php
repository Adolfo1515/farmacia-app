@extends('layouts.admin')

@section('titulo', 'Clientes')

@section('content')
    <div class="page-heading">
        <div class="d-flex justify-content-between align-items-center">
            <h3>Clientes</h3>
            <a href="{{ route('clientes.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Nuevo cliente
            </a>
        </div>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">

                <form method="GET" action="{{ route('clientes.index') }}" class="mb-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" name="buscar" class="form-control" value="{{ $buscar }}"
                                    placeholder="Buscar por RUT o nombre">
                            </div>
                        </div>
                        <div class="col-12 col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">Buscar</button>
                            <a href="{{ route('clientes.index') }}" class="btn btn-light-secondary w-100">Limpiar</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th style="width: 120px;">RUT</th>
                                <th>Nombre</th>
                                <th>Teléfono</th>
                                <th>Correo</th>
                                <th>Estado</th>
                                <th style="width: 120px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($clientes as $cliente)
                                <tr>
                                    <td>{{ $cliente->rut_formateado }}</td>
                                    <td>{{ $cliente->nombre }}</td>
                                    <td>{{ $cliente->telefono }}</td>
                                    <td>{{ $cliente->email }}</td>
                                    <td>
                                        @if ($cliente->estado)
                                            <span class="badge bg-success">Activo</span>
                                        @else
                                            <span class="badge bg-secondary">Inactivo</span>
                                        @endif
                                    </td>
                                    <td class="d-flex gap-1">
                                        <a href="{{ route('clientes.edit', $cliente) }}" class="btn btn-sm btn-success"
                                            title="Editar">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <form action="{{ route('clientes.estado', $cliente) }}" method="POST"
                                            data-confirmar="{{ $cliente->estado ? 'El cliente no podrá elegirse en nuevas ventas.' : 'El cliente podrá volver a elegirse en ventas.' }}">
                                            @csrf
                                            @method('PATCH')

                                            @if ($cliente->estado)
                                                <button type="submit" class="btn btn-sm btn-danger" title="Desactivar">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            @else
                                                <button type="submit" class="btn btn-sm btn-primary" title="Activar">
                                                    <i class="bi bi-check-circle"></i>
                                                </button>
                                            @endif
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No hay clientes registrados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $clientes->links() }}
                </div>

            </div>
        </div>
    </section>
@endsection
