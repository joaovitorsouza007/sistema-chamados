<?php

declare(strict_types=1);

/**
 * Testes automatizados das funcoes de seguranca e regras de negocio.
 *
 * Nao depende do banco de dados: exercita apenas funcoes puras e a logica de
 * autorizacao, manipulando a sessao diretamente.
 *
 * Uso:  php tests/run.php
 */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';

$total  = 0;
$falhas = 0;

function teste(string $nome, callable $fn): void
{
    global $total, $falhas;
    $total++;

    try {
        $ok = $fn();
    } catch (Throwable $e) {
        $ok = false;
        $nome .= ' [' . $e->getMessage() . ']';
    }

    if ($ok) {
        echo "[OK]    {$nome}\n";
    } else {
        $falhas++;
        echo "[FALHA] {$nome}\n";
    }
}

function logado_como(int $id, string $perfil): void
{
    $_SESSION['user'] = [
        'id'     => $id,
        'nome'   => 'Usuario Teste',
        'email'  => 'teste@empresa.com',
        'perfil' => $perfil,
    ];
}

function deslogar(): void
{
    unset($_SESSION['user']);
}

echo "===== TESTES AUTOMATIZADOS =====\n\n";

// ---------------------------------------------------------------------------
// 1. Escape de saida (XSS)
// ---------------------------------------------------------------------------
teste('e() escapa tags HTML', static function (): bool {
    $saida = e('<script>alert(1)</script>');
    return $saida === '&lt;script&gt;alert(1)&lt;/script&gt;';
});

teste('e() escapa aspas simples e duplas', static function (): bool {
    return e('a"b\'c') === 'a&quot;b&#039;c';
});

teste('e() trata null como string vazia', static function (): bool {
    return e(null) === '';
});

// ---------------------------------------------------------------------------
// 2. CSRF
// ---------------------------------------------------------------------------
teste('csrf_verify aceita token identico', static function (): bool {
    $_SESSION['csrf_token'] = 'token-de-teste';
    return csrf_verify('token-de-teste') === true;
});

teste('csrf_verify rejeita token diferente', static function (): bool {
    $_SESSION['csrf_token'] = 'token-de-teste';
    return csrf_verify('outro-token') === false;
});

teste('csrf_verify rejeita token nulo', static function (): bool {
    $_SESSION['csrf_token'] = 'token-de-teste';
    return csrf_verify(null) === false;
});

// ---------------------------------------------------------------------------
// 3. Senhas
// ---------------------------------------------------------------------------
teste('password_hash gera hash verificavel', static function (): bool {
    $hash = password_hash('Senha@123', PASSWORD_DEFAULT);
    return password_verify('Senha@123', $hash) === true;
});

teste('password_verify rejeita senha errada', static function (): bool {
    $hash = password_hash('Senha@123', PASSWORD_DEFAULT);
    return password_verify('Senha@124', $hash) === false;
});

teste('hash bcrypt nao contem a senha em texto puro', static function (): bool {
    $hash = password_hash('Senha@123', PASSWORD_DEFAULT);
    return !str_contains($hash, 'Senha@123') && str_starts_with($hash, '$2y$');
});

// ---------------------------------------------------------------------------
// 4. Transicoes de status
// ---------------------------------------------------------------------------
teste('pendente -> em_atendimento', static function (): bool {
    return transicoes_permitidas(STATUS_PENDENTE) === [STATUS_EM_ATENDIMENTO];
});

teste('em_atendimento -> resolvido', static function (): bool {
    return transicoes_permitidas(STATUS_EM_ATENDIMENTO) === [STATUS_RESOLVIDO];
});

teste('resolvido nao possui transicao', static function (): bool {
    return transicoes_permitidas(STATUS_RESOLVIDO) === [];
});

// ---------------------------------------------------------------------------
// 5. Paginacao
// ---------------------------------------------------------------------------
teste('calcular_paginacao primeira pagina', static function (): bool {
    $p = calcular_paginacao(25, 10, 1);
    return $p['total_paginas'] === 3 && $p['offset'] === 0 && $p['pagina'] === 1;
});

teste('calcular_paginacao ultima pagina', static function (): bool {
    $p = calcular_paginacao(25, 10, 3);
    return $p['offset'] === 20 && $p['pagina'] === 3;
});

teste('calcular_paginacao limita pagina fora do intervalo', static function (): bool {
    $p = calcular_paginacao(25, 10, 99);
    return $p['pagina'] === 3 && $p['offset'] === 20;
});

teste('calcular_paginacao com total zero', static function (): bool {
    $p = calcular_paginacao(0, 10, 1);
    return $p['total_paginas'] === 1 && $p['offset'] === 0;
});

// ---------------------------------------------------------------------------
// 6. Filtros (whitelist de valores)
// ---------------------------------------------------------------------------
teste('filtro valido gera WHERE e parametro', static function (): bool {
    [$where, $params] = construir_filtros_chamados(null, ['status' => STATUS_PENDENTE]);
    return str_contains($where, 't.status = :status') && $params[':status'] === STATUS_PENDENTE;
});

teste('filtro com valor invalido e ignorado', static function (): bool {
    [$where, $params] = construir_filtros_chamados(null, ['status' => "pendente' OR 1=1 --"]);
    return $where === '' && $params === [];
});

teste('filtro por usuario restringe a consulta', static function (): bool {
    [$where, $params] = construir_filtros_chamados(7, []);
    return str_contains($where, 't.user_id = :uid') && $params[':uid'] === 7;
});

// ---------------------------------------------------------------------------
// 7. Autorizacao de chamados (IDOR e edicao)
// ---------------------------------------------------------------------------
teste('funcionario acessa o proprio chamado', static function (): bool {
    logado_como(2, 'funcionario');
    return pode_acessar_chamado(['user_id' => 2, 'status' => STATUS_PENDENTE]) === true;
});

teste('funcionario NAO acessa chamado de terceiro (IDOR)', static function (): bool {
    logado_como(2, 'funcionario');
    return pode_acessar_chamado(['user_id' => 3, 'status' => STATUS_PENDENTE]) === false;
});

teste('administrador acessa qualquer chamado', static function (): bool {
    logado_como(1, 'administrador');
    return pode_acessar_chamado(['user_id' => 99, 'status' => STATUS_RESOLVIDO]) === true;
});

teste('visitante nao acessa chamado', static function (): bool {
    deslogar();
    return pode_acessar_chamado(['user_id' => 2, 'status' => STATUS_PENDENTE]) === false;
});

teste('funcionario edita o proprio chamado pendente', static function (): bool {
    logado_como(2, 'funcionario');
    return pode_editar_chamado(['user_id' => 2, 'status' => STATUS_PENDENTE]) === true;
});

teste('funcionario NAO edita chamado em atendimento', static function (): bool {
    logado_como(2, 'funcionario');
    return pode_editar_chamado(['user_id' => 2, 'status' => STATUS_EM_ATENDIMENTO]) === false;
});

teste('funcionario NAO edita chamado de terceiro', static function (): bool {
    logado_como(2, 'funcionario');
    return pode_editar_chamado(['user_id' => 3, 'status' => STATUS_PENDENTE]) === false;
});

teste('administrador NAO edita conteudo de chamado', static function (): bool {
    logado_como(1, 'administrador');
    return pode_editar_chamado(['user_id' => 1, 'status' => STATUS_PENDENTE]) === false;
});

// ---------------------------------------------------------------------------
// 8. Bloqueio de login
// ---------------------------------------------------------------------------
teste('conta sem locked_until nao esta bloqueada', static function (): bool {
    return user_is_locked(['locked_until' => null]) === false;
});

teste('conta com bloqueio futuro esta bloqueada', static function (): bool {
    return user_is_locked(['locked_until' => date('Y-m-d H:i:s', time() + 600)]) === true;
});

teste('conta com bloqueio expirado esta liberada', static function (): bool {
    return user_is_locked(['locked_until' => date('Y-m-d H:i:s', time() - 600)]) === false;
});

// ---------------------------------------------------------------------------
// 9. Apresentacao
// ---------------------------------------------------------------------------
teste('iniciais extrai primeira e ultima palavra', static function (): bool {
    return iniciais('Carlos Pereira') === 'CP';
});

teste('iniciais de nome unico usa uma letra', static function (): bool {
    return iniciais('Mariana') === 'M';
});

teste('rotulo_status traduz os tres status', static function (): bool {
    return rotulo_status(STATUS_PENDENTE) === 'Pendente'
        && rotulo_status(STATUS_EM_ATENDIMENTO) === 'Em atendimento'
        && rotulo_status(STATUS_RESOLVIDO) === 'Resolvido';
});

teste('rotulo_acao_auditoria traduz acoes conhecidas', static function (): bool {
    return rotulo_acao_auditoria('login_sucesso') === 'Login realizado'
        && rotulo_acao_auditoria('chamado_excluido') === 'Chamado excluído';
});

// ---------------------------------------------------------------------------
// Resultado
// ---------------------------------------------------------------------------
deslogar();

$aprovados = $total - $falhas;
echo "\n===== RESULTADO =====\n";
echo "Aprovados: {$aprovados} / {$total}\n";
echo "Reprovados: {$falhas} / {$total}\n";

exit($falhas === 0 ? 0 : 1);
