<?php

namespace Tests\Feature;

use App\Models\MateriaPrima;
use App\Models\Usuario;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Mockery;
use Tests\TestCase;

/**
 * Exportar con columnas a elección en los demás reportes (kardex, mermas, compras, ventas, cierre)
 * y en la lista de ventas: lo desmarcado no sale ni en el PDF ni en el Excel.
 */
class ExportarColumnasReportesTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;
    private ?array $capturado = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();   // datos de demostración: ventas, compras, mermas y movimientos
        $this->admin = Usuario::where('usuario', 'admin')->first() ?? Usuario::factory()->admin()->create();
    }

    /** Pide el PDF y devuelve el HTML con que se armó (sin generar el archivo). */
    private function htmlDelPdf(string $ruta, array $params): string
    {
        $this->capturado = null;
        $doc = Mockery::mock(\Barryvdh\DomPDF\PDF::class);
        $doc->shouldReceive('setPaper')->andReturnSelf();
        $doc->shouldReceive('stream')->andReturn(response('pdf', 200, ['Content-Type' => 'application/pdf']));
        Pdf::shouldReceive('loadView')->andReturnUsing(function ($vista, $datos) use ($doc) {
            $this->capturado = [$vista, $datos];
            return $doc;
        });
        $this->actingAs($this->admin)->get(route($ruta, $params))->assertOk();
        $this->assertNotNull($this->capturado, "No se generó el PDF de {$ruta}");
        return view($this->capturado[0], $this->capturado[1])->render();
    }

    private function headingsDelExcel(string $ruta, array $params): array
    {
        Excel::fake();
        $this->actingAs($this->admin)->get(route($ruta, $params));
        $h = null;
        Excel::matchByRegex();
        Excel::assertDownloaded('/.*\.xlsx/', function ($export) use (&$h) {
            $h = $export->headings();
            if (isset($h[0]) && is_array($h[0])) $h = end($h);   // TablaExport con título: la última fila son los encabezados
            if (method_exists($export, 'array') && ! $h) $h = $export->array()[1] ?? [];
            return true;
        });
        return $h ?? [];
    }

    public function test_cada_reporte_muestra_la_ventana_para_elegir(): void
    {
        $item = 'materia-' . MateriaPrima::first()->id;
        foreach ([
            route('reportes.kardex', ['item' => $item]) => 'expCols-kardex',
            route('reportes.mermas') => 'expCols-mermas',
            route('reportes.compras') => 'expCols-compras',
            route('reportes.ventas') => 'expCols-rep-ventas',
            route('reportes.cierre') => 'expCols-cierre',
            route('ventas.index') => 'expCols-lista-ventas',
        ] as $url => $id) {
            $this->actingAs($this->admin)->get($url)->assertOk()->assertSee('id="' . $id . '"', false);
        }
    }

    public function test_kardex_sin_detalle_ni_usuario(): void
    {
        $p = ['item' => 'materia-' . MateriaPrima::first()->id, 'periodo' => 'todo'];
        $completo = $this->htmlDelPdf('reportes.kardex.pdf', $p);
        $this->assertStringContainsString('<th>Detalle</th>', $completo);

        $html = $this->htmlDelPdf('reportes.kardex.pdf', $p + ['cols' => ['_', 'tipo', 'motivo', 'entrada', 'salida', 'saldo']]);
        $this->assertStringNotContainsString('<th>Detalle</th>', $html);
        $this->assertStringNotContainsString('<th>Usuario</th>', $html);
        $this->assertStringNotContainsString('Saldo actual', $html);          // sin el resumen
        $this->assertStringContainsString('<th class="num">Saldo</th>', $html);

        $this->assertSame(['Fecha', 'Tipo', 'Motivo', 'Entrada', 'Salida', 'Saldo'],
            $this->headingsDelExcelKardex($p + ['cols' => ['_', 'tipo', 'motivo', 'entrada', 'salida', 'saldo']]));
    }

    private function headingsDelExcelKardex(array $p): array
    {
        Excel::fake();
        $this->actingAs($this->admin)->get(route('reportes.kardex.excel', $p));
        $h = [];
        Excel::matchByRegex();
        Excel::assertDownloaded('/kardex-.*\.xlsx/', function ($e) use (&$h) { $h = $e->array()[1]; return true; });
        return $h;
    }

    public function test_mermas_sin_detalle_ni_resumen(): void
    {
        $html = $this->htmlDelPdf('reportes.mermas.pdf', ['periodo' => 'todo', 'cols' => ['_', 'sec_motivo', 'sec_item']]);
        $this->assertStringNotContainsString('Pérdida total', $html);
        $this->assertStringNotContainsString('>Detalle</div>', $html);
        $this->assertSame(['Insumo / producto', 'Valor (S/)'],
            $this->headingsDelExcel('reportes.mermas.excel', ['periodo' => 'todo', 'cols' => ['_', 'valor']]));
    }

    public function test_compras_sin_variacion_ni_lista(): void
    {
        $html = $this->htmlDelPdf('reportes.compras.pdf', ['periodo' => 'todo', 'cols' => ['_', 'resumen', 'sec_insumo', 'cantidad', 'gasto', 'promedio']]);
        $this->assertStringNotContainsString('Var.</th>', $html);
        $this->assertStringNotContainsString('Por proveedor', $html);
        $this->assertStringContainsString('Precio prom.</th>', $html);
        $this->assertSame(['Insumo', 'Gasto sin IGV (S/)'],
            $this->headingsDelExcel('reportes.compras.excel', ['periodo' => 'todo', 'cols' => ['_', 'gasto']]));
    }

    public function test_ventas_sin_costo_ni_ganancia(): void
    {
        $html = $this->htmlDelPdf('reportes.ventas.pdf', ['periodo' => 'todo', 'cols' => ['_', 'sec_producto', 'unidades', 'ingreso']]);
        $this->assertStringNotContainsString('Ganancia (S/)', $html);
        $this->assertStringNotContainsString('Costo (S/)', $html);
        $this->assertStringContainsString('Unidades</th>', $html);
        $this->assertSame(['Producto', 'Unidades', 'Ingreso con IGV (S/)'],
            $this->headingsDelExcel('reportes.ventas.excel', ['periodo' => 'todo', 'cols' => ['_', 'unidades', 'ingreso']]));
    }

    public function test_cierre_sin_costo_ni_firmas(): void
    {
        $html = $this->htmlDelPdf('reportes.cierre.pdf', ['cols' => ['_', 'inicial', 'entradas', 'salidas', 'final', 'valor']]);
        $this->assertStringNotContainsString('Costo unit.', $html);
        $this->assertStringNotContainsString('Almacenero', $html);
        $this->assertStringContainsString('Saldo final</th>', $html);
        $this->assertSame(['Insumo', 'Unidad', 'Saldo final', 'Valor final (S/)'],
            $this->headingsDelExcel('reportes.cierre.excel', ['cols' => ['_', 'final', 'valor']]));
    }

    public function test_lista_de_ventas_en_excel_con_columnas_elegidas(): void
    {
        $this->assertSame(['N° Venta', 'Fecha', 'Total'],
            $this->headingsDelExcel('ventas.exportar-excel', ['cols' => ['_', 'fecha', 'total']]));
    }

    public function test_sin_elegir_salen_completos_como_antes(): void
    {
        $this->assertCount(9, $this->headingsDelExcel('reportes.mermas.excel', ['periodo' => 'todo']));
        $this->assertCount(13, $this->headingsDelExcel('ventas.exportar-excel', []));
    }
}
