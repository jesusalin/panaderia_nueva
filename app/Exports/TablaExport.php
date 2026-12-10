<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Exportación genérica de una tabla a Excel (cierre diario, mermas, compras, ventas):
 * el formato (encabezado, colores, soles, filtros) lo pone FormatoExcel.
 */
class TablaExport implements FromArray, WithHeadings, WithTitle, WithStyles, WithEvents
{
    /** @param array $filas filas ya listas (arrays de valores) */
    public function __construct(
        protected string $hoja,
        protected array $encabezados,
        protected array $filas,
        protected ?string $titulo = null,
        protected ?array $claves = null,     // clave de cada columna (null = siempre sale), para quitar columnas
        protected ?array $elegidas = null,   // claves que el usuario dejó marcadas
    ) {
        $this->recortar();
    }

    /** Quita las columnas que el usuario desmarcó (encabezados y filas). */
    private function recortar(): void
    {
        if ($this->claves === null || $this->elegidas === null) return;
        $quedan = [];
        foreach ($this->encabezados as $i => $e) {
            $clave = $this->claves[$i] ?? null;
            if ($clave === null || in_array($clave, $this->elegidas, true)) $quedan[] = $i;
        }
        if (count($quedan) === count($this->encabezados)) return;

        $this->encabezados = array_map(fn ($i) => $this->encabezados[$i], $quedan);
        $this->filas = array_map(function ($fila) use ($quedan) {
            if (! $fila) return $fila;
            $nueva = array_map(fn ($i) => $fila[$i] ?? '', $quedan);
            // filas de total: si su etiqueta ("TOTAL…") estaba en una columna quitada, pasa a la primera que queda
            $etiqueta = $fila[0] ?? '';
            if ($etiqueta !== '' && ! in_array(0, $quedan, true)) {
                $nueva[0] = ($nueva[0] ?? '') === '' ? $etiqueta : $etiqueta . ' · ' . $nueva[0];
            }
            return $nueva;
        }, $this->filas);
    }

    public function array(): array { return $this->filas; }

    public function headings(): array
    {
        return $this->titulo ? [[$this->titulo], [], $this->encabezados] : [$this->encabezados];
    }

    public function title(): string { return mb_substr($this->hoja, 0, 31); }

    public function styles(Worksheet $sheet)
    {
        return [];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $e) {
            // "Reporte de compras — Este mes" → título y detalle
            [$titulo, $detalle] = array_pad(explode(' — ', $this->titulo ?? $this->hoja, 2), 2, null);
            FormatoExcel::aplicar($e->sheet->getDelegate(), $titulo, $detalle, $this->titulo ? 3 : 1);
        }];
    }
}
