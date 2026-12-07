<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Laboratorio;
use App\Models\Lote;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductoTest extends TestCase
{
    use RefreshDatabase;

    private $admin;
    private $categoria;
    private $laboratorio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['rol' => User::ROL_ADMIN]);

        $this->categoria = Categoria::create(['nombre' => 'Analgésicos']);
        $this->laboratorio = Laboratorio::create(['nombre' => 'Laboratorio Chile']);

        $otraCategoria = Categoria::create(['nombre' => 'Antibióticos']);
        $otroLaboratorio = Laboratorio::create(['nombre' => 'Recalcine']);

        Producto::create([
            'categoria_id' => $this->categoria->id,
            'laboratorio_id' => $this->laboratorio->id,
            'codigo' => 'MED-1',
            'codigo_barra' => '7800000000001',
            'nombre' => 'Kitadol',
            'principio_activo' => 'Paracetamol',
            'condicion_venta' => Producto::CONDICION_DIRECTA,
            'costo_neto' => 800,
            'precio_venta' => 1500,
            'stock_minimo' => 5,
            'estado' => true,
        ]);

        Producto::create([
            'categoria_id' => $otraCategoria->id,
            'laboratorio_id' => $otroLaboratorio->id,
            'codigo' => 'MED-2',
            'codigo_barra' => '7800000000002',
            'nombre' => 'Amoval',
            'principio_activo' => 'Amoxicilina',
            'condicion_venta' => Producto::CONDICION_RECETA_RETENIDA,
            'costo_neto' => 2000,
            'precio_venta' => 3500,
            'stock_minimo' => 5,
            'estado' => true,
        ]);
    }

    private function datosProducto($cambios = [])
    {
        return array_merge([
            'codigo' => 'MED-3',
            'codigo_barra' => '7800000000003',
            'nombre' => 'Ibuprofeno 400 mg',
            'principio_activo' => 'Ibuprofeno',
            'categoria_id' => $this->categoria->id,
            'laboratorio_id' => $this->laboratorio->id,
            'condicion_venta' => Producto::CONDICION_DIRECTA,
            'costo_neto' => 1000,
            'precio_venta' => 1800,
            'stock_minimo' => 10,
        ], $cambios);
    }

    // RF-007: un solo campo busca por laboratorio, familia, condicion, SKU y codigo de barras
    public function test_catalogo_busca_en_un_solo_campo()
    {
        $casos = [
            'Recalcine' => 'Amoval',
            'Antibió' => 'Amoval',
            'retenida' => 'Amoval',
            'MED-1' => 'Kitadol',
            '000000001' => 'Kitadol',
            'Analgés' => 'Kitadol',
        ];

        foreach ($casos as $texto => $esperado) {
            $otro = $esperado == 'Kitadol' ? 'Amoval' : 'Kitadol';

            $this->actingAs($this->admin)->get('/productos?buscar=' . urlencode($texto))
                ->assertOk()
                ->assertSee($esperado)
                ->assertDontSee($otro);
        }
    }

    // RF-007: el buscador usa el mismo criterio que el catalogo
    public function test_buscador_usa_el_mismo_criterio()
    {
        $this->actingAs($this->admin)->get('/productos/buscar?buscar=Recalcine')
            ->assertOk()
            ->assertSee('7800000000002')
            ->assertDontSee('7800000000001');

        // Se compara por codigo de barras porque el placeholder del campo menciona nombres de ejemplo
        $this->actingAs($this->admin)->get('/productos/buscar?buscar=' . urlencode('Venta directa'))
            ->assertOk()
            ->assertSee('7800000000001')
            ->assertDontSee('7800000000002');
    }

    // RF-006: el precio de venta no puede ser menor que el costo
    public function test_precio_menor_que_costo_no_se_guarda()
    {
        $this->actingAs($this->admin)->post('/productos', $this->datosProducto(['costo_neto' => 2000, 'precio_venta' => 1500]))
            ->assertSessionHasErrors('precio_venta');

        $this->assertDatabaseMissing('productos', ['codigo' => 'MED-3']);

        // Igual al costo si se acepta
        $this->actingAs($this->admin)->post('/productos', $this->datosProducto(['costo_neto' => 1500, 'precio_venta' => 1500]))
            ->assertRedirect('/productos')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('productos', ['codigo' => 'MED-3']);
    }

    // RF-006: al editar tambien se valida precio contra costo
    public function test_editar_con_precio_menor_que_costo_no_se_guarda()
    {
        $producto = Producto::where('codigo', 'MED-1')->first();

        $this->actingAs($this->admin)->put('/productos/' . $producto->id, $this->datosProducto([
            'codigo' => 'MED-1',
            'codigo_barra' => '7800000000001',
            'costo_neto' => 900,
            'precio_venta' => 800,
        ]))->assertSessionHasErrors('precio_venta');

        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'precio_venta' => 1500]);
    }

    // RF-006: limites superiores de costo, precio y stock minimo
    public function test_limites_de_costo_precio_y_stock_minimo()
    {
        $this->actingAs($this->admin)->post('/productos', $this->datosProducto([
            'costo_neto' => 10000000,
            'precio_venta' => 10000000,
            'stock_minimo' => 100001,
        ]))->assertSessionHasErrors(['costo_neto', 'precio_venta', 'stock_minimo']);

        $this->assertDatabaseMissing('productos', ['codigo' => 'MED-3']);

        $this->actingAs($this->admin)->post('/productos', $this->datosProducto([
            'costo_neto' => 9999999,
            'precio_venta' => 9999999,
            'stock_minimo' => 100000,
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('productos', ['codigo' => 'MED-3']);
    }

    // RF-012: el panel muestra el stock en cuarentena y el lote en su bloque
    public function test_panel_muestra_cuarentena_en_stock_critico()
    {
        $producto = Producto::where('codigo', 'MED-1')->first();

        Lote::create([
            'producto_id' => $producto->id,
            'numero_lote' => 'L-CUAR',
            'fecha_vencimiento' => now()->addDays(200)->toDateString(),
            'cantidad_inicial' => 20,
            'stock_actual' => 20,
            'costo_unitario' => 800,
            'estado' => Lote::ESTADO_CUARENTENA,
        ]);

        $this->actingAs($this->admin)->get('/panel')
            ->assertOk()
            ->assertSee('Medicamentos con lotes en cuarentena')
            ->assertSee('L-CUAR')
            ->assertSee('Sin stock')
            ->assertSee('En cuarentena');
    }
}
