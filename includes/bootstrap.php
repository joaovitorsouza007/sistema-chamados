<?php

declare(strict_types=1);

/**
 * Bootstrap comum a todas as paginas.
 * Carrega configuracao, funcoes de seguranca/autenticacao e inicia a sessao.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/tickets.php';

start_secure_session();
