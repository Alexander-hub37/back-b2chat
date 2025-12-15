<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role)
    {
        $user = $request->auth_user;

        if (!$user) {
            return response()->json(['message' => 'Usuario no autenticado'], 401);
        }

        if ($user->role !== $role) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        return $next($request);
    }
}
