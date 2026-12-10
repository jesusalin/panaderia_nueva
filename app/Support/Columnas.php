<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Columnas y secciones que el usuario elige al exportar un reporte a PDF o Excel.
 *
 * Las opciones de cada reporte se escriben como clave => etiqueta, o agrupadas:
 *   ['Secciones del PDF' => ['resumen' => 'Resumen', ...], 'Columnas' => ['stock' => 'Stock', ...]]
 * Si la petición no trae "cols" (enlace directo, sin pasar por la ventana) salen todas, como antes.
 */
class Columnas
{
    /** Todas las claves de las opciones, aunque vengan agrupadas. */
    public static function claves(array $opciones): array
    {
        $claves = [];
        foreach ($opciones as $k => $v) {
            if (is_array($v)) array_push($claves, ...array_keys($v));
            else $claves[] = $k;
        }
        return $claves;
    }

    /** Las claves que el usuario dejó marcadas. */
    public static function elegidas(Request $request, array $opciones): array
    {
        $todas = self::claves($opciones);
        $pedidas = $request->input('cols');
        if (! is_array($pedidas)) return $todas;
        return array_values(array_intersect($todas, $pedidas));
    }
}
