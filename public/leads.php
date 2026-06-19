<?php

require __DIR__ . '/_boot.php';

use App\Core\Auth;
use App\Core\View;
use App\Repositories\LeadRepository;

$user = Auth::requireLogin();
$leads = (new LeadRepository())->allByUser((int) $user['id']);

View::render('Leads', function () use ($leads) {
    ?>
    <h1>Leads</h1>
    <div class="card">
        <table class="table">
            <thead>
            <tr>
                <th>Lead</th>
                <th>Etapa</th>
                <th>Oferta</th>
                <th>Mensagens</th>
                <th>Cobrança</th>
                <th>Resumo</th>
                <th>Log cliente</th>
                <th>Atualizado</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($leads as $lead): ?>
                <tr>
                    <td><strong><?= e($lead['nome'] ?: '-') ?></strong><br><span class="muted"><?= e($lead['phone']) ?></span></td>
                    <td><span class="badge"><?= e($lead['etapa']) ?></span></td>
                    <td><?= e($lead['plano_recomendado'] ?: '-') ?></td>
                    <td><?= (int) $lead['messages_count'] ?></td>
                    <td>R$ <?= number_format((float) $lead['billed_total'], 2, ',', '.') ?></td>
                    <td><?= nl2br(e(str_limit($lead['resumo'] ?: $lead['last_message'], 180))) ?></td>
                    <td><a class="btn small secondary" target="_blank" href="/client-log.php?token=<?= e($lead['public_token']) ?>">Abrir log</a></td>
                    <td><?= e($lead['updated_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$leads): ?>
                <tr><td colspan="8" class="muted">Nenhum lead recebido ainda.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}, $user);
