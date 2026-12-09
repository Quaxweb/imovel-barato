<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;
require APP_CLASS . 'Class.paginacao-admin.php';
require_once GESTOR_CLASS . 'formFilter.php';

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
$filter = new FormFilter();
$filter->addSelectField('id_construtora', 'Construtora', 'getConstrutorasOptions', $_GET['id_construtora'] ?? '', 'col-sm-6 col-md-3');
$filter->addSelectField('id_empreendimento', 'Empreendimento', 'getConstrutorasLeadsEmpreendimentosOptions', $_GET['id_empreendimento'] ?? '', 'col-sm-6 col-md-3');
$filter->addSelectField('origem', 'Origem', 'getOrigensLeadOptions', $_GET['origem'] ?? '', 'col-sm-6 col-md-3');

echo $filter->render();

if ($count > 0) {
    # PAGINATION
    $navbar = new Paginator;
    $navbar->items_total = $count;
    $navbar->mid_range = 9;
    $navbar->items_per_page = $items_page;
    $navbar->paginate();

    $query = $db->get_results("SELECT l.*,
            COALESCE(NULLIF(c.nome_fantasia, ''), NULLIF(cco.nome, ''), NULLIF(ac.nome_fantasia, '')) AS nome_fantasia,
            c.razao_social
        FROM {$tables[$__TABLE__]} l
        LEFT JOIN {$tables['CONSTRUTORAS']} c ON c.id = l.id_construtora
        {$_JOINS}
        WHERE 1=1 {$LEAD_SCOPE_WHERE} {$WHERE_LIST}
        ORDER BY l.criado DESC {$navbar->limit}");
?>

<div class="table-responsive">
    <table class="table table-striped table-hover" data-table="<?= $__TABLE__ ?>">
        <thead>
            <tr>
                <th data-sorter="false" width="20"></th>
                <th>Construtora</th>
                <th data-sorter="false">Ref.</th>
                <th data-sorter="false">Nome</th>
                <th data-sorter="false">Telefone</th>
                <th data-sorter="false">E-mail</th>
                <th>Origem</th>
                <th data-sorter="false">Data</th>
                <th class="actions text-center" data-sorter="false">Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($query as $rs) { ?>
            <?php
                $origemRaw = trim((string) ($rs->origem ?? ''));
                $origemKey = strtolower(str_replace(['-', ' '], '_', $origemRaw));

                $origensMeta = [
                    'whatsapp' => ['icon' => 'whatsapp', 'color' => '#00c65e'],
                    'fale_conosco' => ['icon' => 'envelope-o', 'color' => '#d39d2a'],
                    'mensagem_card' => ['icon' => 'commenting-o', 'color' => '#00acc1'],
                    'fale_conosco_pagina_construtora' => ['icon' => 'building-o', 'color' => '#ff2c50'],
                    'form_financiamento_imovel' => ['icon' => 'line-chart', 'color' => '#1e88e5'],
                    'form_duvidas_imovel' => ['icon' => 'question-circle', 'color' => '#f9a825'],
                    'form_interesse_imovel' => ['icon' => 'paper-plane-o', 'color' => '#ff7043'],
                    'form_interesse' => ['icon' => 'paper-plane-o', 'color' => '#ff7043'],
                    'anuncie' => ['icon' => 'bullhorn', 'color' => '#ff2c50'],
                ];

                $metaOrigem = $origensMeta[$origemKey] ?? ['icon' => 'filter', 'color' => '#7f8c8d'];
                $origemLabel = $origemRaw !== '' ? ucfirst(str_replace(['_', '-'], ' ', $origemRaw)) : '-';
            ?>
            <tr id="<?php echo $rs->id; ?>" class="ui-state-default">
                <td class="locked text-center"><i class="fa fa-<?php echo e($metaOrigem['icon']); ?>" style="font-size: 18px; color: <?php echo e($metaOrigem['color']); ?>;"></i></td>
                <td class="locked"><?php echo e($rs->nome_fantasia ?: $rs->razao_social ?: '-'); ?></td>
                <td class="locked"><?php echo e($rs->id_imovel ?: '-'); ?></td>
                <td class="locked"><?php echo e($rs->titulo ?: '-'); ?></td>
                <td class="locked"><?php echo e($rs->telefone ?: '-'); ?></td>
                <td class="locked"><?php echo e($rs->email ?: '-'); ?></td>
                <td class="locked"><?php echo e($origemLabel); ?></td>
                <td class="locked"><?php echo e(data($rs->criado) ?: '-'); ?></td>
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
