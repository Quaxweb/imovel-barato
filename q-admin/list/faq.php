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

$filter = new FormFilter();
$filter->addSelectField('categoria', 'Categoria', 'getFaqCategoriasOptions', $_GET['categoria'] ?? '');

get_header_gestor();
get_barra_header();

include GESTOR_INCLUDES . 'list-controls.php';

echo $filter->render();
?>

<div class="alert alert-success"></div>

<?php
if ($count > 0) {
    $navbar = new Paginator;
    $navbar->items_total = $count;
    $navbar->mid_range = 9;
    $navbar->items_per_page = $items_page;
    $navbar->paginate();

    $query = $db->get_results("SELECT * FROM {$tables[$__TABLE__]} WHERE 1=1 {$WHERE_LIST} ORDER BY criado DESC $navbar->limit");
?>

<div class="table-responsive <?php echo $table_config['size_medium'] ? 'table-size-md' : ''; ?>">
    <table class="table table-striped table-hover" data-table="<?= $__TABLE__ ?>">
        <thead>
            <tr>
                <?php if ($table_config['show_check_delete']) table_th_check(); ?>

                <th data-sorter="false" style="width:34px;"></th>
                <th data-sorter="false">Pergunta</th>
                <th data-sorter="false">Categoria</th>
                <th data-sorter="false" class="text-center">Atualizado</th>
                <th data-sorter="false">Status</th>
                <th class="actions text-center" data-sorter="false">Ações</th>
            </tr>
        </thead>

        <tbody>
        <?php foreach ($query as $rs) { ?>
            <tr id="<?php echo $rs->id; ?>" class="ui-state-default">
                <?php if ($table_config['show_check_delete']) table_td_check($rs->id); ?>

                <td class="locked text-center"><i class="fa fa-question-circle"></i></td>
                <td class="locked"><?php echo e($rs->titulo); ?></td>
                <td class="locked"><?php echo e(getFaqCategoriaLabel($rs->categoria ?? 0)); ?></td>
                <td class="locked text-center"><small><?php echo data($rs->atualizado ?: $rs->criado); ?></small></td>

                <?php echo table_td_status($table_config, $rs); ?>

                <td class="locked text-center">
                    <?php btn_edit($rs->id); ?>
                    <?php btn_delete($rs->id); ?>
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
