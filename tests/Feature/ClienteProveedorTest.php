<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use App\Rules\Telefono;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClienteProveedorTest extends TestCase
{
    use RefreshDatabase;

    private $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['rol' => User::ROL_ADMIN]);
    }

    // RF-008: el RUT con digito verificador incorrecto no se guarda
    public function test_rut_con_digito_verificador_invalido()
    {
        $this->actingAs($this->admin)->post('/clientes', [
            'rut' => '12.345.678-9',
            'nombre' => 'Juan Pérez',
        ])->assertSessionHasErrors('rut');

        $this->actingAs($this->admin)->post('/proveedores', [
            'rut' => '76.123.456-1',
            'razon_social' => 'Droguería Sur',
            'tipo' => 'drogueria',
        ])->assertSessionHasErrors('rut');

        $this->assertDatabaseCount('clientes', 0);
        $this->assertDatabaseCount('proveedores', 0);
    }

    // RF-008: el telefono debe tener 9 digitos y no empezar con 0 ni 1
    public function test_telefono_invalido_no_se_guarda()
    {
        foreach (['12345', '9123456789', '012345678', '112345678', '+56 1 2345 6789'] as $telefono) {
            $this->actingAs($this->admin)->post('/clientes', [
                'rut' => '12.345.678-5',
                'nombre' => 'Juan Pérez',
                'telefono' => $telefono,
            ])->assertSessionHasErrors('telefono');
        }

        $this->actingAs($this->admin)->post('/proveedores', [
            'rut' => '76.123.456-0',
            'razon_social' => 'Droguería Sur',
            'tipo' => 'drogueria',
            'telefono' => '22345678',
        ])->assertSessionHasErrors('telefono');

        $this->assertDatabaseCount('clientes', 0);
        $this->assertDatabaseCount('proveedores', 0);
    }

    // RF-008: el celular valido se guarda con formato y el RUT se muestra con puntos
    public function test_telefono_se_guarda_con_formato_y_rut_con_puntos()
    {
        $this->actingAs($this->admin)->post('/clientes', [
            'rut' => '12.345.678-5',
            'nombre' => 'Juan Pérez',
            'telefono' => '56912345678',
        ])->assertRedirect('/clientes')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('clientes', [
            'rut' => '12345678-5',
            'telefono' => '+56 9 1234 5678',
        ]);

        $this->assertEquals('12.345.678-5', Cliente::first()->rut_formateado);

        $this->actingAs($this->admin)->get('/clientes')
            ->assertOk()
            ->assertSee('12.345.678-5');
    }

    // RF-008: el telefono fijo tambien se acepta, con o sin 56
    public function test_telefono_fijo_se_guarda_con_formato()
    {
        $this->actingAs($this->admin)->post('/proveedores', [
            'rut' => '76.123.456-0',
            'razon_social' => 'Droguería Sur',
            'tipo' => 'drogueria',
            'telefono' => '227654321',
        ])->assertRedirect('/proveedores')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('proveedores', ['rut' => '76123456-0', 'telefono' => '+56 2 2765 4321']);

        $this->actingAs($this->admin)->post('/clientes', [
            'rut' => '12.345.678-5',
            'nombre' => 'Juan Pérez',
            'telefono' => '+56 41 223 4455',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('clientes', ['rut' => '12345678-5', 'telefono' => '+56 41 223 4455']);
    }

    // RF-008: los fijos de regiones llevan codigo de area de 2 digitos
    public function test_telefono_fijo_de_regiones_con_codigo_de_area()
    {
        $this->actingAs($this->admin)->post('/clientes', [
            'rut' => '12.345.678-5',
            'nombre' => 'Juan Pérez',
            'telefono' => '412234455',
        ])->assertRedirect('/clientes')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('clientes', ['rut' => '12345678-5', 'telefono' => '+56 41 223 4455']);

        // Escrito con otra separacion queda con el formato correcto
        $this->assertEquals('+56 55 245 6677', Telefono::normalizar('+56 5 5245 6677'));
    }

    // RF-005: nombres de personas con tildes, ñ, ü, apostrofo, guion y punto
    public function test_nombre_con_tildes_apostrofo_y_guion_se_acepta()
    {
        $this->actingAs($this->admin)->post('/clientes', [
            'rut' => '12.345.678-5',
            'nombre' => "María José Núñez O'Higgins-Pérez",
        ])->assertRedirect('/clientes')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('clientes', ['nombre' => "María José Núñez O'Higgins-Pérez"]);
    }

    // RF-005: nombres de personas sin numeros ni otros simbolos
    public function test_nombre_con_numeros_no_se_guarda()
    {
        foreach (['Juan123', 'Juan @ Pérez'] as $nombre) {
            $this->actingAs($this->admin)->post('/clientes', [
                'rut' => '12.345.678-5',
                'nombre' => $nombre,
            ])->assertSessionHasErrors('nombre');
        }

        $this->assertDatabaseCount('clientes', 0);
    }

    // RF-008: el RUT duplicado se informa con un mensaje claro bajo el campo
    public function test_rut_duplicado_muestra_el_error_bajo_el_campo()
    {
        $this->actingAs($this->admin)->post('/clientes', [
            'rut' => '12.345.678-5',
            'nombre' => 'Juan Pérez',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)
            ->from('/clientes/crear')
            ->post('/clientes', [
                'rut' => '12.345.678-5',
                'nombre' => 'Pedro Soto',
            ])
            ->assertRedirect('/clientes/crear')
            ->assertSessionHasErrors(['rut' => 'Ya existe un cliente con este RUT.']);

        // Al volver al formulario el mensaje queda bajo el campo, con invalid-feedback
        $this->actingAs($this->admin)
            ->from('/clientes/crear')
            ->followingRedirects()
            ->post('/clientes', [
                'rut' => '12.345.678-5',
                'nombre' => 'Pedro Soto',
            ])
            ->assertOk()
            ->assertSee('is-invalid', false)
            ->assertSee('<div class="invalid-feedback d-block">Ya existe un cliente con este RUT.</div>', false);

        $this->assertDatabaseCount('clientes', 1);
    }

    // RF-008: el telefono invalido tambien se muestra bajo su campo
    public function test_telefono_invalido_muestra_el_error_bajo_el_campo()
    {
        $this->actingAs($this->admin)
            ->from('/proveedores/crear')
            ->followingRedirects()
            ->post('/proveedores', [
                'rut' => '76.123.456-0',
                'razon_social' => 'Droguería Sur',
                'tipo' => 'drogueria',
                'telefono' => '123',
            ])
            ->assertOk()
            ->assertSee('is-invalid', false)
            ->assertSee('<div class="invalid-feedback d-block">El teléfono debe tener 9 dígitos', false);

        $this->assertDatabaseCount('proveedores', 0);
    }
}
