<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El separador de "Principales" se cambió por subtítulos de grupo (Comercial / Inventario).
 * Cambiaron los data-menu-id de esa sección, así que el orden guardado a mano ya no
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
