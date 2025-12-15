<?php

namespace App\Services;

use App\Models\Client;

class ClientService
{
    /**
     * Busca cliente por teléfono o lo crea.
     * (Antes: checkAndInsertPeopleCollection)
     */
    public function findOrCreate(string $phone, ?string $profileName = null): Client
    {
        $client = Client::where('phone', $phone)->first();

        if (!$client) {
            $client = Client::create([
                'phone' => $phone,
                'profile_name' => $profileName
            ]);
        } elseif ($profileName && $client->profile_name !== $profileName) {
            // Actualiza perfil si viene uno nuevo
            $client->update([
                'profile_name' => $profileName
            ]);
        }

        return $client;
    }
}
