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
    'size_medium' 		 => true,
];

/* ---------------------------------------------------------------------- */


get_header_gestor();
get_barra_header();


include GESTOR_INCLUDES . 'list-controls.php';



if ($count>0)
{
	# PAGINATION
	$navbar = new Paginator;
	$navbar->items_total = $count;
	$navbar->mid_range = 9;
	$navbar->items_per_page = $items_page;
	$navbar->paginate();

	$query = $db->get_results("SELECT * FROM {$tables[$__TABLE__]} {$WHERE_LIST} ORDER BY ano DESC, mes DESC $navbar->limit");
?>

<div class="alert alert-success"></div>

<a href="https://www.ibge.gov.br/explica/inflacao.php" target="_blank" class="btn btn-primary btn-sm">Consultar IPCA IBGE</a>

<div class="table-responsive mt20 <?php echo $table_config['size_medium'] ? 'table-size-md' : ''; ?> ">
	<table class="table table-striped table-hover">
		<thead>
			<tr>
				<?php if( $table_config['show_check_delete'] ) table_th_check(); ?>

				<th>Mês</th>
				<th>Ano</th>
				<th>Percentual</th>
				<th data-sorter="false" class="text-center">Aplicado</th>
				<th data-sorter="false" class="actions text-center">Ações</th>
			</tr>
		</thead>
		<tbody>
		<?php foreach($query as $rs) { ?>
			<tr id="<?php echo $rs->id; ?>">
				<?php if( $table_config['show_check_delete'] ) table_td_check($rs->id); ?>

				<td class="locked"><?php echo $rs->mes ? get_mes($rs->mes) : '-'; ?></td>

				<td class="locked"><?php echo $rs->ano ? (int) $rs->ano : '-'; ?></td>

				<td class="locked"><?php echo $rs->percentual; ?>%</td>

				<td class="locked text-center">
					<?php if (!empty($rs->aplicado)): ?>
                        <span class="label label-success"><i class="fa fa-check"></i></span>
					<?php else: ?>
						<span class="color-d-gray">—</span>
					<?php endif; ?>
				</td>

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
	echo ($query != '' && $navbar->num_pages>1 ) ? $navbar->display_pages() : '';
} else {
?>

	<div class="alert alert-warning show">
		<strong>Nenhum registro existente</strong>
	</div>

<?php 
	} 
get_footer_gestor();
