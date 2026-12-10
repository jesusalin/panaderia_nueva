<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El menú lateral queda en su orden ordenado (el del código):
 * Dashboard · Productos y producción · Inventario · Compras · Ventas y clientes · Reportes · Administración.
 * Se borra el orden que se había guardado a mano para que se use ese. El admin lo puede
 * volver a cambiar con "Ordenar menú".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('configuraciones')) {
            DB::table('configuraciones')->where('clave', 'orden_menu')->delete();
        }
    }

    public function down(): void
    {
        // No se puede recuperar el orden anterior (se usa el del código).
    }
};
