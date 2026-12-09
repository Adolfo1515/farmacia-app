<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprobante folio {{ $venta->folio }}</title>
    <style>
        /* Impresora termica de 80 mm: unos 72 mm de area imprimible */
        @page {
            size: 80mm auto;
            margin: 0;
        }

        body {
            width: 72mm;
            margin: 0 auto;
            padding: 4mm 0;
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            color: #000;
            background: #fff;
        }

        .centro {
            text-align: center;
        }

        .derecha {
            text-align: right;
        }

        .negrita {
            font-weight: bold;
        }

        .linea {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td {
            padding: 1px 0;
            vertical-align: top;
        }

        .nombre-farmacia {
            font-size: 15px;
            font-weight: bold;
        }

        .anulada {
            border: 2px solid #000;
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            padding: 4px 0;
            margin: 6px 0;
        }

        .total td {
            font-size: 14px;
            font-weight: bold;
        }

        .botones {
            text-align: center;
            margin-top: 12px;
        }

        .botones button {
            font-size: 13px;
            padding: 4px 12px;
        }

        @media print {
            .botones {
                display: none;
            }
        }
    </style>
</head>

<body>
    <div class="centro">
        <div class="nombre-farmacia">{{ config('farmacia.nombre') }}</div>
        @if (config('farmacia.rut'))
            <div>RUT: {{ config('farmacia.rut') }}</div>
        @endif
        @if (config('farmacia.direccion'))
            <div>{{ config('farmacia.direccion') }}</div>
        @endif
        @if (config('farmacia.telefono'))
            <div>Tel: {{ config('farmacia.telefono') }}</div>
        @endif
        @if (config('farmacia.email'))
            <div>{{ config('farmacia.email') }}</div>
        @endif
    </div>

    <div class="linea"></div>

    <div class="centro negrita">COMPROBANTE DE VENTA</div>
    <div class="centro negrita">FOLIO N° {{ $venta->folio }}</div>

    @if ($venta->estaAnulada())
        <div class="anulada">*** ANULADA ***</div>
    @endif

    <div class="linea"></div>

    <table>
        <tr>
            <td>Fecha:</td>
            <td class="derecha">{{ $venta->fecha->format('d-m-Y H:i') }}</td>
        </tr>
        <tr>
            <td>Vendedor:</td>
            <td class="derecha">{{ $venta->user->name }}</td>
        </tr>
        @if ($venta->cliente)
            <tr>
                <td>Cliente:</td>
                <td class="derecha">{{ $venta->cliente->nombre }}</td>
            </tr>
            <tr>
                <td>RUT:</td>
                <td class="derecha">{{ $venta->cliente->rut_formateado }}</td>
            </tr>
        @endif
    </table>

    <div class="linea"></div>

    <table>
        @foreach ($venta->detalles as $detalle)
            <tr>
                <td colspan="2">{{ $detalle->producto->nombre }}</td>
            </tr>
            <tr>
                <td colspan="2">Lote {{ $detalle->lote->numero_lote }} (vence {{ $detalle->lote->fecha_vencimiento->format('d-m-Y') }})</td>
            </tr>
            @if ($detalle->numero_receta)
                <tr>
                    <td colspan="2">Receta N° {{ $detalle->numero_receta }}</td>
                </tr>
            @endif
            <tr>
                <td>{{ $detalle->cantidad }} x ${{ number_format($detalle->precio_unitario, 0, ',', '.') }}</td>
                <td class="derecha">${{ number_format($detalle->subtotal, 0, ',', '.') }}</td>
            </tr>
        @endforeach
    </table>

    <div class="linea"></div>

    <table>
        <tr>
            <td>Neto</td>
            <td class="derecha">${{ number_format($venta->neto, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>IVA (19%)</td>
            <td class="derecha">${{ number_format($venta->iva, 0, ',', '.') }}</td>
        </tr>
        <tr class="total">
            <td>TOTAL</td>
            <td class="derecha">${{ number_format($venta->total, 0, ',', '.') }}</td>
        </tr>
    </table>

    <div class="linea"></div>

    <table>
        <tr>
            <td>Medio de pago</td>
            <td class="derecha">{{ $venta->nombre_medio_pago }}</td>
        </tr>
        @if ($venta->monto_recibido !== null)
            <tr>
                <td>Recibido</td>
                <td class="derecha">${{ number_format($venta->monto_recibido, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Vuelto</td>
                <td class="derecha">${{ number_format($venta->vuelto, 0, ',', '.') }}</td>
            </tr>
        @endif
    </table>

    @if ($venta->estaAnulada())
        <div class="linea"></div>
        <div>Motivo anulación: {{ $venta->motivo_anulacion }}</div>
    @endif

    <div class="linea"></div>

    <div class="centro">Gracias por su compra</div>

    <div class="botones">
        <button type="button" onclick="window.print()">Imprimir</button>
        <button type="button" onclick="window.close()">Cerrar</button>
    </div>

    <script>
        // Se abre el dialogo de impresion al cargar
        window.onload = function () {
            window.print();
        };
    </script>
</body>

</html>
