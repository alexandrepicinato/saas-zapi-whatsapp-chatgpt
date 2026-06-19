<?php

require __DIR__ . '/_boot.php';

use App\Core\View;
use App\Repositories\LeadRepository;
use App\Repositories\MessageRepository;

$token = trim((string) ($_GET['token'] ?? ''));
$lead = $token ? (new LeadRepository())->findByPublicToken($token) : [];

if (!$lead) {
    http_response_code(404);
    View::render('Log não encontrado', function () {
        ?>
        <div class="card">
            <h1>Log não encontrado</h1>
            <p class="muted">O link informado é inválido.</p>
        </div>
        <?php
    });
    exit;
}

$messages = (new MessageRepository())->allForLead((int) $lead['id'], true);
$total = (new LeadRepository())->billingTotal((int) $lead['id']);

View::render('Histórico de atendimento', function () use ($lead, $messages, $total) {
    ?>
    <div class="topbar">
        <div>
            <h1>Histórico de atendimento</h1>
            <p class="muted"><?= e($lead['business_name'] ?? 'Empresa') ?> · Cliente <?= e($lead['phone']) ?></p>
        </div>
        <div class="card">
            <div class="muted">Total em respostas da IA</div>
            <div class="stat">R$ <?= number_format($total, 2, ',', '.') ?></div>
        </div>
    </div>

    <div class="card">
        <table class="table">
            <thead>
            <tr>
                <th>Data</th>
                <th>Origem</th>
                <th>Mensagem</th>
                <th>Cobrança</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($messages as $message): ?>
                <tr>
                    <td><?= e($message['created_at']) ?></td>
                    <td><span class="badge"><?= $message['direction'] === 'out' ? 'Resposta IA' : 'Cliente' ?></span></td>
                    <td><?= nl2br(e($message['content'])) ?></td>
                    <td>
                        <?php if ((int) $message['is_billable'] === 1): ?>
                            R$ <?= number_format((float) $message['charge_amount'], 2, ',', '.') ?>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$messages): ?>
                <tr><td colspan="4" class="muted">Nenhuma mensagem registrada ainda.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
});
