<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;

add_javascript([
	'form-contratos.js',
]);

if (empty($q) || empty($q->id)) {
	header('Location: ' . HTTP_GESTOR . ($tipoContratante === 'corretor' ? 'list/anunciante-contas.php' : 'list/contratos.php'));
	exit;
}

$isCorretorContrato = ($tipoContratante ?? 'construtora') === 'corretor';
$contratoContextQuery = $isCorretorContrato
	? 'tipo=corretor&id_conta=' . (int) $q->id
	: 'id=' . (int) $q->id;
$contratoContextUrl = HTTP_GESTOR . 'form/contratos.php?' . $contratoContextQuery;

$_header['titulo'] = 'Contratos ' . $separador . ' ' . ($q->nome_fantasia ?? $q->razao_social ?? ($isCorretorContrato ? 'Corretor' : 'Construtora'));

get_header_gestor();
get_barra_header();
?>

<form name="form" id="form" action="" method="post" enctype="multipart/form-data" role="form">
	<div id="buttons">
		<div class="pull-left">
			<?php btn_back($isCorretorContrato ? 'anunciante-contas.php' : 'contratos.php'); ?>
		</div>

		<div class="pull-right">
			<a class="btn btn-sm btn-primary" href="<?= $isCorretorContrato ? HTTP_GESTOR . 'form/anunciante-contas.php?id=' . (int) $q->id : HTTP_GESTOR . 'form/construtoras.php?id=' . (int) $q->id; ?>" target="_blank">
				Ver cadastro <?= $isCorretorContrato ? 'corretor' : 'construtora'; ?> <i class="fa fa-angle-right"></i>
			</a>
		</div>
	</div>

	<ul id="tab-nav" class="nav nav-tabs">
		<?php get_tab_item('1', 'Geral', $q); ?>
		<?php get_tab_item('2', 'Histórico (' . count($qHistorico ?? []) . ')', $q); ?>
	</ul>

	<div class="tab-content financeiro-page">
		<div id="tab1" class="tab-pane <?= ($_GET['tab'] == '' || $_GET['tab'] == '1' ? 'active' : ''); ?> animation_bottom animated">
			<fieldset>
				<h3 class="mt0">Resumo <?= $isCorretorContrato ? 'do Corretor' : 'da Construtora'; ?></h3>

				<div class="row mt20">
					<div class="form-group col-md-4">
						<label><?= $isCorretorContrato ? 'Corretor' : 'Construtora'; ?></label>
						<h4><?= e($q->nome_fantasia ?: $q->razao_social); ?></h4>
					</div>

					<div class="form-group col-md-3">
						<label>Email de Login</label>
						<h4 class="form-control-static"><?= e($q->email ?: '-'); ?></h4>
					</div>

					<div class="form-group col-md-3">
						<label>Email de Cobrança</label>
						<h4 class="form-control-static"><?= e($q->email_cobranca ?: '-'); ?></h4>
					</div>
				</div>


				<div class="row">
					<div class="form-group col-md-2">
						<label>Plano</label>
						<h4 class="form-control-static"><?= e($referenciaPlano); ?></h4>
					</div>

					<div class="form-group col-md-2">
						<label>Valor do Plano</label>
						<h4 class="form-control-static"><?= $valorFaturaPadrao > 0 ? 'R$ ' . moeda($valorFaturaPadrao, 2) : '-'; ?></h4>
					</div>

					<div class="form-group col-md-2">
						<label>Qtd. Destaques</label>
						<h4 class="form-control-static"><?= (int) ($q->qtd_anuncios_destaques ?? 0); ?></h4>
					</div>

                    <div class="form-group col-md-2">
						<label>Dia Vencimento</label>
						<h4 class="form-control-static"><?= (int) ($q->dia_vencimento ?? 0) > 0 ? (int) $q->dia_vencimento : '-'; ?></h4>
					</div>
				</div>



				<div class="panel panel-default mt20 financeiro-total-preview" id="contrato-total-preview">
					<div class="panel-heading"><strong>Prévia de valor do contrato</strong></div>

					<div class="panel-body">
						<div class="row">
							<div class="col-md-2 col-sm-2">
								<label>Plano Base</label>
								<h4 class="form-control-static">R$ <?= moeda((float) ($contratoValorPlanoBase ?? 0), 2); ?></h4>
							</div>

							<div class="col-md-2 col-sm-2">
								<label>Destaques Bonificados</label>
								<h4 class="form-control-static"><?= (int) ($q->qtd_anuncios_destaques_bonus ?? 0) > 0 ? (int) $q->qtd_anuncios_destaques_bonus : '-'; ?>
								<small>( <?= (int) ($contratoQtdDestaquesCobrados ?? 0); ?> serão cobrados )</small>
                                </h4>
							</div>

                            <div class="col-md-2 col-sm-2">
								<label>Valor dos Destaques</label>
								<h4 class="form-control-static">R$ <?= moeda((float) ($contratoValorTotalDestaques ?? 0), 2); ?></h4>
							</div>

							<div class="col-md-2 col-sm-2">
								<label>Emp. Adicionais</label>
								<h4 class="form-control-static"><?= (int) ($q->qtd_empreendimentos_adicionais ?? 0) > 0 ? (int) $q->qtd_empreendimentos_adicionais : '-'; ?></h4>
							</div>

                            <div class="col-md-2 col-sm-2">
								<label>Valor dos Adicionais</label>
								<h4 class="form-control-static">R$ <?= moeda((float) ($contratoValorTotalEmpreendimentosAdicionais ?? 0), 2); ?></h4>
							</div>

							<div class="col-md-2 col-sm-2">
								<label>Total do Contrato</label>
								<h3 class="mt10">R$ <?= moeda((float) ($contratoValorTotal ?? 0), 2); ?></h3>
							</div>
						</div>

						<div class="row mt10">
							
							
							<div class="col-md-4 col-sm-6">
								<label>Resumo da Cobrança</label><br>
								<div class="mt15 label <?= ((int) ($q->qtd_anuncios_destaques_bonus ?? 0) > 0 || (int) ($q->qtd_empreendimentos_adicionais ?? 0) > 0) ? 'label-warning' : 'label-success'; ?>">
									<?= ((int) ($q->qtd_anuncios_destaques_bonus ?? 0) > 0 || (int) ($q->qtd_empreendimentos_adicionais ?? 0) > 0) ? 'Com composição adicional' : 'Sem adicionais'; ?>
								</div>
							</div>
						</div>
					</div>
				</div>
			</fieldset>







			<h3>Contratos</h3>

			<div id="buttons">
				<button type="button" class="btn btn-sm btn-warning js-gerar-contrato" data-tipo-contratante="<?= $isCorretorContrato ? 'corretor' : 'construtora'; ?>" data-id-<?= $isCorretorContrato ? 'conta' : 'construtora'; ?>="<?= (int) $q->id; ?>">
					<i class="fa fa-file-text-o"></i> Gerar Contrato
				</button>
			</div>

			<div class="table-responsive">
				<table class="table table-sort table-striped table-hover" data-table="CONSTRUTORAS_CONTRATOS">
					<thead>
						<tr>
							<th data-sorter="false">Título</th>
							<th data-sorter="false" class="text-center">Criado</th>
							<th data-sorter="false" class="text-center">Aprovado</th>
							<th data-sorter="false" class="text-center">Aceite</th>
							<th data-sorter="false" class="actions text-center" style="width: 600px;">Ações</th>
						</tr>
					</thead>
					<tbody>
					<?php if (!empty($qContratosGerados)) : ?>
						<?php foreach ($qContratosGerados as $contratoGerado) : ?>
							<tr id="<?= (int) $contratoGerado->id; ?>">
								<td><?= e($contratoGerado->titulo); ?></td>
								<td class="text-center" style="vertical-align: middle;">
									<div class="text-center">
										<span class="label label-primary">Criado</span>

										<div class="mt10" style="font-size: 11px; line-height: 1.4; color: #666;">
											<?php if (!empty($contratoGerado->cadastro_usuario)) : ?>
												<div>por <span class="construtora-historico-user"><?= e($contratoGerado->cadastro_usuario); ?></span></div>
											<?php endif; ?>
											<div><?= !empty($contratoGerado->cadastro_ip) ? e($contratoGerado->cadastro_ip) : '-'; ?></div>
											<?php if (!empty($contratoGerado->criado)) : ?>
												<div><?= data($contratoGerado->criado, DATETIME_FORMAT); ?></div>
											<?php endif; ?>
										</div>
									</div>
								</td>

								<td class="text-center" style="vertical-align: middle;">
									<?php if ((int) ($contratoGerado->aprovado ?? 0) === 1) : ?>
										<div class="text-center">
											<span class="label label-primary">Aprovado</span>

											<div class="mt10" style="font-size: 11px; line-height: 1.4; color: #666;">
												<?php if (!empty($contratoGerado->aprovacao_usuario)) : ?>
													<div>por <span class="construtora-historico-user"><?= e($contratoGerado->aprovacao_usuario); ?></span></div>
												<?php endif; ?>
												<div><?= !empty($contratoGerado->aprovacao_ip) ? e($contratoGerado->aprovacao_ip) : '-'; ?></div>
												<?php if (!empty($contratoGerado->aprovado_em)) : ?>
													<div><?= data($contratoGerado->aprovado_em, DATETIME_FORMAT); ?></div>
												<?php endif; ?>
											</div>
										</div>
									<?php else : ?>
										<span class="label label-default">Pendente</span>
									<?php endif; ?>
								</td>

								<td class="text-center" style="vertical-align: middle;">
									<?php if (!empty($contratoGerado->assinado_em)) : ?>
										<div class="text-center">
											<span class="label label-success">Aceite</span>

											<div class="mt10" style="font-size: 11px; line-height: 1.4; color: #666;">
												<?php if (!empty($contratoGerado->nome_responsavel)) : ?>
													<div>por <span class="construtora-historico-user"><?= e($contratoGerado->nome_responsavel); ?></span></div>
												<?php endif; ?>
												<div><?= !empty($contratoGerado->assinatura_ip) ? e($contratoGerado->assinatura_ip) : '-'; ?></div>
												<div><?= !empty($contratoGerado->assinado_em) ? data($contratoGerado->assinado_em, DATETIME_FORMAT) : '-'; ?></div>
											</div>
										</div>
									<?php else : ?>
										-
									<?php endif; ?>
								</td>

								<td class="text-center">
									<div class="btn-group">
										<?php if ((int) ($contratoGerado->aprovado ?? 0) !== 1 && ($categoriaUser ?? '') === 'master') : ?>
											<a class="btn btn-sm btn-xs is-opacityless btn-success js-approve-contrato" href="<?= $contratoContextUrl; ?>&id_contrato=<?= (int) $contratoGerado->id; ?>&approve_contrato=1" title="Aprovar contrato">
												<i class="fa fa-check-circle"></i> Aprovar Contrato
											</a>
										<?php endif; ?>

										<?php if (!empty($contratoGerado->arquivo_pdf)) : ?>
											<a class="btn btn-sm btn-xs is-opacityless btn-primary" href="<?= e(HTTP_UPLOADS_CONTRACTS . ltrim((string) $contratoGerado->arquivo_pdf, '/\\')); ?>" target="_blank" title="Abrir PDF do contrato">
												<i class="fa fa-file-pdf-o"></i> Ver PDF
											</a>
										<?php endif; ?>

										<?php if ((int) ($contratoGerado->aprovado ?? 0) === 1) : ?>
											<a class="btn btn-sm btn-xs is-opacityless btn-success" href="<?= e(buildConstrutoraContractAcceptanceUrl((int) $contratoGerado->id, (string) ($contratoGerado->criado ?? ''))); ?>" target="_blank" title="Ver página de aceite do contrato">
												<i class="fa fa-check-square-o"></i> Página de Aceite
											</a>
										<?php endif; ?>

										<?php if ((int) ($contratoGerado->aprovado ?? 0) === 1 && empty($contratoGerado->assinado_em)) : ?>
											<?php btn_send_contract_acceptance_link($contratoContextUrl . '&id_contrato=' . (int) $contratoGerado->id . '&send_contract_link=1'); ?>
										<?php endif; ?>

										<?php $contratoAceito = (int) ($contratoGerado->assinado ?? (!empty($contratoGerado->assinado_em) ? 1 : 0)); ?>
										<?php if ($contratoAceito !== 1 || ($categoriaUser ?? '') === 'master') : ?>
											<a class="btn btn-sm btn-xs is-opacityless deletar btn-danger" href="<?= $contratoContextUrl; ?>&id_contrato=<?= (int) $contratoGerado->id; ?>&delete_contrato=1" title="Excluir contrato">
												<i class="fa fa-trash-o"></i> Excluir Contrato
											</a>
										<?php endif; ?>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php else : ?>
						<tr>
							<td colspan="5" class="text-center">Nenhum contrato gerado para este <?= $isCorretorContrato ? 'corretor' : 'construtora'; ?>.</td>
						</tr>
					<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>





        

		<?php $ID_TAB = 2; ?>
		<div id="tab<?= $ID_TAB ?>" class="tab-pane <?= ($_GET['tab'] == $ID_TAB ? 'active' : ''); ?> animation_bottom animated">
			<h3><i class="fa fa-history"></i> Histórico</h3>

			<?php
			$historicoResumo = [
				'total' => 0,
				'cadastro' => 0,
				'plano' => 0,
				'emails' => 0,
				'contrato' => 0,
			];

			foreach (($qHistorico ?? []) as $historico) {
				$historicoResumo['total']++;
				switch ((string) ($historico->evento ?? '')) {
					case 'construtora_cadastrada':
						$historicoResumo['cadastro']++;
						break;
					case 'alteracao_plano':
						$historicoResumo['plano']++;
						break;
					case 'email_boas_vindas_enviado':
					case 'reenvio_email_boas_vindas':
						$historicoResumo['emails']++;
						break;
					case 'email_contrato_enviado':
						$historicoResumo['contrato']++;
						break;
				}
			}
			?>

			<div class="construtora-historico mt20">
				<div class="row construtora-historico-summary">
					<div class="col-md-3 col-sm-6">
						<div class="construtora-historico-summary-card is-primary">
							<span class="construtora-historico-summary-icon"><i class="fa fa-list"></i></span>
							<div>
								<strong><?= (int) $historicoResumo['total']; ?></strong>
								<small>Total de eventos</small>
							</div>
						</div>
					</div>
					<div class="col-md-3 col-sm-6">
						<div class="construtora-historico-summary-card is-success">
							<span class="construtora-historico-summary-icon"><i class="fa fa-building-o"></i></span>
							<div>
								<strong><?= (int) $historicoResumo['cadastro']; ?></strong>
								<small>Cadastradas</small>
							</div>
						</div>
					</div>
					<div class="col-md-3 col-sm-6">
						<div class="construtora-historico-summary-card is-warning">
							<span class="construtora-historico-summary-icon"><i class="fa fa-exchange"></i></span>
							<div>
								<strong><?= (int) $historicoResumo['plano']; ?></strong>
								<small>Alterações de plano</small>
							</div>
						</div>
					</div>
					<div class="col-md-3 col-sm-6">
						<div class="construtora-historico-summary-card is-info">
							<span class="construtora-historico-summary-icon"><i class="fa fa-envelope"></i></span>
							<div>
								<strong><?= (int) $historicoResumo['emails']; ?></strong>
								<small>E-mails de boas-vindas</small>
							</div>
						</div>
					</div>
				</div>

				<div class="construtora-historico-board">
					<?php render_construtora_historico_timeline($qHistorico ?? []); ?>
				</div>
			</div>
		</div>
	</div>

	<input type="hidden" name="id" id="id" value="<?php echo (int) ($q->id ?? 0); ?>" />
	<input type="hidden" name="tabela" id="tabela" value="CONSTRUTORAS" />
</form>

<?php get_footer_gestor(); ?>
