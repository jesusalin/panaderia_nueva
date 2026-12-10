<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Exporta el reporte de stock (materia prima + productos) a Excel, con
 * su valorización, para anexos de tesis o control interno.
 */
class StockExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithTitle, WithEvents
{
    public function __construct(
        protected Collection $materias,
        protected Collection $productos,
        protected ?array $cols = null,   // columnas elegidas al exportar (null = todas)
    ) {}

    /** Columnas del Excel: [clave de la elección, título, ancho, cómo se saca el valor]. */
    private function definicion(): array
    {
        $todas = [
            [null,         'Tipo',                  14, fn ($f) => $f->tipo],
            [null,         'Nombre',                28, fn ($f) => $f->nombre],
            ['referencia', 'Proveedor / Categoría', 22, fn ($f) => $f->referencia],
            ['stock',      'Stock',                 10, fn ($f) => round($f->stock, 2)],
            ['stock',      'Unidad',                10, fn ($f) => $f->unidad],
            ['minimo',     'Stock Mínimo',          12, fn ($f) => round($f->minimo, 2)],
            ['costo',      'Costo Unitario',        14, fn ($f) => round($f->costo, 2)],
            ['valor',      'Valor Total',           14, fn ($f) => round($f->valor, 2)],
            ['estado',     'Estado',                12, fn ($f) => $f->estado],
            ['reponer',    'Cantidad a reponer',    18, fn ($f) => $f->reponer > 0 ? round($f->reponer, 2) : ''],
            ['alcanza',    'Alcanza (días)',        14, fn ($f) => isset($f->dias) && $f->dias !== null ? $f->dias : ''],
        ];
        return array_values(array_filter($todas, fn ($c) => $c[0] === null || $this->cols === null || in_array($c[0], $this->cols, true)));
    }

    public function collection()
    {
        $filas = collect();

        foreach ($this->materias as $m) {
            $filas->push((object) [
                'tipo'       => 'Materia Prima',
                'nombre'     => $m->nombre,
                'referencia' => $m->proveedor->nombre ?? '—',
                'stock'      => $m->stock_actual,
                'unidad'     => $m->unidad->abreviatura,
                'minimo'     => $m->stock_minimo,
                'costo'      => $m->costo_unitario,
                'valor'      => $m->stock_actual * $m->costo_unitario,
                'estado'     => ['agotado' => 'Agotado', 'bajo' => 'Stock bajo', 'ok' => 'Normal'][$m->nivel] ?? 'Normal',
                'reponer'    => $m->reponer ?? 0,
                'dias'       => $m->dias ?? null,
            ]);
        }

        foreach ($this->productos as $p) {
            $filas->push((object) [
                'tipo'       => 'Producto',
                'nombre'     => $p->nombre,
                'referencia' => $p->categoria->nombre ?? '—',
                'stock'      => $p->stock_actual,
                'unidad'     => 'uds',
                'minimo'     => $p->stock_minimo,
                'costo'      => $p->costo_produccion ?? 0,
                'valor'      => $p->stock_actual * ($p->costo_produccion ?? 0),
                'estado'     => ['agotado' => 'Agotado', 'bajo' => 'Stock bajo', 'ok' => 'Normal'][$p->nivel] ?? 'Normal',
                'reponer'    => $p->reponer ?? 0,
            ]);
        }

        return $filas;
    }

    public function headings(): array
    {
        return array_column($this->definicion(), 1);
    }

    public function map($fila): array
    {
        return array_map(fn ($c) => ($c[3])($fila), $this->definicion());
    }

    public function columnWidths(): array
    {
        $anchos = [];
        foreach ($this->definicion() as $i => $c) {
            $anchos[\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1)] = $c[2];
        }
        return $anchos;
    }

    public function styles(Worksheet $sheet)
    {
        return [];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => fn (AfterSheet $e) => FormatoExcel::aplicar($e->sheet->getDelegate(), 'Reporte de stock', 'Insumos y productos terminados', 1)];
    }

    public function title(): string
    {
        return 'Stock';
    }
}
