<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';

if (is_logged_in()) {
    header('Location: ' . home_for(current_user()['perfil']));
    exit;
}

$erros = [];
$nome  = '';
$email = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();

    $nome        = post('nome');
    $email       = strtolower(post('email'));
    $senha       = (string) ($_POST['senha'] ?? '');
    $confirmacao = (string) ($_POST['confirmacao'] ?? '');

    // RS09: validacao obrigatoria no servidor.
    if (mb_strlen($nome) < 3 || mb_strlen($nome) > 100) {
        $erros[] = 'O nome deve ter entre 3 e 100 caracteres.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $erros[] = 'Informe um e-mail valido.';
    }
    if (strlen($senha) < 8) {
        $erros[] = 'A senha deve ter ao menos 8 caracteres.';
    }
    if ($senha !== $confirmacao) {
        $erros[] = 'A senha e a confirmacao nao conferem.';
    }

    if (!$erros) {
        // RF01: e-mail unico.
        $stmt = db()->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);

        if ($stmt->fetch()) {
            $erros[] = 'Este e-mail ja esta cadastrado.';
        } else {
            // RS10: o perfil NUNCA vem do formulario; cadastro publico e sempre funcionario.
            $stmt = db()->prepare(
                'INSERT INTO users (nome, email, password_hash, perfil)
                 VALUES (:nome, :email, :hash, :perfil)'
            );
            $stmt->execute([
                ':nome'   => $nome,
                ':email'  => $email,
                ':hash'   => password_hash($senha, PASSWORD_DEFAULT),
                ':perfil' => 'funcionario',
            ]);

            $novoId = (int) db()->lastInsertId();
            audit_log('cadastro', [
                'user_id'     => $novoId,
                'entidade'    => 'user',
                'entidade_id' => $novoId,
                'detalhe'     => $email,
            ]);

            header('Location: login.php?cadastro=1');
            exit;
        }
    }
}

page_header('Cadastro');
?>
<section class="card auth-card">
    <h1>Criar conta</h1>

    <?php if ($erros): ?>
        <ul class="alert error">
            <?php foreach ($erros as $erro): ?>
                <li><?= e($erro) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="cadastro.php" class="form">
        <?= csrf_field() ?>
        <label>Nome
            <input type="text" name="nome" value="<?= e($nome) ?>" maxlength="100" required>
        </label>
        <label>E-mail
            <input type="email" name="email" value="<?= e($email) ?>" maxlength="150" required>
        </label>
        <label>Senha
            <input type="password" name="senha" minlength="8" required>
        </label>
        <label>Confirmar senha
            <input type="password" name="confirmacao" minlength="8" required>
        </label>
        <button type="submit" class="btn">Cadastrar</button>
    </form>

    <p class="muted">Já tem conta? <a href="login.php">Entrar</a></p>
</section>
<?php page_footer(); ?>
