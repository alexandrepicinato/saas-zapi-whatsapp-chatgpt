<?php

namespace App\Services;

final class HandoffService
{
    public function notify(array $user, array $lead, string $reason): void
    {
        $phone = preg_replace('/\D+/', '', (string) ($user['human_phone'] ?? ''));

        if (!$phone) {
            return;
        }

        $message =
            "🚨 Lead pediu atendimento humano\n\n" .
            "Empresa: " . ($user['business_name'] ?? '-') . "\n" .
            "Lead: " . ($lead['nome'] ?: '-') . "\n" .
            "Telefone: " . ($lead['phone'] ?? '-') . "\n" .
            "Motivo: {$reason}\n" .
            "Resumo: " . ($lead['resumo'] ?: '-');

        (new ZApiService())->sendText($user, $phone, $message);
    }
}
