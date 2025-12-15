<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;
use Illuminate\Http\Request;

class JwtMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // Leer cookie del request
        $token = $request->cookie('token');

        if (!$token) {
            return response()->json([
                'message' => 'Token no encontrado'
            ], 401);
        }

        try {
            // Decodificar JWT
            $decoded = JWT::decode($token, new Key(env('JWT_SECRET'), 'HS256'));

            // Buscar usuario
            $user = User::find($decoded->sub);

            if (!$user) {
                return response()->json([
                    'message' => 'Usuario no encontrado'
                ], 401);
            }

            // Asignar usuario autenticado al request
            $request->merge(['auth_user' => $user]);
            auth()->setUser($user);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Token inválido o expirado',
                'error' => $e->getMessage()
            ], 401);
        }

        return $next($request);
    }
}
