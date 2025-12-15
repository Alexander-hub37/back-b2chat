<?php

namespace App\Services;

use App\Models\Conversation;

class ConversationService
{
    /**
     * Obtiene la conversación activa del cliente o crea una nueva.
     * (Antes: upsertConversation)
     */
    public function getActiveOrCreate(int $clientId): Conversation
    {
        $conversation = Conversation::where('client_id', $clientId)
            ->where('status', 'open')
            ->first();

        if (!$conversation) {
            $conversation = Conversation::create([
                'client_id' => $clientId,
                'status' => 'open',
                'last_message' => null,
                'last_message_at' => now(),
            ]);
        }

        return $conversation;
    }

    public function updateLastMessage(Conversation $conversation, string $text)
    {
        $conversation->update([
            'last_message' => $text,
            'last_message_at' => now()
        ]);
    }
}
