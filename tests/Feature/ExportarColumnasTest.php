<?php

namespace Tests\Feature;

use App\Models\MateriaPrima;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

/** Reporte de stock: al exportar se eligen las columnas que salen en el PDF y el Excel. */
class ExportarColumnasTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = Usuario::factory()->admin()->create();
        $kg = DB::table('unidades_medida')->insertGetId(['nombre' => 'kilogramo', 'abreviatura' => 'kg']);
        MateriaPrima::create(['nombre' => 'Harina', 'id_unidad' => $kg, 'stock_actual' => 5, 'stock_minimo' => 10, 'costo_unitario' => 3, 'estado' => 'activo']);
    }

    public function test_la_pantalla_ofrece_elegir_las_columnas(): void
    {
        $this->actingAs($this->admin)->get(route('reportes.stock'))->assertOk()
            ->assertSee('¿Qué columnas quieres en el', false)
            ->assertSee('value="estado"', false)->assertSee('value="alcanza"', false);
    }

    public function test_el_pdf_sale_sin_las_columnas_que_se_quitaron(): void
    {
        // se quitan Estado y Alcanza
        $vista = view('reportes.stock-pdf', array_merge($this->datos(), ['cols' => ['referencia', 'stock', 'minimo', 'costo', 'valor', 'reponer', 'resumen']]))->render();
        $this->assertStringNotContainsString('<th>Estado</th>', $vista);
        $this->assertStringNotContainsString('Alcanza</th>', $vista);
        $this->assertStringContainsString('Valor total</th>', $vista);

        $completa = view('reportes.stock-pdf', $this->datos())->render();
        $this->assertStringContainsString('<th>Estado</th>', $completa);
        $this->assertStringContainsString('Alcanza</th>', $completa);
    }

    public function test_la_ruta_del_pdf_respeta_la_eleccion(): void
    {
        $r = $this->actingAs($this->admin)->get(route('reportes.stock.pdf', ['cols' => ['_', 'stock', 'valor']]));
        $r->assertOk();
        $this->assertSame('application/pdf', $r->headers->get('Content-Type'));
    }

    public function test_el_excel_sale_sin_las_columnas_que_se_quitaron(): void
    {
        Excel::fake();
        $this->actingAs($this->admin)->get(route('reportes.stock.excel', ['cols' => ['_', 'stock', 'valor']]));
        Excel::assertDownloaded('reporte-stock-' . now()->format('Y-m-d') . '.xlsx', function ($export) {
            return $export->headings() === ['Tipo', 'Nombre', 'Stock', 'Unidad', 'Valor Total']
                && count($export->map($export->collection()->first())) === 5;
        });
    }

    public function test_sin_elegir_nada_salen_todas_como_antes(): void
    {
        Excel::fake();
        $this->actingAs($this->admin)->get(route('reportes.stock.excel'));
        Excel::assertDownloaded('reporte-stock-' . now()->format('Y-m-d') . '.xlsx', fn ($e) => count($e->headings()) === 11);
    }

    private function datos(): array
    {
        $m = MateriaPrima::with(['unidad', 'proveedor'])->get()->each(function ($i) { $i->nivel = 'bajo'; $i->reponer = 15; $i->valor = 15; $i->dias = 3; });
        return ['materias' => $m, 'productos' => collect(), 'valorMateria' => 15, 'valorProducto' => 0, 'vista' => 'Todo'];
    }
}
