<?php

namespace App\Services;

use Google\Client;

class GoogleAuthService
{
    public function validarIdToken(string $idToken): ?array
    {
        foreach ($this->clientIds() as $clientId) {

            try {
                $client  = new Client(['client_id' => $clientId]);
                $payload = $client->verifyIdToken($idToken);
            } catch (\Throwable $e) {
                // token malformado ou erro ao buscar as chaves do Google
                continue;
            }

            if ($payload && !empty($payload['email_verified'])) {
                return [
                    'sub'   => $payload['sub'],
                    'email' => $payload['email'],
                    'nome'  => $payload['name'] ?? '',
                ];
            }
        }

        return null;
    }

    private function clientIds(): array
    {
        return array_values(array_filter([
            $_ENV['GOOGLE_CLIENT_ID_WEB']     ?? getenv('GOOGLE_CLIENT_ID_WEB')     ?: null,
            $_ENV['GOOGLE_CLIENT_ID_ANDROID'] ?? getenv('GOOGLE_CLIENT_ID_ANDROID') ?: null,
        ]));
    }
}