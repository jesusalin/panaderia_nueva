<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * "Mi perfil": cada usuario cambia su foto, nombre, apodo, correo y usuario.
 * La contraseña solo la cambia el administrador.
 */
class PerfilController extends Controller
{
    public function edit(Request $request)
    {
        // Recordar la página desde la que se entró, para que "Cancelar" regrese ahí
        // (al guardar se recarga el perfil, así que no basta con la página anterior).
        $anterior = url()->previous();
        $esDelSistema = parse_url($anterior, PHP_URL_HOST) === $request->getHost();
        $esPerfil = str_starts_with(parse_url($anterior, PHP_URL_PATH) ?? '', parse_url(route('perfil.edit'), PHP_URL_PATH));
        if ($esDelSistema && ! $esPerfil && $anterior !== $request->fullUrl()) {
            $request->session()->put('perfil_volver', $anterior);
        }

        return view('perfil.edit', [
            'usuario' => $request->user()->load('rol'),
            'volver'  => $request->session()->get('perfil_volver', route('dashboard')),
        ]);
    }

    public function update(Request $request)
    {
        $u = $request->user();
        $datos = $request->validate([
            'nombre' => 'required|string|max:100',
            'apodo'  => 'nullable|string|max:50',
            'usuario'=> ['required', 'string', 'min:3', 'max:100', 'alpha_dash', Rule::unique('usuarios', 'usuario')->ignore($u->id)],
            'email'  => ['required', 'email', 'max:150', Rule::unique('usuarios', 'email')->ignore($u->id)],
            'foto'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'foto_url' => 'nullable|url|max:1000',
            'quitar_foto' => 'nullable|boolean',
        ], [
            'foto_url.url' => 'Pega un enlace completo, que empiece con http:// o https://',
            'foto.image' => 'La foto debe ser una imagen (JPG, PNG o WEBP).',
            'foto.max'   => 'La foto no puede pesar más de 2 MB.',
            'email.unique' => 'Ese correo ya lo usa otra persona.',
            'usuario.unique' => 'Ese nombre de usuario ya lo usa otra persona.',
            'usuario.alpha_dash' => 'El usuario solo puede tener letras, números, guiones y guiones bajos (sin espacios).',
        ]);

        $cambios = collect($datos)->only(['nombre', 'apodo', 'usuario', 'email'])->all();
        $cambioUsuario = $cambios['usuario'] !== $u->usuario;

        if ($request->hasFile('foto')) {
            $this->borrarFoto($u);
            $cambios['foto_perfil'] = $request->file('foto')->store('perfiles', 'public');
        } elseif ($request->filled('foto_url')) {
            $nueva = \App\Support\FotoDesdeEnlace::guardar($request->input('foto_url'), 'perfiles', 'foto_url');
            $this->borrarFoto($u);
            $cambios['foto_perfil'] = $nueva;
        } elseif ($request->boolean('quitar_foto')) {
            $this->borrarFoto($u);
            $cambios['foto_perfil'] = null;
        }

        $u->update($cambios);
        return redirect()->route('perfil.edit')->with('success', $cambioUsuario
            ? "Tus datos se guardaron. Desde ahora entras con el usuario \"{$u->usuario}\"."
            : 'Tus datos se guardaron.');
    }

    public function password(Request $request)
    {
        $u = $request->user();
        // Solo el administrador cambia contraseñas (la suya aquí y la de los demás en Usuarios)
        abort_unless($u->isAdmin(), 403, 'Solo el administrador puede cambiar contraseñas.');
        $reglas = [
            'password_actual' => 'required|current_password',
            'password'        => 'required|string|min:6|confirmed',
        ];

        $request->validate($reglas, [
            'password_actual.current_password' => 'La contraseña actual no es correcta.',
            'password.confirmed' => 'Las dos contraseñas nuevas no coinciden.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
        ]);

        if (Hash::check($request->password, $u->password)) {
            return back()->withErrors(['password' => 'Elige una contraseña distinta a la que tienes ahora.']);
        }

        $u->update(['password' => $request->password, 'debe_cambiar_password' => false]);
        return redirect()->route('perfil.edit')->with('success', 'Tu contraseña se cambió.');
    }

    /** Muestra la foto de un usuario (solo a usuarios con sesión; no necesita "storage:link"). */
    public function foto(Usuario $usuario)
    {
        abort_unless($usuario->foto_perfil && Storage::disk('public')->exists($usuario->foto_perfil), 404);
        return response()->file(Storage::disk('public')->path($usuario->foto_perfil), [
            'Cache-Control' => 'private, max-age=604800',
        ]);
    }

    private function borrarFoto(Usuario $u): void
    {
        if ($u->foto_perfil) Storage::disk('public')->delete($u->foto_perfil);
    }
}
