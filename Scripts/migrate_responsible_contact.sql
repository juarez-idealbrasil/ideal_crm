USE ideal_crm;

ALTER TABLE client_contacts
  ADD COLUMN IF NOT EXISTS whatsapp VARCHAR(30) NULL AFTER phone;
