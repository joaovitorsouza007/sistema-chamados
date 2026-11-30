<?php

declare(strict_types=1);

/**
 * Autenticacao, sessao e autorizacao.
 *   - RS02: protecao de paginas privadas (require_login);
 *   - RS03: controle de permissoes por perfil (require_admin);
 *   - RS08: regeneracao de ID no login e invalidacao no logout.
 */

const MAX_TENTATIVAS_LOGIN = 5;
const BLOQUEIO_MINUTOS = 15;
const SESSION_TIMEOUT_MINUTOS = 30;

/** Inicia a sessao com cookies seguros (RS08). */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('CHAMADOS_SESSID');
    session_start();
}

/** Retorna o usuario autenticado da sessao, ou null. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']['id']);
}

function is_admin(): bool
{
    return is_logged_in() && ($_SESSION['user']['perfil'] ?? '') === 'administrador';
}

/** Autentica o usuario na sessao, regenerando o ID (RS08). */
function login_user(array $user): void
{
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id'     => (int) $user['id'],
        'nome'   => (string) $user['nome'],
        'email'  => (string) $user['email'],
        'perfil' => (string) $user['perfil'],
    ];

    $_SESSION['last_activity'] = time();
}

/** Encerra a sessao por completo (RS08). */
function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?? 'Lax',
        ]);
    }

    session_destroy();
}

/** Indica se a conta esta temporariamente bloqueada. */
function user_is_locked(array $user): bool
{
    return !empty($user['locked_until']) && strtotime((string) $user['locked_until']) > time();
}

/** Registra uma tentativa invalida e bloqueia ao atingir o limite. */
function register_login_failure(int $userId): void
{
    $stmt = db()->prepare('UPDATE users SET failed_attempts = failed_attempts + 1 WHERE id = :id');
    $stmt->execute([':id' => $userId]);

    $stmt = db()->prepare('SELECT failed_attempts FROM users WHERE id = :id');
    $stmt->execute([':id' => $userId]);
    $tentativas = (int) $stmt->fetchColumn();

    if ($tentativas >= MAX_TENTATIVAS_LOGIN) {
        $bloqueadoAte = date('Y-m-d H:i:s', time() + BLOQUEIO_MINUTOS * 60);
        $stmt = db()->prepare(
            'UPDATE users SET failed_attempts = 0, locked_until = :ate WHERE id = :id'
        );
        $stmt->execute([':ate' => $bloqueadoAte, ':id' => $userId]);
    }
}

/** Zera o contador de falhas apos login bem-sucedido. */
function reset_login_failures(int $userId): void
{
    $stmt = db()->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = :id');
    $stmt->execute([':id' => $userId]);
}

/** Encerra a sessao apos periodo de inatividade. */
function enforce_session_timeout(): void
{
    if (!is_logged_in()) {
        return;
    }

    $ultimaAtividade = (int) ($_SESSION['last_activity'] ?? time());

    if (time() - $ultimaAtividade > SESSION_TIMEOUT_MINUTOS * 60) {
        logout_user();
        header('Location: login.php?expirou=1');
        exit;
    }

    $_SESSION['last_activity'] = time();
}

/** Redireciona para o login se nao houver sessao (RS02). */
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

/** Exige perfil administrador (RS03). */
function require_admin(): void
{
    require_login();

    if (!is_admin()) {
        http_response_code(403);
        exit('Acesso negado: area restrita ao administrador.');
    }
}

/** Destino inicial conforme o perfil. */
function home_for(string $perfil): string
{
    return $perfil === 'administrador' ? 'admin.php' : 'dashboard.php';
}

/** Rotulo amigavel do perfil. */
function rotulo_perfil(string $perfil): string
{
    return $perfil === 'administrador' ? 'Administrador' : 'Funcionário';
}
