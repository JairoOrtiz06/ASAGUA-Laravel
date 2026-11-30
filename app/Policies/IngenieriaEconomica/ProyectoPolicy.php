<?php

namespace App\Policies\IngenieriaEconomica;

use App\Models\IngenieriaEconomica\Proyecto;
use App\Models\User;

class ProyectoPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->rol, ['Contador', 'Auditor'], true);
    }

    public function create(User $user): bool
    {
        return $user->rol === 'Contador';
    }

    public function view(User $user, Proyecto $proyecto): bool
    {
        if ($user->rol === 'Auditor') {
            return true;
        }

        return $user->rol === 'Contador' && (int) $user->getKey() === (int) $proyecto->id_usuario;
    }

    public function update(User $user, Proyecto $proyecto): bool
    {
        return $user->rol === 'Contador' && (int) $user->getKey() === (int) $proyecto->id_usuario;
    }

    public function delete(User $user, Proyecto $proyecto): bool
    {
        return $user->rol === 'Contador' && (int) $user->getKey() === (int) $proyecto->id_usuario;
    }
}
