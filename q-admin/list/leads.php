<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;
require APP_CLASS . 'Class.paginacao-admin.php';
require_once GESTOR_CLASS . 'formFilter.php';


// add_javascript(["script.order.js"]);

get_header_gestor();
get_barra_header();


$filter = new FormFilter();
$filter->addSelectField('origem', 'Origem', 'get_origem_leads', $_GET['origem'] ?? '');

echo $filter->render();
?>

<div class="alert alert-success"></div>

<div id="buttons">
	<div class="text-right">
		<?php include GESTOR_INCLUDES . 'items-per-page.php'; ?>
		<?php count_results($count); ?>
		<?php //btn_add(); ?>

		<a class="btn btn-sm btn-success" href="<?= HTTP_GESTOR . 'export/leads.php?' . http_build_query(array_filter($_GET, function($k) { return !in_array($k, ['limpar', 'del', 'id', 'page', 'items_page']); }, ARRAY_FILTER_USE_KEY)); ?>">
			<span class="fa fa-file-excel-o"></span> Exportar CSV
		</a>

	</div>
</div>

<?php
if ($count > 0)
{
	# PAGINATION
	$navbar = new Paginator;
	$navbar->items_total = $count;
	$navbar->mid_range = 9;
	$navbar->items_per_page = $items_page;
	$navbar->paginate();

	$query = $db->get_results("SELECT * FROM {$tables[$__TABLE__]} WHERE 1=1 {$WHERE_LIST} ORDER BY criado DESC $navbar->limit");
?>



<div class="table-responsive">
	<table class="table table-striped table-hover" data-table="<?=$__TABLE__?>">
		<thead>
			<tr>
				<th width="20" data-sorter="false"></th>
				<th>Nome</th>
				<th>Construtora</th>
				<th>E-mail</th>
				<th data-sorter="false">Telefone</th>
				<th>Origem</th>
				<th>Plano</th>
				<th data-sorter="false">Criado em</th>
				<th class="actions text-center" data-sorter="false">Ações</th>
				<!-- <th class="order text-center" data-sorter="false">Ordenar</th> -->
			</tr>
		</thead>
		<tbody>
		<?php
		foreach($query as $rs)
		{
			switch ($rs->origem) {
				case 'whatsapp'		  : $icon = 'whatsapp';     $color = '#00c65e'; break;
				case 'fale_conosco'	  : $icon = 'envelope-o';   $color = '#d39d2a'; break;
				case 'anuncie'		  : $icon = 'bullhorn';     $color = '#ff2c50'; break;
				default: break;
			}

		?>
			<tr id="<?php echo $rs->id; ?>" class="ui-state-default">
				<td class="locked text-center"><i class="fa fa-<?php echo $icon; ?> " style="font-size: 20px; color: <?=$color?>;"></i></td>
				<td class="locked"><?php echo $rs->titulo; ?></td>
				<td class="locked"><?php echo $rs->construtora; ?></td>
				<td class="locked"><?php echo $rs->email; ?></td>
				<td class="locked"><?php echo $rs->telefone; ?></td>
				<td class="locked"><?php echo ucfirst($rs->origem ?? ''); ?></td>
				<td class="locked"><?php echo ucfirst($rs->plano ?? ''); ?></td>
				<td class="locked"><small><?php echo data($rs->criado); ?></small></td>
				<td class="locked text-center">
					<?php btn_edit($rs->id); ?>
					<?php //btn_delete($rs->id); ?>
				</td>
				<?php //btn_sort(); ?>
			</tr>
		<?php } ?>
		</tbody>
	</table>
</div>

<?php
	echo ($query != '' && $navbar->num_pages>1 ) ? $navbar->display_pages() : '';
} else {
?>

	<div class="alert alert-warning show">
		<strong>Nenhum registro existente</strong>
	</div>

<?php 
	} 
get_footer_gestor();