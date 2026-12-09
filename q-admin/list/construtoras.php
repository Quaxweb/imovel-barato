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



get_header_gestor();
get_barra_header();


include GESTOR_INCLUDES . 'list-controls.php';


$filter = new FormFilter();

$filter->addTextField('nome_fantasia', 'Nome Fantasia', $_GET['nome_fantasia'] ?? '', 'col-md-2')
		->addTextField('razao_social', 'Razão Social', $_GET['razao_social'] ?? '', 'col-md-2')
		// ->addTextField('nome', 'Responsável', $_GET['nome'] ?? '', 'col-md-2')
		->addSelectField('id_plano', 'Plano', 'getPlanosAnunciosOptions', $_GET['id_plano'] ?? '')
		->addSelectField('situacao_conteudo', 'Situação do conteúdo', 'getSituacaoConteudoConstrutoraOptions', $_GET['situacao_conteudo'] ?? '', 'col-md-3')
		->addSelectField('destaques', 'Destaques', 'get_sn', $_GET['destaques'] ?? '')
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
			c.id, 
			c.razao_social, 
			c.nome_fantasia, 
			c.email, 
			c.id_plano,
			c.qtd_anuncios_destaques,
			p.titulo AS plano_nome,
			c.criado, 
			c.status,
			COUNT(e.id) AS total_empreendimentos,
			COALESCE(c.qtd_anuncios_destaques, 0) AS total_destaques,
			(SELECT COUNT(i.id) FROM {$tables['IMOVEIS']} i
			 WHERE i.id_empreendimento IN (SELECT id FROM {$tables['EMPREENDIMENTOS']} WHERE id_construtora = c.id)) AS total_anuncios,
			MAX(CASE WHEN c.status = 0 OR (1 = 1 " . getConstrutorasConteudoDesativadoWhere() . ") THEN 1 ELSE 0 END) AS conteudo_desativado,
			MAX(CASE WHEN 1 = 1 " . getConstrutorasPeriodoGratuitoProximoWhere() . " THEN 1 ELSE 0 END) AS periodo_gratuito_proximo
		FROM {$tables[$__TABLE__]} c
		LEFT JOIN {$tables['PLANOS_ANUNCIOS']} p ON p.id = c.id_plano
		LEFT JOIN {$tables['EMPREENDIMENTOS']} e ON e.id_construtora = c.id
		WHERE 1=1 {$WHERE_LIST}
		GROUP BY c.id
		ORDER BY c.criado DESC 
		$navbar->limit
	");
?>



<div class="table-responsive <?php echo $table_config['size_medium'] ? 'table-size-md' : ''; ?> ">
	<style>
		.table > tbody > tr.construtora-row--desativada > td,
		.table > tbody > tr.construtora-row--desativada > th {
			background-color: #f8d7da;
			border-top: 1px solid #ff2c50;
			border-bottom: 1px solid #ff2c50;
		}

		.table > tbody > tr.construtora-row--fundador-proximo > td,
		.table > tbody > tr.construtora-row--fundador-proximo > th {
			background-color: #ffedda;
			border-top: 1px solid #f39c12;
			border-bottom: 1px solid #f39c12;
		}

		.theme-dark .table > tbody > tr.construtora-row--desativada > td,
		.theme-dark .table > tbody > tr.construtora-row--desativada > th {
			background-color: #301420;
			border-top-color: #ff2c50;
			border-bottom-color: #ff2c50;
		}

		.theme-dark .table > tbody > tr.construtora-row--fundador-proximo > td,
		.theme-dark .table > tbody > tr.construtora-row--fundador-proximo > th {
			background-color: #2d2410;
			border-top-color: #f39c12;
			border-bottom-color: #f39c12;
		}
	</style>
	<table class="table table-striped table-hover" data-table="<?=$__TABLE__?>">
		<thead>
			<tr>
				<?php if( $table_config['show_check_delete'] ) table_th_check(); ?>
				
				<th data-sorter="false">ID</th>
				<th data-sorter="false">Nome Fantasia</th>
				<th data-sorter="false">Razão Social</th>
				<th data-sorter="false">E-mail</th>
				<th data-sorter="false" class="text-center">Emp.</th>
				<th data-sorter="false" class="text-center">Plantas</th>
				<th data-sorter="false" class="text-center">Destaques</th>
				<th data-sorter="false">Plano</th>
				<th data-sorter="false">Cadastrado em</th>
				<th data-sorter="false">Status</th>

				<th class="text-center" data-sorter="false">Ações</th>
			</tr>
		</thead>
		<tbody>
		<?php foreach($query as $rs) { ?>
			<?php
				$classeLinha = (int) ($rs->conteudo_desativado ?? 0) === 1
					? 'construtora-row--desativada'
					: ((int) ($rs->periodo_gratuito_proximo ?? 0) === 1 ? 'construtora-row--fundador-proximo' : '');
			?>
			<tr class="<?= e($classeLinha); ?>">
				<?php if( $table_config['show_check_delete'] ) table_td_check($rs->id); ?>
				
				<td><?php echo $rs->id; ?></td>
				<td><?php echo $rs->nome_fantasia; ?></td>
				<td><small><?php echo $rs->razao_social; ?></small></td>
				<td><?php echo $rs->email; ?></td>
				
				<td class="text-center">
					<span class="badge <?= $rs->total_empreendimentos == 0 ? 'badge-light' : ''; ?>"><?php echo $rs->total_empreendimentos; ?></span>
				</td>
				
				<td class="text-center">
					<span class="badge <?= $rs->total_anuncios == 0 ? 'badge-light' : ''; ?>"><?php echo $rs->total_anuncios; ?></span>
				</td>

				<td class="text-center">
					<?php if ((int) $rs->total_destaques > 0) : ?>
						<span class="label label-success"><?php echo (int) $rs->total_destaques; ?></span>
					<?php else : ?>
						<span class="badge badge-light">0</span>
					<?php endif; ?>
				</td>

				<td>
					<?php if (!empty($rs->plano_nome)): ?>
						<span class="badge-plano badge-plano-<?= (int)$rs->id_plano ?>"><?= e($rs->plano_nome) ?></span>
					<?php else: ?>
						<span class="text-muted">Sem plano</span>
					<?php endif; ?>
				</td>
				
				<td><small><?php echo data($rs->criado); ?></small></td>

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