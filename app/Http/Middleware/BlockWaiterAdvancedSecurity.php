<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockWaiterAdvancedSecurity
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (
            $request->user()?->tieneRol('MESERO')
            && (
                $request->routeIs('security.edit')
                || $request->is('user/passkeys*')
                || $request->is('user/two-factor*')
                || $request->is('passkeys/confirm*')
            )
        ) {
            abort(404);
        }

        return $next($request);
    }
}
