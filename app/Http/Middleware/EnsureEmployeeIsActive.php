<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmployeeIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $user->loadMissing('empleado');

            abort_if($user->empleado && ! $user->empleado->activo, 403, 'Tu empleado esta inactivo. Contacta al administrador.');
        }

        return $next($request);
    }
}
