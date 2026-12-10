<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Pone las fotos de ejemplo (public/img/productos) a los productos de ejemplo que
 * todavía no tienen foto. Así no hace falta volver a sembrar la base de datos.
 * Solo toca productos sin foto: si ya le pusiste una, se respeta.
 */
return new class extends Migration
{
    private const FOTOS = [
        'Pan francés' => 'frances.jpg', 'Pan ciabatta' => 'ciabatta.jpg', 'Pan de yema' => 'yema.jpg',
        'Pan chancay' => 'chancay.jpg', 'Pan integral' => 'integral.jpg', 'Pan de molde' => 'molde.jpg',
        'Torta de chocolate' => 'torta-chocolate.jpg', 'Torta tres leches' => 'tres-leches.jpg',
        'Keke de naranja' => 'keke-naranja.jpg', 'Alfajor de maicena' => 'alfajor.jpg',
        'Galleta de avena' => 'galleta-avena.jpg', 'Empanada de carne' => 'empanada-carne.jpg',
        'Empanada de pollo' => 'empanada-pollo.jpg',
    ];

    public function up(): void
    {
        foreach (self::FOTOS as $nombre => $foto) {
            DB::table('productos')->where('nombre', $nombre)
                ->where(fn ($q) => $q->whereNull('imagen')->orWhere('imagen', ''))
                ->update(['imagen' => 'img/productos/' . $foto]);
        }
    }

    public function down(): void
    {
        DB::table('productos')->where('imagen', 'like', 'img/productos/%')->update(['imagen' => null]);
    }
};
