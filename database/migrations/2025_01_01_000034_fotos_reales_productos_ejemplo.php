<?php

use App\Support\FotosEjemplo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cambia los dibujos de los productos de ejemplo por fotos reales de Wikimedia Commons
 * (por enlace). Solo toca los productos que siguen con su dibujo de ejemplo o sin foto:
 * si ya le pusiste una foto tuya, se respeta.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (config('fotos_ejemplo', []) as $nombre => $f) {
            DB::table('productos')->where('nombre', $nombre)
                ->where(fn ($q) => $q->whereNull('imagen')->orWhere('imagen', '')->orWhere('imagen', 'img/productos/' . $f['dibujo']))
                ->update(['imagen' => FotosEjemplo::url($f['foto'])]);
        }
    }

    public function down(): void
    {
        foreach (config('fotos_ejemplo', []) as $nombre => $f) {
            DB::table('productos')->where('nombre', $nombre)->where('imagen', FotosEjemplo::url($f['foto']))
                ->update(['imagen' => 'img/productos/' . $f['dibujo']]);
        }
    }
};
