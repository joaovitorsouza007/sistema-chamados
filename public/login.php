<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';

if (is_logged_in()) {
    header('Location: ' . home_for(current_user()['perfil']));
    exit;
}

$erro  = '';
$email = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();

    $email = strtolower(post('email'));
    $senha = (string) ($_POST['senha'] ?? '');

    if ($email === '' || $senha === '') {
        $erro = 'Informe e-mail e senha.';
    } else {
        // RS04: prepared statement. RS01: comparacao via password_verify().
        $stmt = db()->prepare(
            'SELECT id, nome, email, password_hash, perfil
             FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($senha, $user['password_hash'])) {
            login_user($user);
            header('Location: ' . home_for($user['perfil']));
            exit;
        }

        // Mensagem generica evita revelar se o e-mail existe.
        $erro = 'Credenciais invalidas.';
    }
}

$cadastroOk = isset($_GET['cadastro']);

page_header('Entrar');
?>
<section class="card auth-card">
    <h1>Entrar</h1>

    <?php if ($cadastroOk): ?>
        <p class="alert success">Cadastro realizado com sucesso. Faça login.</p>
    <?php endif; ?>

    <?php if ($erro !== ''): ?>
        <p class="alert error"><?= e($erro) ?></p>
    <?php endif; ?>

    <form method="post" action="login.php" class="form">
        <?= csrf_field() ?>
        <label>E-mail
            <input type="email" name="email" value="<?= e($email) ?>" maxlength="150" required autofocus>
        </label>
        <label>Senha
            <input type="password" name="senha" required>
        </label>
        <button type="submit" class="btn">Entrar</button>
    </form>

    <p class="muted">Não tem conta? <a href="cadastro.php">Cadastre-se</a></p>
</section>
<?php page_footer(); ?>
