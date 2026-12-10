<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Poner una foto pegando su enlace (en vez de subir el archivo).
 * El servidor descarga la imagen, revisa que de verdad sea una imagen y la guarda
 * en el disco "public", igual que si se hubiera subido desde la computadora.
 */
class FotoDesdeEnlace
{
    public const MAX_BYTES = 2 * 1024 * 1024;

    private const TIPOS = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_GIF  => 'gif',
    ];

    /**
     * Descarga la imagen y devuelve su ruta en el disco "public".
     * Si algo falla lanza un error de validación en el campo $campo, con un mensaje claro.
     *
     * @param  bool  $aceptarEnlaceSiNoBaja  si el servidor no puede conectarse (hay hostings que lo bloquean)
     *                                       se devuelve el enlace tal cual, para que la foto se cargue desde allí.
     */
    public static function guardar(string $url, string $carpeta, string $campo, int $minLado = 0, bool $aceptarEnlaceSiNoBaja = false): string
    {
        $url = self::limpiar($url);
        if (! preg_match('#^https?://#i', $url)) self::error($campo, 'Pega un enlace que empiece con http:// o https://');

        try {
            $resp = Http::timeout(15)->connectTimeout(8)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Panaderia Muruwasi)', 'Accept' => 'image/*'])
                ->get($url);
        } catch (ConnectionException $e) {
            if ($aceptarEnlaceSiNoBaja && self::pareceImagen($url)) return $url;
            self::error($campo, 'No se pudo abrir ese enlace. Revisa que esté bien copiado o descarga la foto y súbela desde tu computadora.');
        }

        if (! $resp->successful()) {
            self::error($campo, 'Ese enlace no se pudo abrir (la página respondió con error ' . $resp->status() . ').');
        }

        $datos = $resp->body();
        if (strlen($datos) > self::MAX_BYTES) self::error($campo, 'La imagen de ese enlace pesa más de 2 MB. Usa una más liviana.');

        $info = @getimagesizefromstring($datos);
        if (! $info || ! isset(self::TIPOS[$info[2]])) {
            self::error($campo, 'Ese enlace no es una imagen. En Google Imágenes haz clic derecho sobre la foto y elige "Copiar dirección de la imagen".');
        }
        if ($minLado && ($info[0] < $minLado || $info[1] < $minLado)) {
            self::error($campo, "La imagen es muy pequeña: tiene que medir al menos {$minLado} × {$minLado} píxeles.");
        }

        $ruta = trim($carpeta, '/') . '/' . Str::random(40) . '.' . self::TIPOS[$info[2]];
        Storage::disk('public')->put($ruta, $datos);
        return $ruta;
    }

    /** ¿La ruta guardada es un enlace de internet (y no un archivo del sistema)? */
    public static function esEnlace(?string $ruta): bool
    {
        return (bool) $ruta && (bool) preg_match('#^https?://#i', $ruta);
    }

    /** Los enlaces de Google Imágenes traen la foto real dentro (imgurl=...). */
    private static function limpiar(string $url): string
    {
        $url = trim($url);
        $q = parse_url($url, PHP_URL_QUERY);
        if ($q) {
            parse_str($q, $p);
            if (! empty($p['imgurl']) && preg_match('#^https?://#i', $p['imgurl'])) return $p['imgurl'];
        }
        return $url;
    }

    private static function pareceImagen(string $url): bool
    {
        return (bool) preg_match('#\.(jpe?g|png|webp|gif)(\?|$)#i', parse_url($url, PHP_URL_PATH) . '?');
    }

    private static function error(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }
}
