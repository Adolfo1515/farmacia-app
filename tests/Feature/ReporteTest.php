<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Compra;
use App\Models\Laboratorio;
use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaDetalle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReporteTest extends TestCase
{
    use RefreshDatabase;

    private $admin;
    private $vendedor;
    private $bodega;
    private $paracetamol;
    private $ibuprofeno;
    private $loteVerde;

    const REPORTES = ['ventas', 'mas-vendidos', 'compras', 'inventario', 'vencimientos', 'mermas', 'stock-critico'];
    const REPORTES_BODEGA = ['compras', 'inventario', 'vencimientos', 'mermas', 'stock-critico'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['rol' => User::ROL_ADMIN]);
        $this->vendedor = User::factory()->create(['rol' => User::ROL_VENDEDOR]);
        $this->bodega = User::factory()->create(['rol' => User::ROL_BODEGA]);

        $categoria = Categoria::create(['nombre' => 'Analgésicos']);
        $laboratorio = Laboratorio::create(['nombre' => 'Laboratorio Chile']);

        $this->paracetamol = Producto::create([
            'categoria_id' => $categoria->id,
            'laboratorio_id' => $laboratorio->id,
            'codigo' => 'MED-1',
            'codigo_barra' => '7800000000001',
            'nombre' => 'Paracetamol 500 mg',
            'principio_activo' => 'Paracetamol',
            'condicion_venta' => Producto::CONDICION_DIRECTA,
            'precio_venta' => 1500,
            'stock_minimo' => 20,
            'estado' => true,
        ]);

        $this->ibuprofeno = Producto::create([
            'categoria_id' => $categoria->id,
            'laboratorio_id' => $laboratorio->id,
            'codigo' => 'MED-2',
            'codigo_barra' => '7800000000002',
            'nombre' => 'Ibuprofeno 400 mg',
            'principio_activo' => 'Ibuprofeno',
            'condicion_venta' => Producto::CONDICION_DIRECTA,
            'precio_venta' => 1500,
            'stock_minimo' => 0,
            'estado' => true,
        ]);

        // Paracetamol: un lote activo (verde) y uno en cuarentena (naranja). Ibuprofeno: un lote activo (rojo)
        $this->loteVerde = $this->crearLote($this->paracetamol, 'L-VERDE', 200, 10, 800, Lote::ESTADO_ACTIVO);
        $this->crearLote($this->paracetamol, 'L-CUARENTENA', 45, 5, 900, Lote::ESTADO_CUARENTENA);
        $this->crearLote($this->ibuprofeno, 'L-ROJO', 20, 4, 1000, Lote::ESTADO_ACTIVO);
    }

    private function crearLote($producto, $numero, $dias, $stock, $costo, $estado)
    {
        return Lote::create([
            'producto_id' => $producto->id,
            'numero_lote' => $numero,
            'fecha_vencimiento' => now()->addDays($dias)->toDateString(),
            'cantidad_inicial' => $stock,
            'stock_actual' => $stock,
            'costo_unitario' => $costo,
            'estado' => $estado,
        ]);
    }

    private function crearVenta($user, $producto, $cantidad, $medioPago, $total, $estado = Venta::ESTADO_PAGADA)
    {
        $neto = round($total / (1 + Venta::IVA));

        $venta = Venta::create([
            'folio' => Venta::count() + 1,
            'user_id' => $user->id,
            'fecha' => now(),
            'neto' => $neto,
            'iva' => $total - $neto,
            'total' => $total,
            'medio_pago' => $medioPago,
            'monto_recibido' => $medioPago == Venta::PAGO_EFECTIVO ? $total : null,
            'estado' => $estado,
        ]);

        VentaDetalle::create([
            'venta_id' => $venta->id,
            'producto_id' => $producto->id,
            'lote_id' => $producto->lotes()->first()->id,
            'cantidad' => $cantidad,
            'precio_unitario' => $total / $cantidad,
            'subtotal' => $total,
        ]);

        return $venta;
    }

    private function crearDatos()
    {
        $this->crearVenta($this->vendedor, $this->paracetamol, 2, 'efectivo', 3000);
        $this->crearVenta($this->admin, $this->ibuprofeno, 1, 'debito', 1500);
        $this->crearVenta($this->vendedor, $this->paracetamol, 6, 'debito', 9000, Venta::ESTADO_ANULADA);

        $proveedor = Proveedor::create([
            'rut' => '76123456-0',
            'razon_social' => 'Droguería Sur',
            'tipo' => Proveedor::TIPO_DROGUERIA,
            'estado' => true,
        ]);

        Compra::create([
            'proveedor_id' => $proveedor->id,
            'user_id' => $this->bodega->id,
            'fecha' => now()->toDateString(),
            'total' => 8000,
            'estado' => Compra::ESTADO_RECIBIDA,
            'tipo_documento' => 'factura',
            'numero_documento' => '123',
            'fecha_recepcion' => now()->toDateString(),
        ]);

        // Pendiente: no entra en el reporte
        Compra::create([
            'proveedor_id' => $proveedor->id,
            'user_id' => $this->bodega->id,
            'fecha' => now()->toDateString(),
            'total' => 5000,
            'estado' => Compra::ESTADO_PENDIENTE,
        ]);

        Movimiento::create([
            'producto_id' => $this->paracetamol->id,
            'lote_id' => $this->loteVerde->id,
            'user_id' => $this->admin->id,
            'tipo' => Movimiento::TIPO_MERMA_ROTURA,
            'cantidad' => 2,
            'saldo' => 8,
            'observacion' => 'Caja dañada',
        ]);
    }

    // Tablas que el reporte entrega a la vista
    private function tablas($usuario, $reporte, $parametros = [])
    {
        $response = $this->actingAs($usuario)->get(route('reportes.show', array_merge(['reporte' => $reporte], $parametros)));

        $response->assertOk();

        return $response->viewData('tablas');
    }

    // RF-023: cada reporte se ve en pantalla y se descarga en PDF y Excel
    public function test_admin_ve_cada_reporte_en_pantalla_pdf_y_excel()
    {
        $this->crearDatos();

        $this->actingAs($this->admin)->get(route('reportes.index'))
            ->assertOk()
            ->assertSee('Ventas por período y vendedor')
            ->assertSee('Stock crítico');

        foreach (self::REPORTES as $reporte) {
            $this->actingAs($this->admin)->get(route('reportes.show', $reporte))->assertOk();

            $pdf = $this->actingAs($this->admin)->get(route('reportes.pdf', $reporte));
            $pdf->assertOk();
            $pdf->assertHeader('Content-Type', 'application/pdf');

            $excel = $this->actingAs($this->admin)->get(route('reportes.excel', $reporte));
            $excel->assertOk();
            $excel->assertDownload('reporte-' . $reporte . '-' . now()->format('Y-m-d') . '.xlsx');
        }
    }

    public function test_ventas_anuladas_no_se_cuentan()
    {
        $this->crearDatos();

        [$listado, $porMedio, $porVendedor] = $this->tablas($this->admin, 'ventas');

        $this->assertCount(2, $listado['filas']);
        $this->assertEquals(4500, $listado['total'][5]);

        // Efectivo 3000 y debito 1500 (la venta anulada de 9000 no suma)
        $this->assertEquals(['Efectivo', 1, 3000], $porMedio['filas'][0]);
        $this->assertEquals(1500, $porMedio['filas'][1][2]);
        $this->assertEquals(4500, $porMedio['total'][2]);

        // Resumen por vendedor, de mayor a menor
        $this->assertEquals([$this->vendedor->name, 1, 3000], $porVendedor['filas'][0]);
        $this->assertEquals([$this->admin->name, 1, 1500], $porVendedor['filas'][1]);

        // Mas vendidos: el paracetamol suma solo las 2 unidades de la venta pagada
        [$masVendidos] = $this->tablas($this->admin, 'mas-vendidos');

        $this->assertEquals([1, 'MED-1', 'Paracetamol 500 mg', 2, 3000], $masVendidos['filas'][0]);
        $this->assertEquals([2, 'MED-2', 'Ibuprofeno 400 mg', 1, 1500], $masVendidos['filas'][1]);
        $this->assertEquals(4500, $masVendidos['total'][4]);
    }

    public function test_reporte_de_ventas_filtra_por_vendedor_y_fechas()
    {
        $this->crearDatos();

        [$listado] = $this->tablas($this->admin, 'ventas', ['user_id' => $this->admin->id]);

        $this->assertCount(1, $listado['filas']);
        $this->assertEquals(1500, $listado['total'][5]);

        // Rango sin ventas
        [$listado] = $this->tablas($this->admin, 'ventas', [
            'desde' => now()->subDays(10)->toDateString(),
            'hasta' => now()->subDays(5)->toDateString(),
        ]);

        $this->assertCount(0, $listado['filas']);
    }

    public function test_compras_por_proveedor_solo_cuenta_las_recibidas()
    {
        $this->crearDatos();

        [$porProveedor, $detalle] = $this->tablas($this->bodega, 'compras');

        $this->assertEquals(['76.123.456-0', 'Droguería Sur', 1, 8000], $porProveedor['filas'][0]);
        $this->assertCount(1, $detalle['filas']);
        $this->assertEquals(8000, $porProveedor['total'][3]);
    }

    public function test_inventario_valorizado_usa_solo_lotes_activos_y_sin_vencer()
    {
        // Lote activo pero ya vencido: no suma aunque el comando diario no haya corrido
        $this->crearLote($this->ibuprofeno, 'L-VENCIDO', -1, 50, 700, Lote::ESTADO_ACTIVO);

        [$tabla] = $this->tablas($this->bodega, 'inventario');

        // Ibuprofeno 4 x 1000 = 4000. Paracetamol solo el lote activo: 10 x 800 = 8000
        $this->assertEquals(['MED-2', 'Ibuprofeno 400 mg', 1, 4, 4000], $tabla['filas'][0]);
        $this->assertEquals(['MED-1', 'Paracetamol 500 mg', 1, 10, 8000], $tabla['filas'][1]);
        $this->assertEquals(['Total general', null, 2, 14, 12000], $tabla['total']);
    }

    public function test_proximos_a_vencer_incluye_cuarentena_con_su_semaforo()
    {
        [$tabla] = $this->tablas($this->bodega, 'vencimientos', ['dias' => 90]);

        // Ordenados por vencimiento: rojo (20 dias) y naranja en cuarentena (45 dias). El verde (200 dias) no entra
        $this->assertCount(2, $tabla['filas']);
        $this->assertEquals('L-ROJO', $tabla['filas'][0][2]);
        $this->assertEquals('rojo', $tabla['filas'][0][5]);
        $this->assertEquals('L-CUARENTENA', $tabla['filas'][1][2]);
        $this->assertEquals('naranja', $tabla['filas'][1][5]);
        $this->assertEquals('Cuarentena', $tabla['filas'][1][6]);

        [$tabla] = $this->tablas($this->bodega, 'vencimientos', ['dias' => 30]);

        $this->assertCount(1, $tabla['filas']);
    }

    public function test_mermas_muestran_cantidad_y_costo()
    {
        $this->crearDatos();

        [$listado, $porTipo] = $this->tablas($this->bodega, 'mermas');

        $this->assertCount(1, $listado['filas']);
        $this->assertEquals(2, $listado['filas'][0][4]);
        $this->assertEquals(1600, $listado['filas'][0][6]);
        $this->assertEquals(['Merma por rotura', 1, 2, 1600], $porTipo['filas'][0]);
        $this->assertEquals(['Merma por vencimiento', 0, 0, 0], $porTipo['filas'][1]);
    }

    public function test_stock_critico_incluye_cuarentena_y_vencido()
    {
        [$tabla] = $this->tablas($this->bodega, 'stock-critico');

        // Paracetamol: 10 disponibles con minimo 20 y 5 en cuarentena. Ibuprofeno tiene minimo 0
        $this->assertCount(1, $tabla['filas']);
        $this->assertEquals(['MED-1', 'Paracetamol 500 mg', 'Laboratorio Chile', 20, 10, 5, 0], $tabla['filas'][0]);
    }

    public function test_bodega_no_ve_los_reportes_de_ventas()
    {
        $this->actingAs($this->bodega)->get(route('reportes.index'))
            ->assertOk()
            ->assertDontSee('Ventas por período y vendedor')
            ->assertDontSee('Medicamentos más vendidos')
            ->assertSee('Compras por proveedor');

        foreach (['ventas', 'mas-vendidos'] as $reporte) {
            $this->actingAs($this->bodega)->get(route('reportes.show', $reporte))->assertForbidden();
            $this->actingAs($this->bodega)->get(route('reportes.pdf', $reporte))->assertForbidden();
            $this->actingAs($this->bodega)->get(route('reportes.excel', $reporte))->assertForbidden();
        }

        foreach (self::REPORTES_BODEGA as $reporte) {
            $this->actingAs($this->bodega)->get(route('reportes.show', $reporte))->assertOk();
        }
    }

    public function test_vendedor_no_tiene_acceso_a_reportes()
    {
        $this->actingAs($this->vendedor)->get(route('reportes.index'))->assertForbidden();

        foreach (self::REPORTES as $reporte) {
            $this->actingAs($this->vendedor)->get(route('reportes.show', $reporte))->assertForbidden();
        }

        $this->actingAs($this->vendedor)->get(route('reportes.pdf', 'ventas'))->assertForbidden();
        $this->actingAs($this->vendedor)->get(route('reportes.excel', 'ventas'))->assertForbidden();
    }

    public function test_hasta_no_puede_ser_anterior_a_desde()
    {
        $parametros = [
            'desde' => now()->toDateString(),
            'hasta' => now()->subDay()->toDateString(),
        ];

        $this->actingAs($this->admin)->get(route('reportes.show', array_merge(['reporte' => 'ventas'], $parametros)))
            ->assertRedirect()
            ->assertSessionHasErrors('hasta');

        $this->actingAs($this->admin)->get(route('reportes.excel', array_merge(['reporte' => 'mermas'], $parametros)))
            ->assertRedirect()
            ->assertSessionHasErrors('hasta');
    }

    public function test_reporte_desconocido_no_existe()
    {
        $this->actingAs($this->admin)->get('/reportes/otro')->assertNotFound();
    }

    // RF-023: en una sola pantalla se elige el reporte y los filtros, y cada boton usa lo seleccionado
    public function test_reportes_en_un_solo_paso_desde_la_pantalla_unica()
    {
        $this->crearDatos();

        $this->actingAs($this->admin)->get(route('reportes.index'))
            ->assertOk()
            ->assertSee('name="reporte"', false)
            ->assertSee('value="ver"', false)
            ->assertSee('value="pdf"', false)
            ->assertSee('value="excel"', false);

        $parametros = [
            'reporte' => 'ventas',
            'desde' => now()->subDays(5)->toDateString(),
            'hasta' => now()->toDateString(),
        ];

        // Ver: muestra las tablas en la misma pantalla con los filtros enviados
        $ver = $this->actingAs($this->admin)->get(route('reportes.index', $parametros + ['accion' => 'ver']));
        $ver->assertOk()->assertSee('Ventas por período y vendedor');
        $this->assertEquals('ventas', $ver->viewData('reporte'));
        $this->assertEquals($parametros['desde'], $ver->viewData('filtros')['desde']);
        $this->assertNotEmpty($ver->viewData('tablas'));

        // PDF y Excel directo, sin filtrar antes
        $this->actingAs($this->admin)->get(route('reportes.index', $parametros + ['accion' => 'pdf']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($this->admin)->get(route('reportes.index', $parametros + ['accion' => 'excel']))
            ->assertOk()
            ->assertDownload('reporte-ventas-' . now()->format('Y-m-d') . '.xlsx');
    }

    // El bodeguero no puede pedir un reporte de ventas desde la pantalla unica
    public function test_pantalla_unica_respeta_el_rol()
    {
        foreach (['ver', 'pdf', 'excel'] as $accion) {
            $this->actingAs($this->bodega)->get(route('reportes.index', ['reporte' => 'ventas', 'accion' => $accion]))
                ->assertForbidden();
        }

        $this->actingAs($this->bodega)->get(route('reportes.index', ['reporte' => 'inventario', 'accion' => 'pdf']))
            ->assertOk();
    }
}
