<?php

namespace Tests\Feature;

use App\Models\CierreCaja;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CierreCajaTest extends TestCase
{
    use RefreshDatabase;

    private $admin;
    private $vendedor;
    private $otroVendedor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['rol' => User::ROL_ADMIN]);
        $this->vendedor = User::factory()->create(['rol' => User::ROL_VENDEDOR]);
        $this->otroVendedor = User::factory()->create(['rol' => User::ROL_VENDEDOR]);
    }

    private function crearVenta($user, $medioPago, $total, $estado = Venta::ESTADO_PAGADA)
    {
        $neto = round($total / (1 + Venta::IVA));

        return Venta::create([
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
    }

    public function test_cierre_guarda_totales_por_medio_de_pago_y_asigna_las_ventas()
    {
        $v1 = $this->crearVenta($this->vendedor, 'efectivo', 1000);
        $v2 = $this->crearVenta($this->vendedor, 'efectivo', 2500);
        $v3 = $this->crearVenta($this->vendedor, 'debito', 3000);
        $v4 = $this->crearVenta($this->vendedor, 'credito', 4000);
        $v5 = $this->crearVenta($this->vendedor, 'transferencia', 5000);

        // Venta de otro vendedor: no entra
        $ajena = $this->crearVenta($this->otroVendedor, 'efectivo', 9000);

        $response = $this->actingAs($this->vendedor)->post(route('cierres.store'), [
            'efectivo_contado' => 3500,
        ]);

        $cierre = CierreCaja::first();
        $response->assertRedirect(route('cierres.show', $cierre));

        $this->assertEquals($this->vendedor->id, $cierre->user_id);
        $this->assertEquals(5, $cierre->cantidad_ventas);
        $this->assertEquals(3500, $cierre->total_efectivo);
        $this->assertEquals(3000, $cierre->total_debito);
        $this->assertEquals(4000, $cierre->total_credito);
        $this->assertEquals(5000, $cierre->total_transferencia);
        $this->assertEquals(15500, $cierre->total_general);
        $this->assertEquals(3500, $cierre->efectivo_contado);
        $this->assertEquals(0, $cierre->diferencia);

        foreach ([$v1, $v2, $v3, $v4, $v5] as $venta) {
            $this->assertEquals($cierre->id, $venta->fresh()->cierre_caja_id);
        }

        $this->assertNull($ajena->fresh()->cierre_caja_id);

        $this->assertDatabaseHas('bitacora', [
            'user_id' => $this->vendedor->id,
            'accion' => 'cierre_caja',
        ]);
    }

    public function test_cierre_con_diferencia_y_observacion_guarda_la_diferencia()
    {
        $this->crearVenta($this->vendedor, 'efectivo', 10000);

        $this->actingAs($this->vendedor)->post(route('cierres.store'), [
            'efectivo_contado' => 9500,
            'observacion' => 'Faltan 500 pesos',
        ]);

        $cierre = CierreCaja::first();
        $this->assertEquals(-500, $cierre->diferencia);
        $this->assertEquals('Faltante', $cierre->tipo_diferencia);
        $this->assertEquals('Faltan 500 pesos', $cierre->observacion);
    }

    public function test_ventas_anuladas_no_suman_ni_se_asignan_al_cierre()
    {
        $this->crearVenta($this->vendedor, 'efectivo', 2000);
        $anulada = $this->crearVenta($this->vendedor, 'efectivo', 7000, Venta::ESTADO_ANULADA);

        $this->actingAs($this->vendedor)->post(route('cierres.store'), [
            'efectivo_contado' => 2000,
        ]);

        $cierre = CierreCaja::first();
        $this->assertEquals(1, $cierre->cantidad_ventas);
        $this->assertEquals(2000, $cierre->total_efectivo);
        $this->assertEquals(2000, $cierre->total_general);
        $this->assertNull($anulada->fresh()->cierre_caja_id);
    }

    public function test_ventas_ya_cerradas_no_entran_en_otro_cierre()
    {
        $this->crearVenta($this->vendedor, 'efectivo', 1000);

        $this->actingAs($this->vendedor)->post(route('cierres.store'), ['efectivo_contado' => 1000]);

        // Sin ventas nuevas no se puede cerrar
        $this->actingAs($this->vendedor)->post(route('cierres.store'), ['efectivo_contado' => 0])
            ->assertRedirect(route('cierres.create'))
            ->assertSessionHas('error');

        $this->assertEquals(1, CierreCaja::count());

        // Una venta nueva entra sola en el segundo cierre
        $nueva = $this->crearVenta($this->vendedor, 'debito', 4000);

        $this->actingAs($this->vendedor)->post(route('cierres.store'), ['efectivo_contado' => 0]);

        $segundo = CierreCaja::orderBy('id', 'desc')->first();
        $this->assertEquals(2, CierreCaja::count());
        $this->assertEquals(1, $segundo->cantidad_ventas);
        $this->assertEquals(4000, $segundo->total_general);
        $this->assertEquals($segundo->id, $nueva->fresh()->cierre_caja_id);
    }

    public function test_diferencia_sin_observacion_da_error_y_no_cierra()
    {
        $venta = $this->crearVenta($this->vendedor, 'efectivo', 5000);

        $this->actingAs($this->vendedor)->post(route('cierres.store'), [
            'efectivo_contado' => 5200,
            'observacion' => '   ',
        ])->assertSessionHasErrors('observacion');

        $this->assertEquals(0, CierreCaja::count());
        $this->assertNull($venta->fresh()->cierre_caja_id);
    }

    public function test_efectivo_contado_es_obligatorio_y_entero()
    {
        $this->crearVenta($this->vendedor, 'efectivo', 5000);

        $this->actingAs($this->vendedor)->post(route('cierres.store'), [])
            ->assertSessionHasErrors('efectivo_contado');

        $this->actingAs($this->vendedor)->post(route('cierres.store'), ['efectivo_contado' => '100.5'])
            ->assertSessionHasErrors('efectivo_contado');

        $this->actingAs($this->vendedor)->post(route('cierres.store'), ['efectivo_contado' => -1])
            ->assertSessionHasErrors('efectivo_contado');

        $this->assertEquals(0, CierreCaja::count());
    }

    public function test_anular_venta_despues_del_cierre_no_cambia_el_cierre()
    {
        $venta = $this->crearVenta($this->vendedor, 'debito', 3000);

        $this->actingAs($this->vendedor)->post(route('cierres.store'), ['efectivo_contado' => 0]);
        $cierre = CierreCaja::first();

        // Se anula directamente: la anulacion completa ya tiene su propia prueba
        $venta->update(['estado' => Venta::ESTADO_ANULADA, 'motivo_anulacion' => 'Error de cobro']);

        $cierre->refresh();
        $this->assertEquals(3000, $cierre->total_debito);
        $this->assertEquals(3000, $cierre->total_general);

        $this->actingAs($this->admin)->get(route('cierres.show', $cierre))
            ->assertOk()
            ->assertSee('Anulada después del cierre');
    }

    public function test_vendedor_ve_solo_sus_cierres()
    {
        $this->crearVenta($this->otroVendedor, 'efectivo', 1000);
        $this->actingAs($this->otroVendedor)->post(route('cierres.store'), ['efectivo_contado' => 1000]);
        $ajeno = CierreCaja::first();

        $this->crearVenta($this->vendedor, 'efectivo', 2000);
        $this->actingAs($this->vendedor)->post(route('cierres.store'), ['efectivo_contado' => 2000]);
        $propio = CierreCaja::where('user_id', $this->vendedor->id)->first();

        // Aunque intente filtrar por otro usuario, el listado solo trae los suyos
        $response = $this->actingAs($this->vendedor)->get(route('cierres.index', ['user_id' => $this->otroVendedor->id]));
        $response->assertOk();
        $this->assertEquals([$propio->id], $response->viewData('cierres')->pluck('id')->all());

        $this->actingAs($this->vendedor)->get(route('cierres.show', $ajeno))->assertForbidden();
        $this->actingAs($this->vendedor)->get(route('cierres.pdf', $ajeno))->assertForbidden();
        $this->actingAs($this->vendedor)->get(route('cierres.show', $propio))->assertOk();
    }

    public function test_admin_ve_todos_los_cierres_y_cierra_solo_sus_ventas()
    {
        $this->crearVenta($this->vendedor, 'efectivo', 1000);
        $this->actingAs($this->vendedor)->post(route('cierres.store'), ['efectivo_contado' => 1000]);

        $ventaVendedor = $this->crearVenta($this->vendedor, 'efectivo', 3000);
        $this->crearVenta($this->admin, 'credito', 8000);

        $this->actingAs($this->admin)->post(route('cierres.store'), ['efectivo_contado' => 0]);

        $cierreAdmin = CierreCaja::where('user_id', $this->admin->id)->first();
        $this->assertEquals(8000, $cierreAdmin->total_general);
        $this->assertNull($ventaVendedor->fresh()->cierre_caja_id);

        $response = $this->actingAs($this->admin)->get(route('cierres.index'));
        $this->assertEquals(2, $response->viewData('cierres')->total());

        $this->actingAs($this->admin)->get(route('cierres.pdf', CierreCaja::first()))->assertOk();
    }

    public function test_bodega_no_tiene_acceso_al_cierre_de_caja()
    {
        $bodega = User::factory()->create(['rol' => User::ROL_BODEGA]);

        $this->crearVenta($this->vendedor, 'efectivo', 1000);
        $this->actingAs($this->vendedor)->post(route('cierres.store'), ['efectivo_contado' => 1000]);
        $cierre = CierreCaja::first();

        $this->actingAs($bodega)->get(route('cierres.index'))->assertForbidden();
        $this->actingAs($bodega)->get(route('cierres.create'))->assertForbidden();
        $this->actingAs($bodega)->post(route('cierres.store'), ['efectivo_contado' => 0])->assertForbidden();
        $this->actingAs($bodega)->get(route('cierres.show', $cierre))->assertForbidden();
        $this->actingAs($bodega)->get(route('cierres.pdf', $cierre))->assertForbidden();
    }

    public function test_pantalla_cerrar_caja_muestra_totales_pendientes()
    {
        $this->crearVenta($this->vendedor, 'efectivo', 1500);
        $this->crearVenta($this->vendedor, 'transferencia', 2500);

        $response = $this->actingAs($this->vendedor)->get(route('cierres.create'));

        $response->assertOk()
            ->assertSee('Efectivo de las ventas, sin incluir el fondo inicial de caja')
            ->assertSee('$1.500', false)
            ->assertSee('$4.000', false);
    }
}
