<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * MODULOS_APAGADOS: un módulo apagado no se borra, pero no se ve ni se entra (404).
 */
class ModulosApagadosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function admin(): Usuario
    {
        return Usuario::factory()->admin()->create();
    }

    public function test_ventas_apagado_no_se_ve_ni_se_entra(): void
    {
        config(['inventario.modulos_apagados' => ['ventas']]);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/ventas')->assertNotFound();
        $this->actingAs($admin)->get('/ventas/create')->assertNotFound();

        $html = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();
        $this->assertStringNotContainsString('data-menu-id="ventas"', $html);
        $this->assertStringContainsString('data-menu-id="compras"', $html);
        $this->assertStringContainsString('data-menu-id="sub-comercial"', $html);
        $this->assertStringContainsString('data-menu-id="sub-inventario"', $html);
    }

    public function test_apagar_solo_una_pantalla_no_apaga_el_modulo_entero(): void
    {
        config(['inventario.modulos_apagados' => ['reportes.ventas']]);

        $this->assertTrue(Usuario::moduloApagado('reportes.ventas'));
        $this->assertFalse(Usuario::moduloApagado('reportes.compras'));
        $this->assertFalse(Usuario::moduloApagado('ventas'));
    }

    public function test_sin_modulos_apagados_ventas_funciona(): void
    {
        config(['inventario.modulos_apagados' => []]);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/ventas')->assertOk();
        $html = $this->actingAs($admin)->get('/dashboard')->getContent();
        $this->assertStringContainsString('data-menu-id="ventas"', $html);
    }
}
