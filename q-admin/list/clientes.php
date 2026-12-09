<?php 
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;
require APP_CLASS . 'Class.paginacao-admin.php';
require_once GESTOR_CLASS . 'formFilter.php';


/*
|--------------------------------------------------------------------------
| CONFIG TABLE
|--------------------------------------------------------------------------
|
*/

$table_config = [
    'show_check_delete'  => false,
    'show_status_switch' => true,
    'size_medium' 		 => false,
	'show_add_button' 	 => false,
];

/* ---------------------------------------------------------------------- */



get_header_gestor();
get_barra_header();


include GESTOR_INCLUDES . 'list-controls.php';


$filter = new FormFilter();
$filter->addTextField('nome', 'Nome', $_GET['nome'] ?? '')
		->addTextField('email', 'E-mail', $_GET['email'] ?? '')
        ->addSelectField('status', 'Status', 'get_status', $_GET['status'] ?? '');

echo $filter->render();


if ( $count > 0 )
{
	# PAGINATION
	$navbar = new Paginator;
	$navbar->items_total = $count;
	$navbar->mid_range = 9;
	$navbar->items_per_page = $items_page;
	$navbar->paginate();

	$query = $db->get_results("SELECT * FROM {$tables[$__TABLE__]} WHERE 1=1 {$WHERE_LIST} ORDER BY criado DESC $navbar->limit");
?>

<div class="table-responsive <?php echo $table_config['size_medium'] ? 'table-size-md' : ''; ?> ">
	<table class="table table-striped table-hover" data-table="<?=$__TABLE__?>">
		<thead>
			<tr>
				<?php if( $table_config['show_check_delete'] ) table_th_check(); ?>

				<th>Nome</th>
				<th>E-mail</th>
				<th data-sorter="false">Cadastrado em</th>
				<th data-sorter="false">Status</th>

				<th class="text-center" data-sorter="false">Ações</th>
			</tr>
		</thead>
		<tbody>
		<?php foreach($query as $rs) { ?>
			<tr>
				<?php if( $table_config['show_check_delete'] ) table_td_check($rs->id); ?>

				<td><?php echo $rs->nome; ?></td>
				<td><?php echo $rs->email; ?></td>
				<td><?php echo data($rs->criado); ?></td>

				<?php echo table_td_status($table_config, $rs); ?>

				<td class="text-center">
					<?php btn_edit($rs->id); ?>
					<?php //btn_delete($rs->id); ?>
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