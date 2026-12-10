<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\InsumoProveedor;
use App\Models\MateriaPrima;
use App\Models\OrdenAutomatica;
use App\Models\Proveedor;
use App\Models\UnidadMedida;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Un insumo lo venden varios proveedores: precios ofrecidos, comparación, cambio de principal y órdenes. */
class ProveedoresPorInsumoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;
    private Proveedor $molino;
    private Proveedor $barato;
    private MateriaPrima $harina;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = Usuario::factory()->admin()->create();
        $kg = UnidadMedida::firstOrCreate(['abreviatura' => 'kg'], ['nombre' => 'kilogramo'])->id;
        $this->molino = Proveedor::create(['nombre' => 'Molinos del Sur', 'estado' => 'activo']);
        $this->barato = Proveedor::create(['nombre' => 'Insumos Lima', 'estado' => 'activo']);
        $this->harina = MateriaPrima::create(['nombre' => 'Harina', 'id_unidad' => $kg, 'id_proveedor' => $this->molino->id,
            'stock_actual' => 10, 'stock_minimo' => 20, 'cantidad_reposicion' => 50, 'costo_unitario' => 3.2, 'estado' => 'activo']);
    }

    private function datosInsumo(array $extra = []): array
    {
        return array_merge([
            'nombre' => 'Harina', 'id_unidad' => $this->harina->id_unidad, 'id_proveedor' => $this->molino->id,
            'stock_minimo' => 20, 'cantidad_reposicion' => 50, 'costo_unitario' => 3.2, 'estado' => 'activo',
        ], $extra);
    }

    private function compraAlMolino(float $precio): void
    {
        $this->actingAs($this->admin)->post(route('compras.store'), [
            'id_proveedor' => $this->molino->id, 'fecha_compra' => today()->subDays(3)->toDateString(), 'recibir_ahora' => 1,
            'materias' => [['id_materia' => $this->harina->id, 'cantidad' => 10, 'unidad' => 'base', 'precio_unitario' => $precio]],
        ])->assertSessionHasNoErrors();
    }

    public function test_el_principal_queda_anotado_y_se_agregan_otros_con_su_precio(): void
    {
        $this->assertTrue(InsumoProveedor::where('id_materia', $this->harina->id)->where('id_proveedor', $this->molino->id)->exists());

        $this->actingAs($this->admin)->put(route('materia-prima.update', $this->harina), $this->datosInsumo([
            'precio_principal' => 3.40,
            'vendedores' => [['id_proveedor' => $this->barato->id, 'precio_ofrecido' => '2.95']],
        ]))->assertSessionHasNoErrors();

        $vend = $this->harina->vendedores()->get()->keyBy('id_proveedor');
        $this->assertCount(2, $vend);
        $this->assertEquals(3.40, (float) $vend[$this->molino->id]->precio_ofrecido);
        $this->assertEquals(2.95, (float) $vend[$this->barato->id]->precio_ofrecido);
        $this->assertTrue($vend[$this->barato->id]->fecha_precio->isToday());

        // El formulario los vuelve a mostrar
        $this->actingAs($this->admin)->get(route('materia-prima.edit', $this->harina))->assertOk()
            ->assertSee('Quién lo vende y a cuánto')->assertSee('Agregar otro proveedor')->assertSee('value="2.95"', false);

        // Quitarlo de la lista
        $this->actingAs($this->admin)->put(route('materia-prima.update', $this->harina), $this->datosInsumo(['vendedores' => []]));
        $this->assertSame([$this->molino->id], $this->harina->vendedores()->pluck('id_proveedor')->all());
    }

    public function test_compara_precios_y_avisa_cuando_otro_lo_vende_mas_barato(): void
    {
        $this->compraAlMolino(3.50);   // el de siempre subió
        $this->actingAs($this->admin)->post(route('materia-prima.precio-proveedor', $this->harina), [
            'id_proveedor' => $this->barato->id, 'precio_ofrecido' => 2.90,
        ])->assertRedirect();

        $precios = MateriaPrima::preciosPorProveedor([$this->harina->id])[$this->harina->id];
        $this->assertSame($this->barato->id, $precios->first()['id_proveedor']);
        $this->assertSame('cotizacion', $precios->first()['origen']);
        $this->assertSame(0, $precios->first()['veces']);
        $this->assertSame('compra', $precios->firstWhere('id_proveedor', $this->molino->id)['origen']);

        $sug = $this->harina->fresh()->sugerenciaProveedor();
        $this->assertSame($this->barato->id, $sug['mejor']['id_proveedor']);
        $this->assertEquals(0.60, $sug['ahorro']);
        $this->assertSame(17, (int) $sug['pct']);

        $this->actingAs($this->admin)->get(route('materia-prima.show', $this->harina))->assertOk()
            ->assertSee('Insumos Lima lo vende 17 % más barato')->assertSee('Hacerlo principal')->assertSee('Todavía no le compramos');

        // Hacerlo principal
        $this->actingAs($this->admin)->post(route('materia-prima.principal', $this->harina), ['id_proveedor' => $this->barato->id])->assertRedirect();
        $this->assertSame($this->barato->id, $this->harina->fresh()->id_proveedor);
        $this->assertNull($this->harina->fresh()->sugerenciaProveedor());
    }

    public function test_un_precio_ofrecido_viejo_no_tapa_una_compra_mas_nueva(): void
    {
        InsumoProveedor::where('id_materia', $this->harina->id)->where('id_proveedor', $this->molino->id)
            ->update(['precio_ofrecido' => 3.00, 'fecha_precio' => today()->subDays(10)]);
        $this->compraAlMolino(3.60);
        $molino = MateriaPrima::preciosPorProveedor([$this->harina->id])[$this->harina->id]->first();
        $this->assertEquals(3.60, $molino['precio']);
        $this->assertSame('compra', $molino['origen']);
        $this->assertEquals(3.00, $molino['cotizado']);
    }

    public function test_comprarle_a_otro_lo_anota_como_proveedor_del_insumo(): void
    {
        $this->actingAs($this->admin)->post(route('compras.store'), [
            'id_proveedor' => $this->barato->id, 'fecha_compra' => today()->toDateString(),
            'materias' => [['id_materia' => $this->harina->id, 'cantidad' => 5, 'unidad' => 'base', 'precio_unitario' => 3]],
        ]);
        $this->assertTrue($this->harina->vendedores()->where('id_proveedor', $this->barato->id)->exists());
    }

    public function test_la_orden_automatica_sugiere_al_mas_barato_y_usa_su_precio_ofrecido(): void
    {
        $this->compraAlMolino(3.50);
        InsumoProveedor::create(['id_materia' => $this->harina->id, 'id_proveedor' => $this->barato->id, 'precio_ofrecido' => 2.90, 'fecha_precio' => today()]);
        $this->harina->update(['stock_actual' => 5]);

        $this->actingAs($this->admin)->get(route('ordenes-automaticas.index'))->assertOk()
            ->assertSee('El sistema detecta')->assertSee('Tú decides')->assertSee('Se crean las compras')
            ->assertSee('Pedir a')->assertSee('★ más barato')->assertSee('data-mejor-id="' . $this->barato->id . '"', false)
            ->assertSee('Crear esta compra')->assertSee('Orden de compra sugerida')->assertSee('IGV (18 %)');

        $orden = OrdenAutomatica::where('id_materia', $this->harina->id)->where('estado', 'pendiente')->firstOrFail();
        $this->actingAs($this->admin)->post(route('ordenes-automaticas.convertir-varias'), [
            'ordenes' => [$orden->id], 'proveedores' => [$orden->id => $this->barato->id], 'cantidades' => [$orden->id => 40],
        ])->assertRedirect();
        $compra = Compra::latest('id')->first();
        $this->assertSame($this->barato->id, $compra->id_proveedor);
        $this->assertEquals(2.90, $compra->detalles->first()->precio_unitario);
    }

    public function test_la_migracion_anota_a_quien_ya_se_le_compro(): void
    {
        $this->compraAlMolino(3.2);
        InsumoProveedor::query()->delete();
        $m = require database_path('migrations/2025_01_01_000035_proveedores_por_insumo.php');
        \Illuminate\Support\Facades\Schema::drop('insumo_proveedor');
        $m->up();
        $this->assertTrue(InsumoProveedor::where('id_materia', $this->harina->id)->where('id_proveedor', $this->molino->id)->exists());
    }
}
