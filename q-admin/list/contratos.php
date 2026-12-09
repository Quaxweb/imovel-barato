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
$filter->addTextField('nome_fantasia', 'Cliente', $_GET['nome_fantasia'] ?? '', 'col-md-2')
	->addSelectField('contrato_gerado', 'Contrato Gerado', 'get_contratos_sim_nao_options', $_GET['contrato_gerado'] ?? '', 'col-md-2')
	->addSelectField('contrato_aprovado', 'Contrato Aprovado', 'get_contratos_sim_nao_options', $_GET['contrato_aprovado'] ?? '', 'col-md-2')
	->addSelectField('contrato_aceite', 'Contrato Aceite', 'get_contratos_sim_nao_options', $_GET['contrato_aceite'] ?? '', 'col-md-2');

// ->addTextField('razao_social', 'Razão Social', $_GET['razao_social'] ?? '', 'col-md-3')

echo $filter->render();

if ($count > 0) {
	$navbar = new Paginator;
	$navbar->items_total = $count;
	$navbar->mid_range = 9;
	$navbar->items_per_page = $items_page;
	$navbar->paginate();

	$query = $db->get_results("
		SELECT
			ct.id,
			ct.nome_fantasia,
			ct.razao_social,
			ct.id_plano,
			ct.plano_titulo,
			ct.tipo_contratante,
			COALESCE((SELECT COUNT(cc.id) FROM {$tables['CONSTRUTORAS_CONTRATOS']} cc WHERE {$contratoRelacionamentoSql}), 0) AS total_contratos,
			COALESCE((
				SELECT IF(IFNULL(cc.aprovado, 0) = 1, 1, 0)
				FROM {$tables['CONSTRUTORAS_CONTRATOS']} cc
				WHERE {$contratoRelacionamentoSql}
				ORDER BY cc.id DESC
				LIMIT 1
			), 0) AS contrato_aprovado_ultimo,
			COALESCE((
				SELECT
					CASE
						WHEN ((cc.assinado = 1) OR (cc.assinado_em IS NOT NULL AND cc.assinado_em <> '0000-00-00 00:00:00')) THEN 1
						ELSE 0
					END
				FROM {$tables['CONSTRUTORAS_CONTRATOS']} cc
				WHERE {$contratoRelacionamentoSql}
				  AND IFNULL(cc.aprovado, 0) = 1
				ORDER BY cc.id DESC
				LIMIT 1
			), 0) AS contrato_aceite_ultimo_aprovado
		FROM {$contratantesSql}
		WHERE 1=1 {$WHERE_LIST}
		ORDER BY ct.criado DESC
		$navbar->limit
	");
	?>

	<div class="table-responsive <?php echo $table_config['size_medium'] ? 'table-size-md' : ''; ?> ">
		<table class="table table-striped table-hover" data-table="contratos-construtoras">
			<thead>
				<tr>
					<th data-sorter="false">ID</th>
					<th data-sorter="false">Cliente</th>
					<th data-sorter="false">Plano</th>
					<!-- <th data-sorter="false">Razão Social</th> -->
					<th data-sorter="false" class="text-center">Contrato Gerado</th>
					<th data-sorter="false" class="text-center">Contrato Aprovado</th>
					<th data-sorter="false" class="text-center">Contrato Aceite</th>
					<th data-sorter="false" class="text-center">Ações</th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ($query as $rs) { ?>
				<tr>
					<td><?php echo (int) $rs->id; ?></td>
					<td>
						<strong><?php echo e($rs->nome_fantasia); ?></strong><br>
						<small class="text-muted"><?php echo $rs->tipo_contratante === 'corretor' ? 'Corretor' : 'Construtora'; ?></small>
					</td>
					<td>
						<?php if (!empty($rs->plano_titulo)) : ?>
							<span class="mr5 badge-plano badge-plano-<?= (int) $rs->id_plano ?>"><?= e($rs->plano_titulo); ?></span>
						<?php else : ?>
							<span class="text-muted">Sem plano</span>
						<?php endif; ?>
					</td>
					<!-- <td><small><?php echo e($rs->razao_social); ?></small></td> -->
					<td class="text-center">
						<?php if ((int) $rs->total_contratos > 0) : ?>
							<span class="label label-success"><i class="fa fa-check"></i></span>
						<?php else : ?>
							<span class="label label-danger">Não</span>
						<?php endif; ?>
					</td>
					<td class="text-center">
						<?php if ((int) ($rs->contrato_aprovado_ultimo ?? 0) === 1) : ?>
							<span class="label label-success"><i class="fa fa-check"></i></span>
						<?php else : ?>
							<span class="label label-danger">Não</span>
						<?php endif; ?>
					</td>
					<td class="text-center">
						<?php if ((int) ($rs->contrato_aceite_ultimo_aprovado ?? 0) === 1) : ?>
							<span class="label label-success"><i class="fa fa-check"></i></span>
						<?php else : ?>
							<span class="label label-danger">Não</span>
						<?php endif; ?>
					</td>
					<td class="text-center">
						<?php
						$urlGerenciarContrato = $rs->tipo_contratante === 'corretor'
							? HTTP_GESTOR . 'form/contratos.php?tipo=corretor&id_conta=' . (int) $rs->id
							: HTTP_GESTOR . 'form/contratos.php?id=' . (int) $rs->id;
						?>
						<a class="btn btn-sm btn-primary is-opacityless" href="<?= $urlGerenciarContrato; ?>" title="Ver contrato">
							<i class="fa fa-file-text-o"></i> Gerenciar
						</a>
					</td>
				</tr>
			<?php } ?>
			</tbody>
		</table>
	</div>

	<?php
	echo ($query != '' && $navbar->num_pages > 1) ? $navbar->display_pages() : '';
} else {
	?>
	<div class="alert alert-warning show">
		<strong>Nenhum registro existente</strong>
	</div>
	<?php
}
get_footer_gestor();
