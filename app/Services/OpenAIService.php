<?php

namespace App\Services;

use App\Core\Env;
use RuntimeException;

final class OpenAIService
{
    public function chat(array $user, array $messages): string
    {
        $apiKey = trim((string) ($user['openai_api_key'] ?? '')) ?: (string) Env::get('OPENAI_API_KEY', '');

        if (!$apiKey) {
            throw new RuntimeException('Chave OpenAI ausente. Configure no usuário ou em OPENAI_API_KEY.');
        }

        $model = trim((string) ($user['openai_model'] ?? '')) ?: Env::get('OPENAI_DEFAULT_MODEL', 'gpt-4o-mini');

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => 0.6,
        ];

        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => 70,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException('Erro cURL OpenAI: ' . $error);
        }

        curl_close($ch);

        $decoded = json_decode((string) $response, true);

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new RuntimeException('Erro OpenAI HTTP ' . $httpCode . ': ' . $response);
        }

        $text = $decoded['choices'][0]['message']['content'] ?? '';

        if (!$text) {
            throw new RuntimeException('Resposta vazia da OpenAI.');
        }

        return trim($text);
    }
}
