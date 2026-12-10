<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un proveedor que vende un insumo, con el precio que ofrece (si se sabe). */
class InsumoProveedor extends Model
{
    protected $table = 'insumo_proveedor';
    protected $fillable = ['id_materia', 'id_proveedor', 'precio_ofrecido', 'fecha_precio', 'nota'];
    protected $casts = ['precio_ofrecido' => 'decimal:2', 'fecha_precio' => 'date'];

    public function materia()   { return $this->belongsTo(MateriaPrima::class, 'id_materia'); }
    public function proveedor() { return $this->belongsTo(Proveedor::class, 'id_proveedor'); }

    /** Deja anotado que este proveedor vende el insumo (si no estaba). */
    public static function anotar(int $idMateria, ?int $idProveedor): void
    {
        if ($idProveedor) static::firstOrCreate(['id_materia' => $idMateria, 'id_proveedor' => $idProveedor]);
    }
}
