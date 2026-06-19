<?php

namespace App\Repositories;

use App\Core\Database;

final class MessageRepository
{
    public function create(
        int $userId,
        int $leadId,
        string $direction,
        string $body,
        ?array $payload = null,
        ?string $messageId = null,
        float $chargeAmount = 0.0,
        bool $billable = false,
        bool $visibleToClient = true
    ): void {
        $lead = (new LeadRepository())->find($leadId);
        $phone = $lead['phone'] ?? '';

        $stmt = Database::pdo()->prepare(
            'INSERT INTO messages_whatsapp
                (user_id, lead_id, phone, direction, message_id, content, payload_json, charge_amount, is_billable, visible_to_client, created_at)
             VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );

        $stmt->execute([
            $userId,
            $leadId,
            $phone,
            $direction,
            $messageId,
            $body,
            $payload ? json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            $chargeAmount,
            $billable ? 1 : 0,
            $visibleToClient ? 1 : 0,
        ]);
    }

    public function recentForLead(int $leadId, int $limit = 12): array
    {
        $limit = max(1, min(30, $limit));
        $stmt = Database::pdo()->prepare(
            "SELECT direction, content AS body, charge_amount, is_billable, created_at
             FROM messages_whatsapp
             WHERE lead_id = ?
             ORDER BY id DESC
             LIMIT {$limit}"
        );
        $stmt->execute([$leadId]);

        return array_reverse($stmt->fetchAll());
    }

    public function allForLead(int $leadId, bool $clientVisibleOnly = false): array
    {
        $sql = 'SELECT * FROM messages_whatsapp WHERE lead_id = ?';

        if ($clientVisibleOnly) {
            $sql .= ' AND visible_to_client = 1';
        }

        $sql .= ' ORDER BY id ASC';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$leadId]);

        return $stmt->fetchAll();
    }
}
