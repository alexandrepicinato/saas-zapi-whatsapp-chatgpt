DROP PROCEDURE IF EXISTS add_ai_identity_columns;

DELIMITER //

CREATE PROCEDURE add_ai_identity_columns()
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'ai_role'
  ) THEN
    ALTER TABLE users
      ADD COLUMN ai_role VARCHAR(190) NULL DEFAULT 'Assistente virtual de atendimento e vendas' AFTER human_phone;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'ai_tone'
  ) THEN
    ALTER TABLE users
      ADD COLUMN ai_tone VARCHAR(255) NULL DEFAULT 'simpático, claro, profissional e próximo do cliente' AFTER ai_role;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'ai_language'
  ) THEN
    ALTER TABLE users
      ADD COLUMN ai_language VARCHAR(80) NULL DEFAULT 'português do Brasil' AFTER ai_tone;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'ai_identity_prompt'
  ) THEN
    ALTER TABLE users
      ADD COLUMN ai_identity_prompt MEDIUMTEXT NULL AFTER ai_language;
  END IF;
END//

DELIMITER ;

CALL add_ai_identity_columns();

DROP PROCEDURE IF EXISTS add_ai_identity_columns;
