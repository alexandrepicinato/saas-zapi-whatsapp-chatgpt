ALTER TABLE users
  ADD COLUMN IF NOT EXISTS ai_role VARCHAR(190) NULL DEFAULT 'Assistente virtual de atendimento e vendas' AFTER human_phone;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS ai_tone VARCHAR(255) NULL DEFAULT 'simpático, claro, profissional e próximo do cliente' AFTER ai_role;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS ai_language VARCHAR(80) NULL DEFAULT 'português do Brasil' AFTER ai_tone;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS ai_identity_prompt MEDIUMTEXT NULL AFTER ai_language;
