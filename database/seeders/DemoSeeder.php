<?php

namespace Database\Seeders;

use App\Models\Bitacora;
use App\Models\CierreCaja;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use App\Models\Venta;
use App\Support\Inventario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Datos de demostracion: ordenes de compra, ventas, anulaciones, mermas, ajuste, cuarentena y cierres de caja.
 *
 * Todo se arma como una linea de tiempo y se ejecuta en orden de fecha, fijando el reloj en cada evento
 * con Carbon::setTestNow(). Asi los movimientos del kardex quedan con su fecha real, FEFO solo ve los lotes
 * que existian ese dia y los saldos se leen en orden. Todo pasa por App\Support\Inventario.
 * Se usa una semilla fija: con la misma fecha de hoy los datos salen siempre iguales.
 *
 * Casos que quedan para revisar:
 * - Paracetamol 500 mg de Laboratorio Chile (MED-0001) no se vende: queda con dos lotes activos para probar FEFO (RF-014),
 *   PC2401A con 60 unidades, que vence antes, y PC2502B con 40. Al vender 61 salen 60 de PC2401A y 1 de PC2502B.
 * - Lotes de los 4 colores del semaforo, un lote vencido sin marcar (LS2305V, lo marca el comando lotes:vencer)
 *   y uno en cuarentena (CL2402Q).
 * - Bajo el stock minimo, entre otros: Ibuprofeno 600 (10/15), Enalapril (12/15), Losartan Saval (lote vencido),
 *   Clotrimazol (lote en cuarentena), Vitamina C (5/5) y los medicamentos que solo estan en ordenes pendientes.
 * - Cierres de caja de dias anteriores (uno cuadrado y uno con faltante). Las ventas de hoy quedan sin cierre.
 */
class DemoSeeder extends Seeder
{
    // Medicamentos que se usan en las ventas de demostracion. MED-0001 no se toca
    const PRODUCTOS_VENTA = ['MED-0002', 'MED-0003', 'MED-0005', 'MED-0008', 'MED-0011', 'MED-0015', 'MED-0016'];
    const PRODUCTOS_RETENIDA = ['MED-0019', 'MED-0020'];

    private $hoy;
    private $eventos = [];
    private $admin;
    private $vendedor;
    private $bodeguero;
    private $ventas = [];
    private $compras = [];

    public function run(): void
    {
        mt_srand(2026);

        $this->hoy = Carbon::today();
        $this->admin = User::where('rol', 'admin')->first();
        $this->vendedor = User::where('rol', 'vendedor')->first();
        $this->bodeguero = User::where('rol', 'bodega')->first();

        $this->planificarCompras();
        $this->planificarVentas();
        $this->planificarInventario();
        $this->planificarCierres();

        // Orden por fecha y, si coinciden, por el orden en que se agregaron
        usort($this->eventos, function ($a, $b) {
            if ($a['fecha']->eq($b['fecha'])) {
                return $a['orden'] - $b['orden'];
            }

            return $a['fecha']->lt($b['fecha']) ? -1 : 1;
        });

        foreach ($this->eventos as $evento) {
            Carbon::setTestNow($evento['fecha']);

            DB::transaction(function () use ($evento) {
                switch ($evento['tipo']) {
                    case 'crear_compra':
                        $this->crearCompra($evento['datos']);
                        break;
                    case 'recibir_compra':
                        $this->recibirCompra($evento['datos']);
                        break;
                    case 'anular_compra':
                        $this->anularCompra($evento['datos']);
                        break;
                    case 'venta':
                        $this->crearVenta($evento['datos']);
                        break;
                    case 'anular_venta':
                        $this->anularVenta($evento['datos']);
                        break;
                    case 'ajuste':
                        $this->ajustar($evento['datos']);
                        break;
                    case 'cuarentena':
                        $this->cuarentena($evento['datos']);
                        break;
                    case 'cierre':
                        $this->cerrarCaja($evento['datos']);
                        break;
                }
            });
        }

        // Se restaura el reloj
        Carbon::setTestNow();
    }

    /**
     * Agrega un evento a la linea de tiempo.
     */
    private function agregar($tipo, $fecha, $datos)
    {
        $this->eventos[] = [
            'tipo' => $tipo,
            'fecha' => $fecha,
            'orden' => count($this->eventos),
            'datos' => $datos,
        ];
    }

    // Fecha de un evento: $dias es negativo para dias anteriores y $hora va en formato H:i
    private function fecha($dias, $hora)
    {
        list($h, $m) = explode(':', $hora);

        return $this->hoy->copy()->addDays($dias)->setTime((int) $h, (int) $m);
    }

    /**
     * Ordenes de compra. Los vencimientos se calculan desde hoy.
     */
    private function planificarCompras()
    {
        // clave, proveedor, estado, dias atras de la orden, dias atras de la recepcion, documento, folio,
        // lineas [sku, cantidad, costo, lote, dias para vencer]
        $compras = [
            // Compra antigua: un lote vencido (sin marcar), uno que queda en cuarentena y uno con stock igual al minimo
            ['c1', '76123456-0', 'recibida', 200, 198, 'factura', '098712', [
                ['MED-0012', 40, 1100, 'LS2305V', -5],
                ['MED-0018', 20, 1300, 'CL2402Q', 120],
                ['MED-0017', 5, 2000, 'VC2405', 150],
            ]],
            // Compras de los ultimos dos meses para las ventas de demostracion.
            // SV1G2309 vence hace 10 dias: lo que no se vendio sale como merma por vencimiento
            ['c2', '76345678-1', 'recibida', 57, 55, 'factura', '100231', [
                ['MED-0002', 50, 380, 'MP2309', 160],
                ['MED-0003', 30, 900, 'SV1G2309', -10],
                ['MED-0005', 40, 600, 'IB2309', 230],
                ['MED-0015', 40, 400, 'LO2309', 210],
                ['MED-0016', 30, 550, 'OM2309', 260],
            ]],
            ['c3', '76987654-5', 'recibida', 42, 40, 'guia', '8790', [
                ['MED-0008', 30, 1500, 'AM2310', 120],
                ['MED-0011', 40, 800, 'LS2310', 300],
                ['MED-0019', 20, 1400, 'PCC2310', 240],
                ['MED-0020', 15, 2200, 'TR2310', 200],
            ]],
            ['c4', '77234567-4', 'recibida', 32, 30, 'factura', '055812', [
                ['MED-0003', 20, 900, 'SV1G2310', 150],
                ['MED-0005', 30, 600, 'IB2310', 330],
                ['MED-0008', 20, 1500, 'AM2311', 170],
            ]],
            ['c5', '76123456-0', 'recibida', 20, 18, 'factura', '104523', [
                ['MED-0001', 60, 450, 'PC2401A', 400],
                ['MED-0002', 60, 380, 'MP2311', 75],
                ['MED-0005', 80, 600, 'IB2405', 300],
                ['MED-0008', 30, 1500, 'AM2402', 45],
                ['MED-0011', 50, 800, 'LS2403', 200],
                ['MED-0016', 40, 550, 'OM2312', 20],
            ]],
            ['c6', '76987654-5', 'recibida', 10, 8, 'guia', '8841', [
                ['MED-0001', 40, 450, 'PC2502B', 545],
                ['MED-0003', 25, 900, 'SV1G2404', 250],
                ['MED-0006', 10, 950, 'AN6002', 85],
                ['MED-0013', 12, 500, 'EN1003', 55],
                ['MED-0015', 30, 400, 'LO2405', 15],
                ['MED-0019', 8, 1400, 'PCC2401', 180],
            ]],
            ['c7', '96512345-8', 'anulada', 15, null, null, null, [
                ['MED-0007', 20, 1800],
            ]],
            ['c8', '76345678-1', 'pendiente', 2, null, null, null, [
                ['MED-0009', 40, 1700],
                ['MED-0010', 20, 2500],
                ['MED-0014', 30, 700],
            ]],
            ['c9', '77234567-4', 'pendiente', 1, null, null, null, [
                ['MED-0004', 15, 1200],
                ['MED-0017', 10, 2000],
            ]],
        ];

        foreach ($compras as $datos) {
            $this->agregar('crear_compra', $this->fecha(-$datos[3], '09:15'), $datos);

            if ($datos[2] == Compra::ESTADO_RECIBIDA) {
                // Se recibe a primera hora, antes de las ventas del dia
                $this->agregar('recibir_compra', $this->fecha(-$datos[4], '08:30'), $datos);
            }

            if ($datos[2] == Compra::ESTADO_ANULADA) {
                $this->agregar('anular_compra', $this->fecha(-$datos[3] + 1, '10:00'), $datos);
            }
        }
    }

    /**
     * 40 ventas: 37 repartidas en los 28 dias anteriores y 3 de hoy, con hora anterior a la actual.
     */
    private function planificarVentas()
    {
        $clientes = Cliente::orderBy('id')->pluck('id')->all();
        $total = 40;
        $deHoy = 3;

        for ($i = 0; $i < $total; $i++) {
            if ($i < $total - $deHoy) {
                $dias = -28 + (int) floor($i * 28 / ($total - $deHoy));
                $hora = sprintf('%02d:%02d', mt_rand(9, 19), mt_rand(0, 59));
                $fecha = $this->fecha($dias, $hora);
            } else {
                $dias = 0;
                $fecha = $this->horaDeHoy($i - ($total - $deHoy) + 1, $deHoy);
            }

            $usuario = mt_rand(1, 10) <= 7 ? $this->vendedor : $this->admin;

            // Hoy vende uno de cada uno para mostrar "Cerrar caja" con ambos
            if ($dias == 0) {
                $usuario = ($i % 2 == 0) ? $this->vendedor : $this->admin;
            }

            $clienteId = mt_rand(1, 10) <= 3 ? $clientes[mt_rand(0, count($clientes) - 1)] : null;

            $azar = mt_rand(1, 100);

            if ($azar <= 40) {
                $medio = 'efectivo';
            } elseif ($azar <= 70) {
                $medio = 'debito';
            } elseif ($azar <= 85) {
                $medio = 'credito';
            } else {
                $medio = 'transferencia';
            }

            // Lineas: uno o dos medicamentos y, en algunas ventas, uno con receta retenida
            $lineas = [];
            $disponibles = self::PRODUCTOS_VENTA;
            $cantidadLineas = mt_rand(1, 2);

            for ($j = 0; $j < $cantidadLineas; $j++) {
                $posicion = mt_rand(0, count($disponibles) - 1);
                $lineas[] = ['codigo' => $disponibles[$posicion], 'cantidad' => mt_rand(1, 3), 'receta' => null];
                array_splice($disponibles, $posicion, 1);
            }

            if ($i % 8 == 3) {
                $lineas[] = [
                    'codigo' => self::PRODUCTOS_RETENIDA[intdiv($i, 8) % 2],
                    'cantidad' => 1,
                    'receta' => (string) (4500100 + $i * 137),
                ];
            }

            $this->ventas[$i] = [
                'indice' => $i,
                'dias' => $dias,
                'fecha' => $fecha,
                'user' => $usuario,
                'cliente_id' => $clienteId,
                'medio_pago' => $medio,
                'lineas' => $lineas,
                'venta' => null,
            ];

            $this->agregar('venta', $fecha, $i);
        }

        // Anulaciones: una despues de su cierre de caja y dos el mismo dia de la venta
        $despuesDelCierre = $this->buscarVenta($this->vendedor, -28, -15);
        $this->agregar('anular_venta', $this->fecha(-10, '11:00'), [$despuesDelCierre, 'Cliente devolvió el medicamento sin abrir.']);

        $mismoDia = $this->buscarVenta($this->admin, -13, -2);
        $this->agregar('anular_venta', $this->ventas[$mismoDia]['fecha']->copy()->addMinutes(15),
            [$mismoDia, 'Medicamento digitado por error; se registró nuevamente.']);

        $mismoDia = $this->buscarVenta($this->vendedor, -5, -2);
        $this->agregar('anular_venta', $this->ventas[$mismoDia]['fecha']->copy()->addMinutes(15),
            [$mismoDia, 'Cliente se arrepintió antes de retirarse.']);
    }

    /**
     * Hora de una venta de hoy: repartida entre las 09:00 (o la medianoche si aun es temprano) y la hora actual.
     */
    private function horaDeHoy($numero, $cantidad)
    {
        $ahora = Carbon::now();
        $inicio = $this->hoy->copy()->setTime(9, 0);

        if ($ahora->lt($inicio->copy()->addMinutes(30))) {
            $inicio = $this->hoy->copy();
        }

        $segundos = $inicio->diffInSeconds($ahora);

        return $inicio->copy()->addSeconds((int) floor($segundos * $numero / ($cantidad + 1)));
    }

    // Primera venta del usuario entre esos dias
    private function buscarVenta($usuario, $desde, $hasta)
    {
        foreach ($this->ventas as $i => $venta) {
            if ($venta['user']->id == $usuario->id && $venta['dias'] >= $desde && $venta['dias'] <= $hasta) {
                return $i;
            }
        }

        return null;
    }

    /**
     * Mermas, ajuste por conteo y cuarentena.
     */
    private function planificarInventario()
    {
        $this->agregar('cuarentena', $this->fecha(-20, '12:00'), ['CL2402Q', 'Envase con sello dañado; se consulta al proveedor.']);

        // lote, tipo, cantidad (null = todo el stock del lote), justificacion
        $this->agregar('ajuste', $this->fecha(-12, '18:30'), ['MP2309', Movimiento::TIPO_MERMA_ROTURA, 2,
            'Caja caída al reponer la estantería; 2 unidades con el blíster roto.']);

        $this->agregar('ajuste', $this->fecha(-9, '09:00'), ['SV1G2309', Movimiento::TIPO_MERMA_VENCIMIENTO, null,
            'Lote vencido; se retira de la estantería para su destrucción.']);

        $this->agregar('ajuste', $this->fecha(-5, '19:00'), ['OM2309', Movimiento::TIPO_AJUSTE_SALIDA, 1,
            'Conteo físico mensual: falta 1 unidad respecto del sistema.']);
    }

    /**
     * Cierres de caja de dias anteriores. Cada uno toma las ventas pagadas del usuario que aun no tienen cierre.
     */
    private function planificarCierres()
    {
        // usuario, dias, diferencia del efectivo contado, observacion
        $this->agregar('cierre', $this->fecha(-14, '20:30'), [$this->vendedor, 0, null]);
        $this->agregar('cierre', $this->fecha(-1, '20:30'), [$this->vendedor, -2000, 'Faltan $2.000 en efectivo; posible error en un vuelto. Se informa al administrador.']);
        $this->agregar('cierre', $this->fecha(-1, '20:40'), [$this->admin, 0, null]);
    }

    private function crearCompra($datos)
    {
        $compra = Compra::create([
            'proveedor_id' => Proveedor::where('rut', $datos[1])->value('id'),
            'user_id' => $this->bodeguero->id,
            'fecha' => now()->toDateString(),
            'estado' => Compra::ESTADO_PENDIENTE,
        ]);

        $total = 0;

        foreach ($datos[7] as $linea) {
            CompraDetalle::create([
                'compra_id' => $compra->id,
                'producto_id' => Producto::where('codigo', $linea[0])->value('id'),
                'cantidad' => $linea[1],
                'costo_unitario' => $linea[2],
                'subtotal' => $linea[1] * $linea[2],
            ]);

            $total += $linea[1] * $linea[2];
        }

        $compra->total = $total;
        $compra->save();

        $this->compras[$datos[0]] = $compra;
    }

    // Igual que la pantalla de recepcion: cada linea entra como lote por Inventario
    private function recibirCompra($datos)
    {
        $compra = $this->compras[$datos[0]];

        $compra->tipo_documento = $datos[5];
        $compra->numero_documento = $datos[6];
        $compra->fecha_recepcion = now()->toDateString();

        foreach ($datos[7] as $linea) {
            Inventario::entradaCompra(
                $compra,
                Producto::where('codigo', $linea[0])->value('id'),
                $linea[3],
                $this->hoy->copy()->addDays($linea[4])->toDateString(),
                $linea[1],
                $linea[2]
            );
        }

        $compra->estado = Compra::ESTADO_RECIBIDA;
        $compra->save();
    }

    private function anularCompra($datos)
    {
        $compra = $this->compras[$datos[0]];
        $compra->estado = Compra::ESTADO_ANULADA;
        $compra->save();
    }

    /**
     * Registra la venta con las mismas reglas de VentaController::store. Si un medicamento no tiene stock
     * suficiente ese dia, se vende lo que haya o se omite la linea.
     */
    private function crearVenta($indice)
    {
        $datos = $this->ventas[$indice];
        $lineas = [];
        $total = 0;

        foreach ($datos['lineas'] as $linea) {
            $producto = Producto::where('codigo', $linea['codigo'])->first();
            $cantidad = min($linea['cantidad'], Inventario::stockDisponible($producto->id));

            if ($cantidad < 1) {
                continue;
            }

            $lineas[] = ['producto' => $producto, 'cantidad' => $cantidad, 'receta' => $linea['receta']];
            $total += $cantidad * (int) $producto->precio_venta;
        }

        if (count($lineas) == 0) {
            return;
        }

        // Se ordena por producto para bloquear los lotes siempre en el mismo orden
        usort($lineas, function ($a, $b) {
            return $a['producto']->id - $b['producto']->id;
        });

        $montoRecibido = null;
        $vuelto = 0;

        if ($datos['medio_pago'] == Venta::PAGO_EFECTIVO) {
            // Se paga con el billete redondeado a mil
            $montoRecibido = (int) (ceil($total / 1000) * 1000);
            $vuelto = $montoRecibido - $total;
        }

        // Precios con IVA incluido
        $neto = (int) round($total / (1 + Venta::IVA));
        $iva = $total - $neto;

        $venta = Venta::create([
            'folio' => Venta::siguienteFolio(),
            'user_id' => $datos['user']->id,
            'cliente_id' => $datos['cliente_id'],
            'fecha' => now(),
            'neto' => $neto,
            'iva' => $iva,
            'total' => $total,
            'medio_pago' => $datos['medio_pago'],
            'monto_recibido' => $montoRecibido,
            'vuelto' => $vuelto,
            'estado' => Venta::ESTADO_PAGADA,
        ]);

        foreach ($lineas as $linea) {
            // El numero de receta solo se guarda en receta retenida
            $numeroReceta = null;

            if ($linea['producto']->condicion_venta == Producto::CONDICION_RECETA_RETENIDA) {
                $numeroReceta = $linea['receta'];
            }

            Inventario::salidaVenta($venta, $linea['producto'], $linea['cantidad'], $numeroReceta);
        }

        $this->ventas[$indice]['venta'] = $venta;
    }

    // Igual que VentaController::anular: devuelve las unidades a sus lotes y queda en la bitacora
    private function anularVenta($datos)
    {
        $venta = Venta::find($this->ventas[$datos[0]]['venta']->id);

        Inventario::entradaAnulacion($venta, $this->admin->id);

        $venta->estado = Venta::ESTADO_ANULADA;
        $venta->motivo_anulacion = $datos[1];
        $venta->save();

        Bitacora::registrar('venta_anulada', 'Venta folio ' . $venta->folio . ' por $'
            . number_format($venta->total, 0, ',', '.') . '. Motivo: ' . $venta->motivo_anulacion, $this->admin->id);
    }

    // Igual que AjusteController::store
    private function ajustar($datos)
    {
        $lote = Lote::where('numero_lote', $datos[0])->first();
        $cantidad = $datos[2] ?? $lote->stock_actual;

        if ($cantidad < 1) {
            return;
        }

        $lote = Inventario::ajuste($lote->id, $datos[1], $cantidad, $datos[3], $this->admin->id);

        Bitacora::registrar('ajuste_inventario', Movimiento::TIPOS[$datos[1]] . ' de ' . $cantidad
            . ' u. en lote ' . $lote->numero_lote . ' de ' . $lote->producto->nombre . ' (' . $lote->producto->codigo . ')'
            . '. Saldo: ' . $lote->stock_actual . '. Justificación: ' . $datos[3], $this->admin->id);
    }

    // Igual que LoteController::cuarentena. Sus unidades dejan de sumar al stock disponible
    private function cuarentena($datos)
    {
        $lote = Lote::with('producto')->where('numero_lote', $datos[0])->first();
        $lote->estado = Lote::ESTADO_CUARENTENA;
        $lote->save();

        Bitacora::registrar('lote_cuarentena', 'Lote ' . $lote->numero_lote . ' de ' . $lote->producto->nombre
            . ' (' . $lote->producto->codigo . ') en cuarentena. Motivo: ' . $datos[1], $this->bodeguero->id);
    }

    // Igual que CierreCajaController::store
    private function cerrarCaja($datos)
    {
        $usuario = $datos[0];
        $ventas = Venta::pendientesDeCierre($usuario->id)->get();

        if ($ventas->isEmpty()) {
            return;
        }

        $totales = ['cantidad_ventas' => $ventas->count()];

        foreach (Venta::MEDIOS_PAGO as $medio => $nombre) {
            $totales['total_' . $medio] = (int) $ventas->where('medio_pago', $medio)->sum('total');
        }

        $totales['total_general'] = (int) $ventas->sum('total');

        $contado = $totales['total_efectivo'] + $datos[1];
        $diferencia = $contado - $totales['total_efectivo'];

        $cierre = CierreCaja::create(array_merge($totales, [
            'user_id' => $usuario->id,
            'fecha_cierre' => now(),
            'efectivo_contado' => $contado,
            'diferencia' => $diferencia,
            'observacion' => $datos[2],
        ]));

        Venta::whereIn('id', $ventas->pluck('id'))
            ->update(['cierre_caja_id' => $cierre->id]);

        Bitacora::registrar('cierre_caja', 'Cierre N° ' . $cierre->id . ' con ' . $cierre->cantidad_ventas . ' ventas por $'
            . number_format($cierre->total_general, 0, ',', '.') . '. Efectivo esperado $'
            . number_format($cierre->total_efectivo, 0, ',', '.') . ', contado $'
            . number_format($contado, 0, ',', '.') . ', diferencia $'
            . number_format($diferencia, 0, ',', '.')
            . ($cierre->observacion ? '. Observación: ' . $cierre->observacion : ''), $usuario->id);
    }
}
