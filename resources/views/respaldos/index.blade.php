@extends('layouts.admin')

@section('titulo', 'Respaldos')

@section('content')
    <div class="page-heading">
        <h3>Respaldos de la base de datos</h3>
        <p class="text-subtitle text-muted">
            Respaldo automático todos los días a las {{ $hora }}. Se conservan los últimos 30.
            Carpeta: {{ $ruta }}
        </p>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">

                <form method="POST" action="{{ route('respaldos.store') }}" class="mb-3"
                    onsubmit="this.querySelector('button').disabled = true;">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-database-add"></i> Generar respaldo ahora
                    </button>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Archivo</th>
                                <th style="width: 170px;">Fecha</th>
                                <th style="width: 130px;" class="text-end">Tamaño</th>
                                <th style="width: 130px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($respaldos as $respaldo)
                                <tr>
                                    <td>{{ $respaldo['nombre'] }}</td>
                                    <td>{{ $respaldo['fecha'] }}</td>
                                    <td class="text-end">{{ $respaldo['tamano'] }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('respaldos.descargar', $respaldo['nombre']) }}"
                                            class="btn btn-sm btn-light-primary">
                                            <i class="bi bi-download"></i> Descargar
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">No hay respaldos generados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </section>
@endsection
