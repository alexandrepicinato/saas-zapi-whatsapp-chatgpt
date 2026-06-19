<?php

require __DIR__ . '/_boot.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
use App\Repositories\UserRepository;
use App\Services\CommercialBrain;

$user = Auth::requireLogin();
$repo = new UserRepository();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();

    if (($_POST['_action'] ?? '') === 'rotate_secret') {
        $repo->rotateSecret((int) $user['id']);
        flash('Webhook secret gerado novamente.');
        redirect('/settings.php');
    }

    $repo->updateSettings((int) $user['id'], $_POST, !empty($user['is_admin']));
    flash('Configurações salvas.');
    redirect('/settings.php');
}

View::render('Configurações', function () use ($user) {
    $isAdmin = !empty($user['is_admin']);
    $instructionsPrompt = trim((string) ($user['ai_identity_prompt'] ?? ''));

    if ($instructionsPrompt === '') {
        $instructionsPrompt = CommercialBrain::defaultIdentityPrompt($user);
    }

    $aiRole = trim((string) ($user['ai_role'] ?? '')) ?: 'Assistente virtual de atendimento e vendas';
    $aiTone = trim((string) ($user['ai_tone'] ?? '')) ?: 'simpático, claro, profissional e próximo do cliente';
    $aiLanguage = trim((string) ($user['ai_language'] ?? '')) ?: 'português do Brasil';
    ?>
    <h1>Configurações</h1>

    <form method="post" class="card">
        <?= \App\Core\Csrf::input() ?>

        <h2>Identidade da IA</h2>
        <p class="muted">Preencha a identidade do assistente em campos separados. Esses dados serão usados no início das instruções da IA.</p>
        <div class="grid">
            <div>
                <label>Nome</label>
                <input name="bot_name" value="<?= e($user['bot_name']) ?>" placeholder="Assistente Comercial" required>
            </div>
            <div>
                <label>Empresa</label>
                <input name="business_name" value="<?= e($user['business_name']) ?>" placeholder="G2 Telecom" required>
            </div>
            <div>
                <label>Função</label>
                <input name="ai_role" value="<?= e($aiRole) ?>" placeholder="Assistente virtual de atendimento e vendas">
            </div>
            <div>
                <label>Tom de voz</label>
                <input name="ai_tone" value="<?= e($aiTone) ?>" placeholder="simpático, claro, profissional e próximo do cliente">
            </div>
            <div>
                <label>Idioma</label>
                <input name="ai_language" value="<?= e($aiLanguage) ?>" placeholder="português do Brasil">
            </div>
        </div>

        <label>Telefone humano para receber leads</label>
        <input name="human_phone" value="<?= e($user['human_phone']) ?>" placeholder="5549999999999">

        <h2>Instruções e regras da IA</h2>
        <p class="muted">
            Edite aqui as regras de atendimento, coleta de dados e exemplos de resposta.
            Não precisa repetir Nome, Empresa, Função, Tom de voz e Idioma, pois esses campos já ficam separados acima.
        </p>
        <textarea name="ai_identity_prompt" style="min-height:430px" placeholder="Cole aqui as instruções e regras de atendimento da IA"><?= e($instructionsPrompt) ?></textarea>

        <label>Regras comerciais personalizadas</label>
        <textarea name="commercial_rules" placeholder="Ex: nunca informar preço final sem diagnóstico; oferecer reunião; não prometer SLA 24x7..."><?= e($user['commercial_rules']) ?></textarea>

        <?php if ($isAdmin): ?>
            <h2>Cobrança por mensagem faturável</h2>
            <div class="grid">
                <div>
                    <label>Valor cobrado por resposta da IA ou mensagem de campanha</label>
                    <input name="answer_price" value="<?= e(number_format((float) ($user['answer_price'] ?? 1.00), 2, '.', '')) ?>" placeholder="1.00">
                </div>
                <div>
                    <label>Moeda</label>
                    <input name="currency" value="<?= e($user['currency'] ?? 'BRL') ?>" placeholder="BRL">
                </div>
            </div>
        <?php else: ?>
            <div class="notice">
                <strong>Cobrança por mensagem faturável</strong><br>
                Valor atual: <?= e($user['currency'] ?? 'BRL') ?> <?= e(number_format((float) ($user['answer_price'] ?? 1.00), 2, ',', '.')) ?> por resposta da IA ou mensagem enviada em campanha.<br>
                <span class="muted">Somente administradores podem alterar valores de cobrança.</span>
            </div>
        <?php endif; ?>

        <h2>OpenAI</h2>
        <label>OpenAI API Key</label>
        <input name="openai_api_key" value="<?= e($user['openai_api_key']) ?>" placeholder="sk-...">

        <label>Modelo</label>
        <input name="openai_model" value="<?= e($user['openai_model'] ?: \App\Core\Env::get('OPENAI_DEFAULT_MODEL', 'gpt-4o-mini')) ?>">

        <h2>Z-API deste usuário</h2>
        <div class="grid">
            <div>
                <label>Instance ID</label>
                <input name="zapi_instance_id" value="<?= e($user['zapi_instance_id']) ?>">
            </div>
            <div>
                <label>Token da instância</label>
                <input name="zapi_token" value="<?= e($user['zapi_token']) ?>">
            </div>
        </div>

        <label>Client Token</label>
        <input name="zapi_client_token" value="<?= e($user['zapi_client_token']) ?>">

        <p><button class="btn" type="submit">Salvar configurações</button></p>
    </form>

    <div class="card">
        <h2>Webhook desta conta</h2>
        <p class="muted">Use essa URL no webhook "Ao receber" da Z-API deste usuário.</p>
        <div class="code"><?= e(\App\Core\Env::get('APP_URL', 'https://seudominio.com.br')) ?>/webhook.php?secret=<?= e($user['webhook_secret']) ?></div>
        <form method="post" style="margin-top:12px">
            <?= \App\Core\Csrf::input() ?>
            <input type="hidden" name="_action" value="rotate_secret">
            <button class="btn secondary" type="submit">Gerar novo secret</button>
        </form>
    </div>
    <?php
}, $user);
