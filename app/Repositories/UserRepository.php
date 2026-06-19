<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class UserRepository
{
    public function find(int $id): ?array
    {
        return $this->findById($id);
    }

    public function findById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([mb_strtolower(trim($email))]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function findByWebhookSecret(string $secret): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE webhook_secret = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$secret]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function findByZapiInstance(?string $instanceId): ?array
    {
        if (!$instanceId) {
            return null;
        }

        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE zapi_instance_id = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$instanceId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function all(): array
    {
        return Database::pdo()->query('SELECT * FROM users ORDER BY id DESC')->fetchAll();
    }

    public function create(string|array $emailOrData, ?string $password = null, ?string $businessName = null, bool $isAdmin = false): int
    {
        if (is_array($emailOrData)) {
            $data = $emailOrData;
            $email = $data['email'] ?? '';
            $password = $data['password'] ?? '';
            $businessName = $data['business_name'] ?? $data['company_name'] ?? $data['name'] ?? '';
            $isAdmin = ($data['role'] ?? '') === 'admin' || !empty($data['is_admin']);
            $answerPrice = (float) str_replace(',', '.', (string) ($data['answer_price'] ?? '1.00'));
            $currency = trim((string) ($data['currency'] ?? 'BRL')) ?: 'BRL';
        } else {
            $email = $emailOrData;
            $answerPrice = 1.00;
            $currency = 'BRL';
        }

        $stmt = Database::pdo()->prepare(
            'INSERT INTO users
             (email, password_hash, business_name, bot_name, ai_role, ai_tone, ai_language, webhook_secret, answer_price, currency, is_admin, is_active, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())'
        );

        $stmt->execute([
            mb_strtolower(trim((string) $email)),
            password_hash((string) $password, PASSWORD_DEFAULT),
            trim((string) $businessName),
            'Assistente Comercial',
            'Assistente virtual de atendimento e vendas',
            'simpático, claro, profissional e próximo do cliente',
            'português do Brasil',
            bin2hex(random_bytes(24)),
            $answerPrice,
            $currency,
            $isAdmin ? 1 : 0,
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    public function updateSettings(int $id, array $data, bool $canUpdateBilling = false): void
    {
        $this->ensureAiIdentityColumns();

        if (!$canUpdateBilling) {
            $stmt = Database::pdo()->prepare(
                'UPDATE users
                 SET business_name = ?, bot_name = ?, openai_api_key = ?, openai_model = ?,
                     zapi_instance_id = ?, zapi_token = ?, zapi_client_token = ?,
                     human_phone = ?, ai_role = ?, ai_tone = ?, ai_language = ?,
                     ai_identity_prompt = ?, commercial_rules = ?, updated_at = NOW()
                 WHERE id = ?'
            );

            $stmt->execute([
                trim($data['business_name'] ?? ''),
                trim($data['bot_name'] ?? ''),
                trim($data['openai_api_key'] ?? ''),
                trim($data['openai_model'] ?? ''),
                trim($data['zapi_instance_id'] ?? ''),
                trim($data['zapi_token'] ?? ''),
                trim($data['zapi_client_token'] ?? ''),
                preg_replace('/\D+/', '', (string) ($data['human_phone'] ?? '')),
                trim($data['ai_role'] ?? 'Assistente virtual de atendimento e vendas'),
                trim($data['ai_tone'] ?? 'simpático, claro, profissional e próximo do cliente'),
                trim($data['ai_language'] ?? 'português do Brasil'),
                trim($data['ai_identity_prompt'] ?? ''),
                trim($data['commercial_rules'] ?? ''),
                $id,
            ]);

            return;
        }

        $stmt = Database::pdo()->prepare(
            'UPDATE users
             SET business_name = ?, bot_name = ?, openai_api_key = ?, openai_model = ?,
                 zapi_instance_id = ?, zapi_token = ?, zapi_client_token = ?,
                 human_phone = ?, ai_role = ?, ai_tone = ?, ai_language = ?,
                 ai_identity_prompt = ?, commercial_rules = ?, answer_price = ?, currency = ?, updated_at = NOW()
             WHERE id = ?'
        );

        $stmt->execute([
            trim($data['business_name'] ?? ''),
            trim($data['bot_name'] ?? ''),
            trim($data['openai_api_key'] ?? ''),
            trim($data['openai_model'] ?? ''),
            trim($data['zapi_instance_id'] ?? ''),
            trim($data['zapi_token'] ?? ''),
            trim($data['zapi_client_token'] ?? ''),
            preg_replace('/\D+/', '', (string) ($data['human_phone'] ?? '')),
            trim($data['ai_role'] ?? 'Assistente virtual de atendimento e vendas'),
            trim($data['ai_tone'] ?? 'simpático, claro, profissional e próximo do cliente'),
            trim($data['ai_language'] ?? 'português do Brasil'),
            trim($data['ai_identity_prompt'] ?? ''),
            trim($data['commercial_rules'] ?? ''),
            (float) str_replace(',', '.', (string) ($data['answer_price'] ?? '1.00')),
            trim((string) ($data['currency'] ?? 'BRL')) ?: 'BRL',
            $id,
        ]);
    }

    private function ensureAiIdentityColumns(): void
    {
        $pdo = Database::pdo();
        $database = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

        if ($database === '') {
            return;
        }

        $stmt = $pdo->prepare(
            'SELECT COLUMN_NAME
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = "users"
               AND COLUMN_NAME IN ("ai_role", "ai_tone", "ai_language", "ai_identity_prompt")'
        );
        $stmt->execute([$database]);

        $existing = array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));

        $columns = [
            'ai_role' => "ALTER TABLE users ADD COLUMN ai_role VARCHAR(190) NULL DEFAULT 'Assistente virtual de atendimento e vendas' AFTER human_phone",
            'ai_tone' => "ALTER TABLE users ADD COLUMN ai_tone VARCHAR(255) NULL DEFAULT 'simpático, claro, profissional e próximo do cliente' AFTER ai_role",
            'ai_language' => "ALTER TABLE users ADD COLUMN ai_language VARCHAR(80) NULL DEFAULT 'português do Brasil' AFTER ai_tone",
            'ai_identity_prompt' => 'ALTER TABLE users ADD COLUMN ai_identity_prompt MEDIUMTEXT NULL AFTER ai_language',
        ];

        foreach ($columns as $column => $sql) {
            if (!isset($existing[$column])) {
                $pdo->exec($sql);
            }
        }
    }

    public function updateUser(int $id, array $data): void
    {
        $email = mb_strtolower(trim($data['email'] ?? ''));
        $businessName = trim($data['business_name'] ?? '');
        $isAdmin = !empty($data['is_admin']) ? 1 : 0;
        $isActive = !empty($data['is_active']) ? 1 : 0;
        $answerPrice = (float) str_replace(',', '.', (string) ($data['answer_price'] ?? '1.00'));
        $currency = trim((string) ($data['currency'] ?? 'BRL')) ?: 'BRL';

        if (!empty($data['password'])) {
            $stmt = Database::pdo()->prepare(
                'UPDATE users
                 SET email = ?, business_name = ?, is_admin = ?, is_active = ?,
                     answer_price = ?, currency = ?, password_hash = ?, updated_at = NOW()
                 WHERE id = ?'
            );
            $stmt->execute([$email, $businessName, $isAdmin, $isActive, $answerPrice, $currency, password_hash($data['password'], PASSWORD_DEFAULT), $id]);
            return;
        }

        $stmt = Database::pdo()->prepare(
            'UPDATE users
             SET email = ?, business_name = ?, is_admin = ?, is_active = ?,
                 answer_price = ?, currency = ?, updated_at = NOW()
             WHERE id = ?'
        );
        $stmt->execute([$email, $businessName, $isAdmin, $isActive, $answerPrice, $currency, $id]);
    }

    public function rotateSecret(int $id): string
    {
        $secret = bin2hex(random_bytes(24));
        $stmt = Database::pdo()->prepare('UPDATE users SET webhook_secret = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$secret, $id]);

        return $secret;
    }

    public function count(): int
    {
        return (int) Database::pdo()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public function ensureDefaultAdmin(): void
    {
        if ($this->count() > 0) {
            return;
        }

        $this->create(
            \App\Core\Env::get('ADMIN_EMAIL', 'admin@local.test'),
            \App\Core\Env::get('ADMIN_PASSWORD', 'admin123'),
            \App\Core\Env::get('BOT_COMPANY_NAME', 'Sentinet Serviços de Tecnologia'),
            true
        );
    }

    public function statsForUser(int $userId): array
    {
        $pdo = Database::pdo();

        $leadStmt = $pdo->prepare('SELECT COUNT(*) FROM leads_whatsapp WHERE user_id = ?');
        $leadStmt->execute([$userId]);

        $answerStmt = $pdo->prepare(
            'SELECT
                (
                    SELECT COUNT(*)
                    FROM messages_whatsapp
                    WHERE user_id = ? AND direction = "out"
                ) +
                (
                    SELECT COUNT(*)
                    FROM outbound_campaign_recipients
                    WHERE user_id = ? AND is_billable = 1
                )'
        );
        $answerStmt->execute([$userId, $userId]);

        $billingStmt = $pdo->prepare(
            'SELECT
                (
                    SELECT COALESCE(SUM(charge_amount), 0)
                    FROM messages_whatsapp
                    WHERE user_id = ? AND is_billable = 1
                ) +
                (
                    SELECT COALESCE(SUM(charge_amount), 0)
                    FROM outbound_campaign_recipients
                    WHERE user_id = ? AND is_billable = 1
                )'
        );
        $billingStmt->execute([$userId, $userId]);

        return [
            'leads' => (int) $leadStmt->fetchColumn(),
            'answers' => (int) $answerStmt->fetchColumn(),
            'billing_total' => (float) $billingStmt->fetchColumn(),
        ];
    }

    public function billingReportForClients(): array
    {
        $stmt = Database::pdo()->query(
            'SELECT
                u.id,
                u.business_name,
                u.email,
                u.answer_price,
                u.currency,
                u.is_active,
                COALESCE(l.leads_count, 0) AS leads_count,
                COALESCE(m.answers_count, 0) AS answers_count,
                COALESCE(c.campaign_messages_count, 0) AS campaign_messages_count,
                COALESCE(m.answers_count, 0) + COALESCE(c.campaign_messages_count, 0) AS billable_messages_count,
                COALESCE(m.total_cost, 0) + COALESCE(c.total_cost, 0) AS total_cost,
                COALESCE(m.month_cost, 0) + COALESCE(c.month_cost, 0) AS month_cost,
                NULLIF(GREATEST(
                    COALESCE(m.last_message_at, "1000-01-01 00:00:00"),
                    COALESCE(c.last_message_at, "1000-01-01 00:00:00")
                ), "1000-01-01 00:00:00") AS last_message_at
             FROM users u
             LEFT JOIN (
                SELECT user_id, COUNT(*) AS leads_count
                FROM leads_whatsapp
                GROUP BY user_id
             ) l ON l.user_id = u.id
             LEFT JOIN (
                SELECT
                    user_id,
                    SUM(CASE WHEN direction = "out" AND is_billable = 1 THEN 1 ELSE 0 END) AS answers_count,
                    SUM(CASE WHEN is_billable = 1 THEN charge_amount ELSE 0 END) AS total_cost,
                    SUM(CASE
                        WHEN is_billable = 1
                             AND created_at >= DATE_FORMAT(CURRENT_DATE, "%Y-%m-01")
                        THEN charge_amount
                        ELSE 0
                    END) AS month_cost,
                    MAX(created_at) AS last_message_at
                FROM messages_whatsapp
                GROUP BY user_id
             ) m ON m.user_id = u.id
             LEFT JOIN (
                SELECT
                    user_id,
                    SUM(CASE WHEN is_billable = 1 THEN 1 ELSE 0 END) AS campaign_messages_count,
                    SUM(CASE WHEN is_billable = 1 THEN charge_amount ELSE 0 END) AS total_cost,
                    SUM(CASE
                        WHEN is_billable = 1
                             AND created_at >= DATE_FORMAT(CURRENT_DATE, "%Y-%m-01")
                        THEN charge_amount
                        ELSE 0
                    END) AS month_cost,
                    MAX(sent_at) AS last_message_at
                FROM outbound_campaign_recipients
                GROUP BY user_id
             ) c ON c.user_id = u.id
             WHERE u.is_admin = 0
             ORDER BY total_cost DESC, u.business_name ASC'
        );

        return $stmt->fetchAll();
    }
}
