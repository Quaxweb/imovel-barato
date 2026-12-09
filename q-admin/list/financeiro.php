<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;
require APP_CLASS . 'Class.paginacao-admin.php';
require_once GESTOR_CLASS . 'formFilter.php';

$table_config = [
    'show_check_delete'  => false,
    'show_status_switch' => true,
    'size_medium'        => false,
];

get_header_gestor();
get_barra_header();

include GESTOR_INCLUDES . 'list-controls.php';

$filter = new FormFilter();
$filter->addTextField('nome_fantasia', 'Nome Fantasia', $_GET['nome_fantasia'] ?? '', 'col-md-2')
    ->addSelectField('id_plano', 'Plano', 'get_financeiro_planos_options', $_GET['id_plano'] ?? '')
    ->addSelectField('faturas', 'Faturas', 'get_financeiro_faturas_options', $_GET['faturas'] ?? '');

// ->addTextField('razao_social', 'Razão Social', $_GET['razao_social'] ?? '', 'col-md-2')

echo $filter->render();

if ($count > 0) {
    $navbar = new Paginator;
    $navbar->items_total = $count;
    $navbar->mid_range = 9;
    $navbar->items_per_page = $items_page;
    $navbar->paginate();

    $query = $db->get_results("
        SELECT
            financeiro.*
        FROM {$FINANCEIRO_LIST_SOURCE}
        WHERE 1=1 {$WHERE_LIST}
        ORDER BY financeiro.criado DESC
        $navbar->limit
    ");
?>

<div class="table-responsive <?php echo $table_config['size_medium'] ? 'table-size-md' : ''; ?> ">
    <table class="table table-striped table-hover" data-table="financeiro">
        <thead>
            <tr>
                <th data-sorter="false">ID</th>
                <th data-sorter="false">Tipo</th>
                <th data-sorter="false">Nome Fantasia</th>
                <!-- <th data-sorter="false">Razão Social</th> -->
                <th data-sorter="false">CNPJ</th>
                <th data-sorter="false">E-mail</th>
                <th data-sorter="false">Plano</th>
                <th data-sorter="false" class="text-center">Contrato</th>
                <th data-sorter="false" class="text-center">Faturas</th>
                <th class="text-center" data-sorter="false">Ações</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($query as $rs) { ?>
            <tr>
                <td><?php echo (int) $rs->id; ?></td>
                <td>
                    <?php if (($rs->tipo_conta ?? '') === 'corretor') : ?>
                        <span class="label label-info">Corretor</span>
                    <?php else : ?>
                        <span class="label label-default">Construtora</span>
                    <?php endif; ?>
                </td>
                <td><?php echo e($rs->nome_fantasia); ?></td>
                <!-- <td><small><?php echo e($rs->razao_social); ?></small></td> -->
                <td><?php echo e(formata_cpf_cnpj($rs->cnpj)); ?></td>
                <td><?php echo e($rs->email); ?></td>
                <td>
                    <?php if (!empty($rs->plano_nome)) : ?>
                        <span class="mr5 badge-plano badge-plano-<?= (int) $rs->id_plano ?>"><?= e($rs->plano_nome); ?></span>
                    <?php else : ?>
                        <span class="text-muted">Sem plano</span>
                    <?php endif; ?>
                </td>
                <td class="text-center">
                    <?php if ((int) ($rs->contrato_aceito ?? 0) === 1) : ?>
                        <span class="label label-success"><i class="fa fa-check"></i></span>
                    <?php else : ?>
                        <span class="label label-warning">Aguardando aceite</span>
                    <?php endif; ?>
                </td>
                <td class="text-center">
                    <?php
                        $isConstrutora  = ($rs->tipo_conta ?? '') === 'construtora';
                        $planoPago      = ((int) ($rs->plano_gratuito ?? 0) !== 1);
                        $contratoAceito = ((int) ($rs->contrato_aceito ?? 0) === 1);
                        $totalFaturas   = (int) ($rs->total_faturas ?? 0);
                    ?>

                    <?php if ($isConstrutora && $planoPago && $contratoAceito && $totalFaturas <= 0) : ?>
                        <span class="label label-danger">Gerar fatura</span>
                    <?php elseif ($isConstrutora && $planoPago) : ?>
                        <div class="financeiro-counts">
                            <span class="mr5 label label-default" title="Total de faturas">Total: <?= $totalFaturas; ?></span>
                            <?php if ((int) $rs->faturas_vencidas > 0) : ?>
                                <span class="mr5 label label-danger" title="Faturas vencidas">Vencidas: <?= (int) $rs->faturas_vencidas; ?></span>
                                <?php if ((int) $rs->faturas_vencidas_mais_7 > 0) : ?>
                                    <span class="label label-danger" title="Fatura vencida há mais de 7 dias - anúncios podem ter sido desativados">+7 dias</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    <?php else : ?>
                        <span class="text-muted">-</span>
                    <?php endif; ?>
                </td>
                <td class="text-center">
                    <?php if (($rs->tipo_conta ?? '') === 'corretor') : ?>
                        <a class="btn unlocked" href="<?= e(HTTP_GESTOR . 'form/financeiro.php?id=' . (int) $rs->id . '&tipo=corretor'); ?>" title="Financeiro do corretor">
                            <img src="<?= e(ASSETS_GESTOR . 'img/edit.svg'); ?>" alt="Editar">
                        </a>
                    <?php else : ?>
                        <?php btn_edit($rs->id, 'financeiro.php'); ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
</div>

<?php
    echo ($query != '' && $navbar->num_pages > 1) ? $navbar->display_pages() : '';
} else {
?>
    <div class="alert alert-warning show">
        <strong>Nenhum registro existente</strong>
    </div>
<?php
}
get_footer_gestor();
