<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarTokenEscaner
{
    public function handle(Request $request, Closure $next): Response
    {
        $esperado = (string) config('escaner.token');

        // Sin clave configurada la API queda cerrada, no abierta.
        abort_if($esperado === '', 503, 'El escáner remoto no está configurado.');
        abort_unless(hash_equals($esperado, (string) $request->header('X-Scanner-Token')), 401, 'Clave del escáner no válida.');

        return $next($request);
    }
}
