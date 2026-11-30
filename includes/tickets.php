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

/**
 * Monta o WHERE e os parametros comuns de filtragem.
 *
 * @return array{0: string, 1: array<string, mixed>}
 */
function construir_filtros_chamados(?int $userId, array $filtros): array
{
    $where  = [];
    $params = [];

    if ($userId !== null) {
        $where[] = 't.user_id = :uid';
        $params[':uid'] = $userId;
    }

    if (!empty($filtros['status']) && in_array($filtros['status'], STATUSES, true)) {
        $where[] = 't.status = :status';
        $params[':status'] = $filtros['status'];
    }

    if (!empty($filtros['categoria']) && in_array($filtros['categoria'], CATEGORIAS, true)) {
        $where[] = 't.categoria = :categoria';
        $params[':categoria'] = $filtros['categoria'];
    }

    if (!empty($filtros['prioridade']) && in_array($filtros['prioridade'], PRIORIDADES, true)) {
        $where[] = 't.prioridade = :prioridade';
        $params[':prioridade'] = $filtros['prioridade'];
    }

    if (!empty($filtros['busca'])) {
        $where[] = '(t.titulo LIKE :busca_titulo OR t.descricao LIKE :busca_descricao)';
        $params[':busca_titulo']     = '%' . $filtros['busca'] . '%';
        $params[':busca_descricao']  = '%' . $filtros['busca'] . '%';
    }

    $sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    return [$sql, $params];
}

/** Lista chamados com filtros e paginacao. */
function listar_chamados(?int $userId = null, array $filtros = [], int $limite = 10, int $offset = 0): array
{
    [$where, $params] = construir_filtros_chamados($userId, $filtros);

    $sql = 'SELECT t.*, u.nome AS autor_nome
            FROM tickets t
            INNER JOIN users u ON u.id = t.user_id'
            . $where .
            ' ORDER BY t.created_at DESC, t.id DESC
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

/** Conta chamados aplicando os mesmos filtros. */
function contar_chamados(?int $userId = null, array $filtros = []): int
{
    [$where, $params] = construir_filtros_chamados($userId, $filtros);

    $stmt = db()->prepare('SELECT COUNT(*) FROM tickets t' . $where);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

/** Calcula os dados de paginacao. */
function calcular_paginacao(int $total, int $porPagina, int $pagina): array
{
    $porPagina    = max(1, $porPagina);
    $totalPaginas = max(1, (int) ceil($total / $porPagina));
    $pagina       = max(1, min($pagina, $totalPaginas));

    return [
        'total'         => $total,
        'por_pagina'    => $porPagina,
        'pagina'        => $pagina,
        'total_paginas' => $totalPaginas,
        'offset'        => ($pagina - 1) * $porPagina,
    ];
}

/**
 * Le os filtros da query string. Valores fora das listas permitidas sao
 * descartados em construir_filtros_chamados(), entao aqui so normalizamos.
 */
function ler_filtros_chamados(): array
{
    return [
        'busca'      => isset($_GET['busca']) ? trim((string) $_GET['busca']) : '',
        'status'     => isset($_GET['status']) ? (string) $_GET['status'] : '',
        'categoria'  => isset($_GET['categoria']) ? (string) $_GET['categoria'] : '',
        'prioridade' => isset($_GET['prioridade']) ? (string) $_GET['prioridade'] : '',
        'pagina'     => max(1, (int) ($_GET['pagina'] ?? 1)),
    ];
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
