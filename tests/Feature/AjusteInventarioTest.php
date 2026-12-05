<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Laboratorio;
use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AjusteInventarioTest extends TestCase
{
    use RefreshDatabase;

    private $admin;
    private $bodega;
    private $lote;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['rol' => User::ROL_ADMIN]);
        $this->bodega = User::factory()->create(['rol' => User::ROL_BODEGA]);

        $categoria = Categoria::create(['nombre' => 'Analgésicos']);
        $laboratorio = Laboratorio::create(['nombre' => 'Laboratorio Chile']);

        $producto = Producto::create([
            'categoria_id' => $categoria->id,
            'laboratorio_id' => $laboratorio->id,
            'codigo' => 'MED-1',
            'codigo_barra' => '7800000000001',
            'nombre' => 'Paracetamol 500 mg',
            'principio_activo' => 'Paracetamol',
            'condicion_venta' => Producto::CONDICION_DIRECTA,
            'precio_venta' => 1500,
            'estado' => true,
        ]);

        $this->lote = Lote::create([
            'producto_id' => $producto->id,
            'numero_lote' => 'L-100',
            'fecha_vencimiento' => now()->addDays(200)->toDateString(),
            'cantidad_inicial' => 10,
            'stock_actual' => 10,
            'costo_unitario' => 800,
            'estado' => Lote::ESTADO_ACTIVO,
        ]);
    }

    private function ajustar($usuario, $tipo, $cantidad, $justificacion = 'Conteo físico de bodega')
    {
        return $this->actingAs($usuario)->post('/ajustes', [
            'lote_id' => $this->lote->id,
            'tipo' => $tipo,
            'cantidad' => $cantidad,
            'justificacion' => $justificacion,
        ]);
    }

    // RF-021: una merma descuenta del lote, deja el movimiento con su saldo y el evento en la bitacora
    public function test_merma_descuenta_stock_y_registra_movimiento()
    {
        $this->actingAs($this->admin)->get('/ajustes/crear?lote_id=' . $this->lote->id)
            ->assertOk()
            ->assertSee('L-100');

        $this->ajustar($this->admin, Movimiento::TIPO_MERMA_ROTURA, 3, 'Caja dañada en bodega')
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('lotes', ['id' => $this->lote->id, 'stock_actual' => 7, 'estado' => Lote::ESTADO_ACTIVO]);

        $this->assertDatabaseHas('movimientos', [
            'lote_id' => $this->lote->id,
            'user_id' => $this->admin->id,
            'tipo' => Movimiento::TIPO_MERMA_ROTURA,
            'cantidad' => 3,
            'saldo' => 7,
            'observacion' => 'Caja dañada en bodega',
        ]);

        $this->assertDatabaseHas('bitacora', ['user_id' => $this->admin->id, 'accion' => 'ajuste_inventario']);
    }

    // RF-021: el ajuste de entrada suma y un lote agotado vuelve a activo
    public function test_ajuste_de_entrada_suma_stock()
    {
        $this->ajustar($this->admin, Movimiento::TIPO_AJUSTE_SALIDA, 10)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('lotes', ['id' => $this->lote->id, 'stock_actual' => 0, 'estado' => Lote::ESTADO_AGOTADO]);

        $this->ajustar($this->admin, Movimiento::TIPO_AJUSTE_ENTRADA, 4)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('lotes', ['id' => $this->lote->id, 'stock_actual' => 4, 'estado' => Lote::ESTADO_ACTIVO]);

        // El saldo del ultimo movimiento coincide con el stock del lote (RF-020)
        $ultimo = Movimiento::where('lote_id', $this->lote->id)->orderBy('id', 'desc')->first();
        $this->assertEquals(Movimiento::TIPO_AJUSTE_ENTRADA, $ultimo->tipo);
        $this->assertEquals($this->lote->fresh()->stock_actual, $ultimo->saldo);
    }

    // RF-021: sin justificacion no se registra nada
    public function test_ajuste_sin_justificacion_se_rechaza()
    {
        $this->ajustar($this->admin, Movimiento::TIPO_MERMA_VENCIMIENTO, 2, '')
            ->assertSessionHasErrors('justificacion');

        $this->assertDatabaseHas('lotes', ['id' => $this->lote->id, 'stock_actual' => 10]);
        $this->assertEquals(0, Movimiento::count());
        $this->assertDatabaseMissing('bitacora', ['accion' => 'ajuste_inventario']);
    }

    // RF-021: un ajuste que deja stock negativo se rechaza y el lote queda igual
    public function test_ajuste_que_deja_stock_negativo_se_rechaza()
    {
        $this->ajustar($this->admin, Movimiento::TIPO_AJUSTE_SALIDA, 11)
            ->assertSessionHasErrors('cantidad');

        $this->assertDatabaseHas('lotes', ['id' => $this->lote->id, 'stock_actual' => 10, 'estado' => Lote::ESTADO_ACTIVO]);
        $this->assertEquals(0, Movimiento::count());
        $this->assertDatabaseMissing('bitacora', ['accion' => 'ajuste_inventario']);
    }

    // RF-021: solo el administrador ajusta; el bodeguero no entra ni registra
    public function test_bodeguero_no_puede_ajustar()
    {
        $this->actingAs($this->bodega)->get('/ajustes/crear')->assertForbidden();

        $this->ajustar($this->bodega, Movimiento::TIPO_MERMA_ROTURA, 1)->assertForbidden();

        $this->assertDatabaseHas('lotes', ['id' => $this->lote->id, 'stock_actual' => 10]);
        $this->assertEquals(0, Movimiento::count());
    }

    // RF-020: admin y bodeguero ven el kardex; el vendedor no
    public function test_kardex_solo_admin_y_bodeguero()
    {
        $this->ajustar($this->admin, Movimiento::TIPO_MERMA_ROTURA, 2, 'Frasco quebrado');

        $this->actingAs($this->admin)->get('/kardex?lote_id=' . $this->lote->id)
            ->assertOk()
            ->assertSee('Merma por rotura')
            ->assertSee('Frasco quebrado');

        $this->actingAs($this->bodega)->get('/kardex')->assertOk();

        $vendedor = User::factory()->create(['rol' => User::ROL_VENDEDOR]);
        $this->actingAs($vendedor)->get('/kardex')->assertForbidden();
    }
}
