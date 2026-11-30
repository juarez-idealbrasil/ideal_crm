USE ideal_crm;

ALTER TABLE clients
  ADD COLUMN IF NOT EXISTS logo_path VARCHAR(255) NULL AFTER trade_name;
