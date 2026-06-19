<?php

namespace App\Services;

final class PayloadExtractor
{
    public function extract(array $data): array
    {
        return [
            'event' => $data['event'] ?? $data['type'] ?? '',
            'instance_id' => $data['instanceId'] ?? $data['instance_id'] ?? '',
            'message_id' => $data['messageId'] ?? $data['id'] ?? '',
            'from_me' => $this->toBool($data['fromMe'] ?? false),
            'is_group' => $this->toBool($data['isGroup'] ?? false),
            'waiting_message' => $this->toBool($data['waitingMessage'] ?? false),
            'phone' => $this->phone($data),
            'sender_name' => $data['senderName'] ?? $data['sender']['pushName'] ?? $data['pushName'] ?? '',
            'text' => trim($this->text($data)),
        ];
    }

    private function text(array $data): string
    {
        return (string) (
            $data['text']['message'] ??
            $data['message']['text'] ??
            $data['message']['conversation'] ??
            $data['msgContent']['conversation'] ??
            $data['body'] ??
            $data['message'] ??
            ''
        );
    }

    private function phone(array $data): string
    {
        $value =
            $data['phone'] ??
            $data['sender']['phone'] ??
            $data['sender']['id'] ??
            $data['chatId'] ??
            '';

        return preg_replace('/\D+/', '', (string) $value);
    }

    private function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (bool) $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'sim'], true);
    }
}

