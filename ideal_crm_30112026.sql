-- phpMyAdmin SQL Dump
-- version 4.9.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 30-Nov-2026 às 15:59
-- Versão do servidor: 10.4.8-MariaDB
-- versão do PHP: 7.1.32

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `ideal_crm`
--

-- --------------------------------------------------------

--
-- Estrutura da tabela `clients`
--

CREATE TABLE `clients` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `legal_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `trade_name` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `document_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ie_rg` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `group_id` bigint(20) UNSIGNED DEFAULT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `whatsapp` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` char(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `neighborhood` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `zip_code` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observations` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','under_review','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `segment` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `origin` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `clients`
--

INSERT INTO `clients` (`id`, `legal_name`, `trade_name`, `logo_path`, `document_number`, `ie_rg`, `group_id`, `phone`, `whatsapp`, `email`, `city`, `state`, `address`, `address_number`, `neighborhood`, `zip_code`, `observations`, `status`, `segment`, `origin`, `created_at`, `updated_at`) VALUES
(1, 'Passaredo Pet', 'Passaredo Pet', NULL, '12.345.678/0001-90', '123456789', NULL, '(11) 3000-1000', '11988881234', 'novapassaredo@novapassaredo.com.br', 'São Paulo', 'SP', 'Praça da Sé', '100', 'Sé', '01001000', '', 'active', 'Distribuidora', 'Indicacao', '2026-11-28 15:00:53', '2026-11-28 17:56:55'),
(2, 'Dikas São Vicente', 'Dikas São Vicente', NULL, '23.456.789/0001-12', '', 5, '(19) 3000-2000', '', 'contato@mercado.com.br', 'Campinas', 'SP', '', '', '', '', '', 'inactive', 'Comercio', NULL, '2026-11-28 15:00:53', '2026-11-30 11:45:06'),
(3, 'Copal Pet', 'Copal Pet', 'uploads/clients/client-3-46f7b211dd505b7a.jpg', '34.567.890/0001-34', '', 1, '(11) 4136-1007', '', 'lucia@copalpet.com.br', 'Araçariguama', 'SP', 'Av. Nicolau Ferreira de Souza', '1299', 'Terra Baixa', '18147000', '', 'active', 'Distribuidora', 'Indicacao', '2026-11-28 15:00:53', '2026-11-28 19:59:24'),
(4, 'Dikas Central', 'Dikas Central', NULL, 'H2.KH7.5CN/0001-79', '', 5, '', '', '', '', '', '', '', '', '', '', 'active', 'Comercio', 'Indicacao', '2026-11-28 19:44:45', '2026-11-28 20:01:51'),
(6, 'Dikas Lojão', 'Dikas Lojão', 'uploads/clients/client-6-01d16b10f78e8e26.jpg', '5A.PDV.NEZ/0001-91', 'isento', 5, '', '', '', '', '', '', '', '', '', '', 'under_review', 'Comercio', 'Prospeccao', '2026-11-28 20:03:00', '2026-11-30 11:44:51'),
(7, 'Sorelle Distribuidora', 'Sorelle Distribuidora', NULL, '20.616.541/0001-56', '', 6, '', '', '', 'São Paulo', 'SP', 'Praça Vieira do Couto', '34', 'Jardim Vila Formosa', '03470010', '', 'active', 'Distribuidora', 'Prospeccao', '2026-11-30 12:24:31', '2026-11-30 12:24:31');

-- --------------------------------------------------------

--
-- Estrutura da tabela `client_contacts`
--

CREATE TABLE `client_contacts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `whatsapp` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `position` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `client_contacts`
--

INSERT INTO `client_contacts` (`id`, `client_id`, `name`, `email`, `phone`, `whatsapp`, `position`, `is_primary`, `created_at`, `updated_at`) VALUES
(1, 1, 'Anderson', 'anderson@novapassaredo.com.br', '(11) 98888-1001', '11998887766', 'Gerente Geral', 1, '2026-11-28 15:00:53', '2026-11-28 17:56:55'),
(2, 2, 'Carlos Lima', 'carlos@mercado.com.br', '(19) 98888-2001', NULL, 'Gerente de TI', 1, '2026-11-28 15:00:53', '2026-11-28 15:00:53'),
(3, 3, 'Luciano', 'luciano@copalpet.com.br', '(16) 98888-3001', NULL, 'Supervisor Vendas', 1, '2026-11-28 15:00:53', '2026-11-28 17:50:56'),
(4, 7, 'Cristina / Laís', 'sorelledist@gmail.com', NULL, '(11) 98644-0560', NULL, 1, '2026-11-30 12:24:31', '2026-11-30 12:24:31');

-- --------------------------------------------------------

--
-- Estrutura da tabela `client_groups`
--

CREATE TABLE `client_groups` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `client_groups`
--

INSERT INTO `client_groups` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Copal Pet', 'Grupo de empresas Copal Pet', '2026-11-28 18:09:41', '2026-11-28 18:09:41'),
(2, 'Passaredo', 'Passaredo', '2026-11-28 18:09:41', '2026-11-28 19:43:06'),
(3, 'Grupo Industrial', 'Empresas do segmento industrial', '2026-11-28 18:09:41', '2026-11-28 18:09:41'),
(5, 'Dikas', 'Dikas', '2026-11-28 19:43:33', '2026-11-28 19:43:33'),
(6, 'Sorelle', NULL, '2026-11-30 12:21:21', '2026-11-30 12:21:21');

-- --------------------------------------------------------

--
-- Estrutura da tabela `client_products`
--

CREATE TABLE `client_products` (
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `contracted_at` date DEFAULT NULL,
  `status` enum('active','inactive','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `client_products`
--

INSERT INTO `client_products` (`client_id`, `product_id`, `contracted_at`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, '2026-11-28', 'active', '2026-11-28 17:56:55', '2026-11-28 17:56:55'),
(1, 3, '2026-11-28', 'active', '2026-11-28 17:56:55', '2026-11-28 17:56:55'),
(1, 4, '2026-11-28', 'active', '2026-11-28 17:56:55', '2026-11-28 17:56:55'),
(2, 1, '2026-11-30', 'active', '2026-11-30 11:45:06', '2026-11-30 11:45:06'),
(2, 6, '2026-11-30', 'active', '2026-11-30 11:45:06', '2026-11-30 11:45:06'),
(3, 2, '2026-11-28', 'active', '2026-11-28 19:59:24', '2026-11-28 19:59:24'),
(3, 5, '2026-11-28', 'active', '2026-11-28 19:59:24', '2026-11-28 19:59:24'),
(3, 7, '2026-11-28', 'active', '2026-11-28 19:59:24', '2026-11-28 19:59:24'),
(3, 8, '2026-11-28', 'active', '2026-11-28 19:59:24', '2026-11-28 19:59:24'),
(4, 4, '2026-11-28', 'active', '2026-11-28 20:01:51', '2026-11-28 20:01:51'),
(4, 5, '2026-11-28', 'active', '2026-11-28 20:01:51', '2026-11-28 20:01:51'),
(6, 4, '2026-11-30', 'active', '2026-11-30 11:44:51', '2026-11-30 11:44:51'),
(6, 5, '2026-11-30', 'active', '2026-11-30 11:44:51', '2026-11-30 11:44:51'),
(7, 1, '2026-11-30', 'active', '2026-11-30 12:24:31', '2026-11-30 12:24:31'),
(7, 7, '2026-11-30', 'active', '2026-11-30 12:24:31', '2026-11-30 12:24:31');

-- --------------------------------------------------------

--
-- Estrutura da tabela `client_versions`
--

CREATE TABLE `client_versions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `product_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `current_version` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `available_version` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('updated','pending','scheduled','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'updated',
  `scheduled_at` datetime DEFAULT NULL,
  `installed_at` datetime DEFAULT NULL,
  `observations` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `client_versions`
--

INSERT INTO `client_versions` (`id`, `client_id`, `product_name`, `current_version`, `available_version`, `status`, `scheduled_at`, `installed_at`, `observations`, `created_at`, `updated_at`) VALUES
(1, 1, 'FTR', '5.12.4', '5.12.4', 'updated', '2026-12-05 17:28:00', NULL, NULL, '2026-11-28 15:00:53', '2026-11-28 22:22:01'),
(2, 2, 'iShop', '5.11.8', '5.12.4', 'pending', '2026-11-30 17:28:00', NULL, NULL, '2026-11-28 15:00:53', '2026-11-28 20:28:22'),
(3, 3, 'FTR Copal', '3.5.2', '3.5.3', 'pending', '2026-11-29 17:27:00', '2026-11-28 17:45:00', 'é somente um teste do campo Observações', '2026-11-28 15:00:53', '2026-11-29 18:01:01'),
(4, 3, 'Força de Vendas', '333', '334', 'updated', '2026-11-28 17:45:00', NULL, NULL, '2026-11-28 20:45:56', '2026-11-29 10:35:07'),
(5, 3, 'SuperForçaV', '123', '123', 'failed', '2026-11-28 17:47:00', '2026-11-25 17:47:00', NULL, '2026-11-28 20:47:58', '2026-11-28 20:47:58'),
(7, 3, 'ForcaVws', '222', '222', 'updated', '2026-11-20 17:53:00', '2026-11-30 17:53:00', NULL, '2026-11-28 20:53:20', '2026-11-28 20:53:20');

-- --------------------------------------------------------

--
-- Estrutura da tabela `products`
--

CREATE TABLE `products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `products`
--

INSERT INTO `products` (`id`, `name`, `description`, `status`, `created_at`, `updated_at`) VALUES
(1, 'FTR++', 'Sistema integrado de gestao empresarial', 'active', '2026-11-28 16:03:13', '2026-11-28 17:42:47'),
(2, 'FTR Copal', 'Sistema para clinicas e profissionais de saude', 'active', '2026-11-28 16:03:13', '2026-11-28 17:43:00'),
(3, 'FTR Passaredo', 'Contas, conciliacao e fluxo de caixa', 'active', '2026-11-28 16:03:13', '2026-11-28 17:43:15'),
(4, 'iShop', 'Emissao e gestao de documentos fiscais', 'active', '2026-11-28 16:03:13', '2026-11-28 17:43:25'),
(5, 'Replicador', 'Orcamentos, pedidos e vendas', 'active', '2026-11-28 16:03:13', '2026-11-28 17:43:41'),
(6, 'IntegraB2B', 'Controle de estoque e inventario', 'active', '2026-11-28 16:03:13', '2026-11-28 17:43:53'),
(7, 'Força de Vendas', 'Area exclusiva para clientes finais', 'active', '2026-11-28 16:03:13', '2026-11-28 17:44:21'),
(8, 'SuperForçaV', 'Area exclusiva para clientes finais', 'active', '2026-11-28 16:03:13', '2026-11-28 17:44:21'),
(9, 'ForcaVws', 'Area exclusiva para clientes finais', 'active', '2026-11-28 16:03:13', '2026-11-28 17:44:21');

-- --------------------------------------------------------

--
-- Estrutura da tabela `roles`
--

CREATE TABLE `roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 'administrator', 'Administracao completa do sistema', '2026-11-28 15:00:53', '2026-11-28 15:00:53'),
(2, 'support', 'Atendimento e gerenciamento de chamados', '2026-11-28 15:00:53', '2026-11-28 15:00:53'),
(3, 'viewer', 'Acesso somente para consulta', '2026-11-28 15:00:53', '2026-11-28 15:00:53');

-- --------------------------------------------------------

--
-- Estrutura da tabela `servers`
--

CREATE TABLE `servers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `host` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `server_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `operating_system` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('online','attention','offline') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'offline',
  `last_check_at` datetime DEFAULT NULL,
  `observations` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `servers`
--

INSERT INTO `servers` (`id`, `client_id`, `name`, `host`, `server_type`, `operating_system`, `status`, `last_check_at`, `observations`, `created_at`, `updated_at`) VALUES
(1, 1, 'srv-passaredo', 'npescritorio.ddns.net', 'Windows Server', 'Windows Server 2022', 'online', '2026-11-28 12:00:53', 'Servidor principal da empresa. Reiniciar somente fora do horario comercial.', '2026-11-28 15:00:53', '2026-11-29 10:40:16'),
(2, 3, 'srv-Copal', 'copal.idealbrasilsistemas.com.br', 'Servidor de banco', 'Windows Server 2016', 'online', '2026-11-28 12:00:53', 'teste teste', '2026-11-28 15:00:53', '2026-11-29 10:46:42'),
(3, 2, 'srv-SV', '', 'Banco de dados', 'windows 10', 'attention', '2026-11-27 12:00:53', 'sem acesso externo', '2026-11-28 15:00:53', '2026-11-30 11:30:39'),
(4, 3, 'srv-clinica-01', '10.30.40.25', 'Windows Server', 'Windows Server 2022', 'offline', '2026-11-28 12:00:53', NULL, '2026-11-28 15:00:53', '2026-11-30 11:30:31'),
(5, 4, 'srv_dikas_central', '', 'Banco de Dados', 'Windows 10', 'online', '2026-11-29 07:54:53', 'Esse tipo de menu é geralmente chamado de Collapsible Sidebar (barra lateral recolhível) ou Mini Sidebar.\r\nQuando ele está no estado reduzido (mostrando apenas os ícones), também é muito comum vê-lo na documentação de frameworks (como Bootstrap, Tailwind ou Material UI) pelos termos Icon Rail, Navigation Rail ou Slim Sidebar.\r\nSe você estiver tentando programar ou desenhar um, me diga qual tecnologia ou ferramenta está usando (CSS puro, React, WordPress, Figma, etc.) para eu te mostrar', '2026-11-29 10:54:53', '2026-11-29 11:59:43');

-- --------------------------------------------------------

--
-- Estrutura da tabela `server_accesses`
--

CREATE TABLE `server_accesses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `server_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `external_username` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `auth_type` enum('password','ssh_key','certificate','domain') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'password',
  `secret_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `permission_level` enum('read','operator','administrator') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'operator',
  `status` enum('active','inactive','expired') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `expires_at` datetime DEFAULT NULL,
  `last_used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `server_accesses`
--

INSERT INTO `server_accesses` (`id`, `server_id`, `user_id`, `external_username`, `auth_type`, `secret_reference`, `permission_level`, `status`, `expires_at`, `last_used_at`, `created_at`, `updated_at`) VALUES
(3, 3, 1, 'ideal.root', 'ssh_key', NULL, 'administrator', 'active', NULL, NULL, '2026-11-28 15:00:53', '2026-11-28 15:00:53'),
(6, 5, NULL, 'teste.remote', 'password', NULL, 'operator', 'active', NULL, NULL, '2026-11-29 11:13:05', '2026-11-29 11:13:05'),
(7, 3, NULL, 'Admin', 'password', NULL, 'read', 'active', NULL, NULL, '2026-11-29 11:16:34', '2026-11-29 11:16:34'),
(8, 2, NULL, 'Admin', 'password', NULL, 'read', 'active', NULL, NULL, '2026-11-29 11:20:16', '2026-11-29 11:20:16');

-- --------------------------------------------------------

--
-- Estrutura da tabela `tickets`
--

CREATE TABLE `tickets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `client_id` bigint(20) UNSIGNED NOT NULL,
  `requester_id` bigint(20) UNSIGNED DEFAULT NULL,
  `assigned_to` bigint(20) UNSIGNED DEFAULT NULL,
  `server_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `priority` enum('low','normal','high','urgent') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `status` enum('open','waiting','in_progress','resolved','closed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `opened_at` datetime NOT NULL DEFAULT current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `tickets`
--

INSERT INTO `tickets` (`id`, `ticket_number`, `client_id`, `requester_id`, `assigned_to`, `server_id`, `title`, `description`, `priority`, `status`, `opened_at`, `resolved_at`, `closed_at`, `created_at`, `updated_at`) VALUES
(1, '#1048', 1, 1, 1, 1, 'Erro ao emitir nota fiscal', 'Falha na emissao de nota fiscal apos atualizacao.', 'high', 'in_progress', '2026-11-28 12:00:53', NULL, NULL, '2026-11-28 15:00:53', '2026-11-28 15:00:53'),
(2, '#1047', 2, 1, 2, 3, 'Solicitacao de novo usuario', 'Criar acesso para novo colaborador no sistema.', 'normal', 'waiting', '2026-11-28 12:00:53', NULL, NULL, '2026-11-28 15:00:53', '2026-11-28 15:00:53'),
(3, '#1046', 1, 1, 2, NULL, 'Atualizacao do modulo financeiro', 'Solicitacao concluida apos validacao.', 'low', 'resolved', '2026-11-28 12:00:53', NULL, NULL, '2026-11-28 15:00:53', '2026-11-28 15:00:53'),
(4, '#1045', 3, 1, 1, 4, 'Servidor sem acesso remoto', 'Servidor apresenta falha no acesso remoto.', 'urgent', 'in_progress', '2026-11-28 12:00:53', NULL, NULL, '2026-11-28 15:00:53', '2026-11-30 11:43:54'),
(5, '#1049', 3, NULL, NULL, NULL, '///////////// ???????  ....', 'deve ser obrigatório', 'normal', 'open', '2026-11-29 11:31:14', NULL, NULL, '2026-11-29 14:31:14', '2026-11-29 14:31:14'),
(6, '#1050', 7, NULL, 1, NULL, '703 - Rejeição: DATA-HORA DE EMISSÃO POSTERIOR AO HORÁRIO DE RECEBIMENTO', 'Cristina informou que a hora do servidor estava errada.\r\nAjustou a hora do PC e vai tentar novamente mais tarde.\r\nA seguir deu a rejeição 656 - Consumo indevido para a nota 5083, então orientei a aguardar 10 minutos pra tentar novamente mas que poderia tentar enviar outras notas.', 'normal', 'resolved', '2026-11-30 09:26:24', NULL, NULL, '2026-11-30 12:26:24', '2026-11-30 12:33:40');

-- --------------------------------------------------------

--
-- Estrutura da tabela `ticket_messages`
--

CREATE TABLE `ticket_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_internal` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura da tabela `ticket_status_history`
--

CREATE TABLE `ticket_status_history` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_id` bigint(20) UNSIGNED NOT NULL,
  `changed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `old_status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `ticket_status_history`
--

INSERT INTO `ticket_status_history` (`id`, `ticket_id`, `changed_by`, `old_status`, `new_status`, `note`, `created_at`) VALUES
(1, 1, 1, NULL, 'open', 'Chamado aberto', '2026-11-28 15:00:53'),
(2, 1, 1, 'open', 'in_progress', 'Atendimento iniciado', '2026-11-28 15:00:53'),
(3, 2, 2, NULL, 'open', 'Chamado aberto', '2026-11-28 15:00:53'),
(4, 2, 2, 'open', 'waiting', 'Aguardando dados do cliente', '2026-11-28 15:00:53'),
(5, 3, 2, NULL, 'open', 'Chamado aberto', '2026-11-28 15:00:53'),
(6, 3, 2, 'open', 'resolved', 'Atualizacao concluida', '2026-11-28 15:00:53'),
(7, 4, 1, NULL, 'open', 'Chamado aberto', '2026-11-28 15:00:53'),
(8, 4, 1, 'open', 'in_progress', 'Analise de conectividade iniciada', '2026-11-28 15:00:53');

-- --------------------------------------------------------

--
-- Estrutura da tabela `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `users`
--

INSERT INTO `users` (`id`, `role_id`, `name`, `email`, `password_hash`, `status`, `last_login_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'Juarez Pereira Lima', 'juarez@idealbrasil.net', '$2y$10$aYLEq7G1scNtZ6.Shyeo.uzW2oZ9CeRXjcj94H9VooRJQL/5t52Fq', 'active', '2026-11-30 08:30:12', '2026-11-28 15:00:53', '2026-11-30 11:30:12'),
(2, 1, 'Marisa Zago', 'marisa@idealbrasil.net', '$2y$10$AW3FX45dUXWK/8LzS5KDJ.ZLlJvZR6zjtSo4Q6I5F.09aHujOcxs2', 'active', '2026-11-28 12:18:55', '2026-11-28 15:00:53', '2026-11-29 11:26:24'),
(3, 2, 'suporte', 'suporte@idealbrasil.net', '$2y$10$mmu2CtCJM3v/SRbXrIUpGe4oczOmqaq1zH8rckJSRHiSxN/eFr15K', 'active', '2026-11-28 12:23:46', '2026-11-28 15:00:53', '2026-11-28 15:23:46');

-- --------------------------------------------------------

--
-- Estrutura da tabela `version_changes`
--

CREATE TABLE `version_changes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `client_version_id` bigint(20) UNSIGNED NOT NULL,
  `release_version` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `release_date` date DEFAULT NULL,
  `release_time` time DEFAULT NULL,
  `change_type` enum('feature','improvement','bugfix') COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Extraindo dados da tabela `version_changes`
--

INSERT INTO `version_changes` (`id`, `client_version_id`, `release_version`, `release_date`, `release_time`, `change_type`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, 'v8.3.0.11', '2021-09-10', '18:00:00', 'improvement', 'Removido a regra para marcar o pedido como estornado.', '2026-11-28 22:13:25', '2026-11-28 22:13:25'),
(2, 1, 'v8.3.0.11', '2021-09-10', '18:00:00', 'feature', 'Adicionado no cadastro de justificativas de exclusão de pedidos a marcação do Mars.', '2026-11-28 22:13:43', '2026-11-28 22:15:21'),
(3, 3, '3.4.1', '2026-11-28', '19:16:00', 'improvement', 'Adicionado teste novo', '2026-11-28 22:16:51', '2026-11-28 22:16:51'),
(4, 3, '3.4.1', NULL, NULL, 'bugfix', 'Corrigido teste novo', '2026-11-28 22:17:10', '2026-11-28 22:17:10'),
(5, 3, '3.4.1', NULL, NULL, 'feature', 'adicionado novo recurso', '2026-11-28 22:17:40', '2026-11-28 22:17:40'),
(6, 3, '3.4.2', NULL, NULL, 'feature', 'ggggggggggggg', '2026-11-28 22:22:52', '2026-11-28 22:22:52'),
(7, 4, '333', NULL, NULL, 'feature', 'Adicionadas novas regras de venda', '2026-11-29 10:28:13', '2026-11-29 10:28:13'),
(8, 4, '334', NULL, NULL, 'improvement', 'melhoria no desempenho', '2026-11-29 10:34:46', '2026-11-29 10:34:46'),
(9, 3, '3.5.3', '2026-11-29', '15:00:00', 'feature', 'nova tela de cadastro adicionada', '2026-11-29 18:00:35', '2026-11-29 18:00:35');

--
-- Índices para tabelas despejadas
--

--
-- Índices para tabela `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_clients_document` (`document_number`),
  ADD KEY `idx_clients_status` (`status`),
  ADD KEY `idx_clients_legal_name` (`legal_name`),
  ADD KEY `idx_clients_group` (`group_id`);

--
-- Índices para tabela `client_contacts`
--
ALTER TABLE `client_contacts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_client_contacts_client` (`client_id`);

--
-- Índices para tabela `client_groups`
--
ALTER TABLE `client_groups`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_client_groups_name` (`name`);

--
-- Índices para tabela `client_products`
--
ALTER TABLE `client_products`
  ADD PRIMARY KEY (`client_id`,`product_id`),
  ADD KEY `idx_client_products_product` (`product_id`);

--
-- Índices para tabela `client_versions`
--
ALTER TABLE `client_versions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_client_versions_product` (`client_id`,`product_name`),
  ADD KEY `idx_client_versions_status` (`status`);

--
-- Índices para tabela `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_products_name` (`name`),
  ADD KEY `idx_products_status` (`status`);

--
-- Índices para tabela `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_roles_name` (`name`);

--
-- Índices para tabela `servers`
--
ALTER TABLE `servers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_servers_client_name` (`client_id`,`name`),
  ADD KEY `idx_servers_status` (`status`);

--
-- Índices para tabela `server_accesses`
--
ALTER TABLE `server_accesses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_server_access_external` (`server_id`,`external_username`),
  ADD KEY `idx_server_accesses_status` (`server_id`,`status`),
  ADD KEY `idx_server_accesses_user` (`user_id`);

--
-- Índices para tabela `tickets`
--
ALTER TABLE `tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tickets_number` (`ticket_number`),
  ADD KEY `idx_tickets_client_status` (`client_id`,`status`),
  ADD KEY `idx_tickets_assigned_status` (`assigned_to`,`status`),
  ADD KEY `idx_tickets_priority_status` (`priority`,`status`),
  ADD KEY `fk_tickets_requester` (`requester_id`),
  ADD KEY `fk_tickets_server` (`server_id`);

--
-- Índices para tabela `ticket_messages`
--
ALTER TABLE `ticket_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ticket_messages_ticket_created` (`ticket_id`,`created_at`),
  ADD KEY `fk_ticket_messages_user` (`user_id`);

--
-- Índices para tabela `ticket_status_history`
--
ALTER TABLE `ticket_status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ticket_status_history_ticket` (`ticket_id`,`created_at`),
  ADD KEY `fk_ticket_status_user` (`changed_by`);

--
-- Índices para tabela `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD KEY `idx_users_role_status` (`role_id`,`status`);

--
-- Índices para tabela `version_changes`
--
ALTER TABLE `version_changes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_version_changes_version` (`client_version_id`,`release_date`,`release_time`);

--
-- AUTO_INCREMENT de tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `clients`
--
ALTER TABLE `clients`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de tabela `client_contacts`
--
ALTER TABLE `client_contacts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de tabela `client_groups`
--
ALTER TABLE `client_groups`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `client_versions`
--
ALTER TABLE `client_versions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de tabela `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de tabela `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `servers`
--
ALTER TABLE `servers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `server_accesses`
--
ALTER TABLE `server_accesses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `tickets`
--
ALTER TABLE `tickets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `ticket_messages`
--
ALTER TABLE `ticket_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `ticket_status_history`
--
ALTER TABLE `ticket_status_history`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `version_changes`
--
ALTER TABLE `version_changes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Restrições para despejos de tabelas
--

--
-- Limitadores para a tabela `clients`
--
ALTER TABLE `clients`
  ADD CONSTRAINT `fk_clients_group` FOREIGN KEY (`group_id`) REFERENCES `client_groups` (`id`) ON DELETE SET NULL;

--
-- Limitadores para a tabela `client_contacts`
--
ALTER TABLE `client_contacts`
  ADD CONSTRAINT `fk_client_contacts_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `client_products`
--
ALTER TABLE `client_products`
  ADD CONSTRAINT `fk_client_products_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_client_products_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Limitadores para a tabela `client_versions`
--
ALTER TABLE `client_versions`
  ADD CONSTRAINT `fk_client_versions_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `servers`
--
ALTER TABLE `servers`
  ADD CONSTRAINT `fk_servers_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE;

--
-- Limitadores para a tabela `server_accesses`
--
ALTER TABLE `server_accesses`
  ADD CONSTRAINT `fk_server_accesses_server` FOREIGN KEY (`server_id`) REFERENCES `servers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_server_accesses_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Limitadores para a tabela `tickets`
--
ALTER TABLE `tickets`
  ADD CONSTRAINT `fk_tickets_assigned` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_tickets_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`),
  ADD CONSTRAINT `fk_tickets_requester` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_tickets_server` FOREIGN KEY (`server_id`) REFERENCES `servers` (`id`) ON DELETE SET NULL;

--
-- Limitadores para a tabela `ticket_messages`
--
ALTER TABLE `ticket_messages`
  ADD CONSTRAINT `fk_ticket_messages_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ticket_messages_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Limitadores para a tabela `ticket_status_history`
--
ALTER TABLE `ticket_status_history`
  ADD CONSTRAINT `fk_ticket_status_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ticket_status_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Limitadores para a tabela `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);

--
-- Limitadores para a tabela `version_changes`
--
ALTER TABLE `version_changes`
  ADD CONSTRAINT `fk_version_changes_client_version` FOREIGN KEY (`client_version_id`) REFERENCES `client_versions` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
