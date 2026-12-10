<?php

namespace App\Exports;

use App\Models\Venta;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Exporta el historial de ventas a Excel, para llevar evidencia de las
 * transacciones (anexos de tesis, cuadre de caja, etc.).
 */
class VentasExport implements FromQuery, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithEvents, WithTitle
{
    public function __construct(
        protected ?string $fechaDesde = null,
        protected ?string $fechaHasta = null,
        protected ?array $cols = null,   // columnas elegidas al exportar (null = todas)
    ) {}

    /** Clave de cada columna (null = siempre sale) y su ancho. */
    private const CLAVES = [null, 'fecha', 'cliente', 'vendedor', 'pago', 'operacion', 'gravada', 'igv', 'total', 'recibido', 'vuelto', 'estado', 'motivo'];
    private const ANCHOS = [14, 18, 26, 20, 12, 14, 13, 14, 12, 11, 10, 13, 30];

    private function quedan(): array
    {
        return array_keys(array_filter(self::CLAVES, fn ($c) => $c === null || $this->cols === null || in_array($c, $this->cols, true)));
    }

    private function recortar(array $fila): array
    {
        return array_map(fn ($i) => $fila[$i], $this->quedan());
    }

    public function query()
    {
        $query = Venta::with(['usuario', 'cliente'])->orderBy('fecha_venta');

        if ($this->fechaDesde) $query->whereDate('fecha_venta', '>=', $this->fechaDesde);
        if ($this->fechaHasta) $query->whereDate('fecha_venta', '<=', $this->fechaHasta);

        return $query;
    }

    public function headings(): array
    {
        return $this->recortar([
            'N° Venta', 'Fecha', 'Cliente', 'Vendedor',
            'Pago', 'N° operación', 'Op. gravada', 'IGV (incluido)', 'Total', 'Recibido', 'Vuelto', 'Estado', 'Motivo de anulación',
        ]);
    }

    public function map($venta): array
    {
        return $this->recortar([
            $venta->numero_venta,
            $venta->fecha_venta->format('d/m/Y H:i'),
            $venta->cliente->nombre ?? 'General',
            $venta->usuario->nombre ?? '—',
            $venta->medio['texto'],
            $venta->numero_operacion ?? '',
            round($venta->subtotal, 2),
            round($venta->igv, 2),
            round($venta->total, 2),
            $venta->monto_recibido !== null ? round($venta->monto_recibido, 2) : '',
            $venta->vuelto !== null ? round($venta->vuelto, 2) : '',
            ucfirst($venta->estado),
            $venta->motivo_anulacion ?? '',
        ]);
    }

    public function columnWidths(): array
    {
        $anchos = [];
        foreach ($this->quedan() as $n => $i) {
            $anchos[\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($n + 1)] = self::ANCHOS[$i];
        }
        return $anchos;
    }

    public function styles(Worksheet $sheet)
    {
        return [];
    }

    public function title(): string
    {
        return 'Ventas';
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => fn (AfterSheet $e) => FormatoExcel::aplicar($e->sheet->getDelegate(), 'Lista de ventas', $this->fechaDesde || $this->fechaHasta ? 'Del ' . ($this->fechaDesde ? \Carbon\Carbon::parse($this->fechaDesde)->format('d/m/Y') : 'inicio') . ' al ' . ($this->fechaHasta ? \Carbon\Carbon::parse($this->fechaHasta)->format('d/m/Y') : 'hoy') : 'Todas las ventas', 1)];
    }
}
