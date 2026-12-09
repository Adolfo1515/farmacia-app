<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Laboratorio;
use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VentaTest extends TestCase
{
    use RefreshDatabase;

    private $vendedor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->vendedor = User::factory()->create(['rol' => User::ROL_VENDEDOR]);
    }

    // Medicamento de prueba con su precio de venta (IVA incluido)
    private function crearProducto($precio, $condicion = Producto::CONDICION_DIRECTA)
    {
        $categoria = Categoria::firstOrCreate(['nombre' => 'Analgésicos']);
        $laboratorio = Laboratorio::firstOrCreate(['nombre' => 'Laboratorio Chile']);
        $numero = Producto::count() + 1;

        return Producto::create([
            'categoria_id' => $categoria->id,
            'laboratorio_id' => $laboratorio->id,
            'codigo' => 'MED-' . $numero,
            'codigo_barra' => '780000000000' . $numero,
            'nombre' => 'Medicamento ' . $numero,
            'principio_activo' => 'Paracetamol',
            'condicion_venta' => $condicion,
            'precio_venta' => $precio,
            'estado' => true,
        ]);
    }

    // Lote sin compra (stock inicial) que vence en la cantidad de dias indicada
    private function crearLote($producto, $numeroLote, $cantidad, $diasParaVencer, $estado = Lote::ESTADO_ACTIVO)
    {
        return Lote::create([
            'producto_id' => $producto->id,
            'numero_lote' => $numeroLote,
            'fecha_vencimiento' => now()->addDays($diasParaVencer)->toDateString(),
            'cantidad_inicial' => $cantidad,
            'stock_actual' => $cantidad,
            'costo_unitario' => 1000,
            'estado' => $estado,
        ]);
    }

    private function vender($datos)
    {
        return $this->actingAs($this->vendedor)->postJson('/ventas', $datos);
    }

    // RF-014: Lote A (3, vence antes) y Lote B (10). Vender 5 asigna 3 de A y 2 de B
    public function test_fefo_asigna_primero_el_lote_que_vence_antes()
    {
        $producto = $this->crearProducto(2900);
        $loteB = $this->crearLote($producto, 'LOTE-B', 10, 200);
        $loteA = $this->crearLote($producto, 'LOTE-A', 3, 60);

        $this->vender([
            'detalle' => [['producto_id' => $producto->id, 'cantidad' => 5]],
            'medio_pago' => 'efectivo',
            'monto_recibido' => 20000,
        ])->assertOk()
            ->assertJson(['folio' => 1, 'total' => 14500, 'vuelto' => 5500]);

        $venta = Venta::first();

        // Dos filas en el detalle, una por lote
        $this->assertEquals(2, $venta->detalles()->count());
        $this->assertDatabaseHas('venta_detalles', ['venta_id' => $venta->id, 'lote_id' => $loteA->id, 'cantidad' => 3, 'precio_unitario' => 2900, 'subtotal' => 8700]);
        $this->assertDatabaseHas('venta_detalles', ['venta_id' => $venta->id, 'lote_id' => $loteB->id, 'cantidad' => 2, 'precio_unitario' => 2900, 'subtotal' => 5800]);

        // Lote A queda agotado y B con 8
        $this->assertDatabaseHas('lotes', ['id' => $loteA->id, 'stock_actual' => 0, 'estado' => Lote::ESTADO_AGOTADO]);
        $this->assertDatabaseHas('lotes', ['id' => $loteB->id, 'stock_actual' => 8, 'estado' => Lote::ESTADO_ACTIVO]);

        // Movimientos salida_venta con el saldo de cada lote
        $this->assertDatabaseHas('movimientos', ['lote_id' => $loteA->id, 'venta_id' => $venta->id, 'tipo' => Movimiento::TIPO_SALIDA_VENTA, 'cantidad' => 3, 'saldo' => 0]);
        $this->assertDatabaseHas('movimientos', ['lote_id' => $loteB->id, 'venta_id' => $venta->id, 'tipo' => Movimiento::TIPO_SALIDA_VENTA, 'cantidad' => 2, 'saldo' => 8]);

        // Total con IVA incluido: neto = round(14500 / 1,19)
        $this->assertEquals(12185, (int) $venta->neto);
        $this->assertEquals(2315, (int) $venta->iva);
        $this->assertEquals(14500, (int) $venta->total);
        $this->assertEquals($this->vendedor->id, $venta->user_id);
    }

    // RF-014: lotes de 60 y 40 del mismo producto. Vender 61 saca 60 del que vence antes y 1 del siguiente.
    // El lote que vence despues se crea primero para comprobar que el orden es por vencimiento y no por id
    public function test_fefo_reparte_una_linea_entre_dos_lotes()
    {
        $producto = $this->crearProducto(990);
        $loteSiguiente = $this->crearLote($producto, 'PC2502B', 40, 545);
        $lotePrimero = $this->crearLote($producto, 'PC2401A', 60, 400);

        $this->vender([
            'detalle' => [['producto_id' => $producto->id, 'cantidad' => 61]],
            'medio_pago' => 'debito',
        ])->assertOk()
            ->assertJson(['total' => 60390]);

        $venta = Venta::first();

        // Dos filas en venta_detalles con el mismo producto, una por lote y en orden FEFO
        $detalles = $venta->detalles()->orderBy('id')->get();

        $this->assertCount(2, $detalles);
        $this->assertEquals([$producto->id, $producto->id], $detalles->pluck('producto_id')->all());
        $this->assertEquals([$lotePrimero->id, $loteSiguiente->id], $detalles->pluck('lote_id')->all());
        $this->assertEquals([60, 1], $detalles->pluck('cantidad')->all());

        $this->assertDatabaseHas('lotes', ['id' => $lotePrimero->id, 'stock_actual' => 0, 'estado' => Lote::ESTADO_AGOTADO]);
        $this->assertDatabaseHas('lotes', ['id' => $loteSiguiente->id, 'stock_actual' => 39, 'estado' => Lote::ESTADO_ACTIVO]);

        // El detalle y el comprobante muestran los dos lotes
        $this->actingAs($this->vendedor)->get('/ventas/' . $venta->id)
            ->assertOk()
            ->assertSee('PC2401A')
            ->assertSee('PC2502B');

        $this->actingAs($this->vendedor)->get('/ventas/' . $venta->id . '/comprobante')
            ->assertOk()
            ->assertSee('Lote PC2401A (vence ' . $lotePrimero->fecha_vencimiento->format('d-m-Y') . ')', false)
            ->assertSee('Lote PC2502B (vence ' . $loteSiguiente->fecha_vencimiento->format('d-m-Y') . ')', false);
    }

    // Buscador del punto de venta: SKU, nombre, laboratorio, stock y proximo vencimiento. Sin stock queda deshabilitado
    public function test_buscador_muestra_stock_y_vencimiento_y_deshabilita_sin_stock()
    {
        $conStock = $this->crearProducto(990);
        $this->crearLote($conStock, 'L-2', 40, 545);
        $lotePrimero = $this->crearLote($conStock, 'L-1', 60, 400);

        $sinStock = $this->crearProducto(990);
        $this->crearLote($sinStock, 'L-3', 5, -1);

        $respuesta = $this->actingAs($this->vendedor)
            ->getJson('/ventas/productos?q=Medicamento')
            ->assertOk()
            ->json('results');

        $this->assertCount(2, $respuesta);

        $this->assertEquals($conStock->codigo . ' · Medicamento 1 · Laboratorio Chile · Stock 100 · Vence '
            . $lotePrimero->fecha_vencimiento->format('d-m-Y'), $respuesta[0]['text']);
        $this->assertArrayNotHasKey('disabled', $respuesta[0]);

        // Lotes en orden FEFO para la vista previa del detalle
        $this->assertEquals(['L-1', 'L-2'], array_column($respuesta[0]['lotes'], 'numero_lote'));
        $this->assertEquals([60, 40], array_column($respuesta[0]['lotes'], 'stock'));

        $this->assertEquals($sinStock->codigo . ' · Medicamento 2 · Laboratorio Chile · Sin stock', $respuesta[1]['text']);
        $this->assertTrue($respuesta[1]['disabled']);
    }

    // RF-014: nunca usa lotes vencidos ni en cuarentena, aunque venzan antes
    public function test_fefo_no_usa_lotes_vencidos_ni_en_cuarentena()
    {
        $producto = $this->crearProducto(1000);
        $vencido = $this->crearLote($producto, 'VENCIDO', 5, -2);
        $cuarentena = $this->crearLote($producto, 'CUARENTENA', 5, 10, Lote::ESTADO_CUARENTENA);
        $bueno = $this->crearLote($producto, 'BUENO', 5, 100);

        $this->vender([
            'detalle' => [['producto_id' => $producto->id, 'cantidad' => 2]],
            'medio_pago' => 'debito',
        ])->assertOk();

        $this->assertDatabaseHas('lotes', ['id' => $vencido->id, 'stock_actual' => 5]);
        $this->assertDatabaseHas('lotes', ['id' => $cuarentena->id, 'stock_actual' => 5]);
        $this->assertDatabaseHas('lotes', ['id' => $bueno->id, 'stock_actual' => 3]);

        // Con 5 disponibles no se pueden vender 6, aunque haya 15 en total
        $this->vender([
            'detalle' => [['producto_id' => $producto->id, 'cantidad' => 4]],
            'medio_pago' => 'debito',
        ])->assertStatus(422);
    }

    // RF-016: si falta stock de un producto se revierte toda la venta
    public function test_venta_se_revierte_completa_si_falta_stock()
    {
        // El primer producto se descuenta antes que el segundo, que no alcanza
        $conStock = $this->crearProducto(1500);
        $loteConStock = $this->crearLote($conStock, 'L-1', 10, 120);

        $sinStock = $this->crearProducto(3000);
        $loteSinStock = $this->crearLote($sinStock, 'L-2', 2, 120);

        $this->vender([
            'detalle' => [
                ['producto_id' => $conStock->id, 'cantidad' => 4],
                ['producto_id' => $sinStock->id, 'cantidad' => 3],
            ],
            'medio_pago' => 'credito',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('detalle');

        // No queda nada a medias
        $this->assertDatabaseCount('ventas', 0);
        $this->assertDatabaseCount('venta_detalles', 0);
        $this->assertDatabaseMissing('movimientos', ['tipo' => Movimiento::TIPO_SALIDA_VENTA]);
        $this->assertDatabaseHas('lotes', ['id' => $loteConStock->id, 'stock_actual' => 10, 'estado' => Lote::ESTADO_ACTIVO]);
        $this->assertDatabaseHas('lotes', ['id' => $loteSinStock->id, 'stock_actual' => 2, 'estado' => Lote::ESTADO_ACTIVO]);
    }

    // RF-016: el folio es correlativo
    public function test_folio_correlativo()
    {
        $producto = $this->crearProducto(1000);
        $this->crearLote($producto, 'L-1', 10, 120);

        $datos = [
            'detalle' => [['producto_id' => $producto->id, 'cantidad' => 1]],
            'medio_pago' => 'transferencia',
        ];

        $this->vender($datos)->assertJson(['folio' => 1]);
        $this->vender($datos)->assertJson(['folio' => 2]);
        $this->vender($datos)->assertJson(['folio' => 3]);
    }

    // RF-017: en efectivo no se acepta un monto menor al total
    public function test_efectivo_no_acepta_monto_menor_al_total()
    {
        $producto = $this->crearProducto(14500);
        $lote = $this->crearLote($producto, 'L-1', 10, 120);

        $this->vender([
            'detalle' => [['producto_id' => $producto->id, 'cantidad' => 1]],
            'medio_pago' => 'efectivo',
            'monto_recibido' => 10000,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('monto_recibido');

        $this->assertDatabaseCount('ventas', 0);
        $this->assertDatabaseHas('lotes', ['id' => $lote->id, 'stock_actual' => 10]);
    }

    // RF-015 y RF-016: receta retenida exige numero de receta y se guarda en el detalle
    public function test_receta_retenida_exige_y_guarda_numero_de_receta()
    {
        $producto = $this->crearProducto(5000, Producto::CONDICION_RECETA_RETENIDA);
        $this->crearLote($producto, 'L-1', 10, 120);

        $this->vender([
            'detalle' => [['producto_id' => $producto->id, 'cantidad' => 1, 'numero_receta' => '']],
            'medio_pago' => 'debito',
        ])->assertStatus(422);

        $this->assertDatabaseCount('ventas', 0);

        $this->vender([
            'detalle' => [['producto_id' => $producto->id, 'cantidad' => 1, 'numero_receta' => '12345']],
            'medio_pago' => 'debito',
        ])->assertOk();

        $this->assertDatabaseHas('venta_detalles', ['producto_id' => $producto->id, 'numero_receta' => '12345']);
        $this->assertDatabaseHas('ventas', ['folio' => 1, 'medio_pago' => 'debito', 'monto_recibido' => null, 'vuelto' => 0]);
    }

    // RF-015: el numero de receta solo admite digitos
    public function test_receta_con_letras_es_rechazada()
    {
        $producto = $this->crearProducto(5000, Producto::CONDICION_RECETA_RETENIDA);
        $lote = $this->crearLote($producto, 'L-1', 10, 120);

        $this->vender([
            'detalle' => [['producto_id' => $producto->id, 'cantidad' => 1, 'numero_receta' => 'RR-12345']],
            'medio_pago' => 'debito',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('detalle.0.numero_receta');

        $this->assertDatabaseCount('ventas', 0);
        $this->assertDatabaseHas('lotes', ['id' => $lote->id, 'stock_actual' => 10]);
    }

    // RF-013: la cantidad por linea no puede superar el maximo permitido
    public function test_cantidad_sobre_el_maximo_es_rechazada()
    {
        $producto = $this->crearProducto(1000);
        $lote = $this->crearLote($producto, 'L-1', 20000, 120);

        $this->vender([
            'detalle' => [['producto_id' => $producto->id, 'cantidad' => 10001]],
            'medio_pago' => 'debito',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('detalle.0.cantidad');

        $this->assertDatabaseCount('ventas', 0);
        $this->assertDatabaseHas('lotes', ['id' => $lote->id, 'stock_actual' => 20000]);
    }

    // Solo admin y vendedor pueden vender
    public function test_bodeguero_no_puede_vender()
    {
        $bodeguero = User::factory()->create(['rol' => User::ROL_BODEGA]);

        $this->actingAs($bodeguero)
            ->postJson('/ventas', ['detalle' => [], 'medio_pago' => 'debito'])
            ->assertForbidden();
    }
}
