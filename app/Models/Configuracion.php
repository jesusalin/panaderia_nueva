<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

/**
 * Ajustes generales del sistema guardados como clave => valor (JSON).
 * Uso: Configuracion::obtener('orden_menu'); Configuracion::guardar('orden_menu', [...]);
 */
class Configuracion extends Model
{
    protected $table    = 'configuraciones';
    protected $fillable = ['clave', 'valor'];
    protected $casts    = ['valor' => 'array'];

    public static function obtener(string $clave, $porDefecto = null)
    {
        try {
            return static::where('clave', $clave)->first()?->valor ?? $porDefecto;
        } catch (QueryException $e) {
            // La tabla todavía no existe (falta correr "php artisan migrate"): en vez
            // de tumbar todo el sistema, se usa el valor por defecto (p. ej. el menú en
            // su orden original) y el error queda anotado en storage/logs/laravel.log.
            report($e);
            return $porDefecto;
        }
    }

    public static function guardar(string $clave, $valor): void
    {
        static::updateOrCreate(['clave' => $clave], ['valor' => $valor]);
    }

    public static function borrar(string $clave): void
    {
        static::where('clave', $clave)->delete();
    }
}
