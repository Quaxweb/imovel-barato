<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;
require_once GESTOR_CLASS . 'imageUploadComponent.php';



# HEADERS
$_header['titulo'] = ($id ? 'Editar' : 'Nova').' Planta';

add_javascript([
	"jquery.lightbox.min.js",
	"jquery.ui.widget.js",
	"jquery.iframe-transport.js",
	"jquery.fileupload.js",
	"jquery.tinymce.js",
	"jquery.rsv.js",
	"script.imagens.js",
	"jquery.money.js",
	"jquery.maskedinput.min.js",
	"form-imoveis.js",
	"script.order.js",
	"chart.js",
	"form-imoveis-estatisticas.js",
]);

add_style([
	"css/lightbox.css",
	"css/jquery-ui.css",
]);

get_header_gestor();
get_barra_header();
?>

<form name="form" id="form" action="" method="post" enctype="multipart/form-data" role="form">
	
	<!-- BUTTONS -->

	<div id="buttons">
		<div class="pull-left">
			<?php
			btn_save();
			if ($id && $q && (int) $q->status !== 1) {
				$tabAtiva = !empty($_GET['tab']) ? '&tab=' . urlencode((string) $_GET['tab']) : '';
				echo '<a class="btn btn-sm btn-success" href="'.HTTP_GESTOR.'form/'.SELF_PAG.'?id='.(int) $id.'&ativar_planta=1' . $tabAtiva . '"><span class="fa fa-bolt"></span> Ativar Planta</a>';
			}
			if ($id && $q) {
				btn_delete_form($id);
				btn_view_site(HTTP.'/imovel/'.$q->permalink.'/'.$q->id);
				echo '<a class="btn btn-sm btn-default" href="' . e(HTTP_GESTOR . 'form/' . SELF_PAG . '?clonar=' . (int) $id) . '"><span class="fa fa-copy"></span> Clonar</a>';
			}
			?>
		</div>
		<div class="pull-right">
			<?php
			btn_add();
			btn_back();
			?>
		</div>
	</div>

	<!-- END BUTTONS -->




	<!-- TABS -->

	<ul id="tab-nav" class="nav nav-tabs">
		<?php get_tab_item('1',  'Geral'); ?>
		<?php get_tab_item('4',  'Imagens da Planta', $id ? $q : null); ?>
		<?php get_tab_item('5',  'Alterações Pendentes' . ($camposAlteradosCount > 0 ? ' <strong>(' . $camposAlteradosCount . ')</strong>' : ''), $id ? $q : null); ?>
		<?php get_tab_item('6',  'Imagens Pendentes' . (!empty($imagensPendentesCount) ? ' <strong>(' . (int) $imagensPendentesCount . '</strong>' : ''), $id ? $q : null); ?>
		<?php get_tab_item('7',  'Estatísticas', $id ? $q : null); ?>
		<?php //get_tab_item('3',  'Imagens', $q); ?>
	</ul>

	<!-- END - TABS -->






	<div class="tab-content">
		<div id="tab1" class="tab-pane <?=($_GET['tab']==''?'active':'');?> animation_bottom animated">
			<fieldset>


				<div class="row">
                    <div class="form-group col-md-12 mt20">


						<div class="row">

							<?php if (!empty($camposAlteradosCount)) : ?>
							<div class="form-group col-md-12">
								<span class="label label-warning mb10" style="display:inline-block;"><?= (int) $camposAlteradosCount; ?> Alterações pendentes</span>
							</div>
							<?php endif; ?>

							<div class="form-group col-md-2">
								<label for="status">Status *</label>
								<select class="form-control input-sm js-status-select" name="status" id="status" required >
									<option value="">Selecione</option>
									<?php echo get_status(($q ? $q->status : $_POST['status']), 'options'); ?>
								</select>
							</div>

							<div class="form-group col-md-2"> <?php get_checkbox_switch('destaque', 'Destaque', $q->destaque ?? 0); ?> </div>


							<div class="form-group col-md-3 mt10">
								<?php if($q && $q->id_construtora) { ?>
								<a class="btn btn-sm btn-default mt15" href="<?=HTTP_GESTOR.'form/construtoras.php?id='.$q->id_construtora;?>">Ver Construtora <i class="fa fa-angle-right"></i></a>	
								<?php } ?>

								<?php if($q && $q->id_empreendimento) { ?>
								<a class="btn btn-sm btn-default mt15" href="<?=HTTP_GESTOR.'form/construtoras-empreendimentos.php?id='.$q->id_empreendimento.'&id_pai='.$q->id_construtora;?>">Ver Empreendimento <i class="fa fa-angle-right"></i></a>
								<?php } ?>
							</div>
					
							<div class="form-group col-md-3">
								<?php
								$liberadoPor = !empty($q->liberado_por_nome)
									? $q->liberado_por_nome
									: (($q && (int) $q->status === 1) ? 'Não identificado' : 'Aguardando liberação');
								$liberadoEm = !empty($q->liberado_em)
									? data($q->liberado_em)
									: null;
								$liberadoTexto = $liberadoEm ? ($liberadoPor . ' em ' . $liberadoEm) : $liberadoPor;
								get_input_text('liberado_por_exibicao', 'Liberado por', $liberadoTexto, null, null, null, true);
								?>
							</div>

							<div class="form-group col-md-2">
								<?php get_input_text('criado', 'Criado em', data($q->criado), null, null, null, true); ?>
							</div>
						</div>

					</div>
				</div>



				<div class="row">

					<div class="form-group col-md-12">

						<div class="well">
							<h4 class="mt0 mb10">Imagem de Capa</h4>
							<p class="help-block mb20">Selecione uma imagem de capa.</p>

							<input type="hidden" name="imagem_capa_id" id="input-imagem_capa_id" value="<?= (int) $imagemCapaId; ?>">

							<?php if (empty($qEmpImagens)) : ?>
								<div class="alert alert-info capa-selector-empty">
									Selecione um empreendimento para carregar as imagens disponíveis.
								</div>
								<div class="capa-selector-grid" id="capa-selector-grid" data-ajax-url="<?= HTTP_GESTOR . 'ajax/ajax-get-empreendimento-imagens.php'; ?>" data-upload-thumb-base="<?= HTTP_UPLOADS_IMOVEIS . 'tb-'; ?>"></div>
							<?php else : ?>
								<div class="capa-selector-grid" id="capa-selector-grid" data-ajax-url="<?= HTTP_GESTOR . 'ajax/ajax-get-empreendimento-imagens.php'; ?>" data-upload-thumb-base="<?= HTTP_UPLOADS_IMOVEIS . 'tb-'; ?>">
									<?php foreach ($qEmpImagens as $empImg) : ?>
										<?php
										$empImgId 		= (int) ($empImg->id ?? 0);
										$empImgArquivo 	= trim((string) ($empImg->arquivo ?? ''));
										$empImgLegenda 	= trim((string) ($empImg->legenda ?? ''));
										$isSelected 	= $imagemCapaId > 0 && $imagemCapaId === $empImgId;
										?>
										<div class="capa-selector-item<?= $isSelected ? ' is-selected' : ''; ?>" data-capa-img-id="<?= $empImgId; ?>" role="button" tabindex="0" title="<?= e($empImgLegenda !== '' ? $empImgLegenda : 'Imagem ' . $empImgId); ?>">
											<div class="capa-selector-item__check"><i class="fa fa-check"></i></div>
											<figure class="image">
												<?php if ($empImgArquivo !== '') : ?>
													<img src="<?= HTTP_UPLOADS_IMOVEIS . 'tb-' . e($empImgArquivo); ?>" alt="<?= e($empImgLegenda !== '' ? $empImgLegenda : 'Imagem ' . $empImgId); ?>">
												<?php else : ?>
													<div class="has-text-centered" style="padding: 40px 10px;">Sem imagem</div>
												<?php endif; ?>
											</figure>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>

					</div>
				</div>




                




                <?php
				$isAnuncioCorretor = !empty($q) && (int) ($q->id_construtora_corretor ?? 0) > 0;
				$idContaCorretorSelecionado = (int) ($q->id_conta_corretor ?? $_POST['id_conta_corretor'] ?? 0);
				$idConstrutoraCorretorSelecionada = (int) ($q->id_construtora_corretor ?? $_POST['id_construtora_corretor'] ?? 0);
				$idEmpreendimentoSelecionado = (int) ($q->id_empreendimento ?? $_POST['id_empreendimento'] ?? 0);
				$mostrarBlocoTradicional = !$isAnuncioCorretor;
				$mostrarBlocoCorretor = $isAnuncioCorretor || empty($q);
			?>
				<input type="hidden" name="id_empreendimento" id="id_empreendimento" value="<?= $idEmpreendimentoSelecionado; ?>">

				<div class="js-vinculo-tradicional" <?= $mostrarBlocoTradicional ? '' : 'style="display:none;"'; ?>>
					<h3 class="xmt30 titulo-construtora">Construtora</h3>

					<div class="row mt20">
						<div class="form-group col-md-4">
							<label>Construtora</label>
							<select class="form-control input-lg select-construtora" name="id_construtora">
								<option value="">Selecione</option>
								<?php echo getConstrutorasOptions($q->id_construtora ?? $_POST['id_construtora'] ?? null); ?>
							</select>
						</div>

						<div class="form-group col-md-3">
							<label>Empreendimento</label>
							<select class="form-control input-lg select-empreendimento"
								name="id_empreendimento_tradicional"
								data-initial-value="<?= $idEmpreendimentoSelecionado; ?>">
								<option value="">Selecione</option>
							</select>
						</div>

						<div class="form-group col-md-3"></div>

						<div class="form-group col-md-2">
							<div class="logo-construtora mt0 mb0 well">
								<?php $img_construtora = getConstrutoraField($q->id_construtora ?? 0, 'logotipo'); ?>
								<?php if ($img_construtora) : ?>
									<img src="<?= HTTP_UPLOADS_IMG . e($img_construtora); ?>" alt="Logo da construtora">
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>

				<div class="js-vinculo-corretor" <?= $mostrarBlocoCorretor ? '' : 'style="display:none;"'; ?>>
					<h3 class="mt50 titulo-corretor">Corretor(a)</h3>

					<div class="row mt20">
						<div class="form-group col-md-4">
							<label for="id_conta_corretor">Corretor(a)</label>
							<select class="form-control input-lg select-corretor" name="id_conta_corretor" id="id_conta_corretor">
								<option value="">Selecione</option>
								<?php foreach ($qCorretores as $corretor) : ?>
									<?php
									$nomeCorretor = trim((string) ($corretor->nome ?? ''));
									if ($nomeCorretor === '') {
										$nomeCorretor = trim((string) ($corretor->razao_social ?? ''));
									}
									?>
									<option value="<?= (int) $corretor->id; ?>" <?= (int) $corretor->id === $idContaCorretorSelecionado ? 'selected' : ''; ?>><?= e($nomeCorretor); ?></option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="form-group col-md-4">
							<label for="id_construtora_corretor">Construtora</label>
							<select class="form-control input-lg select-construtora-corretor"
								name="id_construtora_corretor" id="id_construtora_corretor"
								data-initial-value="<?= $idConstrutoraCorretorSelecionada; ?>">
								<option value="">Selecione um corretor primeiro</option>
							</select>
						</div>

						<div class="form-group col-md-4">
							<label for="id_empreendimento_corretor">Empreendimento</label>
							<select class="form-control input-lg select-empreendimento-corretor"
								name="id_empreendimento_corretor" id="id_empreendimento_corretor"
								data-initial-value="<?= $idEmpreendimentoSelecionado; ?>">
								<option value="">Selecione uma construtora primeiro</option>
							</select>
						</div>
					</div>
				</div>





				<h3 class="mt50">Características do Imóvel</h3>

				<div class="row mt20">
					<div class="form-group col-md-4">  <?php get_input_text('planta_tipo', 'Planta Tipo', $q->planta_tipo, 'required'); ?> </div>
					<div class="form-group col-md-2">  <?php get_input_text('carac_metragem', 'Metragem (m²)', $q->carac_metragem, 'required', 'metragem'); ?> </div>
					<div class="form-group col-md-1">  <?php echo get_select_options_numbers('carac_quartos', 'Quartos', $q->carac_quartos); ?> </div>
					<div class="form-group col-md-1">  <?php echo get_select_options_numbers('carac_suites', 'Suítes', $q->carac_suites); ?> </div>
					<div class="form-group col-md-1">  <?php echo get_select_options_numbers('carac_banheiros', 'Banheiros', $q->carac_banheiros); ?> </div>
					<div class="form-group col-md-1">  <?php echo get_select_options_numbers('carac_garagens', 'Garagens', $q->carac_garagens); ?> </div>
					<div class="form-group col-md-2">
						<label for="cobertura">Cobertura</label>
						<select class="form-control input-sm" id="cobertura" name="cobertura">
							<option value="0" <?= (int) ($q->cobertura ?? 0) === 0 ? 'selected' : ''; ?>>Não</option>
							<option value="1" <?= (int) ($q->cobertura ?? 0) === 1 ? 'selected' : ''; ?>>Sim</option>
						</select>
					</div>

				</div>





				<div class="row mt30">
					<div class="form-group col-md-6">

						<h3>Título</h3>

						<div class="row mt20">
							<div class="form-group col-md-12"> <?php get_input_text('titulo', 'Título', $q->titulo, 'required', null, null, null, 'text', 'titulo_id'); ?> </div>
							<div class="form-group col-md-12"> <?php get_input_text('permalink', 'Permalink gerado', $q->permalink); ?> </div>
						</div>

					</div>

					<div class="form-group col-md-6">

						<h3>Valor</h3>
						<div class="row mt20">
							<div class="form-group col-md-6"> <?php get_input_text_currency('preco', 'Valor', $q->preco, null, null, null, null, 0); ?> </div>

							<div class="form-group col-md-6">
								<label for="reajuste_mensal">Reajuste automático</label>
								<select class="form-control input-sm" name="reajuste_mensal" id="reajuste_mensal">
									<option value="">Selecione</option>
									<?php foreach ($aReajusteValorImovel as $valor => $rotulo) : ?>
										<option value="<?= e($valor); ?>" <?= ($q->reajuste_mensal ?? '') === $valor ? 'selected' : ''; ?>><?= e($rotulo); ?></option>
									<?php endforeach; ?>
								</select>
							</div>

						</div>

					</div>


					


				</div>

				




				<h3 class="mt40">SEO</h3>

				<div class="row">
					<div class="form-group col-md-6">
						<?php get_input_text('seo_title', 'Title <small>(Máx. 120 caracteres - gerado automaticamente)</small>', $q->seo_title, null, 'form-control input-sm', null, null, 1, 120); ?>
					</div>
					<div class="form-group col-md-6">
						<?php get_input_textarea('seo_description', 'Description <small>(Máx. 320 caracteres - gerado automaticamente)</small>', $q->seo_description, null, 'form-control input-sm', null, null, 2, 320); ?>
					</div>
				</div>

			</fieldset>
		</div>







        










	



		<?php $CAT_GAL = 'geral'; ?>

		<div id="tab3" class="tab-pane animation_bottom animated">
			<?php include GESTOR_INCLUDES . 'upload-gallery.php'; ?>
		</div>



		



	




		








		<?php $ID_TAB = 4; ?>

		<div id="tab<?=$ID_TAB?>" class="tab-pane <?=($_GET['tab']==$ID_TAB?'active':'');?> animation_bottom animated">

			<?php
			$formatoPlantaSelecionado = (string) ($q->formato_planta ?? 'simples');
			if (!in_array($formatoPlantaSelecionado, ['simples', 'duplex', 'triplex'], true)) {
				$formatoPlantaSelecionado = 'simples';
			}
			$quantidadeImagensPlanta = count($qItens ?? []);
			$limiteImagensPlanta = $formatoPlantaSelecionado === 'duplex' ? 2 : ($formatoPlantaSelecionado === 'triplex' ? 3 : 1);
			$permiteNovaImagemPlanta = $quantidadeImagensPlanta < $limiteImagensPlanta;
			?>

			<h3>Imagens da planta</h3>

			<div class="row mt20">
				<div class="form-group col-md-3">
					<label for="formato_planta">Formato da planta</label>
					<select class="form-control input-sm" name="formato_planta" id="formato_planta" required>
						<option value="simples" <?= $formatoPlantaSelecionado === 'simples' ? 'selected' : ''; ?>>Planta tipo - até 1 imagem</option>
						<option value="duplex" <?= $formatoPlantaSelecionado === 'duplex' ? 'selected' : ''; ?>>Duplex - até 2 imagens</option>
						<option value="triplex" <?= $formatoPlantaSelecionado === 'triplex' ? 'selected' : ''; ?>>Triplex - até 3 imagens</option>
					</select>
				</div>
				<div class="col-md-6 mt25">
					<p class="help-block mb0" id="contador-imagens-planta">Imagens cadastradas: <?= (int) $quantidadeImagensPlanta; ?> / <?= (int) $limiteImagensPlanta; ?>.</p>
				</div>
			</div>

			<?php if (!empty($qImagensPendentesPlantas)) : ?>
				<div class="alert alert-warning mt20" style="border-style:dashed;">
					<strong>Imagens pendentes de aprovação</strong>
					<p class="mt10 mb15">As imagens abaixo já foram enviadas e permanecem visíveis até a aprovação.</p>
					<div class="row">
						<?php foreach ($qImagensPendentesPlantas as $pendenciaImagem) : ?>
							<div class="col-sm-6 col-md-3 mb20">
								<div class="thumbnail" style="border-style:dashed; border-color:#e0b84d; padding:10px; min-height: 240px;">
									<?php if (!empty($pendenciaImagem->preview_url)) : ?>
										<img src="<?= e($pendenciaImagem->preview_url); ?>" alt="Imagem pendente" class="img-responsive" style="width:100%; height:auto; border-radius:4px;">
									<?php else : ?>
										<div class="text-center text-muted" style="padding:40px 0;">Sem pré-visualização</div>
									<?php endif; ?>

									<div class="mt10">
										<span class="label label-warning">Pendente</span>
										<span class="label label-default"><?= e(ucfirst((string) ($pendenciaImagem->acao ?? ''))); ?></span>
									</div>

									<div class="mt10 small text-muted">
										<?php
										$detalhesPendencia = [];
										if (!empty($pendenciaImagem->dados_extra_array['ordem'])) {
											$detalhesPendencia[] = 'Ordem: ' . (string) $pendenciaImagem->dados_extra_array['ordem'];
										}
										if (!empty($pendenciaImagem->dados_extra_array['campo'])) {
											$detalhesPendencia[] = 'Campo: ' . (string) $pendenciaImagem->dados_extra_array['campo'];
										}
										echo !empty($detalhesPendencia) ? e(implode(' • ', $detalhesPendencia)) : 'Aguardando análise';
										?>
									</div>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<div id="js-acoes-imagens-planta" data-quantidade="<?= (int) $quantidadeImagensPlanta; ?>">
				<?php btn_add_item($id, 'imoveis-plantas.php'); ?>
				<span class="btn btn-sm btn-default disabled js-limite-imagens-planta" title="Limite de imagens atingido"<?= $permiteNovaImagemPlanta ? ' style="display:none;"' : ''; ?>><span class="fa fa-ban"></span> Limite atingido</span>
	        </div>

			<div class="table-responsive table-size-md mt20">
	            <table class="table table-sort table-striped table-hover" data-table="<?=$__TABLE__CHILD?>">
	                <thead>
		                <tr>
		                    <th data-sorter="false">Título</th>
                    		<th data-sorter="false">Imagem</th>
                    		<th data-sorter="false">Status</th>
		                    <th data-sorter="false" class="actions text-center" >Ações</th>
		                    <th data-sorter="false" class="order text-center" >Ordenar</th>
		                </tr>
	                </thead>
	                <tbody>
	                <?php foreach($qItens as $rs) { ?>
	                    <tr id="<?=$rs->id; ?>" class="ui-state-default">
	                        <td class="pl-tb"><?=$rs->titulo; ?></td>
	                        <td>
								<?php if( $rs->imagem ){ ?>
								<img src="<?=HTTP_UPLOADS_IMOVEIS.'tb-'.$rs->imagem; ?>" width="80">
								<?php } ?>
							</td>	
                        	<td><?=get_status($rs->status); ?></td>
	                        <td class="text-center">
	                        	<?php
	                        	btn_edit_item($id, $rs->id, 'imoveis-plantas.php');
	                        	btn_delete_item($id, $rs->id, 'del_item_1', $ID_TAB);
	                        	?>
	                        </td>
	                        <?php btn_sort(); ?>
	                    </tr>
	                <?php } ?>
	                </tbody>
				</table>
	        </div>

		</div>














		<?php $ID_TAB = 5; ?>

		<div id="tab<?=$ID_TAB?>" class="tab-pane <?=($_GET['tab']==$ID_TAB?'active':'');?> animation_bottom animated">

			<h3>Alterações Pendentes<?= $camposAlteradosCount > 0 ? ' (' . (int) $camposAlteradosCount . ')' : ''; ?></h3>

			<?php
			$camposAlteradosEm = !empty($q->campos_alterados_em)
				? data($q->campos_alterados_em)
				: 'Sem alterações registradas';
			?>

			<div class="row mt20">
				<div class="col-md-7">
					<div class="form-group">
						<?php get_input_text('campos_alterados_em_exibicao', 'Data da alteração', $camposAlteradosEm, null, null, null, true); ?>
					</div>

					<?php
					$camposAlterados = $camposAlteradosPendentes;
					$camposLabels = [
						'titulo' => 'Título',
						'id_empreendimento' => 'Empreendimento',
						'planta_tipo' => 'Planta Tipo',
						'formato_planta' => 'Formato da planta',
						'preco' => 'Valor',
						'carac_metragem' => 'Metragem (m²)',
						'carac_quartos' => 'Quartos',
						'carac_suites' => 'Suítes',
						'carac_banheiros' => 'Banheiros',
						'carac_garagens' => 'Garagens',
						'cobertura' => 'Cobertura',
					];

					if (empty($camposAlterados) || !is_array($camposAlterados)) {
					?>
						<div class="alert alert-info mt30 mb0">
							Nenhum campo alterado foi registrado para este imóvel.
						</div>
					<?php
					} else {
					?>
						<div class="table-responsive table-size-md mt30">
							<table class="table table-striped table-hover">
								<thead>
									<tr>
										<th data-sorter="false" class="text-center">
											<input type="checkbox" class="js-toggle-campos-alterados" checked>
										</th>
										<th data-sorter="false">Campo</th>
										<th data-sorter="false">Valor anterior</th>
										<th data-sorter="false">Novo valor</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($camposAlterados as $campo => $valores) : ?>
										<?php
										$valorAnterior = $valores['anterior'] ?? '-';
										$valorNovo = $valores['novo'] ?? '-';

										if ($campo === 'preco') {
											$valorAnterior = $valorAnterior !== '-' && $valorAnterior !== null ? 'R$ ' . number_format((float) $valorAnterior, 0, ',', '.') : '-';
											$valorNovo = $valorNovo !== '-' && $valorNovo !== null ? 'R$ ' . number_format((float) $valorNovo, 0, ',', '.') : '-';
										}
										?>
										<tr>
											<td class="text-center">
												<input type="checkbox" class="js-campo-alteracao" name="campos_alterados_selecionados[]" value="<?= e($campo); ?>" checked>
											</td>
											<td class="locked"><?= e($camposLabels[$campo] ?? $campo); ?></td>
											<td class="locked"><?= e($valorAnterior); ?></td>
											<td class="locked"><?= e($valorNovo); ?></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php
					}
					?>
				</div>

				<div class="col-md-1"></div>

				<div class="col-md-4">
					<?php if (!empty($camposAlterados) && is_array($camposAlterados)) : ?>
						<div class="mt20 mb20 has-text-right">
							<a href="<?= HTTP_GESTOR . 'form/' . SELF_PAG . '?id=' . $id . '&aplicar_alteracoes=1&tab=5'; ?>" class="btn btn-sm btn-success js-aplicar-alteracoes-pendentes">
								<i class="fa fa-check"></i> Aplicar alterações
							</a>
							<button type="button" class="btn btn-sm btn-danger js-rejeitar-alteracoes-pendentes">
								<i class="fa fa-times"></i> Rejeitar alterações
							</button>
						</div>

						<div class="js-rejeicao-alteracoes-area" hidden>
							<div class="form-group mt30">
								<label for="motivo_rejeicao">Motivo da rejeição</label>
								<textarea class="form-control" name="motivo_rejeicao" id="motivo_rejeicao" rows="5" placeholder="Informe aqui o motivo que será enviado ao cliente"></textarea>
								<small class="help-block">Obrigatório para rejeitar as alterações.</small>
							</div>

							<div class="form-group mt20">
								<button type="button" class="btn btn-sm btn-danger js-enviar-rejeicao-alteracoes" data-action-url="<?= HTTP_GESTOR . 'form/' . SELF_PAG . '?id=' . $id . '&rejeitar_alteracoes=1&tab=5'; ?>">
									<i class="fa fa-paper-plane"></i> Enviar rejeição de alterações
								</button>
							</div>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>









		<?php $ID_TAB = 6; ?>

		<div id="tab<?=$ID_TAB?>" class="tab-pane <?=($_GET['tab']==$ID_TAB?'active':'');?> animation_bottom animated">

			<h3>Imagens Pendentes<?= !empty($imagensPendentesCount) ? ' (' . (int) $imagensPendentesCount . ')' : ''; ?></h3>

			<?php if (empty($qImagensPendentes)) : ?>
				<div class="alert alert-info mt30 mb0">Nenhuma imagem pendente registrada para este imóvel.</div>
			<?php else : ?>
				<div class="table-responsive table-size-md mt30">
					<table class="table table-striped table-hover">
						<thead>
							<tr>
								<th data-sorter="false">Tipo</th>
								<th data-sorter="false">Ação</th>
								<th data-sorter="false">Imagem atual</th>
								<th data-sorter="false">Imagem nova</th>
								<th data-sorter="false">Detalhes</th>
								<th data-sorter="false">Criado em</th>
								<th data-sorter="false" class="text-center">Ações</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($qImagensPendentes as $pendenciaImagem) : ?>
								<?php
								$dadosExtra = !empty($pendenciaImagem->dados_extra_array) && is_array($pendenciaImagem->dados_extra_array)
									? $pendenciaImagem->dados_extra_array
									: [];
								$tipoLabel = ucfirst((string) ($pendenciaImagem->tipo_imagem ?? ''));
								$acaoMap = [
									'adicionar' 	=> 'Adicionar',
									'substituir' 	=> 'Substituir',
									'excluir' 		=> 'Excluir',
								];
								$acaoLabel 		= $acaoMap[(string) ($pendenciaImagem->acao ?? '')] ?? ucfirst((string) ($pendenciaImagem->acao ?? ''));
								$arquivoAtual 	= trim((string) ($pendenciaImagem->arquivo_atual ?? ''));
								$arquivoNovo 	= trim((string) ($pendenciaImagem->arquivo_novo ?? ''));
								$previewAtual 	= $arquivoAtual !== '' ? HTTP_UPLOADS_IMOVEIS . 'tb-' . $arquivoAtual : '';
								$previewNovo 	= $arquivoNovo !== '' ? HTTP_UPLOADS_IMOVEIS . 'tb-' . $arquivoNovo : '';
								$detalhes = [];
								if (!empty($dadosExtra['campo'])) {
									$detalhes[] = 'Campo: ' . (string) $dadosExtra['campo'];
								}
								if (!empty($dadosExtra['titulo_novo'])) {
									$detalhes[] = 'Novo título: ' . (string) $dadosExtra['titulo_novo'];
								}
								if (!empty($dadosExtra['ordem'])) {
									$detalhes[] = 'Ordem: ' . (string) $dadosExtra['ordem'];
								}
								if (!empty($dadosExtra['ordenacao_solicitada']) && is_array($dadosExtra['ordenacao_solicitada'])) {
									$detalhes[] = 'Nova ordem: ' . implode(', ', array_map('strval', $dadosExtra['ordenacao_solicitada']));
								}
								$aprovarUrl 	= HTTP_GESTOR . 'form/' . SELF_PAG . '?id=' . (int) $id . '&aprovar_imagem_pendente=1&id_pendencia_imagem=' . (int) $pendenciaImagem->id . '&tab=6';
								$rejeitarUrl 	= HTTP_GESTOR . 'form/' . SELF_PAG . '?id=' . (int) $id . '&rejeitar_imagem_pendente=1&id_pendencia_imagem=' . (int) $pendenciaImagem->id . '&tab=6';
								?>
								<tr>
									<td class="locked"><?= e($tipoLabel); ?></td>
									<td class="locked"><span class="label label-default"><?= e($acaoLabel); ?></span></td>
									<td class="locked">
										<?php if ($previewAtual) : ?>
											<img src="<?= e($previewAtual); ?>" width="90" alt="Imagem atual">
										<?php else : ?>
											-
										<?php endif; ?>
									</td>
									<td class="locked">
										<?php if ($previewNovo) : ?>
											<img src="<?= e($previewNovo); ?>" width="90" alt="Imagem nova">
										<?php else : ?>
											-
										<?php endif; ?>
									</td>
									<td class="locked">
										<?php if (!empty($detalhes)) : ?>
											<?php foreach ($detalhes as $detalhe) : ?>
												<div><?= e($detalhe); ?></div>
											<?php endforeach; ?>
										<?php else : ?>
											-
										<?php endif; ?>
									</td>
									<td class="locked"><?= !empty($pendenciaImagem->criado) ? data($pendenciaImagem->criado, DATETIME_FORMAT) : '-'; ?></td>
									<td class="text-center">
										<a href="<?= e($aprovarUrl); ?>" class="btn btn-xs btn-success is-opacityless js-aprovar-imagem-pendente">
											<i class="fa fa-check"></i> Aprovar
										</a>
										<button type="button" class="btn btn-xs btn-danger is-opacityless js-rejeitar-imagem-pendente" data-action-url="<?= e($rejeitarUrl); ?>">
											<i class="fa fa-times"></i> Rejeitar
										</button>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>









		<?php $ID_TAB = 7; ?>

		<div id="tab<?=$ID_TAB?>" class="tab-pane <?=($_GET['tab']==$ID_TAB?'active':'');?> animation_bottom animated">

			<h3>Estatísticas</h3>

			<?php if (empty($q) || empty($q->id)) : ?>
				<div class="alert alert-info mt30 mb0">Salve o imóvel para visualizar as estatísticas.</div>
			<?php else : ?>
				<div class="row dashboard-admin-cards mt20">
					<?php
					get_card_dashboard((int) ($qEstatisticasImovel->cards_exibidos_total ?? 0), 'Exibições de Cards', 'eye', 'blue', 3, '', ['featured' => true, 'hide_badge' => true]);
					get_card_dashboard((int) ($qEstatisticasImovel->pagina_imovel_total ?? 0), 'Visualizações Página do Imóvel', 'building', 'green', 3, '', ['featured' => true, 'hide_badge' => true]);
					get_card_dashboard((int) ($qEstatisticasImovel->cliques_total ?? 0), 'Cliques', 'mouse-pointer', 'yellow', 3, '', ['featured' => true, 'hide_badge' => true]);
					get_card_dashboard(number_format($ctrEstatisticas, 2, ',', '.') . '%', 'CTR %', 'line-chart', 'purple', 3, '', ['featured' => true, 'hide_badge' => true]);
					get_card_dashboard((int) ($qEstatisticasImovel->propostas_total ?? 0), 'Propostas', 'envelope', 'red', 3, '', ['featured' => true, 'hide_badge' => true]);
					get_card_dashboard((int) ($qEstatisticasImovel->perguntas_total ?? 0), 'Perguntas', 'question-circle', 'blue', 3, '', ['featured' => true, 'hide_badge' => true]);
					get_card_dashboard((int) ($qEstatisticasImovel->simulacoes_total ?? 0), 'Simulações', 'usd', 'purple', 3, '', ['featured' => true, 'hide_badge' => true]);
					get_card_dashboard((int) ($qEstatisticasImovel->leads_whatsapp_total ?? 0), 'Lead WhatsApp', 'comment', 'green', 3, '', ['featured' => true, 'hide_badge' => true]);
					?>
				</div>

				<div class="row mt30">
					<div class="col-md-12">
						<div class="panel panel-default">
							<div class="panel-heading">
								<h4 class="panel-title">Exibições de Cards por Mês</h4>
							</div>
							<div class="panel-body">
								<div class="chart-container" style="position: relative; height: 350px;">
									<canvas id="chart-cards-mensal"></canvas>
								</div>
								<?php if (empty($dadosGraficoCardsMensal['labels'])) : ?>
									<div class="alert alert-info mt10 mb0 text-center">Sem dados de exibição mensal para este imóvel.</div>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>
			<?php endif; ?>
		</div>










		









	</div>

	<input type="hidden" name="id" 				id="id" value="<?php echo $id ?? ''; ?>" />
	<input type="hidden" name="action" 			value="<?php echo $id ? 'alterar' : 'adicionar'; ?>" />
	<input type="hidden" name="cat_imagens" 	id="cat_imagens" value="" />
	<input type="hidden" name="tabela" 			id="tabela" 	 value="<?php echo $__TABLE__; ?>" />
	<input type="hidden" name="tabela_img" 		id="tabela_img"  value="<?php echo $__TABLE__IMG; ?>" />

	<input type="hidden" name="http_path_img"  id="http_path_img" value="<?php echo $HTTP_UPLOADS_IMG; ?>" />
	<input type="hidden" name="root_path_img"  id="root_path_img" value="<?php echo $ROOT_UPLOADS_IMG; ?>" />

	<script type="application/json" id="chart-cards-mensal-data"><?php echo json_encode($dadosGraficoCardsMensal, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
</form>


<?php include GESTOR_INCLUDES . 'modal-upload.php'; ?>


<?php get_footer_gestor(); ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
	var selectFormato = document.getElementById('formato_planta');
	var acoesImagens = document.getElementById('js-acoes-imagens-planta');
	var contadorImagens = document.getElementById('contador-imagens-planta');

	if (!selectFormato || !acoesImagens) {
		return;
	}

	var botaoAdicionar = acoesImagens.querySelector('a');
	var avisoLimite = acoesImagens.querySelector('.js-limite-imagens-planta');
	var quantidadeImagens = parseInt(acoesImagens.getAttribute('data-quantidade') || '0', 10);
	var hrefBase = botaoAdicionar ? botaoAdicionar.getAttribute('href') : '';

	function atualizarLimiteImagens() {
		var formato = selectFormato.value;
		var limite = formato === 'duplex' ? 2 : (formato === 'triplex' ? 3 : 1);
		var permiteAdicionar = quantidadeImagens < limite;

		if (botaoAdicionar) {
			botaoAdicionar.style.display = permiteAdicionar ? '' : 'none';
			botaoAdicionar.setAttribute('href', hrefBase + (hrefBase.indexOf('?') === -1 ? '?' : '&') + 'formato_planta=' + encodeURIComponent(formato));
		}

		if (avisoLimite) {
			avisoLimite.style.display = permiteAdicionar ? 'none' : '';
		}

		if (contadorImagens) {
			contadorImagens.textContent = 'Imagens cadastradas: ' + quantidadeImagens + ' / ' + limite + '.';
		}
	}

	selectFormato.addEventListener('change', atualizarLimiteImagens);
	atualizarLimiteImagens();
});
</script>