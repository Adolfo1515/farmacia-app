<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class RespaldoTest extends TestCase
{
    use RefreshDatabase;

    const ARCHIVO = 'respaldo_farmacia_app_2026-12-08_21-00-00.sql.gz';

    private $admin;
    private $vendedor;
    private $bodega;
    private $ruta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['rol' => User::ROL_ADMIN]);
        $this->vendedor = User::factory()->create(['rol' => User::ROL_VENDEDOR]);
        $this->bodega = User::factory()->create(['rol' => User::ROL_BODEGA]);

        // Carpeta propia de las pruebas, para no tocar los respaldos reales
        $this->ruta = storage_path('framework/testing/respaldos');
        File::deleteDirectory($this->ruta);
        File::ensureDirectoryExists($this->ruta);

        config(['farmacia.respaldo_ruta' => $this->ruta]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->ruta);
        File::delete(storage_path('framework/testing/secreto.txt'));

        parent::tearDown();
    }

    private function crearArchivoPrueba()
    {
        file_put_contents($this->ruta . '/' . self::ARCHIVO, gzencode('-- respaldo de prueba'));
    }

    // RF-024: solo el administrador entra a los respaldos
    public function test_bodega_y_vendedor_no_acceden_a_respaldos()
    {
        $this->crearArchivoPrueba();

        foreach ([$this->bodega, $this->vendedor] as $usuario) {
            $this->actingAs($usuario)->get(route('respaldos.index'))->assertForbidden();
            $this->actingAs($usuario)->post(route('respaldos.store'))->assertForbidden();
            $this->actingAs($usuario)->get(route('respaldos.descargar', self::ARCHIVO))->assertForbidden();
        }
    }

    // RF-024: el listado muestra los respaldos de la carpeta configurada
    public function test_admin_ve_el_listado_de_respaldos()
    {
        $this->crearArchivoPrueba();

        $this->actingAs($this->admin)
            ->get(route('respaldos.index'))
            ->assertOk()
            ->assertSee(self::ARCHIVO)
            ->assertSee('Generar respaldo ahora');
    }

    // RF-024: la descarga entrega el archivo y queda en la bitacora
    public function test_admin_descarga_un_respaldo_y_queda_en_bitacora()
    {
        $this->crearArchivoPrueba();

        $this->actingAs($this->admin)
            ->get(route('respaldos.descargar', self::ARCHIVO))
            ->assertOk()
            ->assertDownload(self::ARCHIVO);

        $this->assertDatabaseHas('bitacora', [
            'user_id' => $this->admin->id,
            'accion' => 'respaldo_descargado',
            'descripcion' => 'Descarga de ' . self::ARCHIVO,
        ]);
    }

    // Con una ruta de mysqldump invalida el comando informa el error y no deja archivos
    public function test_comando_con_mysqldump_invalido_informa_error_y_no_crea_archivo()
    {
        config(['farmacia.mysqldump' => 'C:/no/existe/mysqldump.exe']);

        $codigo = Artisan::call('respaldo:crear');
        $salida = Artisan::output();

        $this->assertSame(1, $codigo);
        $this->assertStringContainsString('No se encontró mysqldump', $salida);
        $this->assertStringContainsString('C:\wamp64\bin\mysql\\', $salida);

        $this->assertCount(0, File::files($this->ruta));
        $this->assertDatabaseMissing('bitacora', ['accion' => 'respaldo_creado']);
    }

    // El boton manual muestra el error del comando y no crea archivo
    public function test_boton_manual_con_mysqldump_invalido_muestra_error()
    {
        config(['farmacia.mysqldump' => 'C:/no/existe/mysqldump.exe']);

        $this->actingAs($this->admin)
            ->post(route('respaldos.store'))
            ->assertRedirect(route('respaldos.index'))
            ->assertSessionHas('error');

        $this->assertCount(0, File::files($this->ruta));
    }

    // No se puede descargar un archivo fuera de la carpeta de respaldos
    public function test_no_se_descarga_un_archivo_fuera_de_la_carpeta()
    {
        file_put_contents(storage_path('framework/testing/secreto.txt'), 'secreto');

        $this->actingAs($this->admin)->get('/respaldos/..%2Fsecreto.txt/descargar')->assertNotFound();
        $this->actingAs($this->admin)->get('/respaldos/..%2F..%2F..%2F.env/descargar')->assertNotFound();
        $this->actingAs($this->admin)->get('/respaldos/..%5Csecreto.txt/descargar')->assertNotFound();
        $this->actingAs($this->admin)->get('/respaldos/respaldo_no_existe.sql.gz/descargar')->assertNotFound();

        $this->assertDatabaseMissing('bitacora', ['accion' => 'respaldo_descargado']);
    }
}
