USE ideal_crm;

ALTER TABLE clients
  ADD COLUMN IF NOT EXISTS address_number VARCHAR(20) NULL AFTER address,
  ADD COLUMN IF NOT EXISTS neighborhood VARCHAR(100) NULL AFTER address_number;
