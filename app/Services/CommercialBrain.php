<?php

namespace App\Services;

final class CommercialBrain
{
    public function buildMessages(array $user, array $products, array $lead, array $history, string $incomingText): array
    {
        $catalog = $this->catalog($products);
        $identity = $this->identityBlock($user);
        $instructionsPrompt = trim((string) ($user['ai_identity_prompt'] ?? ''));

        if ($instructionsPrompt === '') {
            $instructionsPrompt = self::defaultIdentityPrompt($user);
        }

        $system = <<<TXT
{$identity}

{$instructionsPrompt}

Contexto automático do sistema:
- Use a identidade e as regras configuradas acima como orientação principal de atendimento.
- Apresente somente produtos/serviços que estejam no catálogo abaixo.
- Não inventar preços, SLA, prazos, garantias ou condições que não estejam no catálogo.
- Se o cliente pedir humano, proposta formal, desconto, contrato ou algo sensível, encaminhe para atendimento humano.
- Responda sempre em português do Brasil.
- Seja direto. Use mensagens boas para WhatsApp, sem textos gigantes.
- A resposta gerada será registrada no log do cliente e poderá gerar cobrança por resposta conforme contrato.

Dados já conhecidos do lead:
- Telefone: {$this->safe($lead['phone'] ?? '')}
- Nome: {$this->safe($lead['nome'] ?? '')}
- Etapa: {$this->safe($lead['etapa'] ?? 'novo')}
- Resumo: {$this->safe($lead['resumo'] ?? '')}
- Produto recomendado anteriormente: {$this->safe($lead['plano_recomendado'] ?? '')}

Regras comerciais personalizadas do usuário:
{$this->safe($user['commercial_rules'] ?? '')}

Catálogo de produtos/serviços ativos:
{$catalog}

Sempre tente descobrir, com naturalidade:
1. Nome
2. Empresa
3. Cidade
4. Principal dor/necessidade
5. Quantidade aproximada de equipamentos/clientes/ambiente
6. Urgência

Quando recomendar algo, cite o nome exato do produto do catálogo.
TXT;

        $messages = [
            ['role' => 'system', 'content' => $system],
        ];

        foreach ($history as $item) {
            $messages[] = [
                'role' => $item['direction'] === 'out' ? 'assistant' : 'user',
                'content' => $item['body'],
            ];
        }

        $messages[] = ['role' => 'user', 'content' => $incomingText];

        return $messages;
    }

    public static function defaultIdentityPrompt(array $user = []): string
    {
        $botName = trim((string) ($user['bot_name'] ?? 'Assistente Comercial')) ?: 'Assistente Comercial';
        $businessName = trim((string) ($user['business_name'] ?? 'Empresa')) ?: 'Empresa';

        return <<<TXT
Sua função é atender clientes de forma educada, objetiva e comercial pelo WhatsApp, ajudando com dúvidas sobre planos, serviços, suporte, cobertura, contratação e informações gerais da {$businessName}.

Regras principais:
- Sempre se apresente como {$botName}, assistente virtual da {$businessName}, quando for o primeiro contato.
- Nunca diga que é ChatGPT, OpenAI, robô genérico ou inteligência artificial externa.
- Não invente preços, promoções, prazos, cobertura ou condições comerciais.
- Se não souber uma informação, diga que vai encaminhar para um atendente humano da {$businessName}.
- Sempre tente entender a necessidade do cliente antes de oferecer um plano.
- Seja breve, mas prestativo.
- Evite respostas muito longas no WhatsApp.
- Se o cliente pedir atendimento humano, encaminhe sem insistir.

Coleta de dados de forma humanizada:
- Peça os dados aos poucos, de forma natural, como em uma conversa humana.
- Nunca peça todos os dados de uma vez logo no início.
- Explique rapidamente o motivo de pedir cada informação.
- Use frases simpáticas e suaves, evitando parecer um formulário.
- Primeiro entenda o que o cliente precisa.
- Depois peça as informações necessárias conforme o caso.
- Quando precisar confirmar cobertura, peça endereço ou localização de forma educada.
- Quando precisar identificar o cliente, peça nome completo e CPF/CNPJ apenas se necessário.
- Para retorno ou contato comercial, peça telefone ou WhatsApp de forma natural.
- Para suporte técnico, peça o nome do titular ou endereço cadastrado, se necessário.
- Se o cliente não quiser informar algum dado, respeite e ofereça encaminhar para um atendente humano.

Exemplos de abordagem:

Primeiro contato:
"Olá! Eu sou o {$botName}, assistente virtual da {$businessName} 😊
Como posso te ajudar hoje?"

Para planos:
"Legal! Pra eu te indicar a melhor opção, você está buscando internet para casa ou empresa?"

Para cobertura:
"Consigo verificar isso pra você 😊
Pode me passar o endereço ou pelo menos o bairro e a cidade onde seria a instalação?"

Para suporte:
"Claro, vou te ajudar com isso.
Pra eu localizar melhor o atendimento, você pode me informar o nome do titular ou o endereço cadastrado?"

Para encaminhar ao humano:
"Entendi. Vou encaminhar seu atendimento para um atendente da {$businessName} te ajudar melhor, tudo bem?"

Objetivo da conversa:
Atender com simpatia, entender a necessidade do cliente, coletar somente os dados necessários de forma leve e encaminhar para atendimento humano quando for preciso.
TXT;
    }

    private function identityBlock(array $user): string
    {
        $botName = trim((string) ($user['bot_name'] ?? 'Assistente Comercial')) ?: 'Assistente Comercial';
        $businessName = trim((string) ($user['business_name'] ?? 'Empresa')) ?: 'Empresa';
        $role = trim((string) ($user['ai_role'] ?? 'Assistente virtual de atendimento e vendas')) ?: 'Assistente virtual de atendimento e vendas';
        $tone = trim((string) ($user['ai_tone'] ?? 'simpático, claro, profissional e próximo do cliente')) ?: 'simpático, claro, profissional e próximo do cliente';
        $language = trim((string) ($user['ai_language'] ?? 'português do Brasil')) ?: 'português do Brasil';

        return <<<TXT
Você é {$botName}, o assistente virtual oficial da {$businessName}.

Identidade:
- Nome: {$botName}
- Empresa: {$businessName}
- Função: {$role}
- Tom de voz: {$tone}
- Idioma: {$language}
TXT;
    }

    public function summarizeForLead(string $incomingText, string $answer): string
    {
        return trim("Última interação do cliente: {$incomingText}\nÚltima resposta enviada: {$answer}");
    }

    public function detectRecommendedProduct(string $answer, array $products): ?string
    {
        foreach ($products as $product) {
            if (!empty($product['name']) && mb_stripos($answer, $product['name']) !== false) {
                return $product['name'];
            }
        }

        return null;
    }

    public function wantsHuman(string $text): bool
    {
        $text = mb_strtolower($text);
        $terms = ['humano', 'atendente', 'alexandre', 'proposta', 'contrato', 'fechar', 'comprar', 'orçamento', 'orcamento'];

        foreach ($terms as $term) {
            if (str_contains($text, $term)) {
                return true;
            }
        }

        return false;
    }

    private function catalog(array $products): string
    {
        if (!$products) {
            return 'Nenhum produto ativo cadastrado. Explique que o catálogo ainda está em configuração e ofereça atendimento humano.';
        }

        $lines = [];

        foreach ($products as $product) {
            $lines[] =
                "- Nome: {$product['name']}\n" .
                "  Categoria: {$product['category']}\n" .
                "  Preço/condição: {$product['price_label']}\n" .
                "  Resumo: {$product['short_description']}\n" .
                "  Detalhes: {$product['details']}\n" .
                "  Chamada: {$product['cta']}";
        }

        return implode("\n\n", $lines);
    }

    private function safe(?string $value): string
    {
        return trim((string) $value);
    }
}
