<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nuevo orden del menú lateral (el del código):
 * Dashboard · Principales · Ventas y compras · Movimientos · Reportes · Seguridad · Configuración.
 * Cambiaron las secciones (sus data-menu-id), así que el orden guardado a mano ya no
 * corresponde: se borra para que se use el nuevo. El admin lo puede volver a cambiar
 * con "Ordenar menú".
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
