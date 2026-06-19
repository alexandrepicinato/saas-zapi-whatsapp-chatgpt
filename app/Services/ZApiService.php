<?php

namespace App\Services;

use RuntimeException;

final class ZApiService
{
    public function sendText(array $user, string $phone, string $message): array
    {
        foreach (['zapi_instance_id', 'zapi_token', 'zapi_client_token'] as $key) {
            if (empty($user[$key])) {
                throw new RuntimeException('Credencial Z-API ausente: ' . $key);
            }
        }

        $url = sprintf(
            'https://api.z-api.io/instances/%s/token/%s/send-text',
            rawurlencode($user['zapi_instance_id']),
            rawurlencode($user['zapi_token'])
        );

        $payload = [
            'phone' => preg_replace('/\D+/', '', $phone),
            'message' => $message,
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Client-Token: ' . $user['zapi_client_token'],
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => 35,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException('Erro cURL Z-API: ' . $error);
        }

        curl_close($ch);

        $decoded = json_decode((string) $response, true);

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new RuntimeException('Erro Z-API HTTP ' . $httpCode . ': ' . $response);
        }

        return is_array($decoded) ? $decoded : ['raw' => $response];
    }
}

