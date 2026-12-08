<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>{{ $config['titulo'] }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #222;
        }

        h1 {
            font-size: 16px;
            margin: 0 0 4px 0;
        }

        h2 {
            font-size: 12px;
            margin: 15px 0 0 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .encabezado td {
            vertical-align: top;
        }

        .detalle {
            margin-top: 8px;
        }

        .detalle th,
        .detalle td {
            border: 1px solid #999;
            padding: 4px;
        }

        .detalle th {
            background: #eee;
            text-align: left;
        }

        .detalle tfoot td {
            font-weight: bold;
        }

        .derecha {
            text-align: right;
        }

        .recuadro {
            border: 1px solid #999;
            padding: 8px;
            text-align: center;
        }

        .semaforo {
            color: #fff;
            padding: 1px 5px;
        }
    </style>
</head>

<body>
    @php
        // Colores del semaforo para el PDF (los badges de la pantalla usan clases de Bootstrap)
        $coloresSemaforo = [
            'verde' => '#198754',
            'amarillo' => '#d39e00',
            'naranja' => '#fd7e14',
            'rojo' => '#dc3545',
        ];
    @endphp

    <table class="encabezado">
        <tr>
            <td style="width: 65%;">
                <h1>{{ config('farmacia.nombre') }}</h1>
                @if (config('farmacia.rut'))
                    RUT: {{ config('farmacia.rut') }}<br>
                @endif
                @if (config('farmacia.direccion'))
                    {{ config('farmacia.direccion') }}<br>
                @endif
                @if (config('farmacia.telefono'))
                    Teléfono: {{ config('farmacia.telefono') }}<br>
                @endif
                @if (config('farmacia.email'))
                    {{ config('farmacia.email') }}
                @endif
            </td>
            <td>
                <div class="recuadro">
                    <strong>{{ mb_strtoupper($config['titulo']) }}</strong><br>
                    {{ $textoFiltros }}<br>
                    Emitido el {{ now()->format('d-m-Y H:i') }}
                </div>
            </td>
        </tr>
    </table>

    @foreach ($tablas as $tabla)
        @php
            $tipos = array_values($tabla['columnas']);
        @endphp

        @if ($tabla['titulo'])
            <h2>{{ $tabla['titulo'] }}</h2>
        @endif

        <table class="detalle">
            <thead>
                <tr>
                    @foreach ($tabla['columnas'] as $nombre => $tipo)
                        <th class="{{ in_array($tipo, ['numero', 'monto']) ? 'derecha' : '' }}">{{ $nombre }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($tabla['filas'] as $fila)
                    <tr>
                        @foreach ($fila as $i => $valor)
                            @if ($tipos[$i] == 'monto')
                                <td class="derecha">${{ number_format($valor, 0, ',', '.') }}</td>
                            @elseif ($tipos[$i] == 'numero')
                                <td class="derecha">{{ number_format($valor, 0, ',', '.') }}</td>
                            @elseif ($tipos[$i] == 'semaforo')
                                <td>
                                    <span class="semaforo" style="background: {{ $coloresSemaforo[$valor] ?? '#6c757d' }};">
                                        {{ $semaforo[$valor]['nombre'] ?? $valor }}
                                    </span>
                                </td>
                            @else
                                <td>{{ $valor }}</td>
                            @endif
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($tabla['columnas']) }}" style="text-align: center;">
                            No hay datos para los filtros seleccionados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if ($tabla['total'] && count($tabla['filas']) > 0)
                <tfoot>
                    <tr>
                        @foreach ($tabla['total'] as $i => $valor)
                            @if ($valor === null)
                                <td></td>
                            @elseif ($tipos[$i] == 'monto' && is_numeric($valor))
                                <td class="derecha">${{ number_format($valor, 0, ',', '.') }}</td>
                            @elseif ($tipos[$i] == 'numero' && is_numeric($valor))
                                <td class="derecha">{{ number_format($valor, 0, ',', '.') }}</td>
                            @else
                                <td>{{ $valor }}</td>
                            @endif
                        @endforeach
                    </tr>
                </tfoot>
            @endif
        </table>
    @endforeach
</body>

</html>
