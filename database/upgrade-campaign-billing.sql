ALTER TABLE outbound_campaign_recipients
  ADD COLUMN IF NOT EXISTS charge_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER error_message;

ALTER TABLE outbound_campaign_recipients
  ADD COLUMN IF NOT EXISTS is_billable TINYINT(1) NOT NULL DEFAULT 0 AFTER charge_amount;

CREATE INDEX IF NOT EXISTS idx_campaign_recipients_billable
  ON outbound_campaign_recipients (user_id, is_billable);
