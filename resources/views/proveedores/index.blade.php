@extends('layouts.admin')

@section('titulo', 'Proveedores')

@section('content')
    <div class="page-heading">
        <div class="d-flex justify-content-between align-items-center">
            <h3>Proveedores</h3>
            <a href="{{ route('proveedores.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Nuevo proveedor
            </a>
        </div>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">

                <form method="GET" action="{{ route('proveedores.index') }}" class="mb-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" name="buscar" class="form-control" value="{{ $buscar }}"
                                    placeholder="Buscar por RUT o razón social">
                            </div>
                        </div>
                        <div class="col-12 col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">Buscar</button>
                            <a href="{{ route('proveedores.index') }}" class="btn btn-light-secondary w-100">Limpiar</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th style="width: 120px;">RUT</th>
                                <th>Razón social</th>
                                <th>Tipo</th>
                                <th>Contacto</th>
                                <th>Teléfono</th>
                                <th>Correo</th>
                                <th>Estado</th>
                                <th style="width: 120px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($proveedores as $proveedor)
                                <tr>
                                    <td>{{ $proveedor->rut_formateado }}</td>
                                    <td>{{ $proveedor->razon_social }}</td>
                                    <td>{{ $proveedor->nombre_tipo }}</td>
                                    <td>{{ $proveedor->contacto }}</td>
                                    <td>{{ $proveedor->telefono }}</td>
                                    <td>{{ $proveedor->email }}</td>
                                    <td>
                                        @if ($proveedor->estado)
                                            <span class="badge bg-success">Activo</span>
                                        @else
                                            <span class="badge bg-secondary">Inactivo</span>
                                        @endif
                                    </td>
                                    <td class="d-flex gap-1">
                                        <a href="{{ route('proveedores.edit', $proveedor) }}" class="btn btn-sm btn-success"
                                            title="Editar">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <form action="{{ route('proveedores.estado', $proveedor) }}" method="POST"
                                            data-confirmar="{{ $proveedor->estado ? 'El proveedor no podrá elegirse en nuevas compras.' : 'El proveedor podrá volver a elegirse en compras.' }}">
                                            @csrf
                                            @method('PATCH')

                                            @if ($proveedor->estado)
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
                                    <td colspan="8" class="text-center text-muted py-4">No hay proveedores registrados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $proveedores->links() }}
                </div>

            </div>
        </div>
    </section>
@endsection
