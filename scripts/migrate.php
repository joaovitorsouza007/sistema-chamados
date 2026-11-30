<?php

declare(strict_types=1);

/**
 * Migracao idempotente para bancos ja existentes.
 *
 * Aplica as mudancas dos desafios adicionais sem apagar dados:
 *   - users.failed_attempts e users.locked_until (bloqueio por tentativas);
 *   - tabela audit_log (registro de auditoria).
 *
 * Uso:  php scripts/migrate.php
 */

require_once __DIR__ . '/../config/database.php';

$pdo = db();

function coluna_existe(PDO $pdo, string $tabela, string $coluna): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c'
    );
    $stmt->execute([':t' => $tabela, ':c' => $coluna]);

    return (int) $stmt->fetchColumn() > 0;
}

$alteracoes = [];

if (!coluna_existe($pdo, 'users', 'failed_attempts')) {
    $pdo->exec('ALTER TABLE users ADD COLUMN failed_attempts INT UNSIGNED NOT NULL DEFAULT 0 AFTER perfil');
    $alteracoes[] = 'users.failed_attempts';
}

if (!coluna_existe($pdo, 'users', 'locked_until')) {
    $pdo->exec('ALTER TABLE users ADD COLUMN locked_until DATETIME NULL AFTER failed_attempts');
    $alteracoes[] = 'users.locked_until';
}

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS audit_log (
        id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id     INT UNSIGNED    NULL,
        acao        VARCHAR(50)     NOT NULL,
        entidade    VARCHAR(50)     NULL,
        entidade_id INT UNSIGNED    NULL,
        detalhe     VARCHAR(255)    NULL,
        ip          VARCHAR(45)     NULL,
        created_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_audit_user (user_id),
        KEY idx_audit_acao (acao),
        KEY idx_audit_created (created_at),
        CONSTRAINT fk_audit_user
            FOREIGN KEY (user_id) REFERENCES users (id)
            ON DELETE SET NULL
            ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

if ($alteracoes === []) {
    echo "Nada a migrar: estrutura ja atualizada.\n";
} else {
    echo 'Migracao aplicada: ' . implode(', ', $alteracoes) . " + audit_log.\n";
}
