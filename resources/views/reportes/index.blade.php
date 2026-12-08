@extends('layouts.admin')

@section('titulo', 'Reportes')

@section('content')
    <div class="page-heading">
        <h3>Reportes</h3>
        <p class="text-subtitle text-muted">Elija un reporte para verlo en pantalla y descargarlo en PDF o Excel.</p>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Reporte</th>
                                <th>Descripción</th>
                                <th style="width: 100px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($reportes as $clave => $item)
                                <tr>
                                    <td class="fw-bold">{{ $item['titulo'] }}</td>
                                    <td>{{ $item['descripcion'] }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('reportes.show', $clave) }}" class="btn btn-sm btn-primary">Ver</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection
