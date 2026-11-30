<?php

declare(strict_types=1);

/**
 * Script seguro de inicializacao do banco de dados.
 *
 * Insere:
 *   - 1 administrador (Roberto)
 *   - 2 funcionarios (Carlos e Mariana), cada um com chamados distintos
 *   - chamados de exemplo cobrindo os tres status
 *
 * As senhas sao armazenadas exclusivamente via password_hash() (RS01),
 * nunca em texto puro. Todos os dados sao ficticios.
 *
 * Uso:  php scripts/seed.php
 */

require_once __DIR__ . '/../config/database.php';

$pdo = db();

// ---------------------------------------------------------------------------
// Usuarios ficticios. As senhas em texto puro existem apenas aqui, em memoria,
// e sao convertidas em hash antes de qualquer persistencia.
// ---------------------------------------------------------------------------
$usuarios = [
    [
        'nome'   => 'Roberto Almeida',
        'email'  => 'roberto@empresa.com',
        'senha'  => 'Admin@123',
        'perfil' => 'administrador',
    ],
    [
        'nome'   => 'Carlos Pereira',
        'email'  => 'carlos@empresa.com',
        'senha'  => 'Carlos@123',
        'perfil' => 'funcionario',
    ],
    [
        'nome'   => 'Mariana Costa',
        'email'  => 'mariana@empresa.com',
        'senha'  => 'Mariana@123',
        'perfil' => 'funcionario',
    ],
];

// Limpeza e reset de AUTO_INCREMENT ocorrem FORA da transacao.
// ATENCAO: ALTER TABLE provoca commit implicito no MySQL, por isso nao pode
// ficar dentro do bloco transacional.
$pdo->exec('DELETE FROM audit_log');
$pdo->exec('DELETE FROM tickets');
$pdo->exec('DELETE FROM users');
$pdo->exec('ALTER TABLE users AUTO_INCREMENT = 1');
$pdo->exec('ALTER TABLE tickets AUTO_INCREMENT = 1');
$pdo->exec('ALTER TABLE audit_log AUTO_INCREMENT = 1');

$pdo->beginTransaction();

try {
    // -----------------------------------------------------------------------
    // Insere usuarios com hash seguro.
    // -----------------------------------------------------------------------
    $stmtUser = $pdo->prepare(
        'INSERT INTO users (nome, email, password_hash, perfil)
         VALUES (:nome, :email, :hash, :perfil)'
    );

    $ids = [];
    foreach ($usuarios as $u) {
        $stmtUser->execute([
            ':nome'   => $u['nome'],
            ':email'  => $u['email'],
            ':hash'   => password_hash($u['senha'], PASSWORD_DEFAULT),
            ':perfil' => $u['perfil'],
        ]);
        $ids[$u['email']] = (int) $pdo->lastInsertId();
    }

    // -----------------------------------------------------------------------
    // Chamados de exemplo. Carlos e Mariana possuem chamados distintos,
    // o que permite testar IDOR na auditoria.
    // -----------------------------------------------------------------------
    $chamados = [
        [
            'user_id'    => $ids['carlos@empresa.com'],
            'titulo'     => 'Impressora indisponivel',
            'descricao'  => 'A impressora do setor financeiro nao responde desde ontem.',
            'categoria'  => 'hardware',
            'prioridade' => 'alta',
            'status'     => 'pendente',
            'resposta'   => null,
        ],
        [
            'user_id'    => $ids['carlos@empresa.com'],
            'titulo'     => 'Falha de conexao a rede',
            'descricao'  => 'O computador perde a conexao com a rede a cada 30 minutos.',
            'categoria'  => 'rede',
            'prioridade' => 'media',
            'status'     => 'em_atendimento',
            'resposta'   => 'Estamos verificando o switch do andar.',
        ],
        [
            'user_id'    => $ids['mariana@empresa.com'],
            'titulo'     => 'Instalacao de software',
            'descricao'  => 'Preciso do pacote Office instalado na nova maquina.',
            'categoria'  => 'software',
            'prioridade' => 'baixa',
            'status'     => 'resolvido',
            'resposta'   => 'Software instalado e validado.',
        ],
        [
            'user_id'    => $ids['mariana@empresa.com'],
            'titulo'     => 'Computador lento',
            'descricao'  => 'O computador demora muito para abrir os programas.',
            'categoria'  => 'outros',
            'prioridade' => 'media',
            'status'     => 'pendente',
            'resposta'   => null,
        ],
    ];

    $stmtTicket = $pdo->prepare(
        'INSERT INTO tickets (user_id, titulo, descricao, categoria, prioridade, status, resposta)
         VALUES (:user_id, :titulo, :descricao, :categoria, :prioridade, :status, :resposta)'
    );

    foreach ($chamados as $c) {
        $stmtTicket->execute($c);
    }

    $pdo->commit();

    echo "Seed concluido com sucesso.\n";
    echo 'Usuarios: ' . count($usuarios) . ' | Chamados: ' . count($chamados) . "\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erro no seed: ' . $e->getMessage());
    fwrite(STDERR, 'Falha ao executar o seed: ' . $e->getMessage() . "\n");
    exit(1);
}
