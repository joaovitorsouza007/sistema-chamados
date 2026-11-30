<?php

declare(strict_types=1);

/**
 * Funcoes de seguranca reutilizaveis:
 *   - escape de saida em HTML (RS05 - XSS);
 *   - tokens CSRF (RS07);
 *   - leitura de entrada (RS09).
 */

/** Escapa texto para saida segura em HTML (RS05 - XSS). */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Gera (uma vez por sessao) e retorna o token CSRF. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/** Campo hidden pronto para formularios. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Compara o token recebido com o da sessao em tempo constante. */
function csrf_verify(?string $token): bool
{
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/** Exige token valido em requisicoes POST (RS07). */
function require_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Token CSRF invalido. Recarregue a pagina e tente novamente.');
    }
}

/** Le um campo POST como string aparada. */
function post(string $key, string $default = ''): string
{
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : $default;
}

/** Define uma mensagem flash para a proxima requisicao. */
function flash_set(string $mensagem, string $tipo = 'success'): void
{
    $_SESSION['flash'] = ['mensagem' => $mensagem, 'tipo' => $tipo];
}

/** Consome e retorna a mensagem flash, se houver. */
function flash_get(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

/** Renderiza a mensagem flash, se houver. */
function flash_render(): void
{
    $flash = flash_get();
    if ($flash) {
        echo '<p class="alert ' . e($flash['tipo']) . '">' . e($flash['mensagem']) . '</p>';
    }
}
