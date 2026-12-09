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
    'show_status_switch' => false,
    'size_medium' 		 => false,
];

/* ---------------------------------------------------------------------- */



// add_javascript(["script.order.js"]);

get_header_gestor();
get_barra_header();


include GESTOR_INCLUDES . 'list-controls.php';


$filter = new FormFilter();

$filter->addTextField('titulo', 'Imóvel', $_GET['titulo'] ?? '', 'col-md-2')
        ->addSelectField('id_construtora', 'Construtora', 'getConstrutorasOptions', $_GET['id_construtora'] ?? '')
        ->addSelectField('categoria', 'Categoria', 'getImovelCategoriasOptions', $_GET['categoria'] ?? '');

echo $filter->render();



if ( $count > 0 )
{
	# PAGINATION
	$navbar = new Paginator;
	$navbar->items_total = $count;
	$navbar->mid_range = 9;
	$navbar->items_per_page = $items_page;
	$navbar->paginate();

	$query = $db->get_results("
		SELECT 
			i.id,
			i.titulo,
			i.status,
			i.campos_alterados,
			COALESCE((SELECT COUNT(ip.id) FROM {$tables['IMOVEIS_IMAGENS_PENDENTES']} ip WHERE ip.id_imovel = i.id AND ip.status_aprovacao = 2), 0) AS imagens_pendentes_count,
			e.titulo AS empreendimento_titulo,
			e.categoria,
			c.nome_fantasia AS construtora_nome
		FROM {$tables[$__TABLE__]} i
		LEFT JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
		LEFT JOIN {$tables['CONSTRUTORAS']} c ON c.id = e.id_construtora
		WHERE 1=1 {$WHERE_LIST}
		ORDER BY i.id DESC
		$navbar->limit
	");
?>


<div class="alert alert-success"></div>



<div class="table-responsive <?php echo $table_config['size_medium'] ? 'table-size-md' : ''; ?> ">
	<table class="table table-striped table-hover" data-table="<?=$__TABLE__?>">
		<thead>
			<tr>
                <?php if( $table_config['show_check_delete'] ) table_th_check(); ?>

				<th data-sorter="false">ID</th>
				<th data-sorter="false">Imóvel</th>
				<th data-sorter="false">Construtora</th>
				<th data-sorter="false">Empreendimento</th>
				<th data-sorter="false">Categoria</th>
				<th data-sorter="false">Imagens</th>
				<th data-sorter="false">Status</th>

				<th class="actions text-center" data-sorter="false">Ações</th>
			</tr>
		</thead>
		<tbody>
		<?php foreach($query as $rs) { ?>
			<tr id="<?php echo $rs->id; ?>" class="ui-state-default">
                <?php if( $table_config['show_check_delete'] ) table_td_check($rs->id); ?>

				<td class="locked"><?php echo $rs->id; ?></td>
				<td class="locked"><strong><?php echo $rs->titulo; ?></strong></td>
				<td class="locked"><small><?php echo $rs->construtora_nome; ?></small></td>
				<td class="locked"><small><?php echo $rs->empreendimento_titulo; ?></small></td>
				<td class="locked"><?php echo getImovelCategoria($rs->categoria); ?></td>
				<td class="locked">
					<?php if ((int) ($rs->imagens_pendentes_count ?? 0) > 0) : ?>
						<span class="label label-warning"><?= (int) $rs->imagens_pendentes_count; ?> imagem(s)</span>
					<?php else : ?>
						<span class="label label-default">Sem pendências</span>
					<?php endif; ?>
				</td>

                <?php echo table_td_status($table_config, $rs); ?>

				<td class="locked text-center">
						<?php $tabDestino = !empty($rs->campos_alterados) ? 'imoveis.php?tab=5' : 'imoveis.php?tab=6'; ?>
						<?php btn_edit($rs->id, $tabDestino); ?>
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