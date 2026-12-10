<?php

namespace App\Support;

use App\Models\Configuracion;
use Illuminate\Support\Facades\Storage;

/**
 * Logo de la panadería. El admin lo cambia desde Administración › Apariencia
 * (se guarda en el disco "public" y su ruta en configuraciones). Si no subió
 * ninguno, o el archivo ya no está, se usa el logo original de public/img.
 */
class Marca
{
    public const CLAVE = 'logo';
    public const LOGO_ORIGINAL = 'img/logo-muruwasi.jpg';
    public const FAVICON_ORIGINAL = 'img/favicon-muruwasi.png';

    private static ?array $cache = null;

    /** Datos del logo subido (ruta y versión) o null si se usa el original. */
    public static function logoSubido(): ?array
    {
        if (self::$cache !== null) return self::$cache ?: null;
        $logo = Configuracion::obtener(self::CLAVE);
        $ok = is_array($logo) && ! empty($logo['ruta']) && Storage::disk('public')->exists($logo['ruta']);
        self::$cache = $ok ? $logo : [];
        return $ok ? $logo : null;
    }

    public static function personalizado(): bool
    {
        return self::logoSubido() !== null;
    }

    /** Dirección del logo para <img>. Lleva la versión para que el navegador no muestre el anterior. */
    public static function logoUrl(): string
    {
        $logo = self::logoSubido();
        return $logo ? route('marca.logo', ['v' => $logo['v'] ?? 1]) : asset(self::LOGO_ORIGINAL);
    }

    /** Ícono de la pestaña del navegador: el logo subido, o el ícono original. */
    public static function faviconUrl(): string
    {
        return self::personalizado() ? self::logoUrl() : asset(self::FAVICON_ORIGINAL);
    }

    /** Ruta del logo en el disco del servidor, para meterlo en los PDF y en los Excel. */
    public static function logoRuta(): string
    {
        $logo = self::logoSubido();
        if ($logo) {
            $ruta = Storage::disk('public')->path($logo['ruta']);
            if (is_file($ruta)) return $ruta;
        }
        return public_path(self::LOGO_ORIGINAL);
    }

    /** Se llama al cambiar el logo, para que la misma petición ya vea el nuevo. */
    public static function olvidar(): void
    {
        self::$cache = null;
    }
}
