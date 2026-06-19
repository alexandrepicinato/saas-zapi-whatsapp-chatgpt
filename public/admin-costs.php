<?php

require __DIR__ . '/_boot.php';

use App\Core\Auth;
use App\Core\View;
use App\Repositories\UserRepository;

$user = Auth::requireLogin();

if (empty($user['is_admin'])) {
    http_response_code(403);
    exit('Acesso negado.');
}

$rows = (new UserRepository())->billingReportForClients();

$totalCost = 0.0;
$monthCost = 0.0;
$totalBillableMessages = 0;

foreach ($rows as $row) {
    $totalCost += (float) $row['total_cost'];
    $monthCost += (float) $row['month_cost'];
    $totalBillableMessages += (int) $row['billable_messages_count'];
}

View::render('Custos por usuário', function () use ($rows, $totalCost, $monthCost, $totalBillableMessages) {
    ?>
    <div class="topbar">
        <div>
            <h1>Custos por usuário</h1>
            <p class="muted">Resumo financeiro dos usuários comuns, somando respostas da IA e mensagens disparadas em campanhas.</p>
        </div>
        <a class="btn secondary" href="/users.php">Gerenciar usuários</a>
    </div>

    <div class="grid">
        <div class="card">
            <div class="muted">Total acumulado</div>
            <div class="stat">R$ <?= number_format($totalCost, 2, ',', '.') ?></div>
        </div>
        <div class="card">
            <div class="muted">Total do mês atual</div>
            <div class="stat">R$ <?= number_format($monthCost, 2, ',', '.') ?></div>
        </div>
        <div class="card">
            <div class="muted">Mensagens faturáveis</div>
            <div class="stat"><?= number_format($totalBillableMessages, 0, ',', '.') ?></div>
        </div>
    </div>

    <div class="card">
        <table class="table">
            <thead>
            <tr>
                <th>Usuário/Empresa</th>
                <th>Status</th>
                <th>Valor por msg.</th>
                <th>Leads</th>
                <th>Respostas IA</th>
                <th>Campanhas</th>
                <th>Total msg.</th>
                <th>Custo mês</th>
                <th>Custo total</th>
                <th>Última mensagem</th>
                <th>Ações</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td>
                        <strong><?= e($row['business_name']) ?></strong><br>
                        <span class="muted"><?= e($row['email']) ?></span>
                    </td>
                    <td>
                        <span class="badge"><?= !empty($row['is_active']) ? 'Ativo' : 'Inativo' ?></span>
                    </td>
                    <td><?= e($row['currency'] ?: 'BRL') ?> <?= number_format((float) $row['answer_price'], 2, ',', '.') ?></td>
                    <td><?= (int) $row['leads_count'] ?></td>
                    <td><?= (int) $row['answers_count'] ?></td>
                    <td><?= (int) $row['campaign_messages_count'] ?></td>
                    <td><?= (int) $row['billable_messages_count'] ?></td>
                    <td>R$ <?= number_format((float) $row['month_cost'], 2, ',', '.') ?></td>
                    <td><strong>R$ <?= number_format((float) $row['total_cost'], 2, ',', '.') ?></strong></td>
                    <td><?= e($row['last_message_at'] ?: '-') ?></td>
                    <td>
                        <a class="btn small secondary" href="/users.php?action=edit&id=<?= (int) $row['id'] ?>">Editar cobrança</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="11" class="muted">Nenhum usuário comum cadastrado ainda.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}, $user);
