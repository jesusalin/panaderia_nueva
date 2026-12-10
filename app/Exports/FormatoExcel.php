<?php

namespace App\Exports;

use App\Support\Marca;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Formato común de todos los Excel del sistema, para que se vean ordenados y con la identidad
 * de la panadería: encabezado con logo, título y fecha; encabezados de columna en azul; soles con
 * "S/ 1,234.50"; números a la derecha; filas alternadas; totales resaltados; estados en color;
 * filtros y encabezado fijo; y la hoja lista para imprimir (horizontal, al ancho de la página).
 *
 * Cada exportación deja su tabla con los encabezados en $filaEncabezado (y lo que haya arriba,
 * como un título viejo, se reemplaza) y llama a FormatoExcel::aplicar() en su evento AfterSheet.
 */
class FormatoExcel
{
    private const AZUL = '2E3F99';
    private const TINTA = '1B2350';
    private const ORO = '9A6A0B';
    private const GRIS = '5F6582';
    private const BORDE = 'E1E4EC';
    private const ZEBRA = 'F6F7FB';
    private const TOTAL = 'E8EBF6';

    /** Columnas de texto largo: se ajustan en varias líneas en vez de estirarse. */
    private const LARGAS = '/detalle|observaci|proveedores|motivo de anulaci/i';
    /** Columnas de dinero (si traen números). */
    private const DINERO = '/s\/|costo|valor|total|gasto|precio|ingreso|ganancia|igv|recibido|vuelto|gravada/i';

    public static function aplicar(Worksheet $hoja, string $titulo, ?string $detalle = null, int $filaEncabezado = 1): void
    {
        // 1) Quitar lo que hubiera arriba de los encabezados y dejar 4 filas para el encabezado nuevo
        if ($filaEncabezado > 1) $hoja->removeRow(1, $filaEncabezado - 1);
        $hoja->insertNewRowBefore(1, 4);
        $fEnc = 5;

        $ultimaCol = Coordinate::columnIndexFromString($hoja->getHighestDataColumn($fEnc));
        $ultimaFila = $hoja->getHighestDataRow();
        $L = fn (int $c) => Coordinate::stringFromColumnIndex($c);
        $rango = fn (int $f) => 'A' . $f . ':' . $L($ultimaCol) . $f;

        $hoja->setShowGridlines(false);
        $hoja->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10.5);

        // 2) Encabezado: nombre, título y datos del reporte (con el logo a la derecha)
        $quien = auth()->user()->nombre ?? null;
        $hoja->setCellValue('A1', 'Panadería Muruwasi');
        $hoja->setCellValue('A2', $titulo);
        $hoja->setCellValue('A3', trim(($detalle ? $detalle . '  ·  ' : '') . 'Generado el ' . now()->format('d/m/Y H:i') . ($quien ? ' por ' . $quien : '')));
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(10)->getColor()->setRGB(self::ORO);
        $hoja->getStyle('A2')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB(self::TINTA);
        $hoja->getStyle('A3')->getFont()->setSize(9.5)->getColor()->setRGB(self::GRIS);
        $hoja->getRowDimension(2)->setRowHeight(24);
        $hoja->getRowDimension(4)->setRowHeight(8);
        $hoja->getStyle($rango(4))->getBorders()->getBottom()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::AZUL);

        // 3) Encabezados de columna
        $enc = $hoja->getStyle($rango($fEnc));
        $enc->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $enc->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::AZUL);
        $enc->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $hoja->getRowDimension($fEnc)->setRowHeight(30);

        // 4) Qué tipo de dato tiene cada columna
        $tipos = [];
        for ($c = 1; $c <= $ultimaCol; $c++) {
            $titulo = (string) $hoja->getCell($L($c) . $fEnc)->getValue();
            $n = $num = $txt = 0; $largo = mb_strlen($titulo);
            for ($f = $fEnc + 1; $f <= $ultimaFila; $f++) {
                $v = $hoja->getCell($L($c) . $f)->getValue();
                if ($v === null || $v === '') continue;
                $n++;
                if (is_int($v) || is_float($v)) $num++;
                elseif (preg_match('/^[+\-]?[\d.,]+\s?(%|[a-zA-Z]{1,4}|días?)?$/u', trim((string) $v))) $txt++;
                $largo = max($largo, mb_strlen((string) $v));
            }
            $esNumero = $n > 0 && ($num + $txt) / $n >= .6;
            $tipos[$c] = [
                'derecha' => $esNumero,
                'dinero'  => $num > 0 && preg_match(self::DINERO, $titulo),
                'cantidad'=> $num > 0 && ! preg_match(self::DINERO, $titulo) && ! preg_match('/operaci|n°|n\.°|compras$|ventas$|veces|registros|movimientos|días/i', $titulo),
                'largo'   => (bool) preg_match(self::LARGAS, $titulo),
                'ancho'   => $largo,
            ];
        }

        // 5) Filas de datos: alineación, formatos, filas alternadas, totales y estados en color
        $datosHasta = $ultimaFila;
        for ($f = $fEnc + 1; $f <= $ultimaFila; $f++) {
            $primera = trim((string) $hoja->getCell('A' . $f)->getValue());
            $esTotal = (bool) preg_match('/^total/i', $primera);
            $esSub = (bool) preg_match('/^saldo inicial/i', $primera);
            $fila = $hoja->getStyle($rango($f));
            $fila->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $fila->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::BORDE);

            if ($esTotal) {
                if ($datosHasta === $ultimaFila) $datosHasta = $f - 1;
                $fila->getFont()->setBold(true)->getColor()->setRGB(self::TINTA);
                $fila->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::TOTAL);
                $fila->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::AZUL);
            } elseif ($esSub) {
                $fila->getFont()->setItalic(true)->setBold(true);
                $fila->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FBF6E8');
            } elseif (($f - $fEnc) % 2 === 0) {
                $fila->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::ZEBRA);
            }
            $hoja->getRowDimension($f)->setRowHeight(-1);
        }

        foreach ($tipos as $c => $t) {
            $col = $L($c);
            $rCol = $col . ($fEnc + 1) . ':' . $col . max($ultimaFila, $fEnc + 1);
            if ($t['derecha']) {
                $hoja->getStyle($col . $fEnc . ':' . $col . $ultimaFila)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }
            if ($t['dinero']) $hoja->getStyle($rCol)->getNumberFormat()->setFormatCode('"S/ "#,##0.00');
            elseif ($t['cantidad']) $hoja->getStyle($rCol)->getNumberFormat()->setFormatCode('#,##0.###;-#,##0.###;0');
            if ($t['largo']) $hoja->getStyle($rCol)->getAlignment()->setWrapText(true);

            // ancho: según el contenido, con un mínimo y un máximo para que nada se corte ni se estire de más
            $ancho = $t['largo'] ? 44 : min(max($t['ancho'] + 4, 10), 42);
            if ($t['dinero']) $ancho = max($ancho, 13);
            $hoja->getColumnDimension($col)->setAutoSize(false)->setWidth($ancho);

            // estados en color
            $tituloCol = (string) $hoja->getCell($col . $fEnc)->getValue();
            if (preg_match('/^estado|^obs/i', $tituloCol)) {
                for ($f = $fEnc + 1; $f <= $ultimaFila; $f++) {
                    $v = mb_strtolower((string) $hoja->getCell($col . $f)->getValue());
                    $color = match (true) {
                        str_contains($v, 'agotad') || str_contains($v, 'no cuadra') || str_contains($v, 'anulad') => 'B42318',
                        str_contains($v, 'bajo') || str_contains($v, 'por recibir') || str_contains($v, 'pendiente') => self::ORO,
                        str_contains($v, 'normal') || str_contains($v, 'completad') || str_contains($v, 'recibid') => '2F7350',
                        default => null,
                    };
                    if ($color) $hoja->getStyle($col . $f)->getFont()->setBold(true)->getColor()->setRGB($color);
                }
            }
        }
        // un pequeño margen dentro de cada celda, para que los números a la derecha no se peguen al texto de al lado
        $hoja->getStyle('A' . $fEnc . ':' . $L($ultimaCol) . $ultimaFila)->getAlignment()->setIndent(1);
        // los textos del encabezado de la hoja no deben ensanchar la columna A: se dejan desbordar
        $hoja->getStyle('A1:A3')->getAlignment()->setWrapText(false);

        self::logo($hoja, $L($ultimaCol));

        // 6) Encabezado fijo al bajar, filtros y hoja lista para imprimir
        $hoja->freezePane('A' . ($fEnc + 1));
        if ($datosHasta > $fEnc) $hoja->setAutoFilter('A' . $fEnc . ':' . $L($ultimaCol) . $datosHasta);
        $pag = $hoja->getPageSetup();
        $pag->setOrientation($ultimaCol > 6 ? PageSetup::ORIENTATION_LANDSCAPE : PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd($fEnc, $fEnc);
        $hoja->getPageMargins()->setTop(.5)->setBottom(.6)->setLeft(.4)->setRight(.4);
        $hoja->getHeaderFooter()->setOddFooter('&L&8Panadería Muruwasi · ' . $titulo . '&R&8Página &P de &N');
        $hoja->setSelectedCell('A' . ($fEnc + 1));
    }

    /** El logo de la panadería en la esquina superior derecha. */
    private static function logo(Worksheet $hoja, string $columna): void
    {
        try {
            $ruta = Marca::logoRuta();
            if (! is_file($ruta)) return;
            $d = new Drawing();
            $d->setName('Logo')->setPath($ruta)->setHeight(46)->setCoordinates($columna . '1')->setOffsetX(0)->setOffsetY(2)->setWorksheet($hoja);
            // que quede pegado al borde derecho de la última columna
            $d->setOffsetX(max(0, (int) ($hoja->getColumnDimension($columna)->getWidth() * 7) - 50));
        } catch (\Throwable $e) {
            // sin logo no pasa nada
        }
    }
}
