<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;

add_javascript([
	'jquery.money.js',
	'form-financeiro.js'
]);

if (empty($q) || empty($q->id)) {
	header('Location: ' . HTTP_GESTOR . 'list/financeiro.php');
	exit;
}

$_header['titulo'] = 'Financeiro ' . $separador . ' ' . ($q->nome_fantasia ?? $q->razao_social ?? ($isFinanceiroCorretor ? 'Corretor' : 'Construtora'));



get_header_gestor();
get_barra_header();
?>

<form name="form" id="form" action="" method="post" enctype="multipart/form-data" role="form">
	<div id="buttons">
		<div class="pull-left">
			<?php btn_save('Salvar dados financeiros'); ?>
		</div>
		
		<div class="pull-right">
			<?php btn_back('financeiro.php'); ?>
			<a class="btn btn-sm btn-primary" href="<?= HTTP_GESTOR . ($isFinanceiroCorretor ? 'form/anunciante-contas.php?id=' : 'form/construtoras.php?id=') . (int) $q->id; ?>" target="_blank">
				Ver cadastro <?= $isFinanceiroCorretor ? 'corretor' : 'construtora'; ?> <i class="fa fa-chevron-right"></i>
			</a>
		</div>
	</div>


	<?php if (!empty($mostrarAlertaPrimeiraFatura)) : ?>
	<div class="alert alert-warning show mt20">
		<strong><i class="fa fa-exclamation-triangle"></i> Atenção: É necessário gerar a primeira fatura para a construtora</strong>
	</div>
	<?php endif; ?>


	<ul id="tab-nav" class="nav nav-tabs">
		<?php get_tab_item('1', 'Geral', $q); ?>
		<?php get_tab_item('2', 'Histórico (' . count($qHistoricoFinanceiro ?? []) . ')', $q); ?>
	</ul>

	<div class="tab-content financeiro-page">

		<div id="tab1" class="tab-pane <?=( $_GET['tab']=='' || $_GET['tab']=='1' ? 'active' : '');?> animation_bottom animated">
			<fieldset>
				<h3 class="mt0">Resumo do <?= $isFinanceiroCorretor ? 'Corretor' : 'Construtora'; ?></h3>
				
				<div class="row mt20">
					<div class="form-group col-md-3">
						<label><?= $isFinanceiroCorretor ? 'Corretor' : 'Construtora'; ?></label>
						<h4><?= e($q->nome_fantasia ?: $q->razao_social); ?></h4>
					</div>

					<div class="form-group col-md-3">
						<label>E-mail Financeiro</label>
						<h5><strong><?= e($q->email_cobranca ?: $q->email ?: '-'); ?></strong></h5>
					</div>

					<div class="form-group col-md-2">
						<label>Plano</label>
						<h4><?= e($qPlanoFinanceiro->titulo ?? $referenciaPlano); ?> <small>/ <?= $financeiroValorPlano > 0 ? 'R$ ' . moeda($financeiroValorPlano, 2) : '-'; ?></small></h4>
					</div>

					<div class="form-group col-md-2">
						<label>Contrato Gerado</label><br>
						<div class="mt5 label <?= $contratoFoiGerado ? 'label-success' : 'label-warning'; ?>"><?= $contratoFoiGerado ? 'Sim' : 'Não'; ?></div>
					</div>

					<div class="form-group col-md-2">
						<label>Contrato Aceite</label><br>
						<div class="mt5 label <?= $contratoFoiAceito ? 'label-success' : 'label-warning'; ?>"><?= e($contratoAceiteTexto ?? 'Aguardando aceite'); ?></div>
					</div>
				</div>
			</fieldset>





			<fieldset>
				<h3 class="mt40">Plano</h3>

				<div class="row mt20">
					<div class="form-group col-md-3">
						<label for="id_plano">Plano de Anúncio *</label>
						<select class="form-control input-lg" id="id_plano" name="id_plano" required>
							<option value="">Selecione</option>
							<?php if ($isFinanceiroCorretor) : ?>
								<?php echo get_financeiro_planos_options(isset($_POST['id_plano']) ? $_POST['id_plano'] : ($q->id_plano ?? null), 'corretor'); ?>
							<?php else : ?>
								<?php echo getPlanosAnunciosOptions(isset($_POST['id_plano']) ? $_POST['id_plano'] : ($q->id_plano ?? null)); ?>
							<?php endif; ?>
						</select>
					</div>

					<div class="form-group col-md-2">
						<label for="dia_vencimento">Dia de Vencimento</label>
						<select class="form-control input-lg" id="dia_vencimento" name="dia_vencimento" required>
							<option value="">Selecione</option>
							<?php
							$diaVencimentoSelecionado = (string) (isset($_POST['dia_vencimento']) ? $_POST['dia_vencimento'] : ($q->dia_vencimento ?? ''));
							foreach ([1, 5, 10, 15, 20, 25] as $diaVencimento) {
								$selected = ((string) $diaVencimento === $diaVencimentoSelecionado) ? ' selected' : '';
								echo '<option value="' . $diaVencimento . '"' . $selected . '>' . $diaVencimento . '</option>';
							}
							?>
						</select>
					</div>

					<div class="form-group col-md-2 mb0">
						<?php get_input_text('qtd_anuncios_destaques', 'Quantidade de Destaques', (isset($_POST['qtd_anuncios_destaques']) ? $_POST['qtd_anuncios_destaques'] : ($q->qtd_anuncios_destaques ?? 0)), '', 'number input-lg'); ?>
						<p class="help-block"><small id="qtd-destaques-help"></small></p>
					</div>

					<div class="form-group col-md-2 mb0">
						<?php get_input_text('qtd_anuncios_destaques_bonus', 'Bônus de Destaques', (isset($_POST['qtd_anuncios_destaques_bonus']) ? $_POST['qtd_anuncios_destaques_bonus'] : ($q->qtd_anuncios_destaques_bonus ?? 0)), '', 'number input-lg'); ?>
						<p class="help-block"><small>Deduções de destaque para cobrança.</small></p>
					</div>

					<div class="form-group col-md-3 mb0">
						<?php get_input_text('qtd_empreendimentos_adicionais', 'Empreendimentos Adicionais', (isset($_POST['qtd_empreendimentos_adicionais']) ? $_POST['qtd_empreendimentos_adicionais'] : ($q->qtd_empreendimentos_adicionais ?? 0)), '', 'number input-lg'); ?>
						<p class="help-block"><small>Qtd. de adicionais para cobrança mensal.</small></p>
					</div>

					<div class="form-group col-md-2">
						<label>Destaques Ativos</label>
						<h4 class="form-control-static"><?= $qtdDestaquesAtivos > 0 ? $qtdDestaquesAtivos : '-'; ?></h4>
					</div>

					<div class="form-group col-md-2">
						<p class="help-block mt5"><small>Total de anúncios desta construtora atualmente marcados como destaque.</small></p>
					</div>
				</div>

			

				<div class="panel panel-default mt20 financeiro-total-preview" id="financeiro-total-preview"
					data-valor-destaque-unitario="<?= number_format((float) ($qConfigPrecosFinanceiro->valor_destaque_anuncio ?? 0), 2, '.', ''); ?>"
					data-valor-empreendimento-adicional-unitario="<?= number_format((float) ($qConfigPrecosFinanceiro->valor_empreendimento_adicional ?? 0), 2, '.', ''); ?>">
					<div class="panel-heading"><strong>Prévia de valor da fatura</strong></div>
					<div class="panel-body">
						<div class="row">
							<div class="col-md-3 col-sm-6">
								<label>Plano Base</label>
								<h4 class="form-control-static" id="financeiro-preview-valor-plano">R$ <?= moeda((float) ($financeiroValorPlano ?? 0), 2); ?></h4>
							</div>

							<div class="col-md-4 col-sm-6">
								<label>Destaques Cobrados</label>
								<h4 class="form-control-static" id="financeiro-preview-valor-destaques">R$ <?= moeda((float) ($valorTotalDestaques ?? 0), 2); ?></h4>

								<p class="help-block mb0 mt0">
									<small>
										<span id="financeiro-preview-qtd-destaques-cobrados"><?= (int) ($qtdDestaquesCobrados ?? 0); ?></span>
										x R$ <?= moeda((float) ($qConfigPrecosFinanceiro->valor_destaque_anuncio ?? 0), 2); ?>
									</small>
								</p>
							</div>

							<div class="col-md-3 col-sm-6">
								<label>Empreendimentos Adicionais</label>
								<h4 class="form-control-static" id="financeiro-preview-valor-empreendimentos">R$ <?= moeda((float) ($valorTotalEmpreendimentosAdicionais ?? 0), 2); ?></h4>

								<p class="help-block mb0 mt0"><small><span id="financeiro-preview-qtd-empreendimentos-adicionais"><?= (int) ($q->qtd_empreendimentos_adicionais ?? 0); ?></span> x R$ <?= moeda((float) ($qConfigPrecosFinanceiro->valor_empreendimento_adicional ?? 0), 2); ?></small></p>
							</div>

							<div class="col-md-2 col-sm-6">
								<label>Total da Fatura</label>
								<h3 class="mt10" id="financeiro-preview-total">R$ <?= moeda((float) ($valorFaturaPadrao ?? 0), 2); ?></h3>
							</div>
						</div>
					</div>
				</div>

			</fieldset>

			








			
			<?php if (!$isFinanceiroCorretor) : ?>
			<h3 class="mt40">Faturas</h3>

			<div class="row mt20 financeiro-summary-row">
				<div class="col-md-3 col-sm-6">
					<div class="financeiro-summary-card financeiro-summary-card--total">
						<div class="financeiro-summary-card__icon"><span class="fa fa-files-o"></span></div>
						<div class="financeiro-summary-card__content">
							<strong id="financeiro-total"><?= (int) ($financeiroResumo['total'] ?? 0); ?></strong>
							<small>Total de faturas</small>
						</div>
					</div>
				</div>
				<div class="col-md-3 col-sm-6">
					<div class="financeiro-summary-card financeiro-summary-card--pagas">
						<div class="financeiro-summary-card__icon"><span class="fa fa-check-circle"></span></div>
						<div class="financeiro-summary-card__content">
							<strong id="financeiro-pagas"><?= (int) ($financeiroResumo['pagas'] ?? 0); ?></strong>
							<small>Pagas</small>
						</div>
					</div>
				</div>
				<div class="col-md-3 col-sm-6">
					<div class="financeiro-summary-card financeiro-summary-card--a-vencer">
						<div class="financeiro-summary-card__icon"><span class="fa fa-clock-o"></span></div>
						<div class="financeiro-summary-card__content">
							<strong id="financeiro-a-vencer"><?= (int) ($financeiroResumo['a_vencer'] ?? 0); ?></strong>
							<small>A vencer</small>
						</div>
					</div>
				</div>
				<div class="col-md-3 col-sm-6">
					<div class="financeiro-summary-card financeiro-summary-card--vencidas">
						<div class="financeiro-summary-card__icon"><span class="fa fa-exclamation-triangle"></span></div>
						<div class="financeiro-summary-card__content">
							<strong id="financeiro-vencidas"><?= (int) ($financeiroResumo['vencidas'] ?? 0); ?></strong>
							<small>Vencidas</small>
						</div>
					</div>
				</div>
			</div>

			<div class="panel panel-default mt20 financeiro-create-fatura-box">
				<div class="panel-heading"><strong>Criar fatura</strong></div>
				<div class="panel-body">
					<div class="row">
						<div class="form-group col-md-2">
							<label for="financeiro-mes">Mês *</label>
							<select id="financeiro-mes" class="form-control input-sm">
								<?php echo get_mes($mesAtual, 'options'); ?>
							</select>
						</div>
						<div class="form-group col-md-2">
							<label for="financeiro-ano">Ano *</label>
							<select id="financeiro-ano" class="form-control input-sm">
								<?php for ($ano = $anoAtual - 1; $ano <= $anoAtual + 2; $ano++) : ?>
									<option value="<?= (int) $ano; ?>" <?= $ano === $anoAtual ? 'selected' : ''; ?>><?= (int) $ano; ?></option>
								<?php endfor; ?>
							</select>
						</div>
						<div class="form-group col-md-3">
								<?php get_input_text_currency('financeiro-valor', 'Valor', $valorFaturaPadrao, 'required', null, 'R$ 0,00'); ?>
						</div>
						<div class="form-group col-md-5">
							<?php get_input_text('financeiro-link-pagamento', 'Link de pagamento *', '', null, null, 'https://...'); ?>
						</div>
					</div>


					<div class="row">
						<div class="form-group col-md-6 mb0">				
							<p class="help-block">O vencimento será calculado automaticamente para o último dia do mês selecionado.</p>
						</div>

						<div class="form-group col-md-6 mb0">
							<div class="text-right">
								<button type="button" class="btn btn-success" id="btn-financeiro-criar-fatura"><span class="fa fa-plus"></span> Criar fatura</button>
							</div>
						</div>
					</div>

				</div>
			</div>


			<div class="table-responsive mt40 list-faturas-box">
				<table class="table table-striped table-hover" data-table="CONSTRUTORAS_FATURAS">
					<thead>
						<tr>
							<th data-sorter="false">Mês / Ano</th>
							<th data-sorter="false">Valor</th>
							<th data-sorter="false">Vencimento</th>
							<th data-sorter="false">Status</th>
							<th data-sorter="false">Link</th>
							<th data-sorter="false" class="text-center">Ações</th>
							<th data-sorter="false" class="text-center">Excluir</th>
						</tr>
					</thead>
					<tbody id="financeiro-faturas-tbody">
						<?php if (!empty($qFaturas)) : ?>
							<?php foreach ((array) $qFaturas as $fatura) : ?>
								<?php echo render_financeiro_fatura_row($fatura, $financeiroId); ?>
							<?php endforeach; ?>
						<?php else : ?>
							<tr data-empty-row>
								<td colspan="7" class="text-center">Nenhuma fatura cadastrada.</td>
							</tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
			<?php endif; ?>
		</div>










		<div id="tab2" class="tab-pane <?=($_GET['tab']=='2'?'active':'');?> animation_bottom animated">
			<h3><i class="fa fa-history"></i> Histórico financeiro</h3>
			<div class="construtora-historico mt20">
				<div class="construtora-historico-board">
					<?php render_construtora_historico_timeline($qHistoricoFinanceiro ?? []); ?>
				</div>
			</div>
		</div>


		
	</div>

	<input type="hidden" name="id" id="id" value="<?php echo $financeiroId; ?>" />
	<input type="hidden" name="action" value="alterar" />
	<input type="hidden" name="tipo" id="tipo" value="<?= e($isFinanceiroCorretor ? 'corretor' : 'construtora'); ?>" />
	<input type="hidden" name="tabela" id="tabela" value="CONSTRUTORAS" />
</form>

<?php get_footer_gestor(); ?>