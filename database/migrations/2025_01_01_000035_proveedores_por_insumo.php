<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Un insumo lo pueden vender varios proveedores. Aquí se guarda quién lo vende y, si se sabe,
 * el precio que ofrece (cotización, aunque todavía no se le haya comprado).
 * El proveedor principal sigue en materia_prima.id_proveedor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insumo_proveedor', function (Blueprint $t) {
            $t->id();
            $t->foreignId('id_materia')->constrained('materia_prima')->cascadeOnDelete();
            $t->foreignId('id_proveedor')->constrained('proveedores')->cascadeOnDelete();
            $t->decimal('precio_ofrecido', 10, 2)->nullable()->comment('Sin IGV, por unidad del insumo');
            $t->date('fecha_precio')->nullable();
            $t->string('nota', 150)->nullable();
            $t->timestamps();
            $t->unique(['id_materia', 'id_proveedor']);
        });

        // Lo que ya se sabe: el proveedor principal de cada insumo y a quién se le ha comprado
        $ahora = now();
        $pares = DB::table('materia_prima')->whereNotNull('id_proveedor')->get(['id as id_materia', 'id_proveedor'])
            ->map(fn ($r) => [(int) $r->id_materia, (int) $r->id_proveedor]);
        $deCompras = DB::table('compra_detalles')->join('compras', 'compras.id', '=', 'compra_detalles.id_compra')
            ->whereNotNull('compras.id_proveedor')->distinct()->get(['compra_detalles.id_materia', 'compras.id_proveedor'])
            ->map(fn ($r) => [(int) $r->id_materia, (int) $r->id_proveedor]);
        $filas = $pares->concat($deCompras)->unique(fn ($p) => $p[0] . '-' . $p[1])
            ->map(fn ($p) => ['id_materia' => $p[0], 'id_proveedor' => $p[1], 'created_at' => $ahora, 'updated_at' => $ahora])->values();
        foreach ($filas->chunk(200) as $lote) DB::table('insumo_proveedor')->insert($lote->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('insumo_proveedor');
    }
};
