<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\WhatsAppController;


Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('jwt')->group(function () {

    Route::get('/profile', function () {
        return auth()->user();
    });

});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('jwt');

Route::get('/webhook', [WhatsAppController::class, 'verifyWebhook']);
Route::post('/webhook', [WhatsAppController::class, 'receiveWebhook']);

// ENVIAR MENSAJE
Route::post('/send-message', [WhatsAppController::class, 'sendMessage'])
    ->middleware('jwt');

// LISTAR CONVERSACIONES
Route::get('/conversations', [WhatsAppController::class, 'listConversations'])
    ->middleware('jwt');

// HISTORIAL DE MENSAJES
Route::get('/conversations/{id}/messages', [WhatsAppController::class, 'getMessages'])
    ->middleware('jwt');