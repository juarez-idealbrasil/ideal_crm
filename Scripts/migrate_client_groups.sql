USE ideal_crm;

CREATE TABLE IF NOT EXISTS client_groups (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_client_groups_name (name)
) ENGINE=InnoDB;

ALTER TABLE clients
  ADD COLUMN IF NOT EXISTS group_id BIGINT UNSIGNED NULL AFTER ie_rg;

CREATE INDEX IF NOT EXISTS idx_clients_group ON clients (group_id);

SET @constraint_exists = (
  SELECT COUNT(*)
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'clients'
    AND CONSTRAINT_NAME = 'fk_clients_group'
);

SET @sql = IF(
  @constraint_exists = 0,
  'ALTER TABLE clients ADD CONSTRAINT fk_clients_group FOREIGN KEY (group_id) REFERENCES client_groups(id) ON DELETE SET NULL',
  'SELECT 1'
);
PREPARE statement FROM @sql;
EXECUTE statement;
DEALLOCATE PREPARE statement;

INSERT IGNORE INTO client_groups (name, description) VALUES
  ('Copal Pet', 'Grupo de empresas Copal Pet'),
  ('Grupo Comercial', 'Empresas do segmento comercial'),
  ('Grupo Industrial', 'Empresas do segmento industrial');
