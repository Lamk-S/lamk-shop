<?php

namespace App\Policies;

use App\Models\SesionCaja;
use App\Models\User;

class SesionCajaPolicy
{
    /** Cierra un turno quien lo abrió o quien gestiona las cajas (administrador). */
    public function cerrar(User $user, SesionCaja $sesion): bool
    {
        return $user->can('cerrar_caja')
            && ((int) $sesion->user_id === (int) $user->id || $user->can('gestionar_cajas'));
    }
}
