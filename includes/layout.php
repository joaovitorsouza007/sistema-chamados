<?php

declare(strict_types=1);

/**
 * Layout compartilhado e helpers de apresentacao (filtros e paginacao).
 */

/** Iniciais do nome para o avatar (ex.: "Carlos Pereira" -> "CP"). */
function iniciais(string $nome): string
{
    $partes = array_values(array_filter(preg_split('/\s+/', trim($nome)) ?: []));
    if ($partes === []) {
        return '?';
    }

    $primeira = mb_substr($partes[0], 0, 1);
    $ultima   = count($partes) > 1 ? mb_substr($partes[count($partes) - 1], 0, 1) : '';

    return mb_strtoupper($primeira . $ultima);
}

function page_header(string $title): void
{
    $user = current_user();
    $home = $user ? home_for($user['perfil']) : 'login.php';
    ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> &middot; Sistema de Chamados</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= e($home) ?>">
        <span class="brand-mark">SC</span>
        <span class="brand-text">Sistema de Chamados</span>
    </a>

    <?php if ($user): ?>
        <nav class="nav">
            <?php if (is_admin()): ?>
                <a href="admin.php">Painel</a>
                <a href="admin-auditoria.php">Auditoria</a>
            <?php else: ?>
                <a href="dashboard.php">Meus chamados</a>
                <a href="novo-chamado.php">Abrir chamado</a>
            <?php endif; ?>

            <div class="user-chip">
                <span class="avatar"><?= e(iniciais($user['nome'])) ?></span>
                <span class="user-info">
                    <strong><?= e($user['nome']) ?></strong>
                    <small><?= e(rotulo_perfil($user['perfil'])) ?></small>
                </span>
            </div>

            <form method="post" action="logout.php" class="logout-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-ghost">Sair</button>
            </form>
        </nav>
    <?php endif; ?>
</header>
<main class="container">
    <?php
}

function page_footer(): void
{
    ?>
</main>
<footer class="footer">
    <span>Sistema de Chamados &middot; MVP Full Stack</span>
    <span>PHP + MySQL</span>
</footer>
</body>
</html>
    <?php
}

/** Renderiza o formulario de filtros de chamados. */
function render_filtros_chamados(string $action, array $filtros): void
{
    ?>
    <form method="get" action="<?= e($action) ?>" class="filters">
        <div class="filter-field">
            <label for="busca">Buscar</label>
            <input type="search" id="busca" name="busca" value="<?= e($filtros['busca'] ?? '') ?>"
                   placeholder="Título ou descrição">
        </div>

        <div class="filter-field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Todos</option>
                <?php foreach (STATUSES as $s): ?>
                    <option value="<?= e($s) ?>" <?= ($filtros['status'] ?? '') === $s ? 'selected' : '' ?>>
                        <?= e(rotulo_status($s)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-field">
            <label for="categoria">Categoria</label>
            <select id="categoria" name="categoria">
                <option value="">Todas</option>
                <?php foreach (CATEGORIAS as $c): ?>
                    <option value="<?= e($c) ?>" <?= ($filtros['categoria'] ?? '') === $c ? 'selected' : '' ?>>
                        <?= e(rotulo_categoria($c)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-field">
            <label for="prioridade">Prioridade</label>
            <select id="prioridade" name="prioridade">
                <option value="">Todas</option>
                <?php foreach (PRIORIDADES as $p): ?>
                    <option value="<?= e($p) ?>" <?= ($filtros['prioridade'] ?? '') === $p ? 'selected' : '' ?>>
                        <?= e(rotulo_prioridade($p)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn">Filtrar</button>
            <a class="btn btn-secondary" href="<?= e($action) ?>">Limpar</a>
        </div>
    </form>
    <?php
}

/** Renderiza a paginacao preservando os filtros atuais. */
function render_paginacao(array $pag, array $filtros = []): void
{
    if (($pag['total_paginas'] ?? 1) <= 1) {
        return;
    }

    $base = array_filter(
        $filtros,
        static fn ($v) => $v !== '' && $v !== null
    );

    echo '<nav class="pagination" aria-label="Paginação">';
    for ($p = 1; $p <= $pag['total_paginas']; $p++) {
        $query = http_build_query(array_merge($base, ['pagina' => $p]));
        $classe = $p === $pag['pagina'] ? 'page-link is-active' : 'page-link';
        echo '<a class="' . $classe . '" href="?' . e($query) . '">' . $p . '</a>';
    }
    echo '</nav>';
}
