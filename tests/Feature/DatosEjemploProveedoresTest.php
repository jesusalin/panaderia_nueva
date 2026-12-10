<?php

namespace Tests\Feature;

use App\Models\InsumoProveedor;
use App\Models\MateriaPrima;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Los datos de ejemplo traen precios de varios proveedores, para que se vea la comparación. */
class DatosEjemploProveedoresTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_los_datos_de_ejemplo_traen_precios_para_comparar(): void
    {
        $this->seed();
        $this->assertGreaterThanOrEqual(10, InsumoProveedor::whereNotNull('precio_ofrecido')->count());
        $ms = MateriaPrima::where('estado', 'activo')->get();
        $precios = MateriaPrima::preciosPorProveedor($ms->pluck('id'));
        $conSugerencia = $ms->filter(fn ($m) => $m->sugerenciaProveedor($precios[$m->id] ?? collect()));
        $this->assertGreaterThanOrEqual(3, $conSugerencia->count());
        $this->assertTrue($conSugerencia->contains('nombre', 'Mantequilla'));   // su principal subió el precio
        // y en Órdenes automáticas sale el aviso de ahorro
        $admin = Usuario::where('usuario', 'admin')->first();
        $this->actingAs($admin)->get(route('ordenes-automaticas.index'))->assertOk()->assertSee('data-mejor-nombre="Mercado Mayorista', false);
    }
}
