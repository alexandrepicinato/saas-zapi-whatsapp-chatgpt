CREATE DATABASE IF NOT EXISTS whatsapp_sales_bot
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE whatsapp_sales_bot;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  business_name VARCHAR(190) NOT NULL,
  bot_name VARCHAR(120) NOT NULL DEFAULT 'Assistente Comercial',
  openai_api_key TEXT NULL,
  openai_model VARCHAR(80) NULL DEFAULT 'gpt-4o-mini',
  zapi_instance_id VARCHAR(120) NULL,
  zapi_token TEXT NULL,
  zapi_client_token TEXT NULL,
  human_phone VARCHAR(30) NULL,
  ai_role VARCHAR(190) NULL DEFAULT 'Assistente virtual de atendimento e vendas',
  ai_tone VARCHAR(255) NULL DEFAULT 'simpático, claro, profissional e próximo do cliente',
  ai_language VARCHAR(80) NULL DEFAULT 'português do Brasil',
  ai_identity_prompt MEDIUMTEXT NULL,
  commercial_rules MEDIUMTEXT NULL,
  webhook_secret VARCHAR(120) NOT NULL UNIQUE,
  answer_price DECIMAL(10,2) NOT NULL DEFAULT 1.00,
  currency VARCHAR(8) NOT NULL DEFAULT 'BRL',
  is_admin TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX idx_users_zapi_instance_id (zapi_instance_id),
  INDEX idx_users_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(190) NOT NULL,
  category VARCHAR(120) NULL,
  price_label VARCHAR(190) NULL,
  short_description TEXT NOT NULL,
  details MEDIUMTEXT NOT NULL,
  cta VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_products_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_products_user_active (user_id, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS leads_whatsapp (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  phone VARCHAR(30) NOT NULL,
  public_token VARCHAR(80) NOT NULL UNIQUE,
  nome VARCHAR(120) NULL,
  empresa VARCHAR(160) NULL,
  cidade VARCHAR(120) NULL,
  tipo_negocio VARCHAR(120) NULL,
  equipamentos VARCHAR(80) NULL,
  usa_monitoramento VARCHAR(120) NULL,
  principal_dor TEXT NULL,
  urgencia VARCHAR(80) NULL,
  interesse VARCHAR(160) NULL,
  plano_recomendado VARCHAR(190) NULL,
  etapa VARCHAR(60) NOT NULL DEFAULT 'novo',
  resumo MEDIUMTEXT NULL,
  last_message_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_leads_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uq_leads_user_phone (user_id, phone),
  INDEX idx_leads_user_stage (user_id, etapa),
  INDEX idx_leads_last_message_at (last_message_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages_whatsapp (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  lead_id BIGINT UNSIGNED NOT NULL,
  phone VARCHAR(30) NOT NULL,
  direction ENUM('in','out') NOT NULL,
  message_id VARCHAR(120) NULL,
  content MEDIUMTEXT NOT NULL,
  payload_json JSON NULL,
  charge_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  is_billable TINYINT(1) NOT NULL DEFAULT 0,
  visible_to_client TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  CONSTRAINT fk_messages_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_messages_lead FOREIGN KEY (lead_id) REFERENCES leads_whatsapp(id) ON DELETE CASCADE,
  INDEX idx_messages_lead_id (lead_id, id),
  INDEX idx_messages_user_created (user_id, created_at),
  INDEX idx_messages_billable (user_id, is_billable)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS outbound_campaigns (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NULL,
  name VARCHAR(190) NOT NULL,
  message_template MEDIUMTEXT NOT NULL,
  total_recipients INT NOT NULL DEFAULT 0,
  sent_count INT NOT NULL DEFAULT 0,
  failed_count INT NOT NULL DEFAULT 0,
  status VARCHAR(40) NOT NULL DEFAULT 'created',
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_campaigns_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_campaigns_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
  INDEX idx_campaigns_user_created (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS outbound_campaign_recipients (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  campaign_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(190) NULL,
  phone VARCHAR(30) NOT NULL,
  message MEDIUMTEXT NOT NULL,
  status VARCHAR(40) NOT NULL DEFAULT 'pending',
  response_json JSON NULL,
  error_message TEXT NULL,
  charge_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  is_billable TINYINT(1) NOT NULL DEFAULT 0,
  sent_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL,
  CONSTRAINT fk_campaign_recipients_campaign FOREIGN KEY (campaign_id) REFERENCES outbound_campaigns(id) ON DELETE CASCADE,
  CONSTRAINT fk_campaign_recipients_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_campaign_recipients_campaign (campaign_id),
  INDEX idx_campaign_recipients_user_phone (user_id, phone),
  INDEX idx_campaign_recipients_billable (user_id, is_billable)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
