<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WhatsAppMediaService
{
    /**
     * Obtener URL real del media desde Meta
     */
    public function getMediaInfo(string $mediaId): array
    {
        $url = "https://graph.facebook.com/" . env('WHATSAPP_VERSION') . "/{$mediaId}";

        $response = Http::withToken(env('WHATSAPP_TOKEN'))->get($url);

        if (!$response->successful()) {
            throw new \Exception('No se pudo obtener info del media');
        }

        return $response->json();
    }

    /**
     * Descargar binario del archivo desde Meta
     */
    public function downloadMedia(string $mediaUrl): array
    {
        $response = Http::withToken(env('WHATSAPP_TOKEN'))
            ->get($mediaUrl);

        if (!$response->successful()) {
            throw new \Exception('No se pudo descargar el media');
        }

        return [
            'binary' => $response->body(),
            'mime' => $response->header('Content-Type')
        ];
    }
}
