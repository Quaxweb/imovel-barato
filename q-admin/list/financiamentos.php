<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;
require APP_CLASS . 'Class.paginacao-admin.php';

get_header_gestor();
get_barra_header();
?>

<div class="alert alert-success"></div>

<div id="buttons">
    <div class="text-right">
        <?php include GESTOR_INCLUDES . 'items-per-page.php'; ?>
        <?php count_results($count); ?>
    </div>
</div>

<?php
if ($count > 0) {
    # PAGINATION
    $navbar = new Paginator;
    $navbar->items_total = $count;
    $navbar->mid_range = 9;
    $navbar->items_per_page = $items_page;
    $navbar->paginate();

    $query = $db->get_results("SELECT * FROM {$tables[$__TABLE__]} {$WHERE_LIST} ORDER BY criado DESC $navbar->limit");
?>

<div class="table-responsive">
    <table class="table table-striped table-hover" data-table="<?= $__TABLE__ ?>">
        <thead>
            <tr>
                <th width="20" data-sorter="false"></th>
                <th data-sorter="false">Nome</th>
                <th data-sorter="false">E-mail</th>
                <th data-sorter="false">Telefone</th>
                <th data-sorter="false">Cidade</th>
                <th data-sorter="false">Valor Imóvel</th>
                <th data-sorter="false">Entrada</th>
                <th data-sorter="false">Renda Mensal</th>
                <th data-sorter="false">Criado em</th>
                <th class="actions text-center" data-sorter="false">Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($query as $rs) { ?>
                <tr id="<?php echo $rs->id; ?>" class="ui-state-default">
                    <td class="locked text-center"><i class="fa fa-line-chart" style="font-size: 18px; color: #2f5fb3;"></i></td>
                    <td class="locked"><?php echo e($rs->nome); ?></td>
                    <td class="locked"><?php echo e($rs->email); ?></td>
                    <td class="locked"><?php echo e($rs->telefone); ?></td>
                    <td class="locked"><?php echo e($rs->cidade); ?></td>
                    <td class="locked">R$ <?php echo moeda($rs->valor_imovel ?? 0, 0); ?></td>
                    <td class="locked">R$ <?php echo moeda($rs->valor_entrada ?? 0, 0); ?></td>
                    <td class="locked">R$ <?php echo moeda($rs->renda_mensal ?? 0, 0); ?></td>
                    <td class="locked"><small><?php echo data($rs->criado); ?></small></td>
                    <td class="locked text-center">
                        <?php btn_edit($rs->id); ?>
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
