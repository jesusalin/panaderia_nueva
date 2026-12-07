<?php

namespace Tests\Feature;

use App\Models\PermisoUsuario;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Saludo según la hora, resumen del día en el inicio y páginas de error con el diseño del sistema. */
class DisenoPanaderiaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_el_inicio_saluda_segun_la_hora_con_el_primer_nombre(): void
    {
        $admin = Usuario::factory()->admin()->create(['nombre' => 'Elena Vargas', 'apodo' => 'Administración']);

        Carbon::setTestNow(Carbon::today()->setTime(8, 0));
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Buenos días, Elena');

        Carbon::setTestNow(Carbon::today()->setTime(15, 0));
        $this->actingAs($admin)->get(route('dashboard'))->assertSee('Buenas tardes, Elena');

        Carbon::setTestNow(Carbon::today()->setTime(21, 0));
        $this->actingAs($admin)->get(route('dashboard'))->assertSee('Buenas noches, Elena');
    }

    public function test_el_resumen_del_dia_solo_muestra_lo_que_el_usuario_puede_ver(): void
    {
        $admin = Usuario::factory()->admin()->create();
        $this->actingAs($admin)->get(route('dashboard'))->assertSee('Vendido hoy');

        // Un usuario sin el módulo de ventas no ve cuánto se vendió
        $almacen = Usuario::factory()->create();
        PermisoUsuario::create(['id_usuario' => $almacen->id, 'modulo' => 'inventario.materia_prima']);
        $this->actingAs($almacen)->get(route('dashboard'))->assertOk()->assertDontSee('Vendido hoy');
    }

    public function test_el_login_saluda_segun_la_hora(): void
    {
        Carbon::setTestNow(Carbon::today()->setTime(9, 0));
        $this->get(route('login'))->assertOk()->assertSee('Buenos días');
    }

    public function test_las_paginas_de_error_usan_el_diseno_del_sistema(): void
    {
        $this->get('/esta-pagina-no-existe')->assertNotFound()
            ->assertSee('No encontramos esta página')->assertSee('Ir al inicio');

        $u = Usuario::factory()->create(); // sin permisos
        $this->actingAs($u)->get(route('usuarios.index'))->assertForbidden()
            ->assertSee('No tienes permiso para esta pantalla');
    }
}
