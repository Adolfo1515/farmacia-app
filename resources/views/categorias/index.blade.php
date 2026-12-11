@extends('layouts.admin')

@section('titulo', 'Familias terapéuticas')

@section('content')
    <div class="page-heading">
        <div class="d-flex justify-content-between align-items-center">
            <h3>Familias terapéuticas</h3>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrear">
                <i class="bi bi-plus-circle"></i> Nueva familia
            </button>
        </div>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">

                <form method="GET" action="{{ route('categorias.index') }}" class="mb-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" name="buscar" class="form-control" value="{{ $buscar }}"
                                    placeholder="Buscar por nombre">
                            </div>
                        </div>
                        <div class="col-12 col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">Buscar</button>
                            <a href="{{ route('categorias.index') }}" class="btn btn-light-secondary w-100">Limpiar</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th style="width: 70px;">#</th>
                                <th>Nombre</th>
                                <th>Descripción</th>
                                <th>Estado</th>
                                <th style="width: 120px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($categorias as $categoria)
                                <tr>
                                    <td>{{ $categoria->id }}</td>
                                    <td>{{ $categoria->nombre }}</td>
                                    <td>{{ $categoria->descripcion }}</td>
                                    <td>
                                        @if ($categoria->estado)
                                            <span class="badge bg-success">Activo</span>
                                        @else
                                            <span class="badge bg-secondary">Inactivo</span>
                                        @endif
                                    </td>
                                    <td class="d-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-success btn-editar" title="Editar"
                                            data-id="{{ $categoria->id }}"
                                            data-url="{{ route('categorias.update', $categoria) }}"
                                            data-nombre="{{ $categoria->nombre }}"
                                            data-descripcion="{{ $categoria->descripcion }}">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>

                                        <form action="{{ route('categorias.estado', $categoria) }}" method="POST"
                                            data-confirmar="{{ $categoria->estado ? 'La familia ya no se ofrecerá al registrar medicamentos.' : 'La familia volverá a ofrecerse al registrar medicamentos.' }}">
                                            @csrf
                                            @method('PATCH')

                                            @if ($categoria->estado)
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
                                    <td colspan="5" class="text-center text-muted py-4">No hay familias registradas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $categorias->links() }}
                </div>

            </div>
        </div>
    </section>

    {{-- Modal crear --}}
    <div class="modal fade" id="modalCrear" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="POST" action="{{ route('categorias.store') }}">
                @csrf
                <input type="hidden" name="modal" value="crear">

                <div class="modal-header">
                    <h5 class="modal-title">Nueva familia terapéutica</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    @include('categorias._campos', ['prefijo' => 'crear'])
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal editar: un solo modal que se llena con los datos de la fila --}}
    <div class="modal fade" id="modalEditar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="POST" id="formEditar"
                action="{{ old('modal') == 'editar' ? route('categorias.update', old('id')) : '' }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="modal" value="editar">
                <input type="hidden" name="id" id="editar_id" value="{{ old('id') }}">

                <div class="modal-header">
                    <h5 class="modal-title">Editar familia terapéutica</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    @include('categorias._campos', ['prefijo' => 'editar'])
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Actualizar</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function () {
            // Llena el modal de edicion con los datos de la fila
            $('.btn-editar').on('click', function () {
                const boton = $(this);

                $('#formEditar').attr('action', boton.data('url'));
                $('#editar_id').val(boton.data('id'));
                $('#editar_nombre').val(boton.data('nombre'));
                $('#editar_descripcion').val(boton.data('descripcion'));
                $('#modalEditar .invalid-feedback').remove();
                $('#modalEditar .is-invalid').removeClass('is-invalid');

                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditar')).show();
            });

            // Si la validacion fallo, se vuelve a abrir el modal que se estaba usando
            @if ($errors->any() && old('modal') == 'crear')
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCrear')).show();
            @elseif ($errors->any() && old('modal') == 'editar')
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditar')).show();
            @endif
        });
    </script>
@endpush
