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

class AnulacionVentaTest extends TestCase
{
    use RefreshDatabase;

    private $admin;
    private $vendedor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['rol' => User::ROL_ADMIN]);
        $this->vendedor = User::factory()->create(['rol' => User::ROL_VENDEDOR]);
    }

    private function crearProducto($precio)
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
            'condicion_venta' => Producto::CONDICION_DIRECTA,
            'precio_venta' => $precio,
            'estado' => true,
        ]);
    }

    private function crearLote($producto, $numeroLote, $cantidad, $diasParaVencer)
    {
        return Lote::create([
            'producto_id' => $producto->id,
            'numero_lote' => $numeroLote,
            'fecha_vencimiento' => now()->addDays($diasParaVencer)->toDateString(),
            'cantidad_inicial' => $cantidad,
            'stock_actual' => $cantidad,
            'costo_unitario' => 1000,
            'estado' => Lote::ESTADO_ACTIVO,
        ]);
    }

    // Venta de 5 unidades: 3 del lote A (queda agotado) y 2 del lote B
    private function venderCincoUnidades($producto)
    {
        $this->actingAs($this->vendedor)->postJson('/ventas', [
            'detalle' => [['producto_id' => $producto->id, 'cantidad' => 5]],
            'medio_pago' => 'efectivo',
            'monto_recibido' => 20000,
        ])->assertOk();

        return Venta::first();
    }

    // RF-019: devuelve las unidades a sus lotes, el agotado vuelve a activo y deja movimientos y bitacora
    public function test_anulacion_devuelve_stock_a_los_lotes_de_origen()
    {
        $producto = $this->crearProducto(2900);
        $loteA = $this->crearLote($producto, 'LOTE-A', 3, 60);
        $loteB = $this->crearLote($producto, 'LOTE-B', 10, 200);

        $venta = $this->venderCincoUnidades($producto);

        $this->assertDatabaseHas('lotes', ['id' => $loteA->id, 'stock_actual' => 0, 'estado' => Lote::ESTADO_AGOTADO]);

        $this->actingAs($this->admin)
            ->patch('/ventas/' . $venta->id . '/anular', ['motivo' => 'Cliente devolvió el producto'])
            ->assertRedirect('/ventas/' . $venta->id);

        // Venta anulada con su motivo
        $this->assertDatabaseHas('ventas', [
            'id' => $venta->id,
            'estado' => Venta::ESTADO_ANULADA,
            'motivo_anulacion' => 'Cliente devolvió el producto',
        ]);

        // Stock de vuelta en cada lote; el agotado vuelve a activo
        $this->assertDatabaseHas('lotes', ['id' => $loteA->id, 'stock_actual' => 3, 'estado' => Lote::ESTADO_ACTIVO]);
        $this->assertDatabaseHas('lotes', ['id' => $loteB->id, 'stock_actual' => 10, 'estado' => Lote::ESTADO_ACTIVO]);

        // Movimientos entrada_anulacion con el saldo de cada lote y el admin como responsable
        $this->assertDatabaseHas('movimientos', ['lote_id' => $loteA->id, 'venta_id' => $venta->id, 'tipo' => Movimiento::TIPO_ENTRADA_ANULACION, 'cantidad' => 3, 'saldo' => 3, 'user_id' => $this->admin->id]);
        $this->assertDatabaseHas('movimientos', ['lote_id' => $loteB->id, 'venta_id' => $venta->id, 'tipo' => Movimiento::TIPO_ENTRADA_ANULACION, 'cantidad' => 2, 'saldo' => 10, 'user_id' => $this->admin->id]);

        // Los movimientos de la venta no se tocan
        $this->assertEquals(2, Movimiento::where('tipo', Movimiento::TIPO_SALIDA_VENTA)->count());

        // El saldo del ultimo movimiento de cada lote coincide con su stock
        foreach ([$loteA, $loteB] as $lote) {
            $ultimo = Movimiento::where('lote_id', $lote->id)->orderBy('id', 'desc')->first();
            $this->assertEquals($lote->fresh()->stock_actual, $ultimo->saldo);
        }

        $this->assertDatabaseHas('bitacora', ['user_id' => $this->admin->id, 'accion' => 'venta_anulada']);
    }

    // RF-019: una venta anulada no se puede anular de nuevo
    public function test_venta_anulada_no_se_anula_dos_veces()
    {
        $producto = $this->crearProducto(1000);
        $lote = $this->crearLote($producto, 'L-1', 10, 120);

        $venta = $this->venderCincoUnidades($producto);

        $this->actingAs($this->admin)
            ->patch('/ventas/' . $venta->id . '/anular', ['motivo' => 'Error de digitación'])
            ->assertSessionHas('success');

        $this->actingAs($this->admin)
            ->patch('/ventas/' . $venta->id . '/anular', ['motivo' => 'Segundo intento'])
            ->assertSessionHas('error');

        // El stock se devolvio una sola vez
        $this->assertDatabaseHas('lotes', ['id' => $lote->id, 'stock_actual' => 10]);
        $this->assertEquals(1, Movimiento::where('tipo', Movimiento::TIPO_ENTRADA_ANULACION)->count());
        $this->assertEquals(1, \App\Models\Bitacora::where('accion', 'venta_anulada')->count());
        $this->assertDatabaseHas('ventas', ['id' => $venta->id, 'motivo_anulacion' => 'Error de digitación']);
    }

    // RF-019: el motivo es obligatorio y no cambia nada si falta
    public function test_anulacion_exige_motivo()
    {
        $producto = $this->crearProducto(1000);
        $lote = $this->crearLote($producto, 'L-1', 10, 120);

        $venta = $this->venderCincoUnidades($producto);

        $this->actingAs($this->admin)
            ->patch('/ventas/' . $venta->id . '/anular', ['motivo' => ''])
            ->assertSessionHasErrors('motivo');

        $this->assertDatabaseHas('ventas', ['id' => $venta->id, 'estado' => Venta::ESTADO_PAGADA]);
        $this->assertDatabaseHas('lotes', ['id' => $lote->id, 'stock_actual' => 5]);
        $this->assertDatabaseMissing('movimientos', ['tipo' => Movimiento::TIPO_ENTRADA_ANULACION]);
    }

    // RF-019: solo el administrador puede anular
    public function test_vendedor_no_puede_anular()
    {
        $producto = $this->crearProducto(1000);
        $lote = $this->crearLote($producto, 'L-1', 10, 120);

        $venta = $this->venderCincoUnidades($producto);

        $this->actingAs($this->vendedor)
            ->patch('/ventas/' . $venta->id . '/anular', ['motivo' => 'Sin permiso'])
            ->assertForbidden();

        $this->assertDatabaseHas('ventas', ['id' => $venta->id, 'estado' => Venta::ESTADO_PAGADA]);
        $this->assertDatabaseHas('lotes', ['id' => $lote->id, 'stock_actual' => 5]);
    }

    // RF-018 y RF-019: el comprobante de una venta anulada lo indica
    public function test_comprobante_de_venta_anulada_indica_anulada()
    {
        $producto = $this->crearProducto(1000);
        $this->crearLote($producto, 'L-1', 10, 120);

        $venta = $this->venderCincoUnidades($producto);

        $this->actingAs($this->vendedor)
            ->get('/ventas/' . $venta->id . '/comprobante')
            ->assertOk()
            ->assertSee('FOLIO N° ' . $venta->folio)
            ->assertSee('L-1')
            ->assertDontSee('ANULADA');

        $this->actingAs($this->admin)
            ->patch('/ventas/' . $venta->id . '/anular', ['motivo' => 'Error de digitación']);

        $this->actingAs($this->admin)
            ->get('/ventas/' . $venta->id . '/comprobante')
            ->assertOk()
            ->assertSee('ANULADA');
    }

    // RF-019: el vendedor ve solo sus ventas
    public function test_vendedor_solo_ve_sus_ventas()
    {
        $producto = $this->crearProducto(1000);
        $this->crearLote($producto, 'L-1', 10, 120);

        $venta = $this->venderCincoUnidades($producto);

        $otro = User::factory()->create(['rol' => User::ROL_VENDEDOR]);

        $this->actingAs($otro)->get('/ventas/' . $venta->id)->assertForbidden();
        $this->actingAs($otro)->get('/ventas/' . $venta->id . '/comprobante')->assertForbidden();

        // En el listado del otro vendedor no aparece, aunque intente filtrar por el dueño
        $this->actingAs($otro)
            ->get('/ventas?user_id=' . $this->vendedor->id)
            ->assertOk()
            ->assertSee('No hay ventas registradas.');

        $this->actingAs($this->vendedor)->get('/ventas/' . $venta->id)->assertOk();
        $this->actingAs($this->admin)->get('/ventas')->assertOk()->assertSee($this->vendedor->name);
    }
}
