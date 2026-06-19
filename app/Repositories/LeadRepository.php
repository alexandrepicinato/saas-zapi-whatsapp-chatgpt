<?php

namespace App\Repositories;

use App\Core\Database;

final class LeadRepository
{
    public function findOrCreate(int $userId, string $phone, ?string $name = null): array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM leads_whatsapp WHERE user_id = ? AND phone = ? LIMIT 1');
        $stmt->execute([$userId, $phone]);
        $lead = $stmt->fetch();

        if ($lead) {
            if ($name && empty($lead['nome'])) {
                Database::pdo()
                    ->prepare('UPDATE leads_whatsapp SET nome = ?, last_message_at = NOW(), updated_at = NOW() WHERE id = ?')
                    ->execute([$name, $lead['id']]);
                $lead['nome'] = $name;
            }

            return $lead;
        }

        $stmt = Database::pdo()->prepare(
            'INSERT INTO leads_whatsapp
                (user_id, phone, public_token, nome, etapa, last_message_at, created_at, updated_at)
             VALUES
                (?, ?, ?, ?, "novo", NOW(), NOW(), NOW())'
        );
        $stmt->execute([$userId, $phone, bin2hex(random_bytes(24)), $name]);

        return $this->find((int) Database::pdo()->lastInsertId()) ?: [];
    }

    public function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM leads_whatsapp WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    public function findById(int $id): array
    {
        return $this->find($id) ?: [];
    }

    public function findByPublicToken(string $token): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT l.*, u.business_name, u.currency
             FROM leads_whatsapp l
             INNER JOIN users u ON u.id = l.user_id
             WHERE l.public_token = ?
             LIMIT 1'
        );
        $stmt->execute([$token]);

        return $stmt->fetch() ?: [];
    }

    public function allByUser(int $userId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT l.*,
                    COALESCE(SUM(CASE WHEN m.is_billable = 1 THEN m.charge_amount ELSE 0 END), 0) AS billed_total,
                    COUNT(m.id) AS messages_count,
                    (SELECT content FROM messages_whatsapp lastm WHERE lastm.lead_id = l.id ORDER BY lastm.id DESC LIMIT 1) AS last_message
             FROM leads_whatsapp l
             LEFT JOIN messages_whatsapp m ON m.lead_id = l.id
             WHERE l.user_id = ?
             GROUP BY l.id
             ORDER BY l.last_message_at DESC, l.id DESC'
        );
        $stmt->execute([$userId]);

        return $stmt->fetchAll();
    }

    public function updateAfterBot(int $leadId, string $summary, ?string $recommendedProduct = null, string $stage = 'qualificando'): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE leads_whatsapp
             SET resumo = ?,
                 plano_recomendado = COALESCE(?, plano_recomendado),
                 etapa = ?,
                 last_message_at = NOW(),
                 updated_at = NOW()
             WHERE id = ?'
        );
        $stmt->execute([$summary, $recommendedProduct, $stage, $leadId]);
    }

    public function billingTotal(int $leadId): float
    {
        $stmt = Database::pdo()->prepare(
            'SELECT COALESCE(SUM(charge_amount), 0)
             FROM messages_whatsapp
             WHERE lead_id = ? AND is_billable = 1'
        );
        $stmt->execute([$leadId]);

        return (float) $stmt->fetchColumn();
    }
}
