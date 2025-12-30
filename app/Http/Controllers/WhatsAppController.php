<?php

namespace App\Http\Controllers;

use App\Services\ClientService;
use App\Services\ConversationService;
use App\Services\MessageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Services\WhatsAppMediaService;
use App\Services\FirebaseStorageService;


class WhatsAppController extends Controller
{
    protected $clientService;
    protected $conversationService;
    protected $messageService;
    protected $mediaService;
    protected $storageService;

    public function __construct(
        ClientService $clientService,
        ConversationService $conversationService,
        MessageService $messageService,
        WhatsAppMediaService $mediaService,
        FirebaseStorageService $storageService
    ) {
        $this->clientService = $clientService;
        $this->conversationService = $conversationService;
        $this->messageService = $messageService;
        $this->mediaService = $mediaService;
        $this->storageService = $storageService;
    }

    /**
     * VERIFICAR WEBHOOK META
     */
    public function verifyWebhook(Request $request)
    {
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        if ($mode === 'subscribe' && $token === env('WEBHOOK_VERIFY_TOKEN')) {
            return response($challenge, 200);
        }

        return response('TOKEN INVALIDO', 403);
    }

    /**
     * RECIBIR MENSAJES DE META
     */
    public function receiveWebhook(Request $request)
    {
        $entry = $request->input('entry')[0] ?? null;
        if (!$entry) return response('NO ENTRY', 204);

        $changes = $entry['changes'][0]['value'] ?? null;
        if (!$changes) return response('NO CHANGES', 204);

        $message = $changes['messages'][0] ?? null;
        $contact = $changes['contacts'][0] ?? null;

        if (!$message) return response('NO MESSAGE', 204);

        // -------------------------
        // DATOS DEL CLIENTE
        // -------------------------
        $phone = $message['from'];
        $profileName = $contact['profile']['name'] ?? null;

        $client = $this->clientService->findOrCreate($phone, $profileName);
        $conversation = $this->conversationService->getActiveOrCreate($client->id);

        $type = $message['type'];
        $metaMessageId = $message['id'];

        // -------------------------
        // MENSAJE DE TEXTO
        // -------------------------
        if ($type === 'text') {
            $text = $message['text']['body'];

            $this->messageService->store($conversation->id, [
                'direction'  => 'INCOMING',
                'type'       => 'text',
                'text'       => $text,
                'message_id' => $metaMessageId,
            ]);

            $this->conversationService->updateLastMessage($conversation, $text);

            return response('TEXT OK', 200);
        }

        // -------------------------
        // MENSAJES CON MEDIA
        // -------------------------
        $mediaTypes = ['image', 'video', 'audio', 'document', 'sticker'];

        if (in_array($type, $mediaTypes)) {

            $mediaData = $message[$type];
            $mediaId = $mediaData['id'];
            $caption = $mediaData['caption'] ?? '[MEDIA]';

            try {
                // 1️⃣ Obtener info del media desde Meta
                $mediaInfo = $this->mediaService->getMediaInfo($mediaId);
                $mediaUrl = $mediaInfo['url'];
                $mimeType = $mediaInfo['mime_type'];

                // 2️⃣ Descargar binario
                $downloaded = $this->mediaService->downloadMedia($mediaUrl);
                $binary = $downloaded['binary'];

                // 3️⃣ Generar nombre de archivo
                $extension = explode('/', $mimeType)[1] ?? 'bin';
                $fileName = $mediaId . '.' . $extension;

                // 4️⃣ Subir a Firebase Storage (Service Account)
                $mediaPath = $this->storageService->upload(
                    $binary,
                    $mimeType,
                    $fileName
                );

                // 5️⃣ Guardar mensaje en MySQL
                $this->messageService->store($conversation->id, [
                    'direction'  => 'INCOMING',
                    'type'       => $type,
                    'text'       => $caption,
                    'media_url'  => $mediaPath,
                    'media_type' => $mimeType,
                    'message_id' => $metaMessageId,
                ]);

                // 6️⃣ Actualizar conversación
                $this->conversationService->updateLastMessage($conversation, $caption);

                return response('MEDIA OK', 200);

            } catch (\Exception $e) {
                \Log::error('ERROR MEDIA WHATSAPP', [
                    'error' => $e->getMessage(),
                    'media_id' => $mediaId,
                ]);

                return response('ERROR MEDIA', 500);
            }
        }

        // -------------------------
        // TIPOS NO SOPORTADOS
        // -------------------------
        \Log::warning('TIPO DE MENSAJE NO SOPORTADO', [
            'type' => $type,
            'message' => $message
        ]);

        return response('UNSUPPORTED TYPE', 200);
    }


    /**
     * ENVIAR MENSAJE A META
     */
    public function sendMessage(Request $request)
    {
        $request->validate([
            'to'   => 'required|string',
            'type' => 'required|string|in:text,image,video,audio,document,sticker,template',
        ]);

        $to   = $request->to;
        $type = $request->type;
        $text = $request->text ?? null;

        // -------------------------
        // ASEGURAR CLIENTE Y CONVERSACIÓN
        // -------------------------
        $client = $this->clientService->findOrCreate($to);
        $conversation = $this->conversationService->getActiveOrCreate($client->id);

        $metaUrl = "https://graph.facebook.com/" . env('WHATSAPP_VERSION') .
                "/" . env('WHATSAPP_PHONE_ID') . "/messages";

        $payload = [
            "messaging_product" => "whatsapp",
            "to" => $to,
            "type" => $type
        ];

        $mediaId = null;
        $firebaseUrl = null;
        $mimeType = null;

        // -------------------------
        // TEXTO
        // -------------------------
        if ($type === 'text') {
            $payload['text'] = [
                'body' => $text
            ];
        }

        // -------------------------
        // TEMPLATE
        // -------------------------
        if ($type === 'template') {
            $payload['template'] = [
                'name' => $request->template_name,
                'language' => [
                    'code' => $request->language ?? 'es_419'
                ],
                'components' => $request->components ?? []
            ];
        }

        // -------------------------
        // MEDIA (IMAGE, VIDEO, AUDIO, DOCUMENT, STICKER)
        // -------------------------
        if (in_array($type, ['image', 'video', 'audio', 'document', 'sticker'])) {

            if (!$request->hasFile('file')) {
                return response()->json([
                    'message' => 'Archivo requerido para este tipo'
                ], 400);
            }

            $file = $request->file('file');
            $binary = file_get_contents($file->getRealPath());
            $mimeType = $file->getMimeType();
            $originalName = $file->getClientOriginalName();

            // 1️⃣ SUBIR ARCHIVO A META
            $mediaUploadUrl = "https://graph.facebook.com/" . env('WHATSAPP_VERSION') .
                            "/" . env('WHATSAPP_PHONE_ID') . "/media";

            $response = \Illuminate\Support\Facades\Http::withToken(env('WHATSAPP_TOKEN'))
                ->attach(
                    'file',
                    $binary,
                    $originalName
                )
                ->post($mediaUploadUrl, [
                    'messaging_product' => 'whatsapp',
                    'type' => $type,
                ]);

            if (!$response->successful()) {
                return response()->json([
                    'message' => 'Error subiendo media a Meta'
                ], 500);
            }

            $mediaId = $response->json()['id'];

            // 2️⃣ ARMAR PAYLOAD DE ENVÍO
            $payload[$type] = [
                'id' => $mediaId
            ];

            if ($request->caption ?? false) {
                $payload[$type]['caption'] = $request->caption;
            }

            // 3️⃣ GUARDAR COPIA EN FIREBASE STORAGE
            $extension = $file->getClientOriginalExtension() ?: 'bin';
            $fileName = time() . "_" . $originalName;

            $mediaPath = $this->storageService->upload(
                $binary,
                $mimeType,
                $fileName
            );
        }

        // -------------------------
        // ENVIAR MENSAJE A META
        // -------------------------
        $metaResponse = \Illuminate\Support\Facades\Http::withToken(env('WHATSAPP_TOKEN'))
            ->post($metaUrl, $payload)
            ->json();

        $metaMessageId = $metaResponse['messages'][0]['id'] ?? null;

        // -------------------------
        // GUARDAR MENSAJE OUTGOING
        // -------------------------
        $lastText =
            $type === 'text' ? $text :
            ($type === 'template' ? 'TEMPLATE: ' . ($request->template_name ?? '') :
            ($request->caption ?? '[MEDIA]'));

        $this->messageService->store($conversation->id, [
            'direction'  => 'OUTGOING',
            'type'       => $type,
            'text'       => $lastText,
            'media_url'  => $mediaPath,
            'media_type' => $mimeType,
            'message_id' => $metaMessageId,
        ]);

        // -------------------------
        // ACTUALIZAR CONVERSACIÓN
        // -------------------------
        $this->conversationService->updateLastMessage(
            $conversation,
            $lastText
        );

        return response()->json([
            'success' => true,
            'conversation_id' => $conversation->id,
            'meta_message_id' => $metaMessageId
        ]);
    }


    /**
     * LISTAR CONVERSACIONES ACTIVAS
     */
    public function listConversations()
    {
        return \App\Models\Conversation::with('client')
            ->orderBy('last_message_at', 'DESC')
            ->get();
    }

    /**
     * OBTENER MENSAJES DE UNA CONVERSACION
     */
    public function getMessages($conversationId)
    {
        $messages = \App\Models\Message::where('conversation_id', $conversationId)
            ->orderBy('sent_at', 'ASC')
            ->get();

        // Agregar signed url
        $messages->transform(function ($m) {
            if (!empty($m->media_url)) {
                // media_url ahora contiene el PATH
                $m->media_url = $this->storageService->getSignedUrl($m->media_url, 60);
            }
            return $m;
        });
        

        return $messages;
    }

}
