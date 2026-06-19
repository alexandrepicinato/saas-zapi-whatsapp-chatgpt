<?php

require __DIR__ . '/_boot.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
use App\Repositories\CampaignRepository;
use App\Repositories\ProductRepository;
use App\Services\CampaignAdGenerator;
use App\Services\ZApiService;

$user = Auth::requireLogin();
$productRepo = new ProductRepository();
$campaignRepo = new CampaignRepository();
$products = $productRepo->allByUser((int) $user['id'], true);
$action = $_GET['action'] ?? 'list';
$result = null;
$selectedCampaignId = isset($_GET['id']) ? (int) $_GET['id'] : null;
$previewData = null;

function parse_campaign_contacts(string $raw): array
{
    $contacts = [];
    $seen = [];

    foreach (preg_split('/\r\n|\r|\n/', $raw) as $line) {
        $line = trim($line);

        if ($line === '') {
            continue;
        }

        $parts = preg_split('/[;,]/', $line, 2);

        if (count($parts) === 1) {
            $name = null;
            $phone = preg_replace('/\D+/', '', $parts[0]);
        } else {
            $name = trim($parts[0]) ?: null;
            $phone = preg_replace('/\D+/', '', $parts[1]);
        }

        if (strlen($phone) < 10 || isset($seen[$phone])) {
            continue;
        }

        $seen[$phone] = true;
        $contacts[] = [
            'name' => $name,
            'phone' => $phone,
        ];
    }

    return $contacts;
}

function render_campaign_message(string $template, array $contact, array $user, ?array $product): string
{
    $replacements = [
        '{{nome}}' => $contact['name'] ?: 'tudo bem',
        '{{telefone}}' => $contact['phone'],
        '{{empresa}}' => $user['business_name'] ?? '',
        '{{produto}}' => $product['name'] ?? 'nosso serviço',
        '{{descricao}}' => $product['short_description'] ?? '',
        '{{detalhes}}' => $product['details'] ?? '',
        '{{preco}}' => $product['price_label'] ?? 'Sob consulta',
        '{{cta}}' => $product['cta'] ?? 'Posso te passar mais detalhes?',
    ];

    return trim(str_replace(array_keys($replacements), array_values($replacements), $template));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();

    if (empty($_POST['opt_in_confirm'])) {
        flash('Confirme que os contatos autorizaram o recebimento antes de enviar.', 'error');
        redirect('/campaigns.php?action=new');
    }

    $contacts = parse_campaign_contacts($_POST['contacts'] ?? '');
    $maxRecipients = 100;

    if (!$contacts) {
        flash('Nenhum contato válido encontrado. Use telefone com DDI, exemplo 5549999999999.', 'error');
        redirect('/campaigns.php?action=new');
    }

    if (count($contacts) > $maxRecipients) {
        flash("Envie no máximo {$maxRecipients} contatos por campanha para evitar bloqueios e timeouts.", 'error');
        redirect('/campaigns.php?action=new');
    }

    $productId = !empty($_POST['product_id']) ? (int) $_POST['product_id'] : null;
    $product = $productId ? $productRepo->findForUser($productId, (int) $user['id']) : null;

    if (!$productId || !$product) {
        flash('Selecione um plano/produto válido para a IA gerar o anúncio.', 'error');
        redirect('/campaigns.php?action=new');
    }

    $campaignName = trim((string) ($_POST['name'] ?? ''));
    $mode = (string) ($_POST['mode'] ?? 'preview');

    if (!$campaignName) {
        flash('Informe o nome da campanha.', 'error');
        redirect('/campaigns.php?action=new');
    }

    if ($mode === 'preview') {
        try {
            $generator = new CampaignAdGenerator();
            $template = $generator->generate(
                $user,
                $product,
                $campaignName,
                trim((string) ($_POST['campaign_instructions'] ?? ''))
            );
        } catch (Throwable $e) {
            flash('Não foi possível gerar o anúncio com a IA: ' . $e->getMessage(), 'error');
            redirect('/campaigns.php?action=new');
        }

        $previewData = [
            'name' => $campaignName,
            'product_id' => $productId,
            'product' => $product,
            'contacts_raw' => (string) ($_POST['contacts'] ?? ''),
            'contacts' => $contacts,
            'template' => $template,
        ];

        $action = 'confirm';
    } elseif ($mode === 'send') {
        $template = trim((string) ($_POST['generated_message'] ?? ''));

        if (!$template) {
            flash('A mensagem gerada está vazia. Gere o anúncio novamente antes de enviar.', 'error');
            redirect('/campaigns.php?action=new');
        }

        $campaignId = $campaignRepo->create((int) $user['id'], $productId, $campaignName, $template, count($contacts));
        $sent = 0;
        $failed = 0;
        $zapi = new ZApiService();
        $chargeAmount = (float) ($user['answer_price'] ?? 1.00);

        foreach ($contacts as $contact) {
            $message = render_campaign_message($template, $contact, $user, $product);

            try {
                $response = $zapi->sendText($user, $contact['phone'], $message);
                $campaignRepo->addRecipient($campaignId, (int) $user['id'], $contact['name'], $contact['phone'], $message, 'sent', $response, null, $chargeAmount, true);
                $sent++;
                usleep(350000);
            } catch (Throwable $e) {
                $campaignRepo->addRecipient($campaignId, (int) $user['id'], $contact['name'], $contact['phone'], $message, 'failed', null, $e->getMessage());
                $failed++;
            }
        }

        $campaignRepo->finish($campaignId, $sent, $failed);
        $billingTotal = $sent * $chargeAmount;
        flash('Campanha finalizada. Enviadas: ' . $sent . '. Falhas: ' . $failed . '. Cobrança gerada: ' . ($user['currency'] ?: 'BRL') . ' ' . number_format($billingTotal, 2, ',', '.') . '.');
        redirect('/campaigns.php?action=view&id=' . $campaignId);
    } else {
        flash('Ação inválida.', 'error');
        redirect('/campaigns.php?action=new');
    }
}

$campaigns = $campaignRepo->allByUser((int) $user['id']);
$recipients = [];

if ($action === 'view' && $selectedCampaignId) {
    $recipients = $campaignRepo->recipients($selectedCampaignId, (int) $user['id']);
}

View::render('Campanhas', function () use ($action, $products, $campaigns, $recipients, $selectedCampaignId, $previewData, $user) {
    if ($action === 'new') {
        ?>
        <div class="topbar">
            <div>
                <h1>Nova campanha</h1>
                <p class="muted">Escolha um plano, informe os contatos e deixe a IA gerar o anúncio antes do envio.</p>
            </div>
            <a class="btn secondary" href="/campaigns.php">Voltar</a>
        </div>

        <form method="post" class="card">
            <?= \App\Core\Csrf::input() ?>
            <input type="hidden" name="mode" value="preview">

            <label>Nome da campanha</label>
            <input name="name" required placeholder="Ex: Oferta Monitoramento Zabbix">

            <label>Plano/produto ofertado</label>
            <select name="product_id" required>
                <option value="">Selecione o plano que a IA deve anunciar</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?= (int) $product['id'] ?>"><?= e($product['name']) ?></option>
                <?php endforeach; ?>
            </select>

            <label>Orientação extra para a IA</label>
            <textarea name="campaign_instructions" style="min-height:120px" placeholder="Opcional. Ex: destaque que é ideal para pequenos provedores, fale de alerta no WhatsApp e use um tom mais consultivo."></textarea>
            <p class="muted">
                A IA vai usar os dados cadastrados no produto e pode gerar variáveis como
                <code>{{nome}}</code>, <code>{{empresa}}</code>, <code>{{produto}}</code>,
                <code>{{descricao}}</code>, <code>{{preco}}</code> e <code>{{cta}}</code>.
            </p>

            <label>Lista de contatos</label>
            <textarea name="contacts" required style="min-height:180px" placeholder="Um por linha:
Alexandre;5549999999999
Maria;5549888888888
5549777777777"></textarea>
            <p class="muted">Formato aceito: <code>Nome;Telefone</code>, <code>Nome,Telefone</code> ou apenas <code>Telefone</code>. Use DDI, exemplo: 5549999999999.</p>

            <div class="notice">
                <label class="row" style="margin:0">
                    <input type="checkbox" name="opt_in_confirm" value="1" style="width:auto" required>
                    Confirmo que esses contatos autorizaram receber mensagens comerciais.
                </label>
            </div>

            <p><button class="btn" type="submit">Gerar anúncio com IA</button></p>
        </form>
        <?php
        return;
    }

    if ($action === 'confirm' && $previewData) {
        ?>
        <div class="topbar">
            <div>
                <h1>Confirmar campanha</h1>
                <p class="muted">Revise a mensagem gerada pela IA antes de disparar para os contatos.</p>
            </div>
            <a class="btn secondary" href="/campaigns.php?action=new">Cancelar</a>
        </div>

        <form method="post" class="card">
            <?= \App\Core\Csrf::input() ?>
            <input type="hidden" name="mode" value="send">
            <input type="hidden" name="name" value="<?= e($previewData['name']) ?>">
            <input type="hidden" name="product_id" value="<?= (int) $previewData['product_id'] ?>">
            <input type="hidden" name="opt_in_confirm" value="1">
            <textarea name="contacts" style="display:none"><?= e($previewData['contacts_raw']) ?></textarea>

            <div class="notice">
                <strong>Plano selecionado:</strong> <?= e($previewData['product']['name'] ?? '-') ?><br>
                <strong>Contatos válidos:</strong> <?= count($previewData['contacts']) ?><br>
                <strong>Campanha:</strong> <?= e($previewData['name']) ?><br>
                <strong>Custo estimado se todos forem enviados:</strong>
                <?= e($user['currency'] ?: 'BRL') ?> <?= number_format(count($previewData['contacts']) * (float) ($user['answer_price'] ?? 1.00), 2, ',', '.') ?>
            </div>

            <label>Mensagem gerada pela IA</label>
            <textarea name="generated_message" required style="min-height:260px"><?= e($previewData['template']) ?></textarea>
            <p class="muted">
                Você pode editar a mensagem antes de enviar. As variáveis serão substituídas para cada contato.
            </p>

            <h3>Prévia para os primeiros contatos</h3>
            <div class="card" style="background:#f8fafc">
                <?php foreach (array_slice($previewData['contacts'], 0, 3) as $contact): ?>
                    <p>
                        <strong><?= e($contact['name'] ?: $contact['phone']) ?></strong><br>
                        <?= nl2br(e(render_campaign_message($previewData['template'], $contact, $user, $previewData['product']))) ?>
                    </p>
                    <hr>
                <?php endforeach; ?>
            </div>

            <p>
                <button class="btn" type="submit">Confirmar e enviar campanha</button>
                <a class="btn secondary" href="/campaigns.php?action=new">Voltar e alterar</a>
            </p>
        </form>
        <?php
        return;
    }

    if ($action === 'view') {
        ?>
        <div class="topbar">
            <div>
                <h1>Resultado da campanha #<?= (int) $selectedCampaignId ?></h1>
                <p class="muted">Status individual de cada contato.</p>
            </div>
            <a class="btn secondary" href="/campaigns.php">Voltar</a>
        </div>

        <div class="card">
            <table class="table">
                <thead><tr><th>Contato</th><th>Telefone</th><th>Status</th><th>Mensagem</th><th>Cobrança</th><th>Erro</th><th>Enviado em</th></tr></thead>
                <tbody>
                <?php foreach ($recipients as $item): ?>
                    <tr>
                        <td><?= e($item['name'] ?: '-') ?></td>
                        <td><?= e($item['phone']) ?></td>
                        <td><span class="badge"><?= e($item['status']) ?></span></td>
                        <td><?= nl2br(e(str_limit($item['message'], 220))) ?></td>
                        <td>
                            <?php if (!empty($item['is_billable'])): ?>
                                <?= e($user['currency'] ?: 'BRL') ?> <?= number_format((float) $item['charge_amount'], 2, ',', '.') ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?= e(str_limit($item['error_message'] ?: '-', 160)) ?></td>
                        <td><?= e($item['sent_at'] ?: '-') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$recipients): ?>
                    <tr><td colspan="7" class="muted">Nenhum destinatário encontrado.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
        return;
    }

    ?>
    <div class="topbar">
        <div>
            <h1>Campanhas</h1>
            <p class="muted">Chame uma lista de contatos oferecendo um serviço pelo WhatsApp.</p>
        </div>
        <a class="btn" href="/campaigns.php?action=new">Nova campanha</a>
    </div>

    <div class="card">
        <table class="table">
            <thead><tr><th>ID</th><th>Campanha</th><th>Produto</th><th>Status</th><th>Total</th><th>Enviadas</th><th>Falhas</th><th>Custo</th><th>Criada em</th><th>Ações</th></tr></thead>
            <tbody>
            <?php foreach ($campaigns as $campaign): ?>
                <tr>
                    <td><?= (int) $campaign['id'] ?></td>
                    <td><strong><?= e($campaign['name']) ?></strong></td>
                    <td><?= e($campaign['product_name'] ?: '-') ?></td>
                    <td><span class="badge"><?= e($campaign['status']) ?></span></td>
                    <td><?= (int) $campaign['total_recipients'] ?></td>
                    <td><?= (int) $campaign['sent_count'] ?></td>
                    <td><?= (int) $campaign['failed_count'] ?></td>
                    <td><?= e($user['currency'] ?: 'BRL') ?> <?= number_format((float) ($campaign['total_cost'] ?? 0), 2, ',', '.') ?></td>
                    <td><?= e($campaign['created_at']) ?></td>
                    <td><a class="btn small secondary" href="/campaigns.php?action=view&id=<?= (int) $campaign['id'] ?>">Ver</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$campaigns): ?>
                <tr><td colspan="10" class="muted">Nenhuma campanha enviada ainda.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}, $user);
