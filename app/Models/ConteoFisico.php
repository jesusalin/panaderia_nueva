<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConteoFisico extends Model
{
    protected $table = 'conteos_fisicos';

    protected $fillable = [
        'lote', 'id_materia', 'id_usuario',
        'stock_sistema', 'stock_fisico', 'diferencia', 'causa', 'observacion',
    ];
    // Cantidades como número (sin ceros de sobra al mostrarlas: 25.000 → 25)
    protected $casts = ['stock_sistema' => 'float', 'stock_fisico' => 'float', 'diferencia' => 'float'];

    /** Por qué no coincidió (se elige al guardar el conteo). */
    public const CAUSAS = [
        'merma'      => 'Merma o desperdicio no registrado',
        'produccion' => 'Se usó distinto en producción',
        'compra'     => 'Error al registrar una compra',
        'conteo'     => 'Se contó mal la vez anterior',
        'perdida'    => 'Pérdida o robo',
        'otro'       => 'No se sabe',
    ];

    /** Cada cuántos días se recomienda hacer el conteo de control. */
    public const DIAS_RECOMENDADOS = 7;

    /** Diferencia "grande": vale la pena volver a contar (proporción del stock del sistema). */
    public const DIFERENCIA_GRANDE = 0.10;

    public function getCausaTextoAttribute(): ?string
    {
        return $this->causa ? (self::CAUSAS[$this->causa] ?? $this->causa) : null;
    }

    public function materia()
    {
        return $this->belongsTo(MateriaPrima::class, 'id_materia');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario');
    }

    /**
     * Exactitud de este ítem contado, en %. 100% = coincide exacto.
     * Si el conteo físico superó al del sistema, igual se penaliza
     * (un sobrante también es una imprecisión del inventario).
     */
    public function getExactitudAttribute(): float
    {
        if ($this->stock_sistema <= 0) {
            return $this->stock_fisico == 0 ? 100 : 0;
        }
        $exactitud = 100 - (abs($this->diferencia) / $this->stock_sistema * 100);
        return max(0, round($exactitud, 1));
    }
}
