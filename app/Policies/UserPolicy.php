<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\RolesDeAcceso;

class UserPolicy
{
    use RolesDeAcceso;

    /**
     * Jefes con capacidad para ver usuarios y asignarles roles.
     */
    private function puedeGestionarUsuarios(User $user): bool
    {
        return $this->soloAdministrador($user)
            || $user->hasAnyRole(['jefe de turno', 'enfermera jefe', 'doctor jefe']);
    }

    public function viewAny(User $user): bool
    {
        return $this->puedeGestionarUsuarios($user);
    }

    public function view(User $user, User $record): bool
    {
        return $this->puedeGestionarUsuarios($user);
    }

    public function create(User $user): bool
    {
        return $this->soloAdministrador($user);
    }

    public function update(User $user, User $record): bool
    {
        // Un jefe no puede editar la cuenta del administrador (evita escalar).
        if ($record->hasRole('administrador') && ! $user->hasRole('administrador')) {
            return false;
        }

        return $this->puedeGestionarUsuarios($user);
    }

    public function delete(User $user, User $record): bool
    {
        return $this->soloAdministrador($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->soloAdministrador($user);
    }
}
