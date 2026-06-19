# WhatsApp Sales Bot MariaDB

Projeto PHP puro para atendimento comercial via WhatsApp com Z-API, OpenAI, MariaDB e dashboard.

## Recursos

- Banco MariaDB/MySQL via PDO.
- Login por usuário.
- Cada usuário cadastra suas próprias credenciais da Z-API.
- Cada usuário cadastra seus produtos/planos/ofertas.
- Cada usuário pode criar campanhas para chamar uma lista de contatos autorizados, com anúncio gerado pela IA a partir do plano selecionado.
- Cobrança configurável por mensagem faturável, padrão R$ 1,00.
- Somente administradores podem alterar valores de cobrança e preços/condições comerciais.
- Webhook multiusuário por `secret` ou `instanceId`.
- Histórico completo de perguntas, respostas, payloads e cobranças.
- Log público por cliente com token único, mostrando mensagens e total cobrado.
- Painel para editar dados comerciais, regras de atendimento, humano de atendimento, cobrança e produtos.
- Identidade da IA configurável direto na dashboard em campos separados: nome, empresa, função, tom de voz e idioma.
- Instruções e regras da IA configuráveis em campo próprio, separado da identidade.
- Usuários comuns podem gerenciar seus produtos e integrações, mas não podem alterar valores.
- Menu administrativo `Custos`, visível somente para admin, mostrando custo por usuário comum.
- Envio de resposta pela Z-API.

## Instalação rápida

```bash
cd /var/www
unzip whatsapp-sales-bot-mysql.zip
cd whatsapp-sales-bot-mysql
cp .env.example .env
nano .env
```

Crie o banco:

```bash
mysql -u root -p < database/schema.mariadb.sql
```

Se o projeto já estava instalado e você só está atualizando a cobrança de campanhas, rode:

```bash
mysql -u root -p nome_do_banco < database/upgrade-campaign-billing.sql
```

Se o projeto já estava instalado e você está atualizando esta versão com identidade da IA configurável, rode também:

```bash
mysql -u root -p nome_do_banco < database/upgrade-ai-identity-prompt.sql
```

Se seu MySQL/MariaDB não aceitar `ADD COLUMN IF NOT EXISTS`, use a versão compatível:

```bash
mysql -u root -p nome_do_banco < database/upgrade-ai-identity-prompt-compatible.sql
```

Crie o primeiro usuário:

```bash
php scripts/create-user.php admin@seudominio.com "SenhaForteAqui" "Sentinet"
```

Por padrão, esse primeiro usuário é administrador. Para criar um usuário comum via CLI:

```bash
php scripts/create-user.php cliente@dominio.com "SenhaForteAqui" "Cliente X" no-admin
```

Configure o Nginx/Apache para apontar a raiz pública para:

```txt
/var/www/whatsapp-sales-bot-mysql/public
```

Webhook da Z-API:

```txt
https://seudominio.com.br/webhook.php?secret=WEBHOOK_SECRET_DO_USUARIO
```

O `WEBHOOK_SECRET_DO_USUARIO` aparece na tela "Configurações" do painel.

## Dependências Ubuntu/Debian

```bash
sudo apt update
sudo apt install php php-mysql php-curl php-mbstring unzip mariadb-server nginx
```

## Primeiro acesso

Acesse:

```txt
https://seudominio.com.br/login.php
```

Depois configure:

1. Credenciais da Z-API.
2. Chave OpenAI.
3. Nome da empresa.
4. Identidade da IA em campos separados: nome, empresa, função, tom de voz e idioma.
5. Instruções e regras da IA, como abordagem, limites, coleta humanizada de dados e exemplos.
6. Telefone humano para receber leads.
7. Valor por mensagem faturável, por exemplo `1.00` — somente administrador.
8. Produtos/planos que deseja ofertar.
9. Campanhas para chamar contatos autorizados oferecendo um serviço, com prévia e confirmação antes do envio.

## Como a cobrança funciona

- Mensagens recebidas do cliente entram no log sem cobrança.
- Cada resposta enviada pela IA é gravada como faturável.
- Cada mensagem de campanha enviada com sucesso também é gravada como faturável.
- Mensagens de campanha com erro/falha não geram cobrança.
- O valor vem do campo `Valor cobrado por resposta da IA ou mensagem de campanha`.
- Usuários não administradores não conseguem alterar esse valor pela tela nem por envio manual de formulário.
- Administradores podem alterar o valor em `Configurações` da própria conta ou em `Usuários > Editar`.
- O painel de Leads mostra o total por cliente.
- O menu `Custos` mostra, para o admin, o total de cada usuário comum, total do mês, respostas da IA e mensagens de campanha faturáveis.
- O botão `Abrir log` gera uma URL pública com token único para o cliente final visualizar perguntas, respostas e valores.

## Campanhas para lista de contatos

Use o menu `Campanhas` para enviar uma oferta pelo WhatsApp para contatos autorizados.

Fluxo:

1. Escolha o plano/produto cadastrado.
2. Informe uma orientação opcional para a IA.
3. Cole a lista de contatos.
4. Clique em `Gerar anúncio com IA`.
5. Revise a mensagem na tela de confirmação.
6. Confira o custo estimado.
7. Se estiver tudo certo, clique em `Confirmar e enviar campanha`.

Cada envio bem-sucedido da campanha gera cobrança usando o valor configurado para o usuário. Exemplo: se o valor for `1.00` e 30 contatos forem enviados com sucesso, a campanha gera R$ 30,00. Falhas não são cobradas.

Formato da lista:

```txt
Alexandre;5549999999999
Maria;5549888888888
5549777777777
```

A IA pode gerar a mensagem usando variáveis:

```txt
{{nome}}
{{empresa}}
{{produto}}
{{descricao}}
{{detalhes}}
{{preco}}
{{cta}}
```

Por segurança operacional, a tela limita cada campanha a 100 contatos por envio e exige confirmação de que os contatos autorizaram o recebimento.

## Regras de permissão sobre valores

- Admin: pode alterar `answer_price`, `currency` e `price_label` dos produtos.
- Usuário comum: visualiza esses valores, mas o backend ignora qualquer tentativa de alteração via POST.
- Produto criado por usuário comum recebe `Sob consulta` como condição comercial padrão.

## Arquivos principais

```txt
public/webhook.php       Recebe mensagens da Z-API e responde.
public/dashboard.php     Visão geral.
public/products.php      Cadastro de produtos/ofertas.
public/campaigns.php     Campanhas para chamar lista de contatos.
public/settings.php      Z-API, OpenAI, identidade da IA, regras e cobrança.
public/leads.php         Logs internos e total por cliente.
public/admin-costs.php   Custos por usuário, somente admin.
public/client-log.php    Log público do cliente final.
database/schema.mariadb.sql
database/upgrade-campaign-billing.sql
```
