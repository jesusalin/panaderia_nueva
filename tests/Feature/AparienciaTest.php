<?php

namespace Tests\Feature;

use App\Models\ActividadUsuario;
use App\Models\Configuracion;
use App\Models\Usuario;
use App\Support\Marca;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Administración › Apariencia: el admin cambia el logo sin tocar el código. */
class AparienciaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        Marca::olvidar();
    }

    public function test_sin_logo_subido_se_usa_el_original_en_menu_y_login(): void
    {
        $admin = Usuario::factory()->admin()->create();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('img/logo-muruwasi.jpg', false);
        auth()->logout();
        $this->get(route('login'))->assertOk()->assertSee('img/logo-muruwasi.jpg', false);
    }

    public function test_el_admin_sube_un_logo_y_sale_en_todo_el_sistema(): void
    {
        $admin = Usuario::factory()->admin()->create();
        $this->actingAs($admin)->get(route('apariencia.index'))->assertOk()->assertSee('Logo original');

        $this->actingAs($admin)->post(route('apariencia.logo.guardar'), [
            'logo' => UploadedFile::fake()->image('logo.png', 300, 300),
        ])->assertRedirect(route('apariencia.index'))->assertSessionHas('success');

        $logo = Configuracion::obtener(Marca::CLAVE);
        Storage::disk('public')->assertExists($logo['ruta']);
        Marca::olvidar();

        // Sale en el menú (con su versión, para que el navegador no muestre el anterior) y en el login
        $this->actingAs($admin)->get(route('dashboard'))->assertSee(route('marca.logo', ['v' => $logo['v']]), false)
            ->assertDontSee('img/logo-muruwasi.jpg', false);
        Marca::olvidar();
        auth()->logout();
        $this->get(route('login'))->assertSee(route('marca.logo', ['v' => $logo['v']]), false);

        // La imagen se entrega sin iniciar sesión (el login la necesita)
        Marca::olvidar();
        $this->get(route('marca.logo'))->assertOk();

        $this->assertTrue(ActividadUsuario::where('descripcion', 'Cambió el logo de la panadería')->exists());
    }

    public function test_al_cambiarlo_otra_vez_se_borra_el_anterior_y_se_puede_volver_al_original(): void
    {
        $admin = Usuario::factory()->admin()->create();
        $this->actingAs($admin)->post(route('apariencia.logo.guardar'), ['logo' => UploadedFile::fake()->image('a.png', 200, 200)]);
        $primero = Configuracion::obtener(Marca::CLAVE)['ruta'];
        Marca::olvidar();

        $this->actingAs($admin)->post(route('apariencia.logo.guardar'), ['logo' => UploadedFile::fake()->image('b.jpg', 200, 200)]);
        $segundo = Configuracion::obtener(Marca::CLAVE)['ruta'];
        Storage::disk('public')->assertMissing($primero);
        Storage::disk('public')->assertExists($segundo);
        Marca::olvidar();

        $this->actingAs($admin)->delete(route('apariencia.logo.quitar'))->assertRedirect(route('apariencia.index'));
        Storage::disk('public')->assertMissing($segundo);
        $this->assertNull(Configuracion::obtener(Marca::CLAVE));
        Marca::olvidar();
        $this->get(route('marca.logo'))->assertRedirect(asset(Marca::LOGO_ORIGINAL));
    }

    public function test_solo_acepta_imagenes_y_no_muy_pequenas(): void
    {
        $admin = Usuario::factory()->admin()->create();
        $this->actingAs($admin)->post(route('apariencia.logo.guardar'), ['logo' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('logo');
        $this->actingAs($admin)->post(route('apariencia.logo.guardar'), ['logo' => UploadedFile::fake()->image('mini.png', 20, 20)])
            ->assertSessionHasErrors('logo');
        $this->actingAs($admin)->post(route('apariencia.logo.guardar'), ['logo' => UploadedFile::fake()->image('pesado.png', 300, 300)->size(3000)])
            ->assertSessionHasErrors('logo');
        $this->assertNull(Configuracion::obtener(Marca::CLAVE));
    }

    public function test_un_usuario_normal_no_puede_cambiar_el_logo(): void
    {
        $u = Usuario::factory()->create();
        $this->actingAs($u)->get(route('apariencia.index'))->assertForbidden();
        $this->actingAs($u)->post(route('apariencia.logo.guardar'), ['logo' => UploadedFile::fake()->image('x.png', 200, 200)])->assertForbidden();
        $this->assertNull(Configuracion::obtener(Marca::CLAVE));
    }
}
