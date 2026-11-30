USE ideal_crm;

ALTER TABLE clients
  ADD COLUMN IF NOT EXISTS ie_rg VARCHAR(50) NULL AFTER document_number;
