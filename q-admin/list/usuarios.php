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
    'size_medium' 		 => false,
];

/* ---------------------------------------------------------------------- */


get_header_gestor();
get_barra_header();

include GESTOR_INCLUDES . 'list-controls.php';
?>



<?php
if ( $count > 0 )
{
	# PAGINATION
	$navbar = new Paginator;
	$navbar->items_total = $count;
	$navbar->mid_range = 9;
	$navbar->items_per_page = $items_page;
	$navbar->paginate();

	$query = $db->get_results("SELECT * FROM ".$tables[$__TABLE__]." ORDER BY id ASC $navbar->limit");
?>

<div class="table-responsive <?php echo $table_config['size_medium'] ? 'table-size-md' : ''; ?> ">
	<table class="table table-striped table-hover" data-table="<?=$__TABLE__?>">
		<thead>
			<tr>
				<?php if( $table_config['show_check_delete'] ) table_th_check(); ?>

				<th data-sorter="false">Nome</th>
				<th data-sorter="false">Usuário</th>
				<th data-sorter="false">E-mail</th>
				<th data-sorter="false">Categoria</th>
				<th data-sorter="false">Último Acesso</th>
				<th data-sorter="false">Status</th>

				<th class="text-center" data-sorter="false">Ações</th>
			</tr>
		</thead>
		<tbody>
		<?php foreach($query as $rs) { ?>
			<tr>
				<?php if( $table_config['show_check_delete'] ) table_td_check($rs->id); ?>

				<td><?php echo $rs->nome_completo ?></td>
				<td><?php echo $rs->usuario ?></td>
				<td><?php echo $rs->email ?></td>
				<td><?php echo get_user_cat($rs->categoria, 'value'); ?></td>
				<td><?php echo get_last_acess($rs->id); ?></td>

				<?php echo table_td_status($table_config, $rs); ?>

				<td class="text-center">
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
		<strong>Nenhum usuário existente</strong>
	</div>

<?php 
	} 
get_footer_gestor();
?>