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

// RS06 + regra de status: apenas o dono, e apenas se estiver pendente.
if (!pode_editar_chamado($chamado)) {
    http_response_code(403);
    exit('Acesso negado: você só pode editar seus próprios chamados pendentes.');
}

$erros      = [];
$titulo     = $chamado['titulo'];
$descricao  = $chamado['descricao'];
$categoria  = $chamado['categoria'];
$prioridade = $chamado['prioridade'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();
    $acao = post('acao', 'salvar');

    if ($acao === 'excluir') {
        // A condicao de status/autoria e repetida no proprio DELETE (defesa em profundidade).
        $stmt = db()->prepare(
            'DELETE FROM tickets
             WHERE id = :id AND user_id = :uid AND status = :status'
        );
        $stmt->execute([
            ':id'     => (int) $chamado['id'],
            ':uid'    => (int) current_user()['id'],
            ':status' => STATUS_PENDENTE,
        ]);

        audit_log('chamado_excluido', [
            'entidade'    => 'ticket',
            'entidade_id' => (int) $chamado['id'],
            'detalhe'     => $chamado['titulo'],
        ]);

        flash_set('Chamado excluído.');
        header('Location: dashboard.php');
        exit;
    }

    $titulo     = post('titulo');
    $descricao  = post('descricao');
    $categoria  = post('categoria');
    $prioridade = post('prioridade');

    if (mb_strlen($titulo) < 5 || mb_strlen($titulo) > 200) {
        $erros[] = 'O título deve ter entre 5 e 200 caracteres.';
    }
    if (mb_strlen($descricao) < 10 || mb_strlen($descricao) > 5000) {
        $erros[] = 'A descrição deve ter entre 10 e 5000 caracteres.';
    }
    if (!in_array($categoria, CATEGORIAS, true)) {
        $erros[] = 'Categoria inválida.';
    }
    if (!in_array($prioridade, PRIORIDADES, true)) {
        $erros[] = 'Prioridade inválida.';
    }

    if (!$erros) {
        // Atualiza apenas campos editaveis; status e autor permanecem intactos.
        $stmt = db()->prepare(
            'UPDATE tickets
             SET titulo = :titulo, descricao = :descricao,
                 categoria = :categoria, prioridade = :prioridade
             WHERE id = :id AND user_id = :uid AND status = :status'
        );
        $stmt->execute([
            ':titulo'     => $titulo,
            ':descricao'  => $descricao,
            ':categoria'  => $categoria,
            ':prioridade' => $prioridade,
            ':id'         => (int) $chamado['id'],
            ':uid'        => (int) current_user()['id'],
            ':status'     => STATUS_PENDENTE,
        ]);

        audit_log('chamado_editado', [
            'entidade'    => 'ticket',
            'entidade_id' => (int) $chamado['id'],
            'detalhe'     => $titulo,
        ]);

        flash_set('Chamado atualizado.');
        header('Location: chamado.php?id=' . (int) $chamado['id']);
        exit;
    }
}

page_header('Editar chamado #' . (int) $chamado['id']);
?>
<section class="card">
    <h1>Editar chamado #<?= (int) $chamado['id'] ?></h1>

    <?php if ($erros): ?>
        <ul class="alert error">
            <?php foreach ($erros as $erro): ?>
                <li><?= e($erro) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="editar-chamado.php?id=<?= (int) $chamado['id'] ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="acao" value="salvar">

        <label>Título
            <input type="text" name="titulo" value="<?= e($titulo) ?>" maxlength="200" required>
        </label>

        <label>Descrição do problema
            <textarea name="descricao" rows="6" maxlength="5000" required><?= e($descricao) ?></textarea>
        </label>

        <label>Categoria
            <select name="categoria">
                <?php foreach (CATEGORIAS as $c): ?>
                    <option value="<?= e($c) ?>" <?= $c === $categoria ? 'selected' : '' ?>>
                        <?= e(rotulo_categoria($c)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Prioridade
            <select name="prioridade">
                <?php foreach (PRIORIDADES as $p): ?>
                    <option value="<?= e($p) ?>" <?= $p === $prioridade ? 'selected' : '' ?>>
                        <?= e(rotulo_prioridade($p)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <div class="actions">
            <button type="submit" class="btn">Salvar alterações</button>
            <a class="btn btn-secondary" href="chamado.php?id=<?= (int) $chamado['id'] ?>">Cancelar</a>
        </div>
    </form>

    <hr class="divider">

    <form method="post" action="editar-chamado.php?id=<?= (int) $chamado['id'] ?>"
          class="form" onsubmit="return confirm('Excluir este chamado? Esta ação não pode ser desfeita.');">
        <?= csrf_field() ?>
        <input type="hidden" name="acao" value="excluir">
        <button type="submit" class="btn btn-danger">Excluir chamado</button>
    </form>
</section>
<?php page_footer(); ?>
