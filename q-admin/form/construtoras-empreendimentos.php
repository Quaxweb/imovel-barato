<?php 
require __DIR__ . '/../config.php';
require_once GESTOR_CLASS . 'imageUploadComponent.php';
require GESTOR_MODELS . SELF_PAG;


# HEADERS
$_header['titulo'] = "Construtoras {$separador} {$titulo_pai} {$separador} " . ($id ? 'Editar' : 'Novo').' Empreendimento';

add_javascript([
	"jquery.lightbox.min.js",
	"jquery.ui.widget.js",
	"jquery.iframe-transport.js",
	"jquery.fileupload.js",
	"jquery.rsv.js",
	"script.imagens.js",
	"jquery.tinymce.js",
	"jquery.money.js",
	"jquery.maskedinput.min.js",
	"form-construtoras-empreendimentos.js",
	"script.order.js",
	"script.textarea.js",
	"form-videos.js"
]);

add_style([
	"css/lightbox.css",
	"css/jquery-ui.css",
]);



get_header_gestor();
get_barra_header();

// Get Google Maps API Key for geolocation
$googleMapsApiKey = $_param['google-maps-key'] ?? '';
$statusValue = (int) ($q->status ?? 0);
$liberadoPor = !empty($q->liberado_por_nome)
	? $q->liberado_por_nome
	: (($q && $statusValue === 1) ? 'Não identificado' : 'Aguardando liberação');
$liberadoEm = !empty($q->liberado_em) ? data($q->liberado_em) : null;
$liberadoTexto = $liberadoEm ? ($liberadoPor . ' em ' . $liberadoEm) : $liberadoPor;
$camposAlteradosPendentes = [];

if ($q && !empty($q->campos_alterados)) {
	$camposAlteradosPendentes = json_decode((string) $q->campos_alterados, true);
	if (!is_array($camposAlteradosPendentes)) {
		$camposAlteradosPendentes = [];
	}
	$camposAlteradosPendentes = decode_empreendimento_campos_alterados($camposAlteradosPendentes);
}

$camposAlteradosCount = count($camposAlteradosPendentes ?? []);
$camposAlteradosEm = !empty($q->campos_alterados_em) ? data($q->campos_alterados_em) : 'Sem alterações registradas';
?>

<script>
	// Global API Key for geolocation
	window.GOOGLE_MAPS_API_KEY    = '<?php echo $googleMapsApiKey; ?>';
	window.GOOGLE_MAPS_API_LOADED = false;
</script>

<form name="form" id="form" action="" method="post" enctype="multipart/form-data" role="form">
	<div id="buttons">
		<div class="pull-left">
			<?php
			btn_save();
			if ($q && $statusValue !== 1) {
				$tabAtiva = !empty($_GET['tab']) ? '&tab=' . urlencode((string) $_GET['tab']) : '';
				$tipoPaiQuery = ($tipo_pai ?? 'construtora') === 'corretor' ? '&tipo_pai=corretor' : '';
				echo '<a class="btn btn-sm btn-success" href="' . HTTP_GESTOR . 'form/' . SELF_PAG . '?id=' . (int) $id . '&id_pai=' . (int) $id_pai . $tipoPaiQuery . '&ativar_empreendimento=1' . $tabAtiva . '"><span class="fa fa-bolt"></span> Ativar Empreendimento</a>';
			}
			if ($q) btn_delete_form_item($id_pai, $id, '2');
			?>
		</div>
		<div class="pull-right">
			<?php
			if (($tipo_pai ?? 'construtora') === 'corretor') {
				echo '<a class="btn btn-sm btn-primary" href="' . e(HTTP_GESTOR . 'form/' . SELF_PAG . '?id_conta=' . (int) $idContaCorretorPai . '&tipo_pai=corretor') . '"><span class="fa fa-plus"></span> Adicionar Novo</a>';
			} else {
				btn_add_item($_GET['id_pai'], SELF_PAG);
			}
			$idContaCorretorEmpreendimento = (int) ($q->id_conta_corretor ?? 0);
			if ($idContaCorretorEmpreendimento > 0) {
				echo '<a class="btn btn-sm btn-default" href="' . e(HTTP_GESTOR . 'form/anunciante-contas.php?id=' . $idContaCorretorEmpreendimento . '&tab=2') . '"><span class="fa fa-chevron-left"></span> Voltar</a>';
			} elseif (($tipo_pai ?? 'construtora') === 'corretor' && (int) ($idContaCorretorPai ?? 0) > 0) {
				echo '<a class="btn btn-sm btn-default" href="' . e(HTTP_GESTOR . 'form/anunciante-contas.php?id=' . (int) $idContaCorretorPai . '&tab=3') . '"><span class="fa fa-chevron-left"></span> Voltar</a>';
			} else {
				btn_back_item($_GET['id_pai'], $__PAGE_PARENT__, '2');
			}
			?>
		</div>
	</div>



	<!-- TABS -->
	
	<ul id="tab-nav" class="nav nav-tabs">
		<?php get_tab_item('1', 'Geral'); ?>
		<?php get_tab_item('2', 'Estágio da Obra', $q); ?>
		<?php get_tab_item('3', 'Imagens', $q); ?>
		<?php get_tab_item('4', 'Alterações Pendentes' . ($camposAlteradosCount > 0 ? ' <strong>(' . $camposAlteradosCount . ')</strong>' : ''), $q); ?>
		<?php get_tab_item('5', 'Vídeos', $q); ?>
		<?php get_tab_item('10', 'Carac. do Apartamento', $q); ?>
		<?php get_tab_item('7',  'Carac. do Empreendimento', $q); ?>
		<?php get_tab_item('8',  'Carac. de Lazer', $q); ?>
		<?php get_tab_item('9',  'Carac. de Segurança', $q); ?>
	</ul>

	<!-- END - TABS -->



	
	<div class="tab-content">

		<div id="tab1" class="tab-pane <?=($_GET['tab']==''?'active':'');?> animation_bottom animated">
			<fieldset>


				<div class="row mt10">
					<div class="form-group col-md-6"></div>
					<div class="form-group col-md-3"> <?php get_input_text('liberado_por_exibicao', 'Liberado por', $liberadoTexto, null, null, null, true); ?> </div>
					<div class="form-group col-md-3"> <?php get_input_text('criado', 'Criado em', data($q->criado), null, null, null, true); ?> </div>
				</div>


				<?php if (($tipo_pai ?? 'construtora') === 'corretor') : ?>
					<?php
					$construtoraCorretorSelecionada = null;
					foreach ($qConstrutorasCorretor as $construtoraCorretor) {
						if ((int) $construtoraCorretor->id === (int) ($id_pai ?? 0)) {
							$construtoraCorretorSelecionada = $construtoraCorretor;
							break;
						}
					}
					$logoConstrutoraSelecionada = trim((string) ($construtoraCorretorSelecionada->logotipo ?? ''));
					$urlLogoConstrutoraSelecionada = $logoConstrutoraSelecionada !== ''
						? HTTP_UPLOADS_IMG . $logoConstrutoraSelecionada
						: '';
					?>
					<div class="row mt10 mb40">
						<div class="form-group col-md-4">
							<label for="id_construtora_corretor">Construtora *</label>
							<select class="form-control input-sm" name="id_construtora_corretor" id="id_construtora_corretor" required>
								<option value="">Selecione</option>
								<?php foreach ($qConstrutorasCorretor as $construtoraCorretor) : ?>
									<option value="<?= (int) $construtoraCorretor->id; ?>" data-logo="<?= e($construtoraCorretor->logotipo ? HTTP_UPLOADS_IMG . $construtoraCorretor->logotipo : ''); ?>" <?= (int) ($id_pai ?? 0) === (int) $construtoraCorretor->id ? 'selected' : ''; ?>><?= e($construtoraCorretor->nome); ?></option>
								<?php endforeach; ?>
							</select>
							<?php if (empty($qConstrutorasCorretor)) : ?>
								<p class="help-block">Nenhuma construtora auxiliar ativa foi cadastrada para este corretor.</p>
							<?php endif; ?>
						</div>
						<div class="form-group col-md-3 col-md-offset-5 text-right js-construtora-logo-preview" <?= $urlLogoConstrutoraSelecionada !== '' ? '' : 'style="display:none;"'; ?>>
							<div class="well mt0 mb0">
								<img
									class="img-responsive center-block"
									src="<?= e($urlLogoConstrutoraSelecionada); ?>"
									alt="<?= $construtoraCorretorSelecionada ? 'Logo da ' . e($construtoraCorretorSelecionada->nome) : 'Logo da construtora'; ?>"
									style="max-width:180px;max-height:50px;object-fit:contain;">
							</div>
						</div>
					</div>
				<?php endif; ?>



				<h3 class="mt20">Título</h3>

				<div class="row mt20">
					<div class="form-group col-md-4"> <?php get_input_text('titulo', 'Título', $q->titulo, 'required'); ?> </div>
					<div class="form-group col-md-4"> <?php get_input_text('permalink', 'Permalink', $q->permalink, 'required'); ?> </div>

					<div class="form-group col-md-4"> <?php get_input_text('incorporacao', 'Incorporação', $q->incorporacao, 'required'); ?> </div>

					<div class="form-group col-md-4">
						<label for="status">Status *</label>
						<select class="form-control input-sm js-status-select" name="status" id="status" required>
							<option value="">Selecione</option>
							<?php echo get_status(($q ? $q->status : $_POST['status']), 'options'); ?>
						</select>
					</div>

					<div class="form-group col-md-4"></div>

					<div class="form-group col-md-4">
						<?php get_checkbox_switch('para_investidor', 'Para Investidor', ($q && $q->para_investidor == 1) ? '1' : '0'); ?> 

						<p class="mt10"><small>Esta opção é para empreendimentos que oferecem condições especiais de pagamento à vista, como descontos ou vantagens exclusivas.</small></p>
					</div>
				</div>

				


				

                <h3 class="mt50">Caracterísiticas</h3>

				<div class="row mt30">
					<div class="form-group col-md-3">
						<div class="well">
							<h3 class="mt0"><i class="fa fa-folder-open-o"></i> Tipo de Imóvel *</h3>

							<div class="box-checkboxs"> <?=getImovelCategoriasCheckAdmin('categoria', ($q ? $q->categoria : $_POST['categoria'])); ?> </div>

							<a class="btn btn-sm btn-default mt20" href="<?=HTTP_GESTOR.'list/imoveis-categorias.php';?>"> <i class="fa fa-cog"></i> Gerenciar </a>
						</div>
					</div>




                    <div class="form-group col-md-9">

                        <h3 class="mt0">Localização</h3>

                        <div class="row mt20">
							<div class="form-group col-md-2"> <?php get_input_text('cep', 'CEP', $q->cep); ?> </div>
						</div>
                            
						<div class="row mt20">
                            <div class="form-group col-md-4">
                                <label>Estado *</label>
                                <select class="form-control input-sm" name="estado" id="estado" required>
                                    <option value="">Selecione</option>
                                    <?php echo get_estado(($q ? $q->estado : $_POST['estado'])); ?>
                                </select>
                            </div>

                            <div class="form-group col-md-4">
                                <label>Cidade *</label>
                                <select class="form-control input-sm" name="cidade" id="cidade" required>
                                    <option value="">Selecione</option>
                                    <?php if($q) if($q->estado) echo get_cidades(($q?$q->estado:$_POST['estado']), ($q?$q->cidade:$_POST['cidade'])); ?>
                                </select>
                            </div>

                            <div class="form-group col-md-4"> <?php get_input_text('bairro', 'Bairro', $q->bairro, 'required'); ?> </div>
                            <div class="form-group col-md-6"> <?php get_input_text('endereco', 'Endereço', $q->endereco, 'required'); ?> </div>
							<div class="form-group col-md-2"> <?php get_input_text('numero', 'Número', $q->numero); ?> </div>
                            <div class="form-group col-md-4"> <?php get_input_text('complemento', 'Complemento', $q->complemento); ?> </div>
							<div class="form-group col-md-3"> <?php get_input_text('latitude', 'Latitude', $q->latitude); ?> </div>
							<div class="form-group col-md-3"> <?php get_input_text('longitude', 'Longitude', $q->longitude); ?> </div>

							<div class="form-group col-md-3">
								<a class="btn btn-sm btn-primary mt25 btn-obter-coordenadas" href="#"> <i class="fa fa-map-marker"></i> Obter Coordenadas </a>
							</div>
                        </div>
						
					</div>

				</div>







				<div class="row mt10">
					<div class="form-group col-md-6">

						<h3>Informações Adicionais</h3>
						<div class="row mt20">
							<div class="form-group col-md-12"> <?php get_input_textarea('texto_1', 'Informações Adicionais', $q->texto_1, null, 'form-control input-sm', null, null, 15); ?> </div>
						</div>

					</div>

					<?php if($q){ ?>

					<div class="form-group col-md-6">

						<h3>Moderação</h3>
						<div class="row mt20">
							<div class="form-group col-md-12">
								<?php get_input_textarea('texto_moderacao_aplicadas', 'Moderações aplicadas', $q->texto_moderacao_aplicadas, null, 'form-control input-sm', null, true, 5); ?>
							</div>
						</div>

						<!-- <h3>Configurações de SEO</h3>
						<div class="row mt20">
							<div class="form-group col-md-12">
								<?php //get_input_textarea('seo_description', 'Description <small>(Máximo 320 caracteres)</small>', $q->seo_description, null, 'form-control input-sm', null, null, 2, 320); ?>
							</div>
						</div> -->

					</div>

					<?php } ?>
				</div>




			</fieldset>
		</div>












		<?php $ID_TAB = 2; ?>

		<div id="tab<?=$ID_TAB?>" class="tab-pane waypoint animation_bottom animated">

			<h3>Estágio da Obra</h3>

			<div class="row mt30">
				<div class="col-xs-12">
					<fieldset>

						<div class="row">
							<div class="form-group col-md-2"> <?php get_input_date('data_entrega', 'Previsão de entrega da obra', $q->data_entrega); ?> </div>
							<div class="form-group col-md-2"> <?php get_input_date('data_lancamento', 'Data de lançamento', $q->data_lancamento); ?> </div>
						</div>


						<div class="row">
							<div class="form-group col-md-6">
								<label>Estágio da Obra *</label>
                                <select class="form-control input-sm select-tipo-lancamento" name="estagio_obra">
                                    <option value="">Selecione</option>
                                    <?php echo getImovelEstagioObraOptions(($q ? $q->estagio_obra : $_POST['estagio_obra'])); ?>
                                </select>
							</div>
						</div>

					</fieldset>
				</div>
			</div>
		</div>






		


		<?php $CAT_GAL = 'geral'; ?>

		<div id="tab3" class="tab-pane animation_bottom animated">
			<?php include GESTOR_INCLUDES . 'upload-gallery.php'; ?>
		</div>







		<?php $ID_TAB = 4; ?>

		<div id="tab<?=$ID_TAB?>" class="tab-pane <?=($_GET['tab']==$ID_TAB?'active':'');?> animation_bottom animated">

			<h3>Alterações Pendentes<?= $camposAlteradosCount > 0 ? ' (' . (int) $camposAlteradosCount . ')' : ''; ?></h3>

			<div class="row mt20">
				<div class="col-md-7">
					<div class="form-group">
						<?php get_input_text('campos_alterados_em_exibicao', 'Data da alteração', $camposAlteradosEm, null, null, null, true); ?>
					</div>

					<?php
					$camposAlterados = $camposAlteradosPendentes;
					$camposLabels = [
						'titulo' => 'Título',
						'incorporacao' => 'Registro de incorporação',
						'texto_1' => 'Descrição do empreendimento',
					];

					if (empty($camposAlterados) || !is_array($camposAlterados)) {
					?>
						<div class="alert alert-info mt30 mb0">
							Nenhum campo alterado foi registrado para este empreendimento.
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
										$valorAnterior = ($valorAnterior === null || $valorAnterior === '') ? '-' : (string) $valorAnterior;
										$valorNovo = ($valorNovo === null || $valorNovo === '') ? '-' : (string) $valorNovo;
										?>
										<tr>
											<td class="text-center">
												<input type="checkbox" class="js-campo-alteracao" name="campos_alterados_selecionados[]" value="<?= e($campo); ?>" checked>
											</td>
											<td class="locked"><?= e($camposLabels[$campo] ?? $campo); ?></td>
											<td class="locked"><?= $campo === 'texto_1' ? '<div style="white-space: pre-line;">' . e($valorAnterior) . '</div>' : e($valorAnterior); ?></td>
											<td class="locked"><?= $campo === 'texto_1' ? '<div style="white-space: pre-line;">' . e($valorNovo) . '</div>' : e($valorNovo); ?></td>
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
							<a href="<?= HTTP_GESTOR . 'form/' . SELF_PAG . '?id=' . $id . '&id_pai=' . $id_pai . '&aplicar_alteracoes=1&tab=4'; ?>" class="btn btn-sm btn-success js-aplicar-alteracoes-pendentes">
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
								<button type="button" class="btn btn-sm btn-danger js-enviar-rejeicao-alteracoes" data-action-url="<?= HTTP_GESTOR . 'form/' . SELF_PAG . '?id=' . $id . '&id_pai=' . $id_pai . '&rejeitar_alteracoes=1&tab=4'; ?>">
									<i class="fa fa-paper-plane"></i> Enviar rejeição de alterações
								</button>
							</div>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<script>
			(function () {
				var aplicarBtn = document.querySelector('.js-aplicar-alteracoes-pendentes');
				var rejeitarBtn = document.querySelector('.js-rejeitar-alteracoes-pendentes');
				var rejeicaoArea = document.querySelector('.js-rejeicao-alteracoes-area');
				var enviarRejeicaoBtn = document.querySelector('.js-enviar-rejeicao-alteracoes');
				var motivoInput = document.getElementById('motivo_rejeicao');
				var selecionarTodos = document.querySelector('.js-toggle-campos-alterados');
				var checkboxes = Array.prototype.slice.call(document.querySelectorAll('.js-campo-alteracao'));

				function getCamposSelecionados() {
					return checkboxes
						.filter(function (checkbox) {
							return checkbox.checked;
						})
						.map(function (checkbox) {
							return checkbox.value;
						});
				}

				function updateSelecionarTodosState() {
					if (!selecionarTodos) {
						return;
					}

					var totalMarcados = getCamposSelecionados().length;
					selecionarTodos.checked = totalMarcados === checkboxes.length;
					selecionarTodos.indeterminate = totalMarcados > 0 && totalMarcados < checkboxes.length;
				}

				function buildHrefWithSelection(href, camposSelecionados, motivo) {
					var params = [];

					camposSelecionados.forEach(function (campo) {
						params.push('campos_alterados_selecionados[]=' + encodeURIComponent(campo));
					});

					if (motivo) {
						params.push('motivo_rejeicao=' + encodeURIComponent(motivo));
					}

					if (params.length === 0) {
						return href;
					}

					return href + (href.indexOf('?') >= 0 ? '&' : '?') + params.join('&');
				}

				if (selecionarTodos) {
					selecionarTodos.addEventListener('change', function () {
						checkboxes.forEach(function (checkbox) {
							checkbox.checked = selecionarTodos.checked;
						});
						updateSelecionarTodosState();
					});
				}

				checkboxes.forEach(function (checkbox) {
					checkbox.addEventListener('change', updateSelecionarTodosState);
				});

				updateSelecionarTodosState();

				if (aplicarBtn) {
					aplicarBtn.addEventListener('click', function (event) {
						event.preventDefault();

						var href = this.getAttribute('href');
						var camposSelecionados = getCamposSelecionados();

						if (!camposSelecionados.length) {
							Swal.fire({
								title: 'Selecione ao menos um campo',
								text: 'Marque os itens que deseja processar antes de aplicar as alterações.',
								icon: 'warning',
								confirmButtonText: 'OK',
							});
							return;
						}

						Swal.fire({
							title: 'Aplicar alterações pendentes?',
							text: 'Os valores salvos em análise serão aplicados ao empreendimento e o cliente será notificado por e-mail.',
							icon: 'question',
							showCancelButton: true,
							confirmButtonColor: '#37ba6b',
							confirmButtonText: 'Sim, aplicar',
							cancelButtonText: 'Cancelar',
							cancelButtonColor: '#d9534f',
							focusconfirm: true,
						}).then(function (result) {
							if (result && (result.value || result.isConfirmed)) {
								window.location.href = buildHrefWithSelection(href, camposSelecionados);
							}
						});
					});
				}

				if (rejeitarBtn) {
					rejeitarBtn.addEventListener('click', function (event) {
						event.preventDefault();

						if (rejeicaoArea) {
							rejeicaoArea.hidden = false;
						}

						if (motivoInput) {
							motivoInput.focus();
						}
					});
				}

				if (enviarRejeicaoBtn) {
					enviarRejeicaoBtn.addEventListener('click', function (event) {
						event.preventDefault();

						var motivo = motivoInput ? motivoInput.value.trim() : '';
						var camposSelecionados = getCamposSelecionados();
						var form = this.form || document.getElementById('form');
						var actionUrl = this.getAttribute('data-action-url') || '';

						if (!camposSelecionados.length) {
							Swal.fire({
								title: 'Selecione ao menos um campo',
								text: 'Marque os itens que deseja processar antes de rejeitar as alterações.',
								icon: 'warning',
								confirmButtonText: 'OK',
							});
							return;
						}

						if (!motivo) {
							Swal.fire({
								title: 'Informe o motivo da rejeição',
								text: 'Preencha o campo de motivo antes de rejeitar as alterações.',
								icon: 'warning',
								confirmButtonText: 'OK',
							});
							if (motivoInput) {
								motivoInput.focus();
							}
							return;
						}

						Swal.fire({
							title: 'Rejeitar alterações pendentes?',
							text: 'As alterações serão descartadas e o cliente será notificado por e-mail.',
							icon: 'warning',
							showCancelButton: true,
							confirmButtonColor: '#d9534f',
							confirmButtonText: 'Sim, rejeitar',
							cancelButtonText: 'Cancelar',
							cancelButtonColor: '#5d5d5d',
							focusconfirm: true,
						}).then(function (result) {
							if (result && (result.value || result.isConfirmed)) {
								if (form && actionUrl) {
									form.setAttribute('action', actionUrl);
								}

								if (form) {
									HTMLFormElement.prototype.submit.call(form);
								}
							}
						});
					});
				}
			})();
			</script>
		</div>
		







		<?php $ID_TAB = 5; ?>

		<div id="tab<?=$ID_TAB?>" class="tab-pane <?=($_GET['tab']==$ID_TAB?'active':'');?> animation_bottom animated">

			<h3>Vídeos</h3>
			
			<div class="row mt20 mb40">
				<div class="form-group col-md-5">
					<label>URL do Vídeo (YouTube ou Vimeo)</label>
					<input type="text" id="video_url" class="form-control input-sm" placeholder="">
				</div>
				<div class="col-md-3" style="padding-top: 26px;">
					<button type="button" id="btn_salvar_video" class="btn btn-primary">
						<i class="fa fa-plus"></i> Adicionar Vídeo
					</button>
				</div>

				<div class="col-md-4">
					<div id="videos_loading" style="display:none;" class="alert alert-success mt10 mb0 waypoint animation_bottom animated">
						<i class="fa fa-refresh fa-spin"></i> Processando vídeo...
					</div>
				</div>
			</div>


			<div class="list-videos mt30"> </div>

			<hr class="mt50">

		</div>















		<?php $ID_TAB = 7; ?>

		<div id="tab<?=$ID_TAB?>" class="tab-pane <?=($_GET['tab']==$ID_TAB?'active':'');?> animation_bottom animated">

			<h3>Ítens</h3>
			<div id="buttons"> <?php btn_add_item('', 'caracteristicas-empreendimento.php'); ?> </div>
			<div class="mt40">
				<?php echo getImovelItensCaracteristicasCheck( $q ? $q->caracteristicas_imovel : $_POST['caracteristicas_imovel'] , 'caracteristicas_imovel', 2); ?>
			</div>

		</div>



		<?php $ID_TAB = 8; ?>

		<div id="tab<?=$ID_TAB?>" class="tab-pane <?=($_GET['tab']==$ID_TAB?'active':'');?> animation_bottom animated">

			<h3>Ítens</h3>
			<div id="buttons"> <?php btn_add_item('', 'caracteristicas-lazer.php'); ?> </div>
			<div class="mt40">
				<?php echo getImovelItensCaracteristicasCheck( $q ? $q->caracteristicas_imovel : $_POST['caracteristicas_imovel'] , 'caracteristicas_imovel', 3); ?>
			</div>

		</div>



		<?php $ID_TAB = 9; ?>

		<div id="tab<?=$ID_TAB?>" class="tab-pane <?=($_GET['tab']==$ID_TAB?'active':'');?> animation_bottom animated">

			<h3>Ítens</h3>
			<div id="buttons"> <?php btn_add_item('', 'caracteristicas-seguranca.php'); ?> </div>
			<div class="mt40">
				<?php echo getImovelItensCaracteristicasCheck( $q ? $q->caracteristicas_imovel : $_POST['caracteristicas_imovel'] , 'caracteristicas_imovel', 4); ?>
			</div>

		</div>




		<?php $ID_TAB = 10; ?>

		<div id="tab<?=$ID_TAB?>" class="tab-pane <?=($_GET['tab']==$ID_TAB?'active':'');?> animation_bottom animated">

			<h3>Ítens</h3>
			<div id="buttons"> <?php btn_add_item('', 'caracteristicas-imovel.php'); ?> </div>
			<div class="mt40">
				<?php echo getImovelItensCaracteristicasCheck( $q ? $q->caracteristicas_imovel : $_POST['caracteristicas_imovel'] , 'caracteristicas_imovel', 1); ?>
			</div>

		</div>







		<input type="hidden" name="id" 	   			id="id" 	value="<?php echo $id ?? ''; ?>"  />
		<input type="hidden" name="id_pai" 			id="id_pai" value="<?php echo (int) ($id_pai ?? 0); ?>" >
		<input type="hidden" name="tipo_pai" 		id="tipo_pai" value="<?php echo e($tipo_pai ?? 'construtora'); ?>" >
		<input type="hidden" name="id_conta" 		id="id_conta" value="<?php echo (int) ($idContaCorretorPai ?? 0); ?>" >
		<input type="hidden" name="action" 			value="<?php echo $id ? 'alterar' : 'adicionar'; ?>" />
		<input type="hidden" name="cat_imagens" 	id="cat_imagens" value="" />
		<input type="hidden" name="tabela" 			id="tabela" 	value="<?php echo $__TABLE__; ?>" />
		<input type="hidden" name="tabela_img" 		id="tabela_img" value="<?php echo $__TABLE__IMG; ?>" />

		<input type="hidden" name="http_path_img"  id="http_path_img" value="<?php echo $HTTP_UPLOADS_IMG; ?>" />
		<input type="hidden" name="root_path_img"  id="root_path_img" value="<?php echo $ROOT_UPLOADS_IMG; ?>" />

	</div>

</form>




<?php include GESTOR_INCLUDES . 'modal-upload.php'; ?>

<?php get_footer_gestor(); ?>