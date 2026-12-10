<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use App\Support\FotoDesdeEnlace;
use App\Support\Marca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Administración › Apariencia: el admin sube el logo de la panadería sin tocar el código.
 * El logo sale en el menú lateral, en el inicio de sesión y en la pestaña del navegador.
 */
class AparienciaController extends Controller
{
    public function index()
    {
        return view('apariencia.index', ['personalizado' => Marca::personalizado(), 'animados' => \App\Support\Adornos::animados()]);
    }

    public function guardarLogo(Request $request)
    {
        $request->validate([
            'logo'     => 'required_without:logo_url|nullable|file|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:min_width=64,min_height=64',
            'logo_url' => 'nullable|url|max:1000',
        ], [
            'logo.required_without' => 'Elige una imagen para el logo o pega su enlace.',
            'logo.image'      => 'El archivo tiene que ser una imagen (JPG, PNG o WEBP).',
            'logo.mimes'      => 'El archivo tiene que ser una imagen (JPG, PNG o WEBP).',
            'logo.max'        => 'La imagen pesa más de 2 MB. Usa una más liviana.',
            'logo.dimensions' => 'La imagen es muy pequeña: tiene que medir al menos 64 × 64 píxeles.',
            'logo_url.url'    => 'Pega un enlace completo, que empiece con http:// o https://',
        ]);

        $anterior = Marca::logoSubido();
        // El logo sale en los PDF y Excel, así que se descarga siempre (no se guarda solo el enlace)
        $ruta = $request->hasFile('logo')
            ? $request->file('logo')->store('marca', 'public')
            : FotoDesdeEnlace::guardar($request->input('logo_url'), 'marca', 'logo_url', 64);
        Configuracion::guardar(Marca::CLAVE, ['ruta' => $ruta, 'v' => time()]);
        if ($anterior && $anterior['ruta'] !== $ruta) Storage::disk('public')->delete($anterior['ruta']);
        Marca::olvidar();

        return redirect()->route('apariencia.index')->with('success', 'Listo: el logo nuevo ya se ve en el menú y en el inicio de sesión.');
    }

    /** Enciende o apaga el movimiento de los postres y las espigas (para todos los usuarios). */
    public function animaciones(Request $request)
    {
        $on = $request->boolean('animados');
        Configuracion::guardar(\App\Support\Adornos::CLAVE, $on);
        return redirect()->route('apariencia.index')->with('success', $on ? 'Listo: los adornos vuelven a moverse.' : 'Listo: los adornos se quedan quietos.');
    }

    public function quitarLogo()
    {
        if ($logo = Marca::logoSubido()) Storage::disk('public')->delete($logo['ruta']);
        Configuracion::borrar(Marca::CLAVE);
        Marca::olvidar();

        return redirect()->route('apariencia.index')->with('success', 'Se volvió a poner el logo original.');
    }

    /** Entrega el logo subido. Es pública porque también sale en el inicio de sesión. */
    public function logo()
    {
        $logo = Marca::logoSubido();
        if (! $logo) return redirect(asset(Marca::LOGO_ORIGINAL));
        return response()->file(Storage::disk('public')->path($logo['ruta']), [
            'Cache-Control' => 'public, max-age=31536000',
        ]);
    }
}
