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
    'show_check_delete'  => false,
    'show_status_switch' => true,
    'size_medium' 		 => false,
];

/* ---------------------------------------------------------------------- */


// add_javascript(["script.order.js"]);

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

	$query = $db->get_results("SELECT * FROM {$tables[$__TABLE__]} ORDER BY valor ASC $navbar->limit");
?>



<div class="table-responsive <?php echo $table_config['size_medium'] ? 'table-size-md' : ''; ?> ">
	<table class="table table-striped table-hover" data-table="<?=$__TABLE__?>">
		<thead>
			<tr>
				<?php if( $table_config['show_check_delete'] ) table_th_check(); ?>

				<th data-sorter="false" class="text-center" style="width:34px;"></th>
				<th data-sorter="false">Título</th>
				<th data-sorter="false">Tipo</th>
				<th data-sorter="false" class="text-center">Qtd. Empreendimentos</th>
				<th data-sorter="false" class="text-center">Limites Corretor</th>
				<th data-sorter="false" class="text-center">Permitir Destaques</th>
				<th data-sorter="false" class="text-center">Mais Escolhido</th>
				<th data-sorter="false">Valor</th>
				<th data-sorter="false">Valor Promocional</th>
				<th data-sorter="false">Status</th>

				<th class="actions text-center" data-sorter="false">Ações</th>
				<!-- <th class="order text-center"   data-sorter="false">Ordenar</th> -->
			</tr>
		</thead>

		<tbody>
		<?php foreach($query as $rs) { ?>
			<tr id="<?php echo $rs->id; ?>" class="ui-state-default">
				<?php if( $table_config['show_check_delete'] ) table_td_check($rs->id); ?>

				<td class="locked text-center">
					<span class="plano-cor-dot badge-plano-<?php echo (int) $rs->id; ?>" title="Cor do plano"></span>
				</td>
				<td class="locked"><?php echo $rs->titulo; ?></td>
				<td class="locked"><?php echo ($rs->tipo_plano ?? 'construtora') === 'corretor' ? 'Corretor' : 'Construtora'; ?></td>
				<td class="locked text-center lead"><strong><?php echo $rs->qtd_empreendimentos; ?></strong></td>
				<td class="locked text-center">
					<?php if (($rs->tipo_plano ?? 'construtora') === 'corretor') { ?>
						<strong><?php echo (int) ($rs->qtd_construtoras ?? 0); ?></strong> construtoras /
						<strong><?php echo (int) ($rs->qtd_destaques_total ?? 0); ?></strong> destaques
					<?php } else { ?>
						-
					<?php } ?>
				</td>
				<td class="locked text-center plano-destaque-flag"><strong><?php echo $rs->permitir_destaques ? '<i class="fa fa-check"></i> Sim' : '<i class="fa fa-times"></i> Não'; ?></strong></td>
				<td class="locked text-center plano-destaque-flag"><strong><?php echo $rs->mais_escolhido ? '<i class="fa fa-check"></i> Sim' : '<i class="fa fa-times"></i> Não'; ?></strong></td>
				<td class="locked"><strong>R$ <?php echo moeda($rs->valor, 2); ?></strong></td>
				<td class="locked"><strong>R$ <?php echo moeda($rs->valor_promocional, 2); ?></strong></td>

				<?php echo table_td_status($table_config, $rs); ?>

				<td class="locked text-center">
					<?php btn_edit($rs->id); ?>
					<?php //btn_delete($rs->id); ?>
				</td>
				<?php //btn_sort(); ?>
			</tr>
		<?php } ?>
		</tbody>
	</table>

</div>


<h3 class="mt40">Valores configurados</h3>

<div class="well mt20">
	<p class="mb5"><strong>Destaque de anúncio:</strong> R$ <?= moeda((float) ($qConfigPrecos->valor_destaque_anuncio ?? 0), 2); ?></p>
	<p class="mb0"><strong>Empreendimento adicional:</strong> R$ <?= moeda((float) ($qConfigPrecos->valor_empreendimento_adicional ?? 0), 2); ?></p>

	<div class="mt20">
		<a href="<?= HTTP_GESTOR . 'form/configuracoes.php?tab=6'; ?>" class="btn btn-sm btn-primary">
			<i class="fa fa-cog"></i> Gerenciar valores
		</a>
	</div>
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