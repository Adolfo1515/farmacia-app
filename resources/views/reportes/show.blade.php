{{-- Resultado del reporte elegido. Se incluye en la pantalla unica de reportes (reportes/index). --}}
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 border-top pt-3">
    <h5 class="mb-0">{{ $config['titulo'] }}</h5>
    <span class="text-muted">{{ $textoFiltros }}</span>
</div>

@foreach ($tablas as $tabla)
    @php
        $tipos = array_values($tabla['columnas']);
    @endphp

    @if ($tabla['titulo'])
        <h6 class="{{ $loop->first ? '' : 'mt-4' }}">{{ $tabla['titulo'] }}</h6>
    @endif

    <div class="table-responsive">
        <table class="table table-striped mb-0">
            <thead>
                <tr>
                    @foreach ($tabla['columnas'] as $nombre => $tipo)
                        <th class="{{ in_array($tipo, ['numero', 'monto']) ? 'text-end' : '' }}">{{ $nombre }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($tabla['filas'] as $fila)
                    <tr>
                        @foreach ($fila as $i => $valor)
                            @if ($tipos[$i] == 'monto')
                                <td class="text-end">${{ number_format($valor, 0, ',', '.') }}</td>
                            @elseif ($tipos[$i] == 'numero')
                                <td class="text-end">{{ number_format($valor, 0, ',', '.') }}</td>
                            @elseif ($tipos[$i] == 'semaforo')
                                <td><span class="badge {{ $semaforo[$valor]['color'] }}">{{ $semaforo[$valor]['nombre'] }}</span></td>
                            @else
                                <td>{{ $valor }}</td>
                            @endif
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($tabla['columnas']) }}" class="text-center text-muted py-4">
                            No hay datos para los filtros seleccionados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if ($tabla['total'] && count($tabla['filas']) > 0)
                <tfoot>
                    <tr class="fw-bold">
                        @foreach ($tabla['total'] as $i => $valor)
                            @if ($valor === null)
                                <td></td>
                            @elseif ($tipos[$i] == 'monto' && is_numeric($valor))
                                <td class="text-end">${{ number_format($valor, 0, ',', '.') }}</td>
                            @elseif ($tipos[$i] == 'numero' && is_numeric($valor))
                                <td class="text-end">{{ number_format($valor, 0, ',', '.') }}</td>
                            @else
                                <td>{{ $valor }}</td>
                            @endif
                        @endforeach
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
@endforeach
