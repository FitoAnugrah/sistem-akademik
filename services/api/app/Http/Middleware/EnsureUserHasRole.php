<?php

namespace App\Http\Middleware;

use App\Http\Helpers\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request and ensure user has at least one of the specified roles.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return ApiResponse::unauthorized();
        }

        if (empty($roles)) {
            return $next($request);
        }

        if ($user->hasRole('superadmin') && $roles !== ['student']) {
            return $next($request);
        }

        if (! $user->hasAnyRole($roles)) {
            return ApiResponse::forbidden('Anda tidak memiliki izin untuk mengakses sumber daya ini.');
        }

        return $next($request);
    }
}
