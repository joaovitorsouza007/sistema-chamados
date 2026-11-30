<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';

// RS03: area restrita ao administrador (verificado no back-end).
require_admin();

$user = current_user();

page_header('Painel administrativo');
?>
<section class="card">
    <h1>Painel administrativo</h1>
    <p class="muted">Bem-vindo, <?= e($user['nome']) ?>.</p>
    <p>A gestão de todos os chamados será implementada na próxima etapa.</p>
</section>
<?php page_footer(); ?>
