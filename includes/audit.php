<?php

declare(strict_types=1);

/**
 * Registro de auditoria das acoes dos usuarios (desafio adicional).
 *
 * A auditoria nunca deve interromper o fluxo principal: falhas sao apenas
 * registradas no log de erro do PHP.
 */

/**
 * @param string               $acao    Acao executada (ex.: login_sucesso).
 * @param array<string, mixed> $opcoes  user_id, entidade, entidade_id, detalhe.
 */
function audit_log(string $acao, array $opcoes = []): void
{
    $userId = $opcoes['user_id'] ?? (current_user()['id'] ?? null);
    $detalhe = $opcoes['detalhe'] ?? null;

    try {
        $stmt = db()->prepare(
            'INSERT INTO audit_log (user_id, acao, entidade, entidade_id, detalhe, ip)
             VALUES (:uid, :acao, :entidade, :eid, :detalhe, :ip)'
        );

        $stmt->execute([
            ':uid'      => $userId !== null ? (int) $userId : null,
            ':acao'     => $acao,
            ':entidade' => $opcoes['entidade'] ?? null,
            ':eid'      => isset($opcoes['entidade_id']) ? (int) $opcoes['entidade_id'] : null,
            ':detalhe'  => $detalhe !== null ? mb_substr((string) $detalhe, 0, 255) : null,
            ':ip'       => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $e) {
        error_log('Falha ao registrar auditoria: ' . $e->getMessage());
    }
}

/** Lista registros de auditoria com paginacao e filtro opcional por acao. */
function listar_auditoria(string $acao = '', int $limite = 20, int $offset = 0): array
{
    $where  = '';
    $params = [];

    if ($acao !== '') {
        $where = ' WHERE a.acao = :acao';
        $params[':acao'] = $acao;
    }

    $sql = 'SELECT a.*, u.nome AS usuario_nome, u.email AS usuario_email
            FROM audit_log a
            LEFT JOIN users u ON u.id = a.user_id'
            . $where .
            ' ORDER BY a.created_at DESC, a.id DESC
              LIMIT :limite OFFSET :offset';

    $stmt = db()->prepare($sql);
    foreach ($params as $chave => $valor) {
        $stmt->bindValue($chave, $valor);
    }
    $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/** Conta registros de auditoria, opcionalmente de uma acao. */
function contar_auditoria(string $acao = ''): int
{
    $where  = '';
    $params = [];

    if ($acao !== '') {
        $where = ' WHERE acao = :acao';
        $params[':acao'] = $acao;
    }

    $stmt = db()->prepare('SELECT COUNT(*) FROM audit_log' . $where);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

/** Rotulo amigavel de uma acao de auditoria. */
function rotulo_acao_auditoria(string $acao): string
{
    return match ($acao) {
        'login_sucesso'    => 'Login realizado',
        'login_falha'      => 'Tentativa de login falhou',
        'login_bloqueado'  => 'Login bloqueado',
        'logout'           => 'Logout',
        'cadastro'         => 'Cadastro realizado',
        'chamado_criado'   => 'Chamado criado',
        'chamado_editado'  => 'Chamado editado',
        'chamado_excluido' => 'Chamado excluído',
        'chamado_status'   => 'Status alterado',
        'chamado_resposta' => 'Resposta registrada',
        default            => $acao,
    };
}

/** Classes de cor por categoria de acao. */
function classe_acao_auditoria(string $acao): string
{
    return match ($acao) {
        'login_sucesso', 'cadastro', 'chamado_criado' => 'acao-ok',
        'login_falha', 'login_bloqueado'              => 'acao-alerta',
        'chamado_excluido'                            => 'acao-perigo',
        default                                       => 'acao-neutra',
    };
}
