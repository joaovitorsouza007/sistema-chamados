<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';

// RS03: area restrita ao administrador.
require_admin();
$user = current_user();

$filtros   = ler_filtros_chamados();
$porPagina = 10;
$total     = contar_chamados(null, $filtros);
$pag       = calcular_paginacao($total, $porPagina, (int) $filtros['pagina']);
$chamados  = listar_chamados(null, $filtros, $porPagina, $pag['offset']);
$contagem  = contar_por_status(null);

page_header('Painel administrativo');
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
            <h1>Todos os chamados</h1>
            <p class="muted"><?= (int) $pag['total'] ?> chamado(s) encontrado(s)</p>
        </div>
        <a class="btn btn-secondary" href="admin-auditoria.php">Ver auditoria</a>
    </div>

    <?php render_filtros_chamados('admin.php', $filtros); ?>

    <?php if (!$chamados): ?>
        <p class="muted">Nenhum chamado encontrado com os filtros atuais.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Chamado</th>
                        <th>Autor</th>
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
                            <td><?= e($c['autor_nome']) ?></td>
                            <td><?= e(rotulo_categoria($c['categoria'])) ?></td>
                            <td><?= e(rotulo_prioridade($c['prioridade'])) ?></td>
                            <td>
                                <span class="<?= e(classe_status($c['status'])) ?>">
                                    <?= e(rotulo_status($c['status'])) ?>
                                </span>
                            </td>
                            <td><?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?></td>
                            <td class="row-actions">
                                <a href="admin-chamado.php?id=<?= (int) $c['id'] ?>">Gerenciar</a>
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
