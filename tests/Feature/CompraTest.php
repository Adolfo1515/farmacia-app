<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Models\Laboratorio;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompraTest extends TestCase
{
    use RefreshDatabase;

    private $bodega;
    private $proveedor;
    private $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bodega = User::factory()->create(['rol' => User::ROL_BODEGA]);

        $categoria = Categoria::create(['nombre' => 'Analgésicos']);
        $laboratorio = Laboratorio::create(['nombre' => 'Laboratorio Chile']);

        $this->proveedor = Proveedor::create([
            'rut' => '76123456-0',
            'razon_social' => 'Droguería Sur',
            'tipo' => Proveedor::TIPO_DROGUERIA,
            'estado' => true,
        ]);

        $this->producto = Producto::create([
            'categoria_id' => $categoria->id,
            'laboratorio_id' => $laboratorio->id,
            'codigo' => 'MED-1',
            'codigo_barra' => '7800000000001',
            'nombre' => 'Paracetamol 500 mg',
            'principio_activo' => 'Paracetamol',
            'condicion_venta' => Producto::CONDICION_DIRECTA,
            'costo_neto' => 800,
            'precio_venta' => 1500,
            'estado' => true,
        ]);
    }

    private function crearOrden($cantidad, $costo)
    {
        return $this->actingAs($this->bodega)->post('/compras', [
            'proveedor_id' => $this->proveedor->id,
            'fecha' => now()->toDateString(),
            'detalle' => [
                ['producto_id' => $this->producto->id, 'cantidad' => $cantidad, 'costo' => $costo],
            ],
        ]);
    }

    // Orden pendiente con 10 unidades del producto
    private function ordenPendiente()
    {
        $compra = Compra::create([
            'proveedor_id' => $this->proveedor->id,
            'user_id' => $this->bodega->id,
            'fecha' => now()->toDateString(),
            'estado' => Compra::ESTADO_PENDIENTE,
            'total' => 8000,
        ]);

        $detalle = CompraDetalle::create([
            'compra_id' => $compra->id,
            'producto_id' => $this->producto->id,
            'cantidad' => 10,
            'costo_unitario' => 800,
            'subtotal' => 8000,
        ]);

        return [$compra, $detalle];
    }

    private function recepcionar($compra, $detalle, $cambios = [])
    {
        $linea = array_merge([
            'numero_lote' => 'L-1',
            'fecha_vencimiento' => now()->addYear()->toDateString(),
            'cantidad' => 10,
            'costo' => 800,
        ], $cambios['linea'] ?? []);

        return $this->actingAs($this->bodega)->post('/compras/' . $compra->id . '/recepcionar', [
            'tipo_documento' => 'factura',
            'numero_documento' => $cambios['folio'] ?? '12345',
            'fecha_recepcion' => now()->toDateString(),
            'lineas' => [$detalle->id => $linea],
        ]);
    }

    // RF-009: cantidad y costo de la orden con limites
    public function test_orden_con_cantidad_o_costo_sobre_el_limite()
    {
        $this->crearOrden(100001, 800)->assertSessionHasErrors('detalle.0.cantidad');
        $this->crearOrden(10, 10000000)->assertSessionHasErrors('detalle.0.costo');
        $this->crearOrden(10, 0)->assertSessionHasErrors('detalle.0.costo');

        $this->assertDatabaseCount('compras', 0);

        // El costo maximo es el precio de venta neto: round(1500 / 1,19) = 1261
        $this->crearOrden(100000, 1261)->assertSessionHasNoErrors();

        $this->assertDatabaseCount('compras', 1);
    }

    // RF-009: la fecha de la orden debe estar en un rango razonable
    public function test_orden_con_fecha_fuera_de_rango()
    {
        $this->actingAs($this->bodega)->post('/compras', [
            'proveedor_id' => $this->proveedor->id,
            'fecha' => now()->addYears(3)->toDateString(),
            'detalle' => [
                ['producto_id' => $this->producto->id, 'cantidad' => 10, 'costo' => 800],
            ],
        ])->assertSessionHasErrors('fecha');

        $this->assertDatabaseCount('compras', 0);
    }

    // RF-009: no se puede recibir mas de lo pedido
    public function test_cantidad_recibida_mayor_que_la_pedida()
    {
        list($compra, $detalle) = $this->ordenPendiente();

        $this->recepcionar($compra, $detalle, ['linea' => ['cantidad' => 11]])
            ->assertSessionHasErrors('lineas.' . $detalle->id . '.cantidad');

        $this->assertDatabaseHas('compras', ['id' => $compra->id, 'estado' => Compra::ESTADO_PENDIENTE]);
        $this->assertDatabaseCount('lotes', 0);
    }

    // RF-009: costo y vencimiento de la recepcion con limites
    public function test_recepcion_con_costo_o_vencimiento_fuera_de_rango()
    {
        list($compra, $detalle) = $this->ordenPendiente();

        $this->recepcionar($compra, $detalle, ['linea' => ['costo' => 10000000]])
            ->assertSessionHasErrors('lineas.' . $detalle->id . '.costo');

        $this->recepcionar($compra, $detalle, ['linea' => ['fecha_vencimiento' => now()->addYears(11)->toDateString()]])
            ->assertSessionHasErrors('lineas.' . $detalle->id . '.fecha_vencimiento');

        $this->assertDatabaseCount('lotes', 0);
    }

    // Recepcion: el folio del documento es solo numerico
    public function test_folio_con_letras_no_se_acepta()
    {
        list($compra, $detalle) = $this->ordenPendiente();

        $this->recepcionar($compra, $detalle, ['folio' => 'F-123'])
            ->assertSessionHasErrors('numero_documento');

        $this->assertDatabaseCount('lotes', 0);

        // Con folio numerico y datos validos se recepciona
        $this->recepcionar($compra, $detalle)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('compras', ['id' => $compra->id, 'estado' => Compra::ESTADO_RECIBIDA, 'numero_documento' => '12345']);
        $this->assertDatabaseHas('lotes', ['numero_lote' => 'L-1', 'stock_actual' => 10]);
    }

    // RF-009: el costo neto de la orden no puede superar el precio de venta neto del medicamento
    public function test_orden_con_costo_mayor_que_el_precio_neto()
    {
        $this->assertEquals(1261, $this->producto->precio_neto);

        $this->crearOrden(10, 1262)->assertSessionHasErrors([
            'detalle.0.costo' => 'El costo neto ($1.262) no puede superar el precio de venta neto de Paracetamol 500 mg ($1.261).',
        ]);

        $this->assertDatabaseCount('compras', 0);

        $this->crearOrden(10, 1261)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('compra_detalles', ['producto_id' => $this->producto->id, 'costo_unitario' => 1261]);
    }

    // RF-009: al editar la orden se aplica el mismo tope
    public function test_editar_orden_con_costo_mayor_que_el_precio_neto()
    {
        list($compra, $detalle) = $this->ordenPendiente();

        $this->actingAs($this->bodega)->put('/compras/' . $compra->id, [
            'proveedor_id' => $this->proveedor->id,
            'fecha' => now()->toDateString(),
            'detalle' => [
                ['producto_id' => $this->producto->id, 'cantidad' => 10, 'costo' => 1500],
            ],
        ])->assertSessionHasErrors('detalle.0.costo');

        $this->assertDatabaseHas('compra_detalles', ['compra_id' => $compra->id, 'costo_unitario' => 800]);
    }

    // RF-009: en la recepcion tampoco se acepta un costo mayor que el precio de venta neto
    public function test_recepcion_con_costo_mayor_que_el_precio_neto()
    {
        list($compra, $detalle) = $this->ordenPendiente();

        $this->recepcionar($compra, $detalle, ['linea' => ['costo' => 1262]])
            ->assertSessionHasErrors([
                'lineas.' . $detalle->id . '.costo' => 'El costo neto ($1.262) no puede superar el precio de venta neto de Paracetamol 500 mg ($1.261).',
            ]);

        $this->assertDatabaseHas('compras', ['id' => $compra->id, 'estado' => Compra::ESTADO_PENDIENTE]);
        $this->assertDatabaseCount('lotes', 0);

        $this->recepcionar($compra, $detalle, ['linea' => ['costo' => 1261]])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('lotes', ['numero_lote' => 'L-1', 'costo_unitario' => 1261]);
    }

    // Cada linea del formulario muestra el costo y el precio de referencia del medicamento
    public function test_formularios_muestran_costo_y_precio_de_referencia()
    {
        $this->actingAs($this->bodega)->get('/compras/crear')
            ->assertOk()
            ->assertSee('data-neto="1261"', false);

        list($compra, $detalle) = $this->ordenPendiente();

        $this->actingAs($this->bodega)->get('/compras/' . $compra->id . '/editar')
            ->assertOk()
            ->assertSee('Costo ref. $800', false)
            ->assertSee('Precio venta $1.500', false)
            ->assertSee('(neto $1.261)', false);

        $this->actingAs($this->bodega)->get('/compras/' . $compra->id . '/recepcionar')
            ->assertOk()
            ->assertSee('(neto $1.261)', false)
            ->assertSee('max="1261"', false);
    }
}
