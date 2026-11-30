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
            'SELECT id, nome, email, password_hash, perfil, failed_attempts, locked_until
             FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && user_is_locked($user)) {
            // Desafio adicional: bloqueio temporario por tentativas invalidas.
            $erro = 'Conta temporariamente bloqueada por excesso de tentativas. Tente novamente mais tarde.';
            audit_log('login_bloqueado', ['user_id' => $user['id'], 'detalhe' => $email]);
        } elseif ($user && password_verify($senha, $user['password_hash'])) {
            reset_login_failures((int) $user['id']);
            login_user($user);
            audit_log('login_sucesso', ['user_id' => $user['id'], 'detalhe' => $email]);

            header('Location: ' . home_for($user['perfil']));
            exit;
        } else {
            if ($user) {
                register_login_failure((int) $user['id']);
                audit_log('login_falha', ['user_id' => $user['id'], 'detalhe' => $email]);
            } else {
                audit_log('login_falha', ['detalhe' => $email]);
            }

            // Mensagem generica evita revelar se o e-mail existe.
            $erro = 'Credenciais invalidas.';
        }
    }
}

$cadastroOk = isset($_GET['cadastro']);
$expirou    = isset($_GET['expirou']);

page_header('Entrar');
?>
<section class="card auth-card">
    <div class="auth-head">
        <span class="brand-mark brand-mark-lg">SC</span>
        <h1>Bem-vindo de volta</h1>
        <p class="muted">Acesse sua conta para gerenciar os chamados.</p>
    </div>

    <?php if ($cadastroOk): ?>
        <p class="alert success">Cadastro realizado com sucesso. Faça login.</p>
    <?php endif; ?>

    <?php if ($expirou): ?>
        <p class="alert warning">Sua sessão expirou por inatividade. Faça login novamente.</p>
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
        <button type="submit" class="btn btn-block">Entrar</button>
    </form>

    <p class="muted center">Não tem conta? <a href="cadastro.php">Cadastre-se</a></p>
</section>
<?php page_footer(); ?>
