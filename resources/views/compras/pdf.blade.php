<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Orden de compra {{ $compra->numero }}</title>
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
                    <strong>ORDEN DE COMPRA</strong><br>
                    <strong>{{ $compra->numero }}</strong><br>
                    Estado: {{ $compra->nombre_estado }}
                </div>
            </td>
        </tr>
    </table>

    <table class="datos" style="margin-top: 15px;">
        <tr>
            <td style="width: 18%;"><strong>Proveedor:</strong></td>
            <td style="width: 42%;">{{ $compra->proveedor->razon_social }}</td>
            <td style="width: 18%;"><strong>Fecha:</strong></td>
            <td>{{ $compra->fecha->format('d-m-Y') }}</td>
        </tr>
        <tr>
            <td><strong>RUT:</strong></td>
            <td>{{ $compra->proveedor->rut_formateado }}</td>
            <td><strong>Emitida por:</strong></td>
            <td>{{ $compra->user->name }}</td>
        </tr>
        <tr>
            <td><strong>Contacto:</strong></td>
            <td>{{ $compra->proveedor->contacto }} {{ $compra->proveedor->telefono }}</td>
            <td><strong>Correo:</strong></td>
            <td>{{ $compra->proveedor->email }}</td>
        </tr>
        <tr>
            <td><strong>Dirección:</strong></td>
            <td colspan="3">{{ $compra->proveedor->direccion }}</td>
        </tr>
    </table>

    <table class="detalle">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 13%;">SKU</th>
                <th>Medicamento</th>
                <th style="width: 17%;">Laboratorio</th>
                <th style="width: 9%;">Cantidad</th>
                <th style="width: 12%;">Costo unit.</th>
                <th style="width: 13%;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($compra->detalles as $detalle)
                <tr>
                    <td class="derecha">{{ $loop->iteration }}</td>
                    <td>{{ $detalle->producto->codigo }}</td>
                    <td>{{ $detalle->producto->nombre }} {{ $detalle->producto->concentracion }} {{ $detalle->producto->forma_farmaceutica }}</td>
                    <td>{{ $detalle->producto->laboratorio->nombre }}</td>
                    <td class="derecha">{{ $detalle->cantidad }}</td>
                    <td class="derecha">${{ number_format($detalle->costo_unitario, 0, ',', '.') }}</td>
                    <td class="derecha">${{ number_format($detalle->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6" class="derecha"><strong>Total neto</strong></td>
                <td class="derecha"><strong>${{ number_format($compra->detalles->sum('subtotal'), 0, ',', '.') }}</strong></td>
            </tr>
        </tfoot>
    </table>

    @if ($compra->observacion)
        <p style="margin-top: 15px;"><strong>Observación:</strong> {{ $compra->observacion }}</p>
    @endif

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
