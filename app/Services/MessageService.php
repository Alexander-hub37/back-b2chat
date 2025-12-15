<?php

namespace App\Services;

use App\Models\Message;

class MessageService
{
    /**
     * Guarda un mensaje IN y OUT igual que Firestore.
     * (Antes: saveMessageToFirestore)
     */
    public function store(int $conversationId, array $data): Message
    {
        return Message::create([
            'conversation_id' => $conversationId,
            'direction'       => $data['direction'],
            'meta_message_id' => $data['message_id'] ?? null,
            'type'            => $data['type'],
            'text_body'       => $data['text'] ?? null,
            'media_url'       => $data['media_url'] ?? null,
            'media_type'      => $data['media_type'] ?? null,
            'sent_at'         => now(),
        ]);
    }
}
