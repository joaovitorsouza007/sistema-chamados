<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';

// RS02: pagina privada.
require_login();

$user = current_user();

page_header('Meus chamados');
?>
<section class="card">
    <h1>Olá, <?= e($user['nome']) ?></h1>
    <p class="muted">Área do funcionário.</p>
    <p>A listagem e os indicadores dos seus chamados serão implementados na próxima etapa.</p>
</section>
<?php page_footer(); ?>
