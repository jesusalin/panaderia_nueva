<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Exporta la ficha kardex (cronológica, con saldo) de un insumo o
 * producto puntual a Excel.
 *
 * Estructura de la hoja:
 *   fila 1: título del kardex
 *   fila 2: encabezados
 *   fila 3: saldo inicial del periodo
 *   fila 4+: movimientos (entradas, salidas y ajustes ya normalizados)
 */
class KardexExport implements FromArray, WithStyles, WithColumnWidths, WithTitle, WithEvents
{
    public function __construct(
        protected $item,
        protected Collection $movimientos,
        protected string $unidad,
        protected float $saldoInicial = 0,
        protected ?string $filtro = null,
        protected ?array $cols = null,   // columnas elegidas al exportar (null = todas)
    ) {}

    /** Columnas de la hoja: [clave de la elección (null = siempre), título, ancho]. */
    private const COLUMNAS = [
        [null, 'Fecha', 16], ['tipo', 'Tipo', 14], ['motivo', 'Motivo', 18], ['entrada', 'Entrada', 11],
        ['salida', 'Salida', 11], ['saldo', 'Saldo', 16], ['usuario', 'Usuario', 18], ['detalle', 'Observación', 40],
    ];

    /** Índices de las columnas que salen. */
    private function quedan(): array
    {
        return array_keys(array_filter(self::COLUMNAS, fn ($c) => $c[0] === null || $this->cols === null || in_array($c[0], $this->cols, true)));
    }

    private function recortar(array $fila): array
    {
        return array_map(fn ($i) => $fila[$i] ?? '', $this->quedan());
    }

    public function array(): array
    {
        $saldo = round($this->saldoInicial, 3) . ' ' . $this->unidad;
        $conSaldo = in_array(5, $this->quedan(), true);
        $filas = [
            ["Kardex: {$this->item->nombre}" . ($this->filtro ? "  —  {$this->filtro}" : '')],
            array_column(self::COLUMNAS, 1),
            [$conSaldo ? 'Saldo inicial' : "Saldo inicial: {$saldo}", '', '', '', '', $conSaldo ? $saldo : '', '', ''],
        ];

        foreach ($this->movimientos as $mov) {
            $filas[] = [
                $mov->created_at->format('d/m/Y H:i'),
                $mov->tipo_txt ?? ($mov->es_ajuste ? 'Ajuste' : ucfirst($mov->tipo)),
                $mov->motivo_txt ?? ucfirst(str_replace('_', ' ', $mov->motivo)),
                $mov->entrada > 0 ? round($mov->entrada, 3) : '',
                $mov->salida  > 0 ? round($mov->salida, 3)  : '',
                round($mov->stock_despues, 3) . ' ' . $this->unidad,
                $mov->usuario->apodo ?? $mov->usuario->nombre ?? '—',
                $mov->observacion ?? '',
            ];
        }

        $filas[0] = array_pad($filas[0], 8, '');
        return array_map(fn ($f) => $this->recortar($f), $filas);
    }

    public function columnWidths(): array
    {
        $anchos = [];
        foreach ($this->quedan() as $n => $i) {
            $anchos[\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($n + 1)] = self::COLUMNAS[$i][2];
        }
        return $anchos;
    }

    public function styles(Worksheet $sheet)
    {
        return [];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => fn (AfterSheet $e) => FormatoExcel::aplicar($e->sheet->getDelegate(), 'Kardex: ' . $this->item->nombre, 'Entradas, salidas y saldo en ' . $this->unidad . ($this->filtro ? '  ·  ' . $this->filtro : ''), 2)];
    }

    public function title(): string
    {
        return 'Kardex';
    }
}
