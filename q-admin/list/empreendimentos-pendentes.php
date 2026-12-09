<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;
require APP_CLASS . 'Class.paginacao-admin.php';
require_once GESTOR_CLASS . 'formFilter.php';

$table_config = [
	'show_check_delete'  => false,
	'show_status_switch' => false,
	'size_medium'        => false,
    'show_add_button'    => false,
];

get_header_gestor();
get_barra_header();


include GESTOR_INCLUDES . 'list-controls.php';


$filter = new FormFilter();
$filter->addTextField('titulo', 'Empreendimento', $_GET['titulo'] ?? '', 'col-md-3')
		->addSelectField('id_construtora', 'Construtora', 'getConstrutorasOptions', $_GET['id_construtora'] ?? '')
		->addSelectField('status', 'Status', 'get_status', $_GET['status'] ?? '');

echo $filter->render();


if ($count>0)
{
	# PAGINATION
	$navbar = new Paginator;
	$navbar->items_total = $count;
	$navbar->mid_range = 9;
	$navbar->items_per_page = $items_page;
	$navbar->paginate();

	$query = $db->get_results("
		SELECT
			e.*, 
			c.nome_fantasia AS construtora_nome,
			(SELECT COUNT(*) FROM {$tables['IMOVEIS']} i WHERE i.id_empreendimento = e.id) AS total_plantas
		FROM {$tables[$__TABLE__]} e
		LEFT JOIN {$tables['CONSTRUTORAS']} c ON c.id = e.id_construtora
		WHERE 1=1 {$WHERE_LIST}
		ORDER BY e.campos_alterados_em DESC, e.id DESC
		$navbar->limit
	");
?>

<div class="alert alert-success"></div>

<div class="table-responsive">
	<table class="table table-striped table-hover" data-table="<?=$__TABLE__?>">
		<thead>
			<tr>
				<th data-sorter="false">Título</th>
				<th data-sorter="false">Construtora</th>
				<th data-sorter="false">Categoria</th>
				<th data-sorter="false">Estágio da Obra</th>
				<th data-sorter="false">Cidade</th>
				<th data-sorter="false">Bairro</th>
				<th data-sorter="false" class="text-center">Plantas</th>
				<th data-sorter="false">Status</th>
				<th class="actions text-center" data-sorter="false">Ações</th>
			</tr>
		</thead>
		<tbody>
		<?php foreach($query as $rs) { ?>
			<tr id="<?php echo $rs->id; ?>" class="ui-state-default">
				<td>
					<a class="thumb-imovel-link" href="<?= e(HTTP_GESTOR . 'form/construtoras-empreendimentos.php?id_pai=' . $rs->id_construtora . '&id=' . $rs->id . '&tab=4'); ?>" title="Editar">
						<strong><?php echo $rs->titulo; ?></strong>
					</a>
				</td>
				<td><?php echo $rs->construtora_nome; ?></td>
				<td><?=getImovelCategoria($rs->categoria); ?></td>
				<td><?=getImovelEstagioObra($rs->estagio_obra); ?></td>
				<td><?=get_cidade_nome($rs->cidade); ?></td>
				<td><?=$rs->bairro; ?></td>
				<td class="text-center">
					<span class="badge <?= (int) $rs->total_plantas === 0 ? 'badge-light' : ''; ?>"><?php echo (int) $rs->total_plantas; ?></span>
				</td>
				<td><?php echo get_status($rs->status); ?></td>
				<td class="locked text-center">
					<?php btn_edit($rs->id, 'construtoras-empreendimentos.php?id_pai='.$rs->id_construtora.'&tab=4'); ?>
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