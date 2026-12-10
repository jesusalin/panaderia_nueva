<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Precios que ofrece cada proveedor en los datos de ejemplo (sin IGV). Hay de todo: otro más
 * barato (sale la sugerencia de cambiar), otro más caro (no conviene) y un principal que subió.
 * Lo usa DatabaseSeeder, y también se puede correr solo en una base ya sembrada, sin borrar nada:
 *   php artisan db:seed --class=PreciosDemoSeeder
 */
class PreciosDemoSeeder extends Seeder
{
    /** [insumo, proveedor (inicio del nombre), precio, hace cuántos días lo ofreció, nota] */
    public const OFERTAS = [
        ['Harina de trigo panadera', 'Mercado Mayorista',  3.05, 6,  'Don Julio: saco de 50 kg, pago al contado'],
        ['Harina de trigo panadera', 'Insumos Panaderos',  3.35, 12, 'Lista de precios de diciembre'],
        ['Azúcar blanca',            'Mercado Mayorista',  3.40, 4,  null],
        ['Azúcar blanca',            'Insumos Panaderos',  3.75, 12, 'Lista de precios de diciembre'],
        ['Huevos',                   'Mercado Mayorista',  0.50, 3,  'Por jaba de 180 unidades'],
        ['Leche fresca',             'Mercado Mayorista',  3.90, 5,  null],
        ['Mantequilla',              'Distribuidora Lácteos', 29.50, 2, 'Avisaron que subió el precio'],
        ['Mantequilla',              'Mercado Mayorista', 24.50, 1,  'Precio que ofreció Don Julio'],
        ['Margarina',                'Mercado Mayorista',  8.20, 1,  'Precio que ofreció Don Julio'],
        ['Manteca vegetal',          'Mercado Mayorista',  8.90, 7,  null],
        ['Levadura seca instantánea','Molinos del Pacífico', 23.50, 9, null],
        ['Pechuga de pollo',         'Mercado Mayorista', 15.20, 4,  null],
        ['Cacao en polvo',           'Mercado Mayorista', 26.50, 10, null],
    ];

    public function run(): void
    {
        $ahora = now();
        $insumos = DB::table('materia_prima')->pluck('id', 'nombre');
        $proveedores = DB::table('proveedores')->pluck('id', 'nombre');
        $n = 0;
        foreach (self::OFERTAS as [$insumo, $prov, $precio, $hace, $nota]) {
            $idM = $insumos[$insumo] ?? null;
            $idP = $proveedores->first(fn ($id, $nombre) => str_starts_with($nombre, $prov));
            if (!$idM || !$idP) continue;
            DB::table('insumo_proveedor')->updateOrInsert(
                ['id_materia' => $idM, 'id_proveedor' => $idP],
                ['precio_ofrecido' => $precio, 'fecha_precio' => $ahora->copy()->subDays($hace)->toDateString(), 'nota' => $nota, 'created_at' => $ahora, 'updated_at' => $ahora]
            );
            $n++;
        }
        $this->command?->info("Listo: {$n} precio(s) ofrecido(s) por los proveedores.");
    }
}
