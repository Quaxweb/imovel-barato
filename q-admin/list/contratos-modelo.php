<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;
require APP_CLASS . 'Class.paginacao-admin.php';


/*
|--------------------------------------------------------------------------
| CONFIG TABLE
|--------------------------------------------------------------------------
*/

$table_config = [
	'show_check_delete'  => false,
	'show_status_switch' => false,
	'show_add_button'    => false,
	'size_medium'        => true,
];


get_header_gestor();
get_barra_header();

include GESTOR_INCLUDES . 'list-controls.php';
?>

<div class="alert alert-success"></div>

<?php if ($count > 0) : ?>
<?php
$navbar = new Paginator;
$navbar->items_total = $count;
$navbar->mid_range = 9;
$navbar->items_per_page = $items_page;
$navbar->paginate();

$query = $db->get_results("SELECT * FROM {$tables[$__TABLE__]} ORDER BY criado DESC $navbar->limit");
?>

<div class="table-responsive <?php echo $table_config['size_medium'] ? 'table-size-md' : ''; ?> ">
	<table class="table table-striped table-hover" data-table="<?=$__TABLE__?>">
		<thead>
			<tr>
				<th data-sorter="false">ID</th>
				<th data-sorter="false">Título</th>
				<th data-sorter="false">Status</th>
				<th data-sorter="false">Cadastrado</th>
				<th class="actions text-center" data-sorter="false">Ações</th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ($query as $rs) : ?>
			<tr id="<?php echo $rs->id; ?>" class="ui-state-default">
				<td class="locked"><?php echo e($rs->id); ?></td>
				<td class="locked"><?php echo e($rs->titulo); ?></td>
				<?php echo table_td_status($table_config, $rs); ?>
				<td class="locked"><?php echo !empty($rs->criado) ? data($rs->criado) : '-'; ?></td>
				<td class="locked text-center">
					<?php btn_edit($rs->id); ?>
					<?php // btn_delete($rs->id); ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>

<?php
echo ($query != '' && $navbar->num_pages > 1) ? $navbar->display_pages() : '';
else :
?>

	<div class="alert alert-warning show">
		<strong>Nenhum registro existente</strong>
	</div>

<?php endif; ?>

<?php get_footer_gestor();