<?php

namespace App\Services;

final class CampaignAdGenerator
{
    public function generate(array $user, array $product, string $campaignName, string $extraInstructions = ''): string
    {
        $openai = new OpenAIService();

        $businessName = trim((string) ($user['business_name'] ?? ''));
        $botName = trim((string) ($user['bot_name'] ?? 'Assistente Comercial'));
        $commercialRules = trim((string) ($user['commercial_rules'] ?? ''));
        $productName = $this->safe($product['name'] ?? '');
        $productCategory = $this->safe($product['category'] ?? '');
        $productPrice = $this->safe($product['price_label'] ?? 'Sob consulta');
        $productSummary = $this->safe($product['short_description'] ?? '');
        $productDetails = $this->safe($product['details'] ?? '');
        $productCta = $this->safe($product['cta'] ?? '');

        $system = <<<TXT
Você é um copywriter comercial especialista em WhatsApp.

Sua tarefa é gerar UMA mensagem de anúncio para campanha ativa no WhatsApp.

Regras obrigatórias:
- Responda somente com a mensagem final do anúncio.
- Escreva em português do Brasil.
- Use tom profissional, direto e humano.
- A mensagem deve ser curta o suficiente para WhatsApp.
- Não invente preços, descontos, garantias, SLA, prazos ou condições.
- Use somente informações do plano/produto informado.
- Pode usar a variável {{nome}} para personalizar o primeiro contato.
- Preserve exatamente as variáveis quando usar: {{nome}}, {{empresa}}, {{produto}}, {{descricao}}, {{detalhes}}, {{preco}}, {{cta}}.
- Não use markdown pesado.
- Inclua uma chamada final para resposta.
- Inclua uma saída educada no fim, como "Se não quiser receber mensagens, responda SAIR."
TXT;

        $userPrompt = <<<TXT
Empresa: {$businessName}
Nome do atendente/bot: {$botName}
Nome da campanha: {$campaignName}

Plano/produto selecionado:
- Nome: {$productName}
- Categoria: {$productCategory}
- Preço/condição: {$productPrice}
- Resumo: {$productSummary}
- Detalhes: {$productDetails}
- Chamada/CTA cadastrada: {$productCta}

Regras comerciais da empresa:
{$commercialRules}

Instruções extras para esta campanha:
{$extraInstructions}

Gere agora a mensagem final do anúncio.
TXT;

        return $openai->chat($user, [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $userPrompt],
        ]);
    }

    private function safe(?string $value): string
    {
        return trim((string) $value);
    }
}
