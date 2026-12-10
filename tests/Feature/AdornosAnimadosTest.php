<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Los postres del fondo y las espigas se mueven; el admin lo puede apagar en Apariencia. */
class AdornosAnimadosTest extends TestCase
{
    use RefreshDatabase;

    public function test_vienen_en_movimiento_y_el_admin_los_puede_detener_y_reactivar(): void
    {
        $this->withoutVite();
        $admin = Usuario::factory()->admin()->create();

        $html = $this->actingAs($admin)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('animation:f 6s', $html);          // postres
        $this->assertStringContainsString('animation:v 6s', $html);          // espigas
        $this->assertStringNotContainsString('prefers-reduced-motion:reduce', $html);   // no depende del ajuste de Windows

        $this->actingAs($admin)->get(route('apariencia.index'))->assertSee('Detener el movimiento');
        $this->actingAs($admin)->post(route('apariencia.animaciones'), ['animados' => 0])->assertRedirect(route('apariencia.index'));

        $html = $this->actingAs($admin)->get(route('dashboard'))->getContent();
        $this->assertStringNotContainsString('animation:f 6s', $html);
        $this->assertStringContainsString('--quieto:f 6s', $html);
        $this->actingAs($admin)->get(route('apariencia.index'))->assertSee('Activar el movimiento');

        $this->actingAs($admin)->post(route('apariencia.animaciones'), ['animados' => 1]);
        $this->assertStringContainsString('animation:f 6s', $this->actingAs($admin)->get(route('dashboard'))->getContent());
    }

    public function test_el_inicio_de_sesion_tambien_se_mueve(): void
    {
        $this->withoutVite();
        $this->assertStringContainsString('animation:f 6s', $this->get(route('login'))->getContent());
    }
}
