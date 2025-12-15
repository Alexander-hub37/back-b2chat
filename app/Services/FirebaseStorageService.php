<?php

namespace App\Services;

use Google\Auth\Credentials\ServiceAccountCredentials;

class FirebaseStorageService
{
    protected $bucket;

    public function __construct()
    {
        $this->bucket = env('FIREBASE_STORAGE_BUCKET');
    }

    public function upload(string $binary, string $mime, string $fileName): string
    {
        $path = storage_path('app/temp_' . $fileName);
        file_put_contents($path, $binary);

        $url = "https://firebasestorage.googleapis.com/v0/b/{$this->bucket}/o?uploadType=media&name=whatsapp_media/{$fileName}";

        $response = \Illuminate\Support\Facades\Http::withHeaders([
            'Content-Type' => $mime
        ])->withBody(
            file_get_contents($path),
            $mime
        )->post($url);

        unlink($path);

        if (!$response->successful()) {
            throw new \Exception('Error subiendo archivo a Firebase');
        }

        return "https://storage.googleapis.com/{$this->bucket}/whatsapp_media/{$fileName}";
    }
}
