<?php

require __DIR__ . '/_boot.php';

use App\Core\Logger;
use App\Repositories\LeadRepository;
use App\Repositories\MessageRepository;
use App\Repositories\ProductRepository;
use App\Repositories\UserRepository;
use App\Services\CommercialBrain;
use App\Services\HandoffService;
use App\Services\OpenAIService;
use App\Services\PayloadExtractor;
use App\Services\ZApiService;

header('Content-Type: application/json; charset=utf-8');

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: '', true);

if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'JSON inválido']);
    exit;
}

Logger::write('webhook', 'Payload recebido', ['payload' => $payload]);

$extractor = new PayloadExtractor();
$incoming = $extractor->extract($payload);

$users = new UserRepository();
$secret = $_GET['secret'] ?? $_SERVER['HTTP_X_WEBHOOK_SECRET'] ?? '';
$user = $secret ? $users->findByWebhookSecret($secret) : null;
$user = $user ?: $users->findByZapiInstance($incoming['instance_id'] ?? null);

if (!$user) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Usuário não encontrado para este webhook']);
    exit;
}

if ($incoming['from_me'] || $incoming['is_group'] || $incoming['waiting_message']) {
    echo json_encode(['ok' => true, 'message' => 'Ignorado por filtro']);
    exit;
}

if (!$incoming['phone'] || !$incoming['text']) {
    echo json_encode(['ok' => true, 'message' => 'Sem texto ou telefone']);
    exit;
}

try {
    $leadRepo = new LeadRepository();
    $messageRepo = new MessageRepository();
    $productRepo = new ProductRepository();
    $brain = new CommercialBrain();

    $lead = $leadRepo->findOrCreate((int) $user['id'], $incoming['phone'], $incoming['sender_name']);
    $messageRepo->create((int) $user['id'], (int) $lead['id'], 'in', $incoming['text'], $payload);

    $products = $productRepo->allByUser((int) $user['id'], true);
    $history = $messageRepo->recentForLead((int) $lead['id']);
    $messages = $brain->buildMessages($user, $products, $lead, $history, $incoming['text']);

    $answer = (new OpenAIService())->chat($user, $messages);

    $recommended = $brain->detectRecommendedProduct($answer, $products);
    $stage = $brain->wantsHuman($incoming['text']) ? 'humano' : 'qualificando';
    $summary = $brain->summarizeForLead($incoming['text'], $answer);

    $leadRepo->updateAfterBot((int) $lead['id'], $summary, $recommended, $stage);

    $zapiResponse = (new ZApiService())->sendText($user, $incoming['phone'], $answer);
    $messageRepo->create(
        (int) $user['id'],
        (int) $lead['id'],
        'out',
        $answer,
        $zapiResponse,
        $zapiResponse['messageId'] ?? $zapiResponse['id'] ?? null,
        (float) ($user['answer_price'] ?? 1.00),
        true,
        true
    );

    if ($stage === 'humano') {
        $lead = $leadRepo->find((int) $lead['id']) ?: $lead;
        (new HandoffService())->notify($user, $lead, 'Lead pediu atendimento/proposta.');
    }

    echo json_encode(['ok' => true, 'message' => 'Resposta enviada']);
} catch (Throwable $e) {
    Logger::write('error', 'Erro no webhook', ['error' => $e->getMessage()]);
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Erro ao processar webhook']);
}
