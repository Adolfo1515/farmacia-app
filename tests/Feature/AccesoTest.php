<?php

namespace Tests\Feature;

use App\Models\Bitacora;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccesoTest extends TestCase
{
    use RefreshDatabase;

    // RF-001: credenciales validas entran al panel; el vendedor entra directo a la pantalla de venta
    public function test_login_correcto_entra_segun_rol()
    {
        $destinos = [
            'admin' => '/panel',
            'bodega' => '/panel',
            'vendedor' => '/ventas/crear',
        ];

        foreach ($destinos as $rol => $destino) {
            $usuario = User::factory()->create(['rol' => $rol, 'password' => '12345678']);

            $this->post('/login', ['email' => $usuario->email, 'password' => '12345678'])
                ->assertRedirect($destino);

            $this->assertAuthenticatedAs($usuario);
            $this->assertDatabaseHas('bitacora', ['user_id' => $usuario->id, 'accion' => 'login']);

            $this->post('/logout');
        }
    }

    // RF-001 y RF-004: credenciales invalidas muestran error y quedan en la bitacora
    public function test_login_fallido_muestra_error_y_registra_bitacora()
    {
        $usuario = User::factory()->create(['password' => '12345678']);

        $this->from('/login')
            ->post('/login', ['email' => $usuario->email, 'password' => 'otra-clave'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('bitacora', ['user_id' => $usuario->id, 'accion' => 'login_fallido']);
    }

    // RF-002: un usuario desactivado no puede entrar
    public function test_usuario_desactivado_no_puede_entrar()
    {
        $usuario = User::factory()->create(['password' => '12345678', 'estado' => false]);

        $this->post('/login', ['email' => $usuario->email, 'password' => '12345678'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    // RF-002: si lo desactivan con la sesion abierta, se le saca en la siguiente peticion
    public function test_usuario_desactivado_con_sesion_abierta_es_expulsado()
    {
        $usuario = User::factory()->create(['estado' => false]);

        $this->actingAs($usuario)->get('/panel')->assertRedirect('/login');
        $this->assertGuest();
    }

    // RF-001: sin sesion se exige iniciar sesion
    public function test_sin_sesion_redirige_al_login()
    {
        $this->get('/panel')->assertRedirect('/login');
    }

    // RF-003: un vendedor no entra por URL a administracion
    public function test_vendedor_recibe_403_en_rutas_de_administracion()
    {
        $vendedor = User::factory()->create(['rol' => 'vendedor']);

        $this->actingAs($vendedor)->get('/usuarios')->assertForbidden();
        $this->actingAs($vendedor)->get('/usuarios/crear')->assertForbidden();
        $this->actingAs($vendedor)->get('/bitacora')->assertForbidden();
    }

    // RF-003: el menu muestra solo lo autorizado
    public function test_menu_segun_rol()
    {
        $admin = User::factory()->create(['rol' => 'admin']);
        $bodega = User::factory()->create(['rol' => 'bodega']);

        $this->actingAs($admin)->get('/panel')->assertOk()->assertSee('Usuarios')->assertSee('Bitácora');
        $this->actingAs($bodega)->get('/panel')->assertOk()->assertDontSee('Bitácora');
    }

    // RF-002 y RF-004: el admin crea un usuario y luego ese usuario puede entrar
    public function test_admin_crea_usuario_que_puede_iniciar_sesion()
    {
        $admin = User::factory()->create(['rol' => 'admin']);

        $this->actingAs($admin)->post('/usuarios', [
            'name' => 'Nuevo Vendedor',
            'email' => 'Nuevo@LasTorres.cl',
            'rol' => 'vendedor',
            'password' => 'clave1234',
            'password_confirmation' => 'clave1234',
        ])->assertRedirect('/usuarios');

        $this->assertDatabaseHas('users', ['email' => 'nuevo@lastorres.cl', 'rol' => 'vendedor', 'estado' => 1]);
        $this->assertDatabaseHas('bitacora', ['user_id' => $admin->id, 'accion' => 'usuario_creado']);

        $this->post('/logout');
        $this->post('/login', ['email' => 'nuevo@lastorres.cl', 'password' => 'clave1234'])
            ->assertRedirect('/ventas/crear');
    }

    // RF-002: el correo debe ser unico
    public function test_correo_repetido_se_rechaza()
    {
        $admin = User::factory()->create(['rol' => 'admin']);
        User::factory()->create(['email' => 'repetido@lastorres.cl']);

        $this->actingAs($admin)->post('/usuarios', [
            'name' => 'Otro',
            'email' => 'repetido@lastorres.cl',
            'rol' => 'bodega',
            'password' => 'clave1234',
            'password_confirmation' => 'clave1234',
        ])->assertSessionHasErrors('email');
    }

    // RF-004: el cambio de rol queda en la bitacora
    public function test_cambio_de_rol_queda_en_bitacora()
    {
        $admin = User::factory()->create(['rol' => 'admin']);
        $usuario = User::factory()->create(['rol' => 'vendedor']);

        $this->actingAs($admin)->put('/usuarios/' . $usuario->id, [
            'name' => $usuario->name,
            'email' => $usuario->email,
            'rol' => 'bodega',
        ])->assertRedirect('/usuarios');

        $this->assertEquals('bodega', $usuario->fresh()->rol);
        $this->assertDatabaseHas('bitacora', ['accion' => 'cambio_rol', 'user_id' => $admin->id]);
        $this->assertDatabaseMissing('bitacora', ['accion' => 'usuario_editado']);
    }

    // RF-002: desactivar no elimina y conserva su historial
    public function test_desactivar_usuario_no_lo_elimina()
    {
        $admin = User::factory()->create(['rol' => 'admin']);
        $usuario = User::factory()->create();
        Bitacora::registrar('login', 'Ingreso', $usuario->id);

        $this->actingAs($admin)->patch('/usuarios/' . $usuario->id . '/estado')
            ->assertRedirect('/usuarios');

        $this->assertDatabaseHas('users', ['id' => $usuario->id, 'estado' => 0]);
        $this->assertDatabaseHas('bitacora', ['user_id' => $usuario->id, 'accion' => 'login']);
        $this->assertDatabaseHas('bitacora', ['accion' => 'usuario_estado']);
    }

    // El admin no puede desactivarse ni quitarse el rol a si mismo
    public function test_admin_no_puede_desactivarse_ni_quitarse_el_rol()
    {
        $admin = User::factory()->create(['rol' => 'admin']);

        $this->actingAs($admin)->patch('/usuarios/' . $admin->id . '/estado');
        $this->assertTrue($admin->fresh()->estado);

        $this->actingAs($admin)->put('/usuarios/' . $admin->id, [
            'name' => $admin->name,
            'email' => $admin->email,
            'rol' => 'vendedor',
        ]);
        $this->assertEquals('admin', $admin->fresh()->rol);
    }

    // RF-004: la bitacora es visible para el admin y no tiene rutas de edicion ni borrado
    public function test_bitacora_es_de_solo_lectura()
    {
        $admin = User::factory()->create(['rol' => 'admin']);
        Bitacora::registrar('login_fallido', 'Correo: prueba@lastorres.cl');

        $this->actingAs($admin)->get('/bitacora')->assertOk()->assertSee('Correo: prueba@lastorres.cl');

        $this->actingAs($admin)->delete('/bitacora/1')->assertNotFound();
        $this->actingAs($admin)->put('/bitacora/1')->assertNotFound();
    }
    // Las pantallas del administrador cargan sin errores
    public function test_pantallas_de_administracion_cargan()
    {
        $admin = User::factory()->create(['rol' => 'admin']);
        $otro = User::factory()->create();

        $this->get('/login')->assertOk()->assertSee('Iniciar sesión');

        $this->actingAs($admin)->get('/usuarios')->assertOk()->assertSee($otro->email);
        $this->actingAs($admin)->get('/usuarios/crear')->assertOk();
        $this->actingAs($admin)->get('/usuarios/' . $otro->id . '/editar')->assertOk()->assertSee($otro->name);
    }
}
