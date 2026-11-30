<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';

// RS02: pagina privada.
require_login();
$user = current_user();

// O administrador possui o painel proprio.
if (is_admin()) {
    header('Location: admin.php');
    exit;
}

$filtros   = ler_filtros_chamados();
$porPagina = 8;
$total     = contar_chamados((int) $user['id'], $filtros);
$pag       = calcular_paginacao($total, $porPagina, (int) $filtros['pagina']);
$chamados  = listar_chamados((int) $user['id'], $filtros, $porPagina, $pag['offset']);
$contagem  = contar_por_status((int) $user['id']);

page_header('Meus chamados');
?>
<?php flash_render(); ?>

<section class="grid-stats">
    <div class="stat">
        <span class="stat-value"><?= $contagem[STATUS_PENDENTE] ?></span>
        <span class="stat-label">Pendentes</span>
    </div>
    <div class="stat">
        <span class="stat-value"><?= $contagem[STATUS_EM_ATENDIMENTO] ?></span>
        <span class="stat-label">Em atendimento</span>
    </div>
    <div class="stat">
        <span class="stat-value"><?= $contagem[STATUS_RESOLVIDO] ?></span>
        <span class="stat-label">Resolvidos</span>
    </div>
</section>

<section class="card">
    <div class="card-head">
        <div>
            <h1>Meus chamados</h1>
            <p class="muted"><?= (int) $pag['total'] ?> chamado(s) encontrado(s)</p>
        </div>
        <a class="btn" href="novo-chamado.php">Abrir chamado</a>
    </div>

    <?php render_filtros_chamados('dashboard.php', $filtros); ?>

    <?php if (!$chamados): ?>
        <p class="muted">Nenhum chamado encontrado com os filtros atuais.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Chamado</th>
                        <th>Categoria</th>
                        <th>Prioridade</th>
                        <th>Status</th>
                        <th>Abertura</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($chamados as $c): ?>
                        <tr>
                            <td><?= (int) $c['id'] ?></td>
                            <td><?= e($c['titulo']) ?></td>
                            <td><?= e(rotulo_categoria($c['categoria'])) ?></td>
                            <td><?= e(rotulo_prioridade($c['prioridade'])) ?></td>
                            <td>
                                <span class="<?= e(classe_status($c['status'])) ?>">
                                    <?= e(rotulo_status($c['status'])) ?>
                                </span>
                            </td>
                            <td><?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?></td>
                            <td class="row-actions">
                                <a href="chamado.php?id=<?= (int) $c['id'] ?>">Ver</a>
                                <?php if (pode_editar_chamado($c)): ?>
                                    <a href="editar-chamado.php?id=<?= (int) $c['id'] ?>">Editar</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php render_paginacao($pag, $filtros); ?>
    <?php endif; ?>
</section>
<?php page_footer(); ?>
