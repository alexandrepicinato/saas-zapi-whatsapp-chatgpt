<?php

namespace App\Repositories;

use App\Core\Database;

final class CampaignRepository
{
    public function create(int $userId, ?int $productId, string $name, string $template, int $totalRecipients): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO outbound_campaigns
                (user_id, product_id, name, message_template, total_recipients, status, created_at, updated_at)
             VALUES
                (?, ?, ?, ?, ?, "sending", NOW(), NOW())'
        );
        $stmt->execute([$userId, $productId, $name, $template, $totalRecipients]);

        return (int) Database::pdo()->lastInsertId();
    }

    public function addRecipient(
        int $campaignId,
        int $userId,
        ?string $name,
        string $phone,
        string $message,
        string $status,
        ?array $response = null,
        ?string $error = null,
        float $chargeAmount = 0.0,
        bool $isBillable = false
    ): void {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO outbound_campaign_recipients
                (campaign_id, user_id, name, phone, message, status, response_json, error_message, charge_amount, is_billable, sent_at, created_at)
             VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );

        $stmt->execute([
            $campaignId,
            $userId,
            $name,
            $phone,
            $message,
            $status,
            $response ? json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            $error,
            $isBillable ? $chargeAmount : 0.0,
            $isBillable ? 1 : 0,
            $status === 'sent' ? date('Y-m-d H:i:s') : null,
        ]);
    }

    public function finish(int $campaignId, int $sentCount, int $failedCount): void
    {
        $status = $failedCount > 0 ? 'finished_with_errors' : 'finished';

        Database::pdo()
            ->prepare('UPDATE outbound_campaigns SET sent_count = ?, failed_count = ?, status = ?, updated_at = NOW() WHERE id = ?')
            ->execute([$sentCount, $failedCount, $status, $campaignId]);
    }

    public function allByUser(int $userId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT
                c.*,
                p.name AS product_name,
                COALESCE(r.billable_count, 0) AS billable_count,
                COALESCE(r.total_cost, 0) AS total_cost
             FROM outbound_campaigns c
             LEFT JOIN products p ON p.id = c.product_id
             LEFT JOIN (
                SELECT
                    campaign_id,
                    SUM(CASE WHEN is_billable = 1 THEN 1 ELSE 0 END) AS billable_count,
                    SUM(CASE WHEN is_billable = 1 THEN charge_amount ELSE 0 END) AS total_cost
                FROM outbound_campaign_recipients
                GROUP BY campaign_id
             ) r ON r.campaign_id = c.id
             WHERE c.user_id = ?
             ORDER BY c.id DESC
             LIMIT 50'
        );
        $stmt->execute([$userId]);

        return $stmt->fetchAll();
    }

    public function recipients(int $campaignId, int $userId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT *
             FROM outbound_campaign_recipients
             WHERE campaign_id = ? AND user_id = ?
             ORDER BY id ASC'
        );
        $stmt->execute([$campaignId, $userId]);

        return $stmt->fetchAll();
    }
}
