<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;
require APP_CLASS . 'Class.paginacao-admin.php';


/*
|--------------------------------------------------------------------------
| CONFIG TABLE
|--------------------------------------------------------------------------
|
*/

$table_config = [
    'show_check_delete'  => true,
    'show_status_switch' => true,
    'size_medium'        => false,
];

/* ---------------------------------------------------------------------- */

// add_javascript(['script.order.js']);

get_header_gestor();
get_barra_header();
?>

<div style="margin:0 0 12px; display:flex; justify-content:flex-end;">
    <a class="btn btn-sm btn-success" href="<?= HTTP_GESTOR; ?>form/banners-publicidade-posicoes.php" target="_blank" rel="noopener" title="Ver onde cada posição aparece no site"><span class="fa fa-th-large"></span> Posições no Site</a>
</div>

<?php
include GESTOR_INCLUDES . 'list-controls.php';
?>

<div class="alert alert-success"></div>


<?php
if ($count > 0)
{
    # PAGINATION
    $navbar = new Paginator;
    $navbar->items_total = $count;
    $navbar->mid_range = 9;
    $navbar->items_per_page = $items_page;
    $navbar->paginate();

    $query = $db->get_results("SELECT * FROM " . $tables[$__TABLE__] . " WHERE {$whereBannersClientesEmpreendimentos} ORDER BY posicao ASC, ordem ASC {$navbar->limit}");
    $posicoesBanner = \App\Models\BannerPublicidade::getPosicoesLabels();
?>


<div class="table-responsive <?php echo $table_config['size_medium'] ? 'table-size-md' : ''; ?> ">
    <table class="table table-striped table-hover" data-table="<?=$__TABLE__?>">
        <thead>
            <tr>
                <?php if ($table_config['show_check_delete']) table_th_check(); ?>

                <th data-sorter="false">ID</th>
                <th data-sorter="false">Entrada</th>
                <th data-sorter="false">Título</th>
                <th data-sorter="false">Saída</th>
                <th data-sorter="false">Posição</th>
                <th data-sorter="false">Imagem</th>
                <th>Visualizações</th>
                <th>Cliques</th>
                <th>CTR</th>
                <th data-sorter="false">Status</th>

                <th class="actions text-center" data-sorter="false">Ações</th>
                <!-- <th class="order text-center" data-sorter="false">Ordenar</th> -->
            </tr>
        </thead>
        <tbody>
        <?php foreach ($query as $rs) { ?>
            <tr id="<?php echo $rs->id; ?>" class="ui-state-default">
                <?php if ($table_config['show_check_delete']) table_td_check($rs->id); ?>

                <td class="locked"><?php echo $rs->id; ?></td>
                <td class="locked"><?php echo $rs->data ? date('d/m/Y', strtotime($rs->data)) : '-'; ?></td>
                <td class="locked"><?php echo $rs->titulo; ?></td>
                <td class="locked"><?php echo $rs->data_saida ? date('d/m/Y', strtotime($rs->data_saida)) : '-'; ?></td>
                <td class="locked"><?php echo $posicoesBanner[$rs->posicao] ?? $rs->posicao; ?></td>
                <td class="locked"><?php if ($rs->imagem) { ?><img src="<?php echo HTTP_UPLOADS_IMG . $rs->imagem; ?>" width="150"><?php } ?></td>
                <td class="locked"><?php echo (int) $rs->visualizacoes; ?></td>
                <td class="locked"><?php echo (int) $rs->cliques; ?></td>
                <td class="locked"><?php echo number_format(\App\Models\BannerPublicidade::calcularCtr($rs->visualizacoes, $rs->cliques), 2, ',', '.'); ?>%</td>

                <?php echo table_td_status($table_config, $rs); ?>

                <td class="locked text-center">
                    <?php btn_edit($rs->id); ?>
                    <?php btn_delete($rs->id); ?>
                </td>
                <?php // btn_sort(); ?>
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