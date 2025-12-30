<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Conversation;
use App\Models\User;

class ConversationController extends Controller
{
    /**
     * LISTAR CONVERSACIONES
     * - Admin: todas
     * - Agente: solo asignadas a él
     */
    public function index(Request $request)
    {
        $user = $request->auth_user;

        if ($user->role === 'admin') {
            return Conversation::with('client', 'assignedUser')
                ->orderBy('last_message_at', 'DESC')
                ->get();
        }

        // Agente
        return Conversation::with('client', 'assignedUser')
            ->where('assigned_user_id', $user->id)
            ->orderBy('last_message_at', 'DESC')
            ->get();
    }

    /**
     * LISTAR CONVERSACIONES SIN ASIGNAR (SOLO ADMIN)
     */
    public function unassigned()
    {
        $user = $request->auth_user;

        if ($user->role !== 'admin') {
            return response()->json([
                'message' => 'No autorizado'
            ], 403);
        }

        return Conversation::with('client')
            ->whereNull('assigned_user_id')
            ->where('status', 'open')
            ->orderBy('last_message_at', 'DESC')
            ->get();
    }

    /**
     * ASIGNAR CONVERSACIÓN A UN AGENTE (SOLO ADMIN)
     */
    public function assign(Request $request, $conversationId)
    {
        $user = $request->auth_user;

        if ($user->role !== 'admin') {
            return response()->json([
                'message' => 'No autorizado'
            ], 403);
        }

        $request->validate([
            'user_id' => 'required|exists:users,id'
        ]);

        $agent = User::find($request->user_id);

        if ($agent->role !== 'agente') {
            return response()->json([
                'message' => 'Solo se puede asignar a usuarios con rol agente'
            ], 422);
        }

        $conversation = Conversation::findOrFail($conversationId);

        $conversation->update([
            'assigned_user_id' => $agent->id
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Conversación asignada correctamente',
            'conversation' => $conversation
        ]);
    }

    public function close($conversationId)
    {
        $user = auth()->user();
        $conversation = Conversation::findOrFail($conversationId);

        // Admin puede cerrar cualquiera
        if ($user->role === 'admin') {
            $conversation->update(['status' => 'closed']);
            return response()->json(['success' => true]);
        }

        // Agente solo si está asignado
        if ($conversation->assigned_user_id !== $user->id) {
            return response()->json([
                'message' => 'No autorizado'
            ], 403);
        }

        $conversation->update(['status' => 'closed']);

        return response()->json(['success' => true]);
    }

}
