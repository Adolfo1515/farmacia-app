<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Cierre de caja N° {{ $cierre->id }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #222;
        }

        h1 {
            font-size: 16px;
            margin: 0 0 4px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .encabezado td {
            vertical-align: top;
        }

        .datos td {
            padding: 3px 4px;
        }

        .detalle {
            margin-top: 15px;
        }

        .detalle th,
        .detalle td {
            border: 1px solid #999;
            padding: 5px;
        }

        .detalle th {
            background: #eee;
        }

        .derecha {
            text-align: right;
        }

        .recuadro {
            border: 1px solid #999;
            padding: 8px;
            text-align: center;
        }

        .pie {
            margin-top: 50px;
        }
    </style>
</head>

<body>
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
                    <strong>CIERRE DE CAJA</strong><br>
                    <strong>N° {{ $cierre->id }}</strong><br>
                    {{ $cierre->fecha_cierre->format('d-m-Y H:i') }}
                </div>
            </td>
        </tr>
    </table>

    <table class="datos" style="margin-top: 15px;">
        <tr>
            <td style="width: 18%;"><strong>Usuario:</strong></td>
            <td style="width: 42%;">{{ $cierre->user->name }}</td>
            <td style="width: 18%;"><strong>Ventas:</strong></td>
            <td>{{ $cierre->cantidad_ventas }}</td>
        </tr>
    </table>

    <table class="detalle" style="width: 60%;">
        <thead>
            <tr>
                <th>Medio de pago</th>
                <th style="width: 40%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($mediosPago as $medio => $nombre)
                <tr>
                    <td>{{ $nombre }}</td>
                    <td class="derecha">${{ number_format($cierre->totalMedio($medio), 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td><strong>Total general</strong></td>
                <td class="derecha"><strong>${{ number_format($cierre->total_general, 0, ',', '.') }}</strong></td>
            </tr>
        </tfoot>
    </table>

    <table class="detalle" style="width: 60%;">
        <tr>
            <td>Efectivo esperado</td>
            <td class="derecha" style="width: 40%;">${{ number_format($cierre->total_efectivo, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Efectivo contado</td>
            <td class="derecha">${{ number_format($cierre->efectivo_contado, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td><strong>Diferencia ({{ $cierre->tipo_diferencia }})</strong></td>
            <td class="derecha"><strong>${{ number_format(abs($cierre->diferencia), 0, ',', '.') }}</strong></td>
        </tr>
    </table>

    @if ($cierre->observacion)
        <p style="margin-top: 15px;"><strong>Observación:</strong> {{ $cierre->observacion }}</p>
    @endif

    <table class="detalle">
        <thead>
            <tr>
                <th style="width: 10%;">Folio</th>
                <th style="width: 20%;">Fecha</th>
                <th>Medio de pago</th>
                <th style="width: 15%;">Total</th>
                <th style="width: 25%;">Estado</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($cierre->ventas->sortBy('folio') as $venta)
                <tr>
                    <td class="derecha">{{ $venta->folio }}</td>
                    <td>{{ $venta->fecha->format('d-m-Y H:i') }}</td>
                    <td>{{ $venta->nombre_medio_pago }}</td>
                    <td class="derecha">${{ number_format($venta->total, 0, ',', '.') }}</td>
                    <td>{{ $venta->estaAnulada() ? 'Anulada después del cierre' : $venta->nombre_estado }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="pie">
        <tr>
            <td style="width: 50%; text-align: center;">
                ______________________________<br>
                Firma responsable
            </td>
            <td style="text-align: center;">
                Emitido el {{ now()->format('d-m-Y H:i') }}
            </td>
        </tr>
    </table>
</body>

</html>
