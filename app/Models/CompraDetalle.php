<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CompraDetalle extends Model {
    protected $table = 'compra_detalles';
    protected $fillable = ['id_compra', 'id_materia', 'cantidad', 'cantidad_recibida', 'precio_unitario', 'subtotal'];
    // Cantidades como número (sin ceros de sobra al mostrarlas: 25.000 → 25)
    protected $casts = ['cantidad' => 'float', 'cantidad_recibida' => 'float', 'precio_unitario' => 'float', 'subtotal' => 'float'];

    protected static function booted(): void
    {
        // Si le compramos un insumo a un proveedor, queda anotado que ese proveedor lo vende
        static::created(function (CompraDetalle $d) {
            InsumoProveedor::anotar((int) $d->id_materia, $d->compra?->id_proveedor ? (int) $d->compra->id_proveedor : null);
        });
    }

    public function compra()  { return $this->belongsTo(Compra::class, 'id_compra'); }
    public function materia() { return $this->belongsTo(MateriaPrima::class, 'id_materia'); }

    /** Lo que de verdad entró (si aún no se recibe, lo pedido) */
    public function getCantidadRealAttribute(): float { return $this->cantidad_recibida ?? $this->cantidad; }
}
