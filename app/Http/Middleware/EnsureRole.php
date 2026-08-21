<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        $usuario = $request->user();

        if (! $usuario) {
            throw new AuthenticationException;
        }

        if (! $usuario->role) {
            abort(403, 'Tu usuario todavia no tiene un rol asignado.');
        }

        if (! $usuario->role->activo) {
            abort(403, 'El rol de este usuario esta desactivado.');
        }

        $rolesPermitidos = array_map(
            static fn (string $rol): string => strtoupper($rol),
            $roles
        );

        $rolUsuario = strtoupper($usuario->role->codigo);

        if (! in_array($rolUsuario, $rolesPermitidos, true)) {
            abort(403, 'No tienes permiso para entrar a esta seccion.');
        }

        return $next($request);
    }
}
