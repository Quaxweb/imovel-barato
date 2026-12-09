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
	->addSelectField('id_construtora', 'Construtora', 'getImoveisConstrutorasOptions', $_GET['id_construtora'] ?? '', 'col-md-3')
    ->addSelectField('categoria', 'Categoria', 'getImovelCategoriasOptions', $_GET['categoria'] ?? '')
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

	$query = $db->get_results("
		SELECT 
			i.id,
			i.id_empreendimento,
			i.titulo,
			i.imagem_capa,
			i.status,
			i.planta_tipo,
			i.carac_metragem,
			i.preco,
			e.titulo AS empreendimento_titulo,
			e.cidade,
			e.bairro,
			COALESCE(cco.nome, c.nome_fantasia) AS construtora_nome
		FROM {$tables[$__TABLE__]} i
		LEFT JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
		LEFT JOIN {$tables['CONSTRUTORAS']} c ON c.id = e.id_construtora
		LEFT JOIN {$tables['CORRETORES_CONSTRUTORAS']} cco ON cco.id = e.id_construtora_corretor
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
				<th data-sorter="false">Planta</th>
				<th data-sorter="false">Tipo</th>
				<th data-sorter="false">Metragem</th>
				<th data-sorter="false">Valor</th>
				<th data-sorter="true">Empreendimento / Construtora</th>
				<!-- <th data-sorter="false">Construtora</th> -->
				<th data-sorter="false">Bairro / Cidade</th>
				<th data-sorter="false">Status</th>

				<th class="actions text-center" data-sorter="false">Ações</th>
				<!-- <th class="order text-center" data-sorter="false">Ordenar</th> -->
			</tr>
		</thead>
		<tbody>
		<?php foreach($query as $rs) { ?>
			<tr id="<?php echo $rs->id; ?>" class="ui-state-default">
                <?php if( $table_config['show_check_delete'] ) table_td_check($rs->id); ?>

				<?php
				$thumbArquivo = '';
				$separator = (strpos(SELF_PAG, '?') !== false) ? '&' : '?';
				$editUrl = HTTP_GESTOR . 'form/' . SELF_PAG . $separator . 'id=' . $rs->id;
				if (!empty($rs->id_empreendimento)) {
					$thumbArquivo = getImovelImagens((int) $rs->id_empreendimento, 1, (int) $rs->id);
				}
				?>

				<td class="locked"><?php echo $rs->id; ?></td>
				<td>
					<a class="thumb-imovel-link d-flex align-items-center gap-2" href="<?= e($editUrl); ?>" title="Editar">
						<?php if (!empty($thumbArquivo)) : ?>
							<img class="thumb-imovel" src="<?= e(HTTP_UPLOADS_IMOVEIS . 'sm-' . $thumbArquivo); ?>" alt="<?= e($rs->titulo); ?>">
						<?php endif; ?>
						<strong><?php echo $rs->titulo; ?></strong>
					</a>
				</td>
				<td class="locked"><small><?php echo $rs->planta_tipo; ?></small></td>
				<td class="locked"><small><?php echo $rs->carac_metragem !== null && $rs->carac_metragem !== '' ? e($rs->carac_metragem) . ' m²' : '-'; ?></small></td>
				<td class="locked"><small><?php echo !empty($rs->preco) ? 'R$ ' . number_format((float) $rs->preco, 0, ',', '.') : '-'; ?></small></td>				<td class="locked"><small>				<?php echo e($rs->empreendimento_titulo); ?> / <?php echo e(mb_strlen((string) $rs->construtora_nome) > 12 ? mb_substr($rs->construtora_nome, 0, 12) . '...' : $rs->construtora_nome); ?></small></td>
				<!-- <td class="locked"><small><?php echo $rs->construtora_nome; ?></small></td> -->
								<td class="locked"><?php echo e($rs->bairro); ?> / <?php echo e(get_cidade_nome($rs->cidade)); ?></td>

                <?php echo table_td_status($table_config, $rs); ?>

				<td class="locked text-center">
					<?php btn_edit($rs->id); ?>
					<a class="btn unlocked" href="<?= e(HTTP_GESTOR . 'form/' . SELF_PAG . '?clonar=' . (int) $rs->id); ?>" title="Clonar" aria-label="Clonar"><i class="fa fa-copy"></i></a>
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