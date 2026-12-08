@extends('layouts.admin')

@section('titulo', 'Cierres de caja')

@section('content')
    <div class="page-heading">
        <div class="d-flex justify-content-between align-items-center">
            <h3>Cierres de caja</h3>
            <a href="{{ route('cierres.create') }}" class="btn btn-primary">
                <i class="bi bi-cash-stack"></i> Cerrar caja
                @if ($pendientes > 0)
                    <span class="badge bg-light text-dark ms-1">{{ $pendientes }}</span>
                @endif
            </a>
        </div>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">

                <form method="GET" action="{{ route('cierres.index') }}" class="mb-3">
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
                        @if ($esAdmin)
                            <div class="col-6 col-md-3">
                                <label for="user_id" class="form-label mb-1">Usuario</label>
                                <select name="user_id" id="user_id" class="form-select">
                                    <option value="">Todos</option>
                                    @foreach ($vendedores as $item)
                                        <option value="{{ $item->id }}" @selected($userId == $item->id)>{{ $item->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col-12 col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                            <a href="{{ route('cierres.index') }}" class="btn btn-light-secondary w-100">Limpiar</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>N°</th>
                                <th>Fecha de cierre</th>
                                <th>Usuario</th>
                                <th class="text-end">Ventas</th>
                                <th class="text-end">Total general</th>
                                <th class="text-end">Efectivo esperado</th>
                                <th class="text-end">Efectivo contado</th>
                                <th class="text-end">Diferencia</th>
                                <th style="width: 110px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($cierres as $cierre)
                                <tr>
                                    <td>{{ $cierre->id }}</td>
                                    <td>{{ $cierre->fecha_cierre->format('d-m-Y H:i') }}</td>
                                    <td>{{ $cierre->user->name }}</td>
                                    <td class="text-end">{{ $cierre->cantidad_ventas }}</td>
                                    <td class="text-end">${{ number_format($cierre->total_general, 0, ',', '.') }}</td>
                                    <td class="text-end">${{ number_format($cierre->total_efectivo, 0, ',', '.') }}</td>
                                    <td class="text-end">${{ number_format($cierre->efectivo_contado, 0, ',', '.') }}</td>
                                    <td class="text-end">
                                        <span class="badge {{ $cierre->color_diferencia }}">
                                            {{ $cierre->tipo_diferencia }}
                                            @if ($cierre->diferencia != 0)
                                                ${{ number_format(abs($cierre->diferencia), 0, ',', '.') }}
                                            @endif
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a href="{{ route('cierres.show', $cierre) }}" class="btn btn-sm btn-info" title="Ver detalle">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="{{ route('cierres.pdf', $cierre) }}" class="btn btn-sm btn-secondary" title="PDF"
                                                target="_blank">
                                                <i class="bi bi-file-earmark-pdf"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">No hay cierres de caja registrados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $cierres->links() }}
                </div>

            </div>
        </div>
    </section>
@endsection
