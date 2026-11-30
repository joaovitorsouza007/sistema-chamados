<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';

// RS03: somente administrador.
require_admin();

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

$erros = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();
    $acao = post('acao');

    if ($acao === 'status') {
        $novoStatus = post('status');
        $permitidas = transicoes_permitidas($chamado['status']);

        // RS03 + RF04: so transicoes validas e apenas pelo admin.
        if (!in_array($novoStatus, $permitidas, true)) {
            $erros[] = 'Transição de status inválida.';
        } else {
            $stmt = db()->prepare('UPDATE tickets SET status = :status WHERE id = :id');
            $stmt->execute([':status' => $novoStatus, ':id' => (int) $chamado['id']]);

            audit_log('chamado_status', [
                'entidade'    => 'ticket',
                'entidade_id' => (int) $chamado['id'],
                'detalhe'     => $chamado['status'] . ' -> ' . $novoStatus,
            ]);

            flash_set('Status atualizado.');
            header('Location: admin-chamado.php?id=' . (int) $chamado['id']);
            exit;
        }
    } elseif ($acao === 'resposta') {
        $resposta = post('resposta');

        if (mb_strlen($resposta) < 1 || mb_strlen($resposta) > 5000) {
            $erros[] = 'A resposta deve ter entre 1 e 5000 caracteres.';
        } else {
            $stmt = db()->prepare('UPDATE tickets SET resposta = :resposta WHERE id = :id');
            $stmt->execute([':resposta' => $resposta, ':id' => (int) $chamado['id']]);

            audit_log('chamado_resposta', [
                'entidade'    => 'ticket',
                'entidade_id' => (int) $chamado['id'],
                'detalhe'     => $chamado['titulo'],
            ]);

            flash_set('Resposta registrada.');
            header('Location: admin-chamado.php?id=' . (int) $chamado['id']);
            exit;
        }
    } elseif ($acao === 'excluir') {
        $stmt = db()->prepare('DELETE FROM tickets WHERE id = :id');
        $stmt->execute([':id' => (int) $chamado['id']]);

        audit_log('chamado_excluido', [
            'entidade'    => 'ticket',
            'entidade_id' => (int) $chamado['id'],
            'detalhe'     => $chamado['titulo'] . ' (autor: ' . $chamado['autor_nome'] . ')',
        ]);

        flash_set('Chamado excluído.');
        header('Location: admin.php');
        exit;
    }

    // Recarrega para refletir eventuais alteracoes.
    $chamado = buscar_chamado((int) $chamado['id']);
}

$permitidas = transicoes_permitidas($chamado['status']);

page_header('Gerenciar chamado #' . (int) $chamado['id']);
?>
<?php flash_render(); ?>

<section class="card">
    <div class="card-head">
        <h1><?= e($chamado['titulo']) ?></h1>
        <span class="<?= e(classe_status($chamado['status'])) ?>">
            <?= e(rotulo_status($chamado['status'])) ?>
        </span>
    </div>

    <?php if ($erros): ?>
        <ul class="alert error">
            <?php foreach ($erros as $erro): ?>
                <li><?= e($erro) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <dl class="detail">
        <dt>Autor</dt>
        <dd><?= e($chamado['autor_nome']) ?> (<?= e($chamado['autor_email']) ?>)</dd>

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
</section>

<section class="card">
    <h2>Alterar status</h2>
    <?php if ($permitidas): ?>
        <form method="post" action="admin-chamado.php?id=<?= (int) $chamado['id'] ?>" class="form-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="acao" value="status">
            <select name="status">
                <?php foreach ($permitidas as $s): ?>
                    <option value="<?= e($s) ?>"><?= e(rotulo_status($s)) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn">Atualizar status</button>
        </form>
    <?php else: ?>
        <p class="muted">Nenhuma transição disponível para o status atual.</p>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Resposta do administrador</h2>
    <form method="post" action="admin-chamado.php?id=<?= (int) $chamado['id'] ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="acao" value="resposta">
        <textarea name="resposta" rows="5" maxlength="5000" required><?= e($chamado['resposta'] ?? '') ?></textarea>
        <div class="actions">
            <button type="submit" class="btn">Registrar resposta</button>
        </div>
    </form>
</section>

<section class="card">
    <h2>Excluir chamado</h2>
    <form method="post" action="admin-chamado.php?id=<?= (int) $chamado['id'] ?>"
          class="form" onsubmit="return confirm('Excluir este chamado? Esta ação não pode ser desfeita.');">
        <?= csrf_field() ?>
        <input type="hidden" name="acao" value="excluir">
        <button type="submit" class="btn btn-danger">Excluir definitivamente</button>
    </form>
</section>

<div class="actions">
    <a class="btn btn-secondary" href="admin.php">Voltar ao painel</a>
</div>
<?php page_footer(); ?>
