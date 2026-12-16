<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Barra de filtros de los listados: filtros nuevos, orden y el cambio Tarjetas/Tabla. */
class FiltrosListadosTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = Usuario::factory()->admin()->create();
    }

    public function test_categorias_filtra_por_contenido_y_ordena(): void
    {
        $vacia = Categoria::create(['nombre' => 'Vacía']);
        $llena = Categoria::create(['nombre' => 'Panes']);
        Producto::factory()->count(2)->create(['id_categoria' => $llena->id]);
        Producto::factory()->create(['id_categoria' => $llena->id, 'stock_actual' => 1, 'stock_minimo' => 5]);

        $this->actingAs($this->admin)->get(route('categorias.index', ['contenido' => 'sin']))
            ->assertOk()->assertViewHas('categorias', fn ($p) => $p->pluck('id')->all() === [$vacia->id]);

        $this->actingAs($this->admin)->get(route('categorias.index', ['contenido' => 'stock_bajo']))
            ->assertOk()->assertViewHas('categorias', fn ($p) => $p->pluck('id')->all() === [$llena->id]);

        $this->actingAs($this->admin)->get(route('categorias.index', ['orden' => 'productos']))
            ->assertOk()->assertViewHas('categorias', fn ($p) => $p->first()->id === $llena->id);

        $this->actingAs($this->admin)->get(route('categorias.index', ['orden' => 'inventado']))
            ->assertSessionHasErrors('orden');
    }

    public function test_proveedores_filtra_por_situacion(): void
    {
        $con = Proveedor::create(['nombre' => 'Molino', 'estado' => 'activo']);
        $sin = Proveedor::create(['nombre' => 'Lácteos', 'estado' => 'activo']);
        \App\Models\MateriaPrima::create(['nombre' => 'Harina', 'id_proveedor' => $con->id, 'id_unidad' => $this->unidad(),
            'stock_actual' => 10, 'stock_minimo' => 1, 'costo_unitario' => 3, 'estado' => 'activo']);

        $this->actingAs($this->admin)->get(route('proveedores.index', ['situacion' => 'sin_insumos']))
            ->assertOk()->assertViewHas('proveedores', fn ($p) => $p->pluck('id')->all() === [$sin->id]);
        $this->actingAs($this->admin)->get(route('proveedores.index', ['orden' => 'nombre_desc']))
            ->assertOk()->assertViewHas('proveedores', fn ($p) => $p->first()->id === $con->id);
    }

    public function test_clientes_filtra_por_estado(): void
    {
        $activo = Cliente::factory()->create(['nombre' => 'Bodega A', 'estado' => 'activo']);
        $inactivo = Cliente::factory()->create(['nombre' => 'Bodega B', 'estado' => 'inactivo']);

        $this->actingAs($this->admin)->get(route('clientes.index', ['estado' => 'inactivo']))
            ->assertOk()->assertViewHas('clientes', fn ($p) => $p->pluck('id')->all() === [$inactivo->id]);
        $this->actingAs($this->admin)->get(route('clientes.index', ['estado' => 'activo']))
            ->assertOk()->assertViewHas('clientes', fn ($p) => $p->pluck('id')->contains($activo->id) && !$p->pluck('id')->contains($inactivo->id));
    }

    public function test_usuarios_ordena_por_nombre_descendente(): void
    {
        Usuario::factory()->create(['nombre' => 'Zoila']);
        $this->actingAs($this->admin)->get(route('usuarios.index', ['orden' => 'nombre_desc']))
            ->assertOk()->assertViewHas('usuarios', fn ($p) => $p->first()->nombre === 'Zoila');
    }

    public function test_los_listados_tienen_el_cambio_de_vista_y_la_tabla(): void
    {
        Categoria::create(['nombre' => 'Panes']);
        foreach (['categorias.index', 'productos.index', 'materia-prima.index', 'proveedores.index', 'clientes.index', 'usuarios.index'] as $ruta) {
            $this->actingAs($this->admin)->get(route($ruta))->assertOk()
                ->assertSee('class="vista-cambio"', false);
        }
    }

    private function unidad(): int
    {
        return \Illuminate\Support\Facades\DB::table('unidades_medida')->insertGetId(['nombre' => 'kilo-test', 'abreviatura' => 'kg']);
    }
}
