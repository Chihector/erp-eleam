<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Spatie\Permission\Models\Role;

/**
 * Inicio de sesión y creación de cuentas con Google.
 *
 * - Si el correo de Google ya existe como usuario, se vincula e inicia sesión.
 * - Si no existe, se crea la cuenta con el rol mínimo "solo lectura"; un
 *   administrador debe asignarle el rol real (enfermera jefe, doctor jefe,
 *   etc.) desde el panel.
 */
class GoogleController
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        $login = route('filament.admin.auth.login');

        try {
            $google = Socialite::driver('google')->user();
        } catch (\Throwable) {
            return redirect($login)->with('error', 'No se pudo completar el inicio de sesión con Google.');
        }

        $email = Str::lower(trim((string) $google->getEmail()));

        if ($email === '') {
            return redirect($login)->with('error', 'Tu cuenta de Google no entregó un correo electrónico.');
        }

        $usuario = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $usuario) {
            $usuario = User::create([
                'nombre' => $google->getName() ?: Str::before($email, '@'),
                'apellido' => '',
                'email' => $email,
                'google_id' => $google->getId(),
                'password' => Str::password(24),
            ]);

            // Rol inicial mínimo; el administrador lo cambia en el panel.
            if (Role::where('name', 'solo lectura')->exists()) {
                $usuario->assignRole('solo lectura');
            }
        } elseif (blank($usuario->google_id)) {
            $usuario->forceFill(['google_id' => $google->getId()])->save();
        }

        if (! $usuario->hasAnyRole(User::ROLES_PANEL)) {
            return redirect($login)->with('error', 'Tu cuenta aún no tiene un rol asignado. Contacta al administrador.');
        }

        Auth::login($usuario, remember: true);
        request()->session()->regenerate();

        return redirect()->intended(route('filament.admin.pages.dashboard'));
    }
}
