<?php

namespace App\Support;

use App\Models\Configuracion;

/**
 * Movimiento de los adornos (postres del fondo y espigas). Se puede apagar desde
 * Administración › Apariencia; viene encendido. No depende del ajuste de animaciones
 * de Windows, porque muchas computadoras lo tienen apagado sin saberlo.
 */
class Adornos
{
    public const CLAVE = 'adornos_animados';

    public static function animados(): bool
    {
        try {
            return (bool) Configuracion::obtener(self::CLAVE, true);
        } catch (\Throwable $e) {
            return true;   // páginas de error sin base de datos
        }
    }

    /** Con el movimiento apagado, los dibujos se quedan quietos (se anula su animación). */
    public static function aplicar(string $css): string
    {
        return self::animados() ? $css : preg_replace('/animation(-[a-z]+)?:/', '--quieto$1:', $css);
    }
}
