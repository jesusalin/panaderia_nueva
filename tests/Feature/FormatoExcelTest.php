<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/** Los Excel salen con el formato del sistema: encabezado, columnas en azul, soles, filtros y encabezado fijo. */
class FormatoExcelTest extends TestCase
{
    use RefreshDatabase;

    private bool $sembrado = false;

    private function hoja(string $ruta, array $params = [])
    {
        if (! $this->sembrado) { $this->seed(); $this->sembrado = true; }
        $admin = Usuario::where('usuario', 'admin')->first();
        $r = $this->actingAs($admin)->get(route($ruta, $params));
        $r->assertOk();
        $archivo = tempnam(sys_get_temp_dir(), 'xl') . '.xlsx';
        file_put_contents($archivo, $r->streamedContent() ?: file_get_contents($r->getFile()->getPathname()));
        return IOFactory::load($archivo)->getActiveSheet();
    }

    public function test_el_reporte_de_compras_sale_con_el_formato_del_sistema(): void
    {
        $h = $this->hoja('reportes.compras.excel', ['periodo' => 'todo']);
        $this->assertSame('Panadería Muruwasi', $h->getCell('A1')->getValue());
        $this->assertSame('Reporte de compras', $h->getCell('A2')->getValue());
        $this->assertStringContainsString('Generado el', $h->getCell('A3')->getValue());
        $this->assertSame('Insumo', $h->getCell('A5')->getValue());                                    // encabezados en la fila 5
        $this->assertSame('2E3F99', $h->getStyle('A5')->getFill()->getStartColor()->getRGB());        // en azul
        $this->assertSame('A6', $h->getFreezePane());                                                   // encabezado fijo
        $this->assertNotEmpty($h->getAutoFilter()->getRange());                                         // con filtros
        $this->assertStringContainsString('S/', $h->getStyle('E6')->getNumberFormat()->getFormatCode()); // gasto en soles
    }

    public function test_el_stock_y_la_lista_de_ventas_tambien(): void
    {
        $h = $this->hoja('reportes.stock.excel');
        $this->assertSame('Reporte de stock', $h->getCell('A2')->getValue());
        $this->assertSame('Tipo', $h->getCell('A5')->getValue());

        $h = $this->hoja('ventas.exportar-excel', ['periodo' => 'todo']);
        $this->assertSame('Lista de ventas', $h->getCell('A2')->getValue());
        $this->assertSame('N° Venta', $h->getCell('A5')->getValue());
    }
}
