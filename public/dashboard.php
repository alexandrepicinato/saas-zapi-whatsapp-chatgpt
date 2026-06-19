<?php

require __DIR__ . '/_boot.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;

$user = Auth::requireLogin();
$pdo = Database::pdo();

$countProducts = $pdo->prepare('SELECT COUNT(*) FROM products WHERE user_id = ?');
$countProducts->execute([$user['id']]);

$countLeads = $pdo->prepare('SELECT COUNT(*) FROM leads_whatsapp WHERE user_id = ?');
$countLeads->execute([$user['id']]);

$countMessages = $pdo->prepare('SELECT COUNT(*) FROM messages_whatsapp WHERE user_id = ?');
$countMessages->execute([$user['id']]);

$countBilling = $pdo->prepare(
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
$countBilling->execute([$user['id'], $user['id']]);

View::render('Dashboard', function () use ($user, $countProducts, $countLeads, $countMessages, $countBilling) {
    ?>
    <div class="topbar">
        <div>
            <h1>Dashboard</h1>
            <p class="muted">Bem-vindo, <?= e($user['business_name']) ?>.</p>
        </div>
        <a class="btn" href="/products.php?action=new">Cadastrar produto</a>
    </div>

    <div class="grid">
        <div class="card"><div class="muted">Produtos cadastrados</div><div class="stat"><?= (int) $countProducts->fetchColumn() ?></div></div>
        <div class="card"><div class="muted">Leads</div><div class="stat"><?= (int) $countLeads->fetchColumn() ?></div></div>
        <div class="card"><div class="muted">Mensagens</div><div class="stat"><?= (int) $countMessages->fetchColumn() ?></div></div>
        <div class="card"><div class="muted">Total cobrado</div><div class="stat">R$ <?= number_format((float) $countBilling->fetchColumn(), 2, ',', '.') ?></div></div>
    </div>

    <div class="card">
        <h2>Webhook desta conta</h2>
        <p>Cadastre esta URL na Z-API para esta empresa/usuário:</p>
        <div class="code"><?= e(\App\Core\Env::get('APP_URL', 'https://seudominio.com.br')) ?>/webhook.php?secret=<?= e($user['webhook_secret']) ?></div>
    </div>

    <div class="card">
        <h2>Próximos passos</h2>
        <ol>
            <li>Configure as credenciais da Z-API, OpenAI e valor por mensagem faturável em <a href="/settings.php">Configurações</a>.</li>
            <li>Cadastre produtos, planos ou serviços em <a href="/products.php">Produtos</a>.</li>
            <li>Acompanhe perguntas, respostas e cobrança por cliente em <a href="/leads.php">Leads</a>.</li>
        </ol>
    </div>
    <?php
}, $user);
