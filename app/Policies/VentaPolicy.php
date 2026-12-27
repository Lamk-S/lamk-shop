<?php

namespace App\Policies;

use App\Enums\EstadoSesion;
use App\Models\User;
use App\Models\Venta;

class VentaPolicy
{
    /**
     * Con el turno abierto, el efectivo está en la caja de quien lo abrió:
     * solo esa persona o un administrador pueden anular.
     */
    public function anular(User $user, Venta $venta): bool
    {
        if (! $user->can('anular_ventas')) {
            return false;
        }

        $turno = $venta->sesionCaja;

        if (! $turno || $turno->estado_sesion !== EstadoSesion::ABIERTA) {
            return true;
        }

        return (int) $turno->user_id === (int) $user->id || $user->hasRole('administrador');
    }
}
