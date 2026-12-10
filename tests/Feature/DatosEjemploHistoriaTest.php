<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Los datos de ejemplo cubren un mes: conteos semanales con PER que baja, compras a otros proveedores y semana realista. */
class DatosEjemploHistoriaTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_mes_de_historia_con_tendencia_del_per(): void
    {
        $this->seed();

        // 30 días de ventas
        $dias = DB::table('ventas')->selectRaw('date(fecha_venta) d')->distinct()->count();
        $this->assertGreaterThanOrEqual(28, $dias);

        // Conteos semanales: el PER baja y cada diferencia tiene su causa
        $lotes = DB::table('conteos_fisicos')
            ->selectRaw('lote, min(created_at) f, count(*) n, sum(case when abs(diferencia) > 0.0005 then 1 else 0 end) dif')
            ->groupBy('lote')->orderBy('f')->get();
        $this->assertGreaterThanOrEqual(5, $lotes->count());
        $per = $lotes->map(fn ($l) => $l->dif / $l->n)->values();
        for ($i = 1; $i < $per->count(); $i++) $this->assertLessThanOrEqual($per[$i - 1], $per[$i]);
        $this->assertGreaterThan($per->last(), $per->first());
        $this->assertSame(0, DB::table('conteos_fisicos')->whereRaw('abs(diferencia) > 0.0005')->whereNull('causa')->count());

        // Compras reales a proveedores que no son el principal
        $otras = DB::table('compra_detalles as d')->join('compras as c', 'c.id', '=', 'd.id_compra')
            ->join('materia_prima as m', 'm.id', '=', 'd.id_materia')
            ->whereColumn('c.id_proveedor', '!=', 'm.id_proveedor')->count();
        $this->assertGreaterThanOrEqual(5, $otras);

        // El sábado se vende más que el lunes
        $porDia = DB::table('ventas')->get()->groupBy(fn ($v) => (int) date('N', strtotime($v->fecha_venta)))->map->count();
        $this->assertGreaterThan($porDia[1], $porDia[6]);
    }
}
