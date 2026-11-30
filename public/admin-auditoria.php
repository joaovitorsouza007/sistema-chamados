<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';

// RS03: pagina restrita ao administrador.
require_admin();

const ACOES_AUDITORIA = [
    'login_sucesso',
    'login_falha',
    'login_bloqueado',
    'logout',
    'cadastro',
    'chamado_criado',
    'chamado_editado',
    'chamado_excluido',
    'chamado_status',
    'chamado_resposta',
];

$acao = isset($_GET['acao']) ? (string) $_GET['acao'] : '';
if ($acao !== '' && !in_array($acao, ACOES_AUDITORIA, true)) {
    $acao = '';
}

$pagina    = max(1, (int) ($_GET['pagina'] ?? 1));
$porPagina = 20;
$total     = contar_auditoria($acao);
$pag       = calcular_paginacao($total, $porPagina, $pagina);
$registros = listar_auditoria($acao, $porPagina, $pag['offset']);

page_header('Auditoria');
?>
<section class="card">
    <div class="card-head">
        <div>
            <h1>Registro de auditoria</h1>
            <p class="muted"><?= (int) $pag['total'] ?> evento(s) registrado(s)</p>
        </div>
        <a class="btn btn-secondary" href="admin.php">Voltar ao painel</a>
    </div>

    <form method="get" action="admin-auditoria.php" class="filters">
        <div class="filter-field">
            <label for="acao">Ação</label>
            <select id="acao" name="acao">
                <option value="">Todas</option>
                <?php foreach (ACOES_AUDITORIA as $a): ?>
                    <option value="<?= e($a) ?>" <?= $acao === $a ? 'selected' : '' ?>>
                        <?= e(rotulo_acao_auditoria($a)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn">Filtrar</button>
            <a class="btn btn-secondary" href="admin-auditoria.php">Limpar</a>
        </div>
    </form>

    <?php if (!$registros): ?>
        <p class="muted">Nenhum evento encontrado.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Data/hora</th>
                        <th>Usuário</th>
                        <th>Ação</th>
                        <th>Entidade</th>
                        <th>Detalhe</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registros as $r): ?>
                        <tr>
                            <td class="nowrap"><?= e(date('d/m/Y H:i:s', strtotime($r['created_at']))) ?></td>
                            <td>
                                <?php if ($r['usuario_nome'] !== null): ?>
                                    <?= e($r['usuario_nome']) ?>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="tag <?= e(classe_acao_auditoria($r['acao'])) ?>">
                                    <?= e(rotulo_acao_auditoria($r['acao'])) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($r['entidade'] !== null): ?>
                                    <?= e($r['entidade']) ?><?= $r['entidade_id'] !== null ? ' #' . (int) $r['entidade_id'] : '' ?>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="detalhe-cell"><?= e($r['detalhe'] ?? '—') ?></td>
                            <td class="nowrap muted"><?= e($r['ip'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php render_paginacao($pag, $acao !== '' ? ['acao' => $acao] : []); ?>
    <?php endif; ?>
</section>
<?php page_footer(); ?>
