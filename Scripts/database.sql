-- Ideal CRM - Script inicial do banco de dados MySQL
-- Compatibilidade: MySQL 8.x / MariaDB 10.5+

CREATE DATABASE IF NOT EXISTS ideal_crm
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE ideal_crm;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS ticket_status_history;
DROP TABLE IF EXISTS ticket_messages;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS version_changes;
DROP TABLE IF EXISTS client_versions;
DROP TABLE IF EXISTS server_accesses;
DROP TABLE IF EXISTS servers;
DROP TABLE IF EXISTS client_contacts;
DROP TABLE IF EXISTS client_products;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS clients;
DROP TABLE IF EXISTS client_groups;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE roles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(50) NOT NULL,
  description VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB;

CREATE TABLE users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  role_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(180) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  last_login_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role_status (role_id, status),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id)
) ENGINE=InnoDB;

CREATE TABLE client_groups (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_client_groups_name (name)
) ENGINE=InnoDB;

CREATE TABLE clients (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  legal_name VARCHAR(180) NOT NULL,
  trade_name VARCHAR(180) NULL,
  logo_path VARCHAR(255) NULL,
  document_number VARCHAR(20) NULL,
  ie_rg VARCHAR(50) NULL,
  group_id BIGINT UNSIGNED NULL,
  phone VARCHAR(30) NULL,
  whatsapp VARCHAR(30) NULL,
  email VARCHAR(180) NULL,
  city VARCHAR(100) NULL,
  state CHAR(2) NULL,
  address VARCHAR(255) NULL,
  address_number VARCHAR(20) NULL,
  neighborhood VARCHAR(100) NULL,
  zip_code VARCHAR(12) NULL,
  observations TEXT NULL,
  status ENUM('active', 'under_review', 'inactive') NOT NULL DEFAULT 'active',
  segment VARCHAR(100) NULL,
  origin VARCHAR(100) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_clients_document (document_number),
  KEY idx_clients_status (status),
  KEY idx_clients_legal_name (legal_name),
  KEY idx_clients_group (group_id),
  CONSTRAINT fk_clients_group FOREIGN KEY (group_id) REFERENCES client_groups (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE client_contacts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(180) NULL,
  phone VARCHAR(30) NULL,
  whatsapp VARCHAR(30) NULL,
  position VARCHAR(100) NULL,
  is_primary BOOLEAN NOT NULL DEFAULT FALSE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_client_contacts_client (client_id),
  CONSTRAINT fk_client_contacts_client FOREIGN KEY (client_id) REFERENCES clients (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE products (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(255) NULL,
  status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_products_name (name),
  KEY idx_products_status (status)
) ENGINE=InnoDB;

CREATE TABLE client_products (
  client_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  contracted_at DATE NULL,
  status ENUM('active', 'inactive', 'cancelled') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (client_id, product_id),
  KEY idx_client_products_product (product_id),
  CONSTRAINT fk_client_products_client FOREIGN KEY (client_id) REFERENCES clients (id) ON DELETE CASCADE,
  CONSTRAINT fk_client_products_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE servers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  host VARCHAR(255) NOT NULL,
  server_type VARCHAR(100) NULL,
  operating_system VARCHAR(100) NULL,
  status ENUM('online', 'attention', 'offline') NOT NULL DEFAULT 'offline',
  last_check_at DATETIME NULL,
  observations TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_servers_client_name (client_id, name),
  KEY idx_servers_status (status),
  CONSTRAINT fk_servers_client FOREIGN KEY (client_id) REFERENCES clients (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE server_accesses (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  server_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  external_username VARCHAR(120) NOT NULL,
  auth_type ENUM('password', 'ssh_key', 'certificate', 'domain') NOT NULL DEFAULT 'password',
  secret_reference VARCHAR(255) NULL,
  permission_level ENUM('read', 'operator', 'administrator') NOT NULL DEFAULT 'operator',
  status ENUM('active', 'inactive', 'expired') NOT NULL DEFAULT 'active',
  expires_at DATETIME NULL,
  last_used_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_server_access_external (server_id, external_username),
  KEY idx_server_accesses_status (server_id, status),
  KEY idx_server_accesses_user (user_id),
  CONSTRAINT fk_server_accesses_server FOREIGN KEY (server_id) REFERENCES servers (id) ON DELETE CASCADE,
  CONSTRAINT fk_server_accesses_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE client_versions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id BIGINT UNSIGNED NOT NULL,
  product_name VARCHAR(120) NOT NULL,
  current_version VARCHAR(50) NOT NULL,
  available_version VARCHAR(50) NULL,
  status ENUM('updated', 'pending', 'scheduled', 'failed') NOT NULL DEFAULT 'updated',
  scheduled_at DATETIME NULL,
  installed_at DATETIME NULL,
  observations TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_client_versions_product (client_id, product_name),
  KEY idx_client_versions_status (status),
  CONSTRAINT fk_client_versions_client FOREIGN KEY (client_id) REFERENCES clients (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE version_changes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_version_id BIGINT UNSIGNED NOT NULL,
  release_version VARCHAR(50) NOT NULL,
  release_date DATE NULL,
  release_time TIME NULL,
  change_type ENUM('feature', 'improvement', 'bugfix') NOT NULL,
  description TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_version_changes_version (client_version_id, release_date, release_time),
  CONSTRAINT fk_version_changes_client_version
    FOREIGN KEY (client_version_id) REFERENCES client_versions (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tickets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_number VARCHAR(30) NOT NULL,
  client_id BIGINT UNSIGNED NOT NULL,
  requester_id BIGINT UNSIGNED NULL,
  assigned_to BIGINT UNSIGNED NULL,
  server_id BIGINT UNSIGNED NULL,
  title VARCHAR(180) NOT NULL,
  description TEXT NOT NULL,
  priority ENUM('low', 'normal', 'high', 'urgent') NOT NULL DEFAULT 'normal',
  status ENUM('open', 'waiting', 'in_progress', 'resolved', 'closed', 'cancelled') NOT NULL DEFAULT 'open',
  opened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at DATETIME NULL,
  closed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tickets_number (ticket_number),
  KEY idx_tickets_client_status (client_id, status),
  KEY idx_tickets_assigned_status (assigned_to, status),
  KEY idx_tickets_priority_status (priority, status),
  CONSTRAINT fk_tickets_client FOREIGN KEY (client_id) REFERENCES clients (id),
  CONSTRAINT fk_tickets_requester FOREIGN KEY (requester_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_tickets_assigned FOREIGN KEY (assigned_to) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_tickets_server FOREIGN KEY (server_id) REFERENCES servers (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE ticket_messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  message TEXT NOT NULL,
  is_internal BOOLEAN NOT NULL DEFAULT FALSE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ticket_messages_ticket_created (ticket_id, created_at),
  CONSTRAINT fk_ticket_messages_ticket FOREIGN KEY (ticket_id) REFERENCES tickets (id) ON DELETE CASCADE,
  CONSTRAINT fk_ticket_messages_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE ticket_status_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_id BIGINT UNSIGNED NOT NULL,
  changed_by BIGINT UNSIGNED NULL,
  old_status VARCHAR(30) NULL,
  new_status VARCHAR(30) NOT NULL,
  note VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ticket_status_history_ticket (ticket_id, created_at),
  CONSTRAINT fk_ticket_status_ticket FOREIGN KEY (ticket_id) REFERENCES tickets (id) ON DELETE CASCADE,
  CONSTRAINT fk_ticket_status_user FOREIGN KEY (changed_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO roles (name, description) VALUES
  ('administrator', 'Administracao completa do sistema'),
  ('support', 'Atendimento e gerenciamento de chamados'),
  ('viewer', 'Acesso somente para consulta');

INSERT INTO users (role_id, name, email, password_hash, status) VALUES
  ((SELECT id FROM roles WHERE name = 'administrator'), 'Joao Silva', 'joao@ideal.com.br',
   '$2y$10$REPLACE_WITH_PASSWORD_HASH_GENERATED_BY_PHP', 'active'),
  ((SELECT id FROM roles WHERE name = 'support'), 'Mariana Luz', 'mariana@ideal.com.br',
   '$2y$10$REPLACE_WITH_PASSWORD_HASH_GENERATED_BY_PHP', 'active'),
  ((SELECT id FROM roles WHERE name = 'viewer'), 'Rafael Costa', 'rafael@ideal.com.br',
   '$2y$10$REPLACE_WITH_PASSWORD_HASH_GENERATED_BY_PHP', 'inactive');

INSERT INTO clients (legal_name, trade_name, document_number, phone, email, city, state, status) VALUES
  ('Grupo Aurora S/A', 'Grupo Aurora', '12.345.678/0001-90', '(11) 3000-1000', 'contato@aurora.com.br', 'Sao Paulo', 'SP', 'active'),
  ('Mercado Central Comercio Ltda', 'Mercado Central', '23.456.789/0001-12', '(19) 3000-2000', 'contato@mercado.com.br', 'Campinas', 'SP', 'active'),
  ('Clinica Vida Medicina Ltda', 'Clinica Vida', '34.567.890/0001-34', '(16) 3000-3000', 'contato@clinicavida.com.br', 'Ribeirao Preto', 'SP', 'under_review');

INSERT INTO products (name, description, status) VALUES
  ('ERP Ideal', 'Sistema integrado de gestao empresarial', 'active'),
  ('Gestao Medica', 'Sistema para clinicas e profissionais de saude', 'active'),
  ('Modulo Financeiro', 'Contas, conciliacao e fluxo de caixa', 'active'),
  ('Modulo Fiscal', 'Emissao e gestao de documentos fiscais', 'active'),
  ('Modulo Comercial', 'Orcamentos, pedidos e vendas', 'active'),
  ('Gestao de Estoque', 'Controle de estoque e inventario', 'active'),
  ('Portal do Cliente', 'Area exclusiva para clientes finais', 'active');

INSERT INTO client_products (client_id, product_id, contracted_at, status) VALUES
  (1, 1, '2024-01-15', 'active'),
  (1, 3, '2024-03-10', 'active'),
  (1, 4, '2024-03-10', 'active'),
  (2, 1, '2023-08-20', 'active'),
  (2, 6, '2024-05-02', 'active'),
  (3, 2, '2025-02-11', 'active'),
  (3, 3, '2025-02-11', 'active');

INSERT INTO client_contacts (client_id, name, email, phone, position, is_primary) VALUES
  (1, 'Maria Santos', 'maria@aurora.com.br', '(11) 98888-1001', 'Diretora administrativa', TRUE),
  (2, 'Carlos Lima', 'carlos@mercado.com.br', '(19) 98888-2001', 'Gerente de TI', TRUE),
  (3, 'Ana Costa', 'ana@clinicavida.com.br', '(16) 98888-3001', 'Administradora', TRUE);

INSERT INTO servers (client_id, name, host, server_type, operating_system, status, last_check_at) VALUES
  (1, 'srv-aurora-01', '192.168.10.21', 'Windows Server', 'Windows Server 2022', 'online', NOW()),
  (1, 'srv-aurora-db', '192.168.10.22', 'Servidor de banco', 'Windows Server 2019', 'online', NOW()),
  (2, 'srv-central-db', '10.20.30.45', 'Linux / Banco de dados', 'Ubuntu 22.04 LTS', 'attention', NOW() - INTERVAL 1 DAY),
  (3, 'srv-clinica-01', '10.30.40.25', 'Windows Server', 'Windows Server 2022', 'online', NOW());

INSERT INTO server_accesses (server_id, user_id, external_username, auth_type, permission_level, status) VALUES
  (1, 1, 'ideal.admin', 'domain', 'administrator', 'active'),
  (1, 2, 'ideal.support', 'domain', 'operator', 'active'),
  (3, 1, 'ideal.root', 'ssh_key', 'administrator', 'active');

INSERT INTO client_versions (client_id, product_name, current_version, available_version, status) VALUES
  (1, 'ERP Ideal', '5.12.4', '5.12.4', 'updated'),
  (2, 'ERP Ideal', '5.11.8', '5.12.4', 'pending'),
  (3, 'Gestao Medica', '3.4.1', '3.5.0', 'scheduled');

INSERT INTO tickets (ticket_number, client_id, requester_id, assigned_to, server_id, title, description, priority, status) VALUES
  ('#1048', 1, 1, 1, 1, 'Erro ao emitir nota fiscal', 'Falha na emissao de nota fiscal apos atualizacao.', 'high', 'in_progress'),
  ('#1047', 2, 1, 2, 3, 'Solicitacao de novo usuario', 'Criar acesso para novo colaborador no sistema.', 'normal', 'waiting'),
  ('#1046', 1, 1, 2, NULL, 'Atualizacao do modulo financeiro', 'Solicitacao concluida apos validacao.', 'low', 'resolved'),
  ('#1045', 3, 1, 1, 4, 'Servidor sem acesso remoto', 'Servidor apresenta falha no acesso remoto.', 'urgent', 'in_progress');

INSERT INTO ticket_status_history (ticket_id, changed_by, old_status, new_status, note) VALUES
  (1, 1, NULL, 'open', 'Chamado aberto'),
  (1, 1, 'open', 'in_progress', 'Atendimento iniciado'),
  (2, 2, NULL, 'open', 'Chamado aberto'),
  (2, 2, 'open', 'waiting', 'Aguardando dados do cliente'),
  (3, 2, NULL, 'open', 'Chamado aberto'),
  (3, 2, 'open', 'resolved', 'Atualizacao concluida'),
  (4, 1, NULL, 'open', 'Chamado aberto'),
  (4, 1, 'open', 'in_progress', 'Analise de conectividade iniciada');
