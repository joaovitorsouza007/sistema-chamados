<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';

require_login();
$user = current_user();

$erros      = [];
$titulo     = '';
$descricao  = '';
$categoria  = 'hardware';
$prioridade = 'media';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();

    $titulo     = post('titulo');
    $descricao  = post('descricao');
    $categoria  = post('categoria');
    $prioridade = post('prioridade');

    // RS09: validacao server-side.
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
        // Autor e status definidos pelo servidor, nunca pelo formulario.
        $stmt = db()->prepare(
            'INSERT INTO tickets (user_id, titulo, descricao, categoria, prioridade, status)
             VALUES (:uid, :titulo, :descricao, :categoria, :prioridade, :status)'
        );
        $stmt->execute([
            ':uid'        => (int) $user['id'],
            ':titulo'     => $titulo,
            ':descricao'  => $descricao,
            ':categoria'  => $categoria,
            ':prioridade' => $prioridade,
            ':status'     => STATUS_PENDENTE,
        ]);

        $novoId = (int) db()->lastInsertId();
        audit_log('chamado_criado', [
            'entidade'    => 'ticket',
            'entidade_id' => $novoId,
            'detalhe'     => $titulo,
        ]);

        flash_set('Chamado aberto com sucesso.');
        header('Location: ' . home_for($user['perfil']));
        exit;
    }
}

page_header('Abrir chamado');
?>
<section class="card">
    <h1>Abrir chamado</h1>

    <?php if ($erros): ?>
        <ul class="alert error">
            <?php foreach ($erros as $erro): ?>
                <li><?= e($erro) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="novo-chamado.php" class="form">
        <?= csrf_field() ?>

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
            <button type="submit" class="btn">Abrir chamado</button>
            <a class="btn btn-secondary" href="<?= e(home_for($user['perfil'])) ?>">Cancelar</a>
        </div>
    </form>
</section>
<?php page_footer(); ?>
