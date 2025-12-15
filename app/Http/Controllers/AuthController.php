<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role'     => 'in:admin,agente', 
        ]);

        $user = User::create([
            'name'  => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'] ?? 'agente',
        ]);

        return response()->json([
            'message' => 'Usuario registrado exitosamente',
            'user'    => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role,
            ]
        ], 201);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string'
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json(['message' => 'Credenciales incorrectas'], 401);
        }

        $payload = [
            'sub' => $user->id,
            'email' => $user->email,
            'role' => $user->role,
            'iat' => time(),
            'exp' => time() + (60 * 60 * 24) 
        ];

        $jwt = JWT::encode($payload, env('JWT_SECRET'), 'HS256');

        $cookie = cookie(
            'token',
            $jwt,
            60 * 24, 
            '/',
            null,
            false,  
            true,  
            false, 
            'Strict' 
        );

        return response()->json([
            'message' => 'Login exitoso',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role
            ]
        ])->cookie($cookie);
    }

    public function logout()
    {
        // Crear cookie vacía con expiración inmediata
        $cookie = cookie(
            'token',        // nombre
            '',             // valor vacío
            -1,             // duración negativa = expira
            '/',            // path
            null,           // dominio
            true,           // secure
            true,           // httpOnly
            false,          // raw
            'Strict'        // SameSite
        );

        return response()->json([
            'message' => 'Logout exitoso'
        ])->cookie($cookie);
    }

}
