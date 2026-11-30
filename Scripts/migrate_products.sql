CREATE DATABASE IF NOT EXISTS ideal_crm
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE ideal_crm;

CREATE TABLE IF NOT EXISTS products (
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

CREATE TABLE IF NOT EXISTS client_products (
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

INSERT IGNORE INTO products (name, description, status) VALUES
  ('ERP Ideal', 'Sistema integrado de gestao empresarial', 'active'),
  ('Gestao Medica', 'Sistema para clinicas e profissionais de saude', 'active'),
  ('Modulo Financeiro', 'Contas, conciliacao e fluxo de caixa', 'active'),
  ('Modulo Fiscal', 'Emissao e gestao de documentos fiscais', 'active'),
  ('Modulo Comercial', 'Orcamentos, pedidos e vendas', 'active'),
  ('Gestao de Estoque', 'Controle de estoque e inventario', 'active'),
  ('Portal do Cliente', 'Area exclusiva para clientes finais', 'active');

INSERT IGNORE INTO client_products (client_id, product_id, contracted_at, status)
SELECT 1, id, '2024-01-15', 'active' FROM products WHERE name = 'ERP Ideal';
INSERT IGNORE INTO client_products (client_id, product_id, contracted_at, status)
SELECT 1, id, '2024-03-10', 'active' FROM products WHERE name IN ('Modulo Financeiro', 'Modulo Fiscal');
INSERT IGNORE INTO client_products (client_id, product_id, contracted_at, status)
SELECT 2, id, '2023-08-20', 'active' FROM products WHERE name = 'ERP Ideal';
INSERT IGNORE INTO client_products (client_id, product_id, contracted_at, status)
SELECT 2, id, '2024-05-02', 'active' FROM products WHERE name = 'Gestao de Estoque';
INSERT IGNORE INTO client_products (client_id, product_id, contracted_at, status)
SELECT 3, id, '2025-02-11', 'active' FROM products WHERE name IN ('Gestao Medica', 'Modulo Financeiro');
