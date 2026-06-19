#!/usr/bin/env bash
set -euo pipefail

URL="${1:-https://seudominio.com.br/webhook.php?secret=SEU_SECRET}"

curl -sS -X POST "$URL" \
  -H 'Content-Type: application/json' \
  -d '{
    "instanceId": "teste",
    "fromMe": false,
    "isGroup": false,
    "phone": "5549999999999",
    "senderName": "Cliente Teste",
    "text": {
      "message": "Olá, quero conhecer os planos de monitoramento e automação."
    }
  }'

