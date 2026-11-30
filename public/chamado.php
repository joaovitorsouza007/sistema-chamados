<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';

require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit('Chamado não encontrado.');
}

$chamado = buscar_chamado((int) $id);
if (!$chamado) {
    http_response_code(404);
    exit('Chamado não encontrado.');
}

// RS06 (IDOR): bloqueia acesso a chamados de terceiros.
if (!pode_acessar_chamado($chamado)) {
    http_response_code(403);
    exit('Acesso negado.');
}

$user = current_user();

page_header('Chamado #' . (int) $chamado['id']);
?>
<?php flash_render(); ?>

<section class="card">
    <div class="card-head">
        <h1><?= e($chamado['titulo']) ?></h1>
        <span class="<?= e(classe_status($chamado['status'])) ?>">
            <?= e(rotulo_status($chamado['status'])) ?>
        </span>
    </div>

    <dl class="detail">
        <dt>Autor</dt>
        <dd><?= e($chamado['autor_nome']) ?></dd>

        <dt>Categoria</dt>
        <dd><?= e(rotulo_categoria($chamado['categoria'])) ?></dd>

        <dt>Prioridade</dt>
        <dd><?= e(rotulo_prioridade($chamado['prioridade'])) ?></dd>

        <dt>Abertura</dt>
        <dd><?= e(date('d/m/Y H:i', strtotime($chamado['created_at']))) ?></dd>

        <dt>Última atualização</dt>
        <dd><?= e(date('d/m/Y H:i', strtotime($chamado['updated_at']))) ?></dd>
    </dl>

    <h2>Descrição</h2>
    <p class="prewrap"><?= e($chamado['descricao']) ?></p>

    <h2>Resposta do administrador</h2>
    <?php if ($chamado['resposta'] !== null && $chamado['resposta'] !== ''): ?>
        <p class="prewrap"><?= e($chamado['resposta']) ?></p>
    <?php else: ?>
        <p class="muted">Ainda sem resposta.</p>
    <?php endif; ?>

    <div class="actions">
        <?php if (is_admin()): ?>
            <a class="btn" href="admin-chamado.php?id=<?= (int) $chamado['id'] ?>">Gerenciar</a>
        <?php elseif (pode_editar_chamado($chamado)): ?>
            <a class="btn" href="editar-chamado.php?id=<?= (int) $chamado['id'] ?>">Editar</a>
        <?php endif; ?>
        <a class="btn btn-secondary" href="<?= e(home_for($user['perfil'])) ?>">Voltar</a>
    </div>
</section>
<?php page_footer(); ?>
