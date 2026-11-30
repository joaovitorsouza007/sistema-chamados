-- ============================================================================
-- Sistema de Chamados - Script de criacao do banco de dados
-- SGBD: MySQL 8.0  |  Engine: InnoDB  |  Charset: utf8mb4
--
-- Este script cria apenas a ESTRUTURA (DDL).
-- A carga de dados iniciais (seed) e feita por scripts/seed.php, que usa
-- password_hash() para nunca armazenar senhas em texto puro.
--
-- Uso:  mysql -u root -p < scripts/init.sql
-- ============================================================================

CREATE DATABASE IF NOT EXISTS sistema_chamados
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE sistema_chamados;

-- ----------------------------------------------------------------------------
-- Tabela: users
-- Armazena os usuarios do sistema (funcionarios e administradores).
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nome          VARCHAR(100)  NOT NULL,
    email         VARCHAR(150)  NOT NULL,
    password_hash VARCHAR(255)  NOT NULL,
    perfil        ENUM('funcionario','administrador') NOT NULL DEFAULT 'funcionario',
    created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_perfil (perfil)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabela: tickets
-- Armazena os chamados de suporte. Relacionamento 1:N com users.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tickets (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    titulo     VARCHAR(200) NOT NULL,
    descricao  TEXT         NOT NULL,
    categoria  ENUM('hardware','software','rede','outros') NOT NULL,
    prioridade ENUM('baixa','media','alta') NOT NULL,
    status     ENUM('pendente','em_atendimento','resolvido') NOT NULL DEFAULT 'pendente',
    resposta   TEXT         NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tickets_user_id (user_id),
    KEY idx_tickets_status (status),
    KEY idx_tickets_created_at (created_at),
    CONSTRAINT fk_tickets_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
