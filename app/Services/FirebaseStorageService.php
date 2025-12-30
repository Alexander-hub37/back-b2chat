<?php

namespace App\Services;

use Google\Cloud\Storage\StorageClient;

class FirebaseStorageService
{
    protected string $bucketName;
    protected StorageClient $storage;
    protected $bucket;

    public function __construct()
    {
        $this->bucketName = env('FIREBASE_STORAGE_BUCKET');

        $b64 = env('FIREBASE_SERVICE_ACCOUNT_B64');
        if (!$b64) {
            throw new \Exception('FIREBASE_SERVICE_ACCOUNT_B64 no está configurado en .env');
        }

        $json = base64_decode($b64, true);
        if ($json === false) {
            throw new \Exception('FIREBASE_SERVICE_ACCOUNT_B64 no es un base64 válido');
        }

        $keyFile = json_decode($json, true);
        if (!$keyFile || !is_array($keyFile)) {
            throw new \Exception('El Service Account JSON es inválido');
        }

        $this->storage = new StorageClient([
            'keyFile' => $keyFile,
        ]);

        $this->bucket = $this->storage->bucket($this->bucketName);
    }

    /**
     * Sube un archivo al bucket y retorna el PATH (no URL pública).
     * Ejemplo: whatsapp_media/archivo.jpg
     */
    public function upload(string $binary, string $mime, string $fileName): string
    {
        $objectPath = "whatsapp_media/{$fileName}";

        $this->bucket->upload($binary, [
            'name' => $objectPath,
            'metadata' => [
                'contentType' => $mime,
            ],
        ]);

        // ✅ Retornamos el PATH, no una URL
        return $objectPath;
    }

    /**
     * Genera URL firmada temporal para lectura
     */
    public function getSignedUrl(string $objectPath, int $minutes = 60): string
    {
        $object = $this->bucket->object($objectPath);

        return $object->signedUrl(
            new \DateTime("+{$minutes} minutes"),
            [
                'version' => 'v4', // recomendado
            ]
        );
    }
}
