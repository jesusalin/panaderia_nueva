<?php

namespace App\Support;

/**
 * Fotos reales (Wikimedia Commons) de los productos de ejemplo, con su dibujo de respaldo.
 * La lista está en config/fotos_ejemplo.php.
 */
class FotosEjemplo
{
    public const COMMONS = 'https://commons.wikimedia.org/wiki/';

    /** Enlace directo a la imagen, en un tamaño liviano (Commons la entrega ya achicada). */
    public static function url(string $archivo, int $ancho = 640): string
    {
        return self::COMMONS . 'Special:FilePath/' . rawurlencode(str_replace(' ', '_', $archivo)) . '?width=' . $ancho;
    }

    /** Página de la foto en Commons (autor y licencia). */
    public static function pagina(string $archivo): string
    {
        return self::COMMONS . 'File:' . rawurlencode(str_replace(' ', '_', $archivo));
    }

    /** nombre del producto => enlace de la foto real */
    public static function porProducto(): array
    {
        return collect(config('fotos_ejemplo', []))->map(fn ($f) => self::url($f['foto']))->all();
    }

    /** enlace de la foto real => dibujo de respaldo (para cuando la foto no carga) */
    public static function respaldos(): array
    {
        return collect(config('fotos_ejemplo', []))
            ->mapWithKeys(fn ($f) => [self::url($f['foto']) => asset('img/productos/' . $f['dibujo'])])->all();
    }

    /** Si la imagen guardada es una foto de Commons, la página para ver su autor y licencia. */
    public static function creditoDe(?string $imagen): ?string
    {
        if (! $imagen || ! str_starts_with($imagen, self::COMMONS . 'Special:FilePath/')) return null;
        $archivo = rawurldecode(strtok(substr($imagen, strlen(self::COMMONS . 'Special:FilePath/')), '?'));
        return self::pagina(str_replace('_', ' ', $archivo));
    }
}
