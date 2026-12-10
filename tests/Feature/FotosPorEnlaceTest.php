<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Configuracion;
use App\Models\Producto;
use App\Models\Usuario;
use App\Support\Marca;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Poner una foto pegando su enlace (productos, logo y foto de perfil) y las fotos de ejemplo. */
class FotosPorEnlaceTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        Marca::olvidar();
        $this->admin = Usuario::factory()->admin()->create();
    }

    private function png(int $lado = 120): string
    {
        $im = imagecreatetruecolor($lado, $lado);
        imagefill($im, 0, 0, imagecolorallocate($im, 46, 63, 153));
        ob_start(); imagepng($im); return ob_get_clean();
    }

    private function datos(array $extra = []): array
    {
        return array_merge([
            'id_categoria' => Categoria::factory()->create()->id, 'nombre' => 'Pan de yema',
            'precio_venta' => 0.30, 'costo_produccion' => 0.20, 'stock_actual' => 0, 'stock_minimo' => 10, 'estado' => 'activo',
        ], $extra);
    }

    public function test_producto_con_foto_por_enlace_se_descarga_y_se_guarda(): void
    {
        Http::fake(['fotos.test/*' => Http::response($this->png(), 200, ['Content-Type' => 'image/png'])]);

        $this->actingAs($this->admin)->post(route('productos.store'), $this->datos(['imagen_url' => 'https://fotos.test/pan.png']))
            ->assertRedirect()->assertSessionHasNoErrors();

        $p = Producto::firstWhere('nombre', 'Pan de yema');
        $this->assertStringStartsWith('productos/', $p->imagen);
        $this->assertStringEndsWith('.png', $p->imagen);
        Storage::disk('public')->assertExists($p->imagen);
    }

    public function test_enlace_de_google_imagenes_usa_la_foto_de_adentro(): void
    {
        Http::fake(['fotos.test/*' => Http::response($this->png(), 200), '*' => Http::response('<html>', 200)]);
        $url = 'https://www.google.com/imgres?imgurl=' . urlencode('https://fotos.test/real.png') . '&imgrefurl=x';

        $this->actingAs($this->admin)->post(route('productos.store'), $this->datos(['imagen_url' => $url]))->assertSessionHasNoErrors();
        Storage::disk('public')->assertExists(Producto::first()->imagen);
    }

    public function test_un_enlace_que_no_es_imagen_muestra_un_error_claro(): void
    {
        Http::fake(['*' => Http::response('<html>no soy foto</html>', 200, ['Content-Type' => 'text/html'])]);

        $this->actingAs($this->admin)->from(route('productos.create'))
            ->post(route('productos.store'), $this->datos(['imagen_url' => 'https://pagina.test/receta']))
            ->assertRedirect(route('productos.create'))
            ->assertSessionHasErrors(['imagen_url' => 'Ese enlace no es una imagen. En Google Imágenes haz clic derecho sobre la foto y elige "Copiar dirección de la imagen".']);
        $this->assertSame(0, Producto::count());
    }

    public function test_si_el_hosting_no_deja_descargar_se_guarda_el_enlace_de_la_foto(): void
    {
        Http::fake(fn () => throw new ConnectionException('bloqueado'));

        $this->actingAs($this->admin)->post(route('productos.store'), $this->datos(['imagen_url' => 'https://fotos.test/pan.jpg']))
            ->assertSessionHasNoErrors();
        $p = Producto::first();
        $this->assertSame('https://fotos.test/pan.jpg', $p->imagen);
        $this->assertSame('https://fotos.test/pan.jpg', $p->foto_url);
        $this->actingAs($this->admin)->get(route('productos.index'))->assertSee('https://fotos.test/pan.jpg', false);
    }

    public function test_al_cambiar_una_foto_de_ejemplo_no_se_borra_nada_del_sistema(): void
    {
        Http::fake(['*' => Http::response($this->png(), 200)]);
        $p = Producto::factory()->create(['imagen' => 'img/productos/yema.jpg']);
        $this->assertSame(asset('img/productos/yema.jpg'), $p->foto_url);

        $this->actingAs($this->admin)->put(route('productos.update', $p), $this->datos(['id_categoria' => $p->id_categoria, 'imagen_url' => 'https://fotos.test/b.png']))
            ->assertSessionHasNoErrors();
        $this->assertStringStartsWith('productos/', $p->fresh()->imagen);
        $this->assertFileExists(public_path('img/productos/yema.jpg'));
    }

    public function test_logo_por_enlace(): void
    {
        Http::fake(['*' => Http::response($this->png(200), 200)]);

        $this->actingAs($this->admin)->post(route('apariencia.logo.guardar'), ['logo_url' => 'https://fotos.test/logo.png'])
            ->assertRedirect(route('apariencia.index'))->assertSessionHasNoErrors();

        $logo = Configuracion::obtener(Marca::CLAVE);
        Storage::disk('public')->assertExists($logo['ruta']);
        Marca::olvidar();
        $this->assertTrue(Marca::personalizado());
        $this->assertStringContainsString('marca/', Marca::logoRuta());   // también sale en los PDF y Excel
    }

    public function test_logo_por_enlace_muy_pequeno_o_sin_nada(): void
    {
        Http::fake(['*' => Http::response($this->png(20), 200)]);
        $this->actingAs($this->admin)->post(route('apariencia.logo.guardar'), ['logo_url' => 'https://fotos.test/mini.png'])
            ->assertSessionHasErrors('logo_url');
        $this->actingAs($this->admin)->post(route('apariencia.logo.guardar'), [])
            ->assertSessionHasErrors(['logo' => 'Elige una imagen para el logo o pega su enlace.']);
        $this->assertNull(Configuracion::obtener(Marca::CLAVE));
    }

    public function test_foto_de_perfil_por_enlace(): void
    {
        Http::fake(['*' => Http::response($this->png(), 200)]);
        $this->actingAs($this->admin)->put(route('perfil.update'), [
            'nombre' => 'Elena Vargas', 'usuario' => 'elena_admin', 'email' => 'elena.prueba@muruwasi.pe',
            'foto_url' => 'https://fotos.test/yo.png',
        ])->assertSessionHasNoErrors();
        Storage::disk('public')->assertExists($this->admin->fresh()->foto_perfil);
    }

    public function test_los_productos_de_ejemplo_vienen_con_foto_real_y_dibujo_de_respaldo(): void
    {
        $this->seed();
        $sinFoto = Producto::whereNull('imagen')->pluck('nombre');
        $this->assertCount(0, $sinFoto, 'Sin foto: ' . $sinFoto->implode(', '));

        $config = config('fotos_ejemplo');
        foreach (Producto::all() as $p) {
            $this->assertArrayHasKey($p->nombre, $config);
            $this->assertStringStartsWith('https://commons.wikimedia.org/wiki/Special:FilePath/', $p->imagen);
            $this->assertSame($p->imagen, $p->foto_url);
            $this->assertFileExists(public_path('img/productos/' . $config[$p->nombre]['dibujo']));
        }

        // la ficha cita la fuente y el layout trae el dibujo de respaldo por si la foto no carga
        $yema = Producto::firstWhere('nombre', 'Pan de yema');
        $this->actingAs($this->admin)->get(route('productos.show', $yema))->assertOk()
            ->assertSee('Foto: Wikimedia Commons')
            ->assertSee('img\/productos\/yema.jpg', false);
    }

    public function test_la_migracion_cambia_los_dibujos_por_fotos_reales_sin_tocar_las_propias(): void
    {
        $dibujo = Producto::factory()->create(['nombre' => 'Pan de yema', 'imagen' => 'img/productos/yema.jpg']);
        $propia = Producto::factory()->create(['nombre' => 'Pan francés', 'imagen' => 'productos/mi-foto.jpg']);

        (require database_path('migrations/2025_01_01_000034_fotos_reales_productos_ejemplo.php'))->up();

        $this->assertStringContainsString('commons.wikimedia.org', $dibujo->fresh()->imagen);
        $this->assertSame('productos/mi-foto.jpg', $propia->fresh()->imagen);
    }

    public function test_las_pantallas_tienen_la_opcion_del_enlace(): void
    {
        $this->actingAs($this->admin)->get(route('productos.create'))->assertOk()->assertSee('name="imagen_url"', false)->assertSee('o pega el enlace de una foto');
        $this->actingAs($this->admin)->get(route('apariencia.index'))->assertOk()->assertSee('name="logo_url"', false);
        $this->actingAs($this->admin)->get(route('perfil.edit'))->assertOk()->assertSee('name="foto_url"', false);
    }
}
