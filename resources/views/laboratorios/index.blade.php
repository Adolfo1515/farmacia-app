@extends('layouts.admin')

@section('titulo', 'Laboratorios')

@section('content')
    <div class="page-heading">
        <div class="d-flex justify-content-between align-items-center">
            <h3>Laboratorios</h3>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrear">
                <i class="bi bi-plus-circle"></i> Nuevo laboratorio
            </button>
        </div>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">

                <form method="GET" action="{{ route('laboratorios.index') }}" class="mb-3">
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
                            <a href="{{ route('laboratorios.index') }}" class="btn btn-light-secondary w-100">Limpiar</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th style="width: 70px;">#</th>
                                <th>Nombre</th>
                                <th>Estado</th>
                                <th style="width: 120px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($laboratorios as $laboratorio)
                                <tr>
                                    <td>{{ $laboratorio->id }}</td>
                                    <td>{{ $laboratorio->nombre }}</td>
                                    <td>
                                        @if ($laboratorio->estado)
                                            <span class="badge bg-success">Activo</span>
                                        @else
                                            <span class="badge bg-secondary">Inactivo</span>
                                        @endif
                                    </td>
                                    <td class="d-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-success btn-editar" title="Editar"
                                            data-id="{{ $laboratorio->id }}"
                                            data-url="{{ route('laboratorios.update', $laboratorio) }}"
                                            data-nombre="{{ $laboratorio->nombre }}">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>

                                        <form action="{{ route('laboratorios.estado', $laboratorio) }}" method="POST"
                                            data-confirmar="{{ $laboratorio->estado ? 'El laboratorio ya no se ofrecerá al registrar medicamentos.' : 'El laboratorio volverá a ofrecerse al registrar medicamentos.' }}">
                                            @csrf
                                            @method('PATCH')

                                            @if ($laboratorio->estado)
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
                                    <td colspan="4" class="text-center text-muted py-4">No hay laboratorios registrados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $laboratorios->links() }}
                </div>

            </div>
        </div>
    </section>

    {{-- Modal crear --}}
    <div class="modal fade" id="modalCrear" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="POST" action="{{ route('laboratorios.store') }}">
                @csrf
                <input type="hidden" name="modal" value="crear">

                <div class="modal-header">
                    <h5 class="modal-title">Nuevo laboratorio</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    @include('laboratorios._campos', ['prefijo' => 'crear'])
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
                action="{{ old('modal') == 'editar' ? route('laboratorios.update', old('id')) : '' }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="modal" value="editar">
                <input type="hidden" name="id" id="editar_id" value="{{ old('id') }}">

                <div class="modal-header">
                    <h5 class="modal-title">Editar laboratorio</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    @include('laboratorios._campos', ['prefijo' => 'editar'])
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
