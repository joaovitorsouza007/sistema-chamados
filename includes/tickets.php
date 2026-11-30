<?php

declare(strict_types=1);

/**
 * Regras de negocio e autorizacao dos chamados.
 *
 * Centralizar as verificacoes aqui garante que a mesma regra seja aplicada
 * em todas as paginas (RS03/RS06) e evita divergencias de implementacao.
 */

const STATUS_PENDENTE      = 'pendente';
const STATUS_EM_ATENDIMENTO = 'em_atendimento';
const STATUS_RESOLVIDO     = 'resolvido';

const CATEGORIAS   = ['hardware', 'software', 'rede', 'outros'];
const PRIORIDADES  = ['baixa', 'media', 'alta'];
const STATUSES     = [STATUS_PENDENTE, STATUS_EM_ATENDIMENTO, STATUS_RESOLVIDO];

/** Busca um chamado pelo id, com o nome/e-mail do autor. */
function buscar_chamado(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT t.*, u.nome AS autor_nome, u.email AS autor_email
         FROM tickets t
         INNER JOIN users u ON u.id = t.user_id
         WHERE t.id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    return $row ?: null;
}

/** Lista chamados: todos (admin) ou apenas do usuario informado. */
function listar_chamados(?int $userId = null): array
{
    if ($userId === null) {
        $stmt = db()->query(
            'SELECT t.*, u.nome AS autor_nome
             FROM tickets t
             INNER JOIN users u ON u.id = t.user_id
             ORDER BY t.created_at DESC, t.id DESC'
        );

        return $stmt->fetchAll();
    }

    $stmt = db()->prepare(
        'SELECT t.*, u.nome AS autor_nome
         FROM tickets t
         INNER JOIN users u ON u.id = t.user_id
         WHERE t.user_id = :uid
         ORDER BY t.created_at DESC, t.id DESC'
    );
    $stmt->execute([':uid' => $userId]);

    return $stmt->fetchAll();
}

/** Contagem por status: global (admin) ou por usuario. */
function contar_por_status(?int $userId = null): array
{
    $contagem = [
        STATUS_PENDENTE       => 0,
        STATUS_EM_ATENDIMENTO => 0,
        STATUS_RESOLVIDO      => 0,
    ];

    if ($userId === null) {
        $stmt = db()->query('SELECT status, COUNT(*) AS total FROM tickets GROUP BY status');
    } else {
        $stmt = db()->prepare(
            'SELECT status, COUNT(*) AS total FROM tickets WHERE user_id = :uid GROUP BY status'
        );
        $stmt->execute([':uid' => $userId]);
    }

    foreach ($stmt->fetchAll() as $row) {
        $contagem[$row['status']] = (int) $row['total'];
    }

    return $contagem;
}

/**
 * RS06 (IDOR): o administrador acessa qualquer chamado; o funcionario
 * acessa apenas os proprios.
 */
function pode_acessar_chamado(array $ticket): bool
{
    if (!is_logged_in()) {
        return false;
    }
    if (is_admin()) {
        return true;
    }

    return (int) $ticket['user_id'] === (int) current_user()['id'];
}

/**
 * Funcionario pode editar/excluir apenas o proprio chamado com status pendente.
 * O administrador nao edita o conteudo; ele altera status/resposta e exclui.
 */
function pode_editar_chamado(array $ticket): bool
{
    if (!is_logged_in() || is_admin()) {
        return false;
    }

    return (int) $ticket['user_id'] === (int) current_user()['id']
        && $ticket['status'] === STATUS_PENDENTE;
}

/** Transicoes de status validas: Pendente -> Em atendimento -> Resolvido. */
function transicoes_permitidas(string $status): array
{
    return match ($status) {
        STATUS_PENDENTE       => [STATUS_EM_ATENDIMENTO],
        STATUS_EM_ATENDIMENTO => [STATUS_RESOLVIDO],
        default               => [],
    };
}

function rotulo_status(string $status): string
{
    return match ($status) {
        STATUS_PENDENTE       => 'Pendente',
        STATUS_EM_ATENDIMENTO => 'Em atendimento',
        STATUS_RESOLVIDO      => 'Resolvido',
        default               => $status,
    };
}

function rotulo_prioridade(string $prioridade): string
{
    return match ($prioridade) {
        'baixa' => 'Baixa',
        'media' => 'Média',
        'alta'  => 'Alta',
        default => $prioridade,
    };
}

function rotulo_categoria(string $categoria): string
{
    return match ($categoria) {
        'hardware' => 'Hardware',
        'software' => 'Software',
        'rede'     => 'Rede',
        'outros'   => 'Outros',
        default    => $categoria,
    };
}

function classe_status(string $status): string
{
    return match ($status) {
        STATUS_PENDENTE       => 'badge badge-pendente',
        STATUS_EM_ATENDIMENTO => 'badge badge-atendimento',
        STATUS_RESOLVIDO      => 'badge badge-resolvido',
        default               => 'badge',
    };
}
