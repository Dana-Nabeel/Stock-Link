<?php

namespace App\Http\Middleware;

use App\Http\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** `role:supplier` or `role:store|admin`: the stored role must be one of the listed roles (AC 1.10, NFR-3). */
final class EnsureRole
{
    public function handle(Request $request, Closure $next, string $roles): Response
    {
        $role = $request->user()?->getAttribute('role');

        if (! in_array($role, explode('|', $roles), true)) {
            return ApiResponse::error('Forbidden', 403);
        }

        return $next($request);
    }
}
