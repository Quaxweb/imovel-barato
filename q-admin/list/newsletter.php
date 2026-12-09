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
    'show_status_switch' => false,
    'size_medium' 		 => false,
	'show_add_button'    => false,
];

/* ---------------------------------------------------------------------- */


get_header_gestor();
get_barra_header();

include GESTOR_INCLUDES . 'list-controls.php';
?>

<div class="alert alert-success"></div>

<?php
if ($count>0)
{
	# PAGINATION
	$navbar = new Paginator;
	$navbar->items_total = $count;
	$navbar->mid_range = 9;
	$navbar->items_per_page = $items_page;
	$navbar->paginate();

	$query = $db->get_results("SELECT * FROM ".$tables[$__TABLE__]." ORDER BY criado DESC $navbar->limit");
?>



<div class="table-responsive <?php echo $table_config['size_medium'] ? 'table-size-md' : ''; ?> ">
	<table class="table table-striped table-hover" data-table="<?=$__TABLE__?>">
		<thead>
			<tr>
				<?php if( $table_config['show_check_delete'] ) table_th_check(); ?>

				<th data-sorter="false">Nome</th>
				<th data-sorter="false">E-mail</th>
				<th data-sorter="false">Telefone</th>
				<th data-sorter="false">Cidade</th>
				<th data-sorter="false">Opção</th>
				<th data-sorter="false">Data</th>
				<th class="actions text-center" data-sorter="false">Ações</th>
			</tr>
		</thead>
		<tbody>
		<?php foreach($query as $rs) { ?>
			<tr id="<?php echo $rs->id; ?>" class="ui-state-default">
				<?php if( $table_config['show_check_delete'] ) table_td_check($rs->id); ?>
				<td class="locked"><?php echo $rs->titulo; ?></td>
				<td class="locked"><?php echo $rs->email; ?></td>
				<td class="locked"><?php echo $rs->telefone; ?></td>
				<td class="locked"><?php echo $rs->cidade; ?></td>
				<td class="locked"><?php echo $rs->valor; ?></td>
				<td class="locked"><?php echo data($rs->criado); ?></td>

				<td class="locked text-center">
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