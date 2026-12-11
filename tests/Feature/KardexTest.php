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
use App\Support\Inventario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KardexTest extends TestCase
{
    use RefreshDatabase;

    private $admin;
    private $bodega;
    private $vendedor;
    private $paracetamol;
    private $otro;
    private $loteA;
    private $loteB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['rol' => User::ROL_ADMIN]);
        $this->bodega = User::factory()->create(['rol' => User::ROL_BODEGA]);
        $this->vendedor = User::factory()->create(['rol' => User::ROL_VENDEDOR]);

        $this->paracetamol = $this->crearProducto('MED-1', 'Paracetamol 500 mg', 990);
        $this->otro = $this->crearProducto('MED-2', 'Ibuprofeno 400 mg', 1490);

        $proveedor = Proveedor::create([
            'rut' => '76123456-0',
            'razon_social' => 'Droguería Sur',
            'tipo' => Proveedor::TIPO_DROGUERIA,
            'estado' => true,
        ]);

        $compra = Compra::create([
            'proveedor_id' => $proveedor->id,
            'user_id' => $this->bodega->id,
            'fecha' => now()->toDateString(),
            'total' => 0,
            'estado' => Compra::ESTADO_RECIBIDA,
            'tipo_documento' => 'factura',
            'numero_documento' => '123',
            'fecha_recepcion' => now()->toDateString(),
        ]);

        // Dos lotes del paracetamol (60 que vence antes y 40) y un lote de otro medicamento
        $this->loteA = Inventario::entradaCompra($compra, $this->paracetamol->id, 'PC2401A', now()->addDays(400)->toDateString(), 60, 400);
        $this->loteB = Inventario::entradaCompra($compra, $this->paracetamol->id, 'PC2502B', now()->addDays(545)->toDateString(), 40, 400);
        $loteOtro = Inventario::entradaCompra($compra, $this->otro->id, 'IB2401', now()->addDays(300)->toDateString(), 10, 600);

        // Movimientos anteriores de otro medicamento para que el kardex tenga mas de una pagina
        for ($i = 1; $i <= 30; $i++) {
            Inventario::ajuste($loteOtro->id, Movimiento::TIPO_AJUSTE_ENTRADA, 1, 'Conteo ' . $i, $this->admin->id);
        }
    }

    private function crearProducto($codigo, $nombre, $precio)
    {
        $categoria = Categoria::firstOrCreate(['nombre' => 'Analgésicos']);
        $laboratorio = Laboratorio::firstOrCreate(['nombre' => 'Laboratorio Chile']);

        return Producto::create([
            'categoria_id' => $categoria->id,
            'laboratorio_id' => $laboratorio->id,
            'codigo' => $codigo,
            'codigo_barra' => '78000000000' . substr($codigo, -1) . '1',
            'nombre' => $nombre,
            'principio_activo' => $nombre,
            'condicion_venta' => Producto::CONDICION_DIRECTA,
            'costo_neto' => 400,
            'precio_venta' => $precio,
            'estado' => true,
        ]);
    }

    // Venta de 70: FEFO saca 60 del lote A y 10 del lote B
    private function vender70()
    {
        $this->actingAs($this->vendedor)->postJson('/ventas', [
            'detalle' => [['producto_id' => $this->paracetamol->id, 'cantidad' => 70]],
            'medio_pago' => 'debito',
        ])->assertOk();
    }

    // RF-014: despues de una venta, la primera pagina del kardex (sin filtros) muestra sus salidas con el saldo correcto
    public function test_primera_pagina_del_kardex_muestra_la_venta_recien_hecha()
    {
        $this->vender70();

        $respuesta = $this->actingAs($this->admin)->get('/kardex')
            ->assertOk()
            ->assertSee('Venta folio 1')
            ->assertSee('Saldo del medicamento');

        $movimientos = $respuesta->viewData('movimientos');

        // Mas de 25 movimientos: hay segunda pagina, pero la venta esta en la primera
        $this->assertTrue($movimientos->hasMorePages());

        // Lo mas reciente primero: la salida del lote B y antes la del lote A
        $primera = $movimientos->get(0);
        $segunda = $movimientos->get(1);

        $this->assertEquals(Movimiento::TIPO_SALIDA_VENTA, $primera->tipo);
        $this->assertEquals($this->loteB->id, $primera->lote_id);
        $this->assertEquals(10, $primera->cantidad);
        $this->assertEquals(30, $primera->saldo);
        $this->assertEquals(30, $primera->saldo_producto);

        $this->assertEquals($this->loteA->id, $segunda->lote_id);
        $this->assertEquals(60, $segunda->cantidad);
        $this->assertEquals(0, $segunda->saldo);
        // Lote A en 0 y lote B todavia con 40
        $this->assertEquals(40, $segunda->saldo_producto);
    }

    // RF-014: filtrado por medicamento, el resumen muestra stock, entradas y salidas, y el saldo del medicamento
    // de la fila mas reciente es igual al stock actual
    public function test_kardex_por_medicamento_muestra_resumen_y_saldo_del_medicamento()
    {
        $this->vender70();

        $respuesta = $this->actingAs($this->admin)->get('/kardex?producto_id=' . $this->paracetamol->id)
            ->assertOk()
            ->assertSee('Stock actual')
            ->assertSee('Entradas del período');

        $resumen = $respuesta->viewData('resumen');
        $stock = (int) Lote::where('producto_id', $this->paracetamol->id)->sum('stock_actual');

        $this->assertEquals(30, $stock);
        $this->assertEquals(30, $resumen['stock']);
        $this->assertEquals(30, $resumen['disponible']);
        $this->assertEquals(100, $resumen['entradas']);
        $this->assertEquals(70, $resumen['salidas']);

        $movimientos = $respuesta->viewData('movimientos');

        // Solo los 4 movimientos del paracetamol: 2 entradas y 2 salidas
        $this->assertEquals(4, $movimientos->total());
        $this->assertEquals($stock, $movimientos->first()->saldo_producto);
    }

    // Con orden cronologico la primera fila es la entrada mas antigua y la ultima es la venta
    public function test_kardex_en_orden_cronologico()
    {
        $this->vender70();

        $movimientos = $this->actingAs($this->admin)->get('/kardex?orden=asc&producto_id=' . $this->paracetamol->id)
            ->assertOk()
            ->viewData('movimientos');

        $this->assertEquals([60, 100, 40, 30], $movimientos->pluck('saldo_producto')->all());
        $this->assertEquals(Movimiento::TIPO_ENTRADA_COMPRA, $movimientos->first()->tipo);
        $this->assertEquals(Movimiento::TIPO_SALIDA_VENTA, $movimientos->last()->tipo);
    }

    // "Ver kardex" en el detalle de la venta solo para el admin; el vendedor no entra al kardex
    public function test_boton_ver_kardex_en_detalle_de_venta_solo_para_admin()
    {
        $this->vender70();

        $enlace = route('kardex.index', ['producto_id' => $this->paracetamol->id]);

        $this->actingAs($this->admin)->get('/ventas/1')
            ->assertOk()
            ->assertSee($enlace, false);

        $this->actingAs($this->vendedor)->get('/ventas/1')
            ->assertOk()
            ->assertDontSee($enlace, false);

        $this->actingAs($this->vendedor)->get($enlace)->assertForbidden();
    }

    // El bodeguero ve "Ver kardex" en el catalogo y en inventario por lotes
    public function test_bodega_ve_kardex_en_catalogo_y_lotes()
    {
        $enlace = route('kardex.index', ['producto_id' => $this->paracetamol->id]);

        $this->actingAs($this->bodega)->get('/productos')
            ->assertOk()
            ->assertSee($enlace, false);

        $this->actingAs($this->bodega)->get('/lotes')
            ->assertOk()
            ->assertSee($enlace, false);

        $this->actingAs($this->bodega)->get($enlace)->assertOk();
    }
}
