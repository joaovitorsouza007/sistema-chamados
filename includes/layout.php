<?php

declare(strict_types=1);

/**
 * Layout compartilhado (cabecalho e rodape). O conteudo da pagina e escrito
 * entre page_header() e page_footer().
 */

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
    <a class="brand" href="<?= e($home) ?>">Sistema de Chamados</a>
    <?php if ($user): ?>
        <nav class="nav">
            <span class="user"><?= e($user['nome']) ?> &middot; <?= e($user['perfil']) ?></span>
            <?php if (is_admin()): ?>
                <a href="admin.php">Painel admin</a>
            <?php else: ?>
                <a href="dashboard.php">Meus chamados</a>
            <?php endif; ?>
            <form method="post" action="logout.php" class="logout-form">
                <?= csrf_field() ?>
                <button type="submit" class="link-button">Sair</button>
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
<footer class="footer">Sistema de Chamados &middot; MVP Full Stack</footer>
</body>
</html>
    <?php
}
