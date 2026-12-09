<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;
require_once GESTOR_CLASS . 'imageUploadComponent.php';



# HEADERS
$_header['titulo'] = $tituloFormularioConstrutora;


add_javascript([
	'jquery.tinymce.js',
	'script.textarea.js',
	'jquery.maskedinput.min.js',
	'form-construtoras.js',
	"jquery.lightbox.min.js",
	"chart.js",
	"form-construtoras-estatisticas.js",
]);

add_style([
	'css/jquery-ui.css',
	"css/lightbox.css",
]);


get_header_gestor();
get_barra_header();
?>

<form name="form" id="form" action="" method="post" enctype="multipart/form-data" role="form">
	<div id="buttons">
		<div class="pull-left">
			<?php
			btn_save();
			if ($q && $categoriaUser === 'master') {
				$qtdAnunciosBtn = count($qAnuncios ?? []);
				echo '<a class="btn btn-sm btn-danger btn-deletar-construtora" 
					href="#" 
					data-delete-url="'.HTTP_GESTOR.'list/'.SELF_PAG.'?id='.$id.'&delete=1"
					data-force-url="'.HTTP_GESTOR.'list/'.SELF_PAG.'?id='.$id.'&delete=1&force=1"
					data-qtd-anuncios="'.$qtdAnunciosBtn.'">
					<span class="fa fa-trash"></span> Deletar
				</a>';
			}
			if ($q) btn_view_site(HTTP.'/construtora/'.$q->permalink);
			if ($q) btn_resend_welcome_email(HTTP_GESTOR.'form/'.SELF_PAG.'?id='.$id.'&resend_welcome=1');
			?>
		</div>
		
		<div class="pull-right">
			<?php

			if ($q) {
				echo '<a class="btn btn-sm btn-warning" href="'.HTTP_GESTOR . 'form/contratos.php?id=' . (int) $q->id .'">
					<i class="fa fa-file-text"></i> Gerenciar Contrato
				</a>';
			}

			btn_add();
			btn_back();
			?>
		</div>
	</div>


	<ul id="tab-nav" class="nav nav-tabs">
		<?php get_tab_item('1', 'Geral'); ?>

		<?php if($categoriaUser === 'master') : ?>
			<?php get_tab_item('2', 'Empreendimentos ('.count($qItens ?? []).')', $q); ?>
			<?php get_tab_item('4', 'Plantas / Anúncios ('.count($qAnuncios ?? []).')', $q); ?>
		<?php endif; ?>

		<?php get_tab_item('5', 'Histórico ('.count($qHistorico ?? []).')', $q); ?>
		<?php get_tab_item('6', 'Estatísticas', $q); ?>
		<?php get_tab_item('7', 'Teste de envio', $q); ?>
	</ul>


	<div class="tab-content">
		<div id="tab1" class="tab-pane <?=( $_GET['tab']==''?'active':'');?> animation_bottom animated">
			<fieldset>
				<div class="row">
				<div class="form-group col-md-2"> <?php get_checkbox_switch('status', 'Status', $q->status); ?> </div>
				<div class="form-group col-md-3"> <?php get_checkbox_switch('nao_desativar_apos_periodo_gratuito', 'Não desativar após período gratuito', $q->nao_desativar_apos_periodo_gratuito); ?> </div>
				
				<div class="form-group col-md-1"></div> 
					<div class="form-group col-md-2"> <?php get_input_text('id', 'ID', $q->id, '', null, null, true); ?> </div>
					<div class="form-group col-md-2"> <?php get_input_text('atualizado', 'Atualizado em', data($q->atualizado, DATETIME_FORMAT), '', null, null, true); ?> </div>
					<div class="form-group col-md-2"> <?php get_input_text('criado', 'Cadastrado em', data($q->criado, DATETIME_FORMAT), '', null, null, true); ?> </div>
				</div>


				<h3 class="mt40">Informações Cadastrais</h3>

				<div class="row mt20">
					<div class="form-group col-md-4"> <?php get_input_text('razao_social', 'Razão Social', $q->razao_social, 'required'); ?> </div>
					<div class="form-group col-md-4"> <?php get_input_text('nome_fantasia', 'Nome Fantasia', $q->nome_fantasia, 'required'); ?> </div>
					<div class="form-group col-md-4"> <?php get_input_text('nome_responsavel', 'Nome Responsável', $q->nome_responsavel); ?> </div>
					
					<div class="form-group col-md-2"> <?php get_input_text('cnpj', 'CNPJ', formata_cpf_cnpj($q->cnpj)); ?> </div>
					<div class="form-group col-md-2"> <?php get_input_text('ie', 'Inscrição Estadual', $q->ie); ?> </div>
					<div class="form-group col-md-2"> <?php get_input_text('celular', 'Telefone Celular / WhatsApp', $q->celular, 'required'); ?> </div>
					<div class="form-group col-md-2"> <?php get_input_text('telefone_comercial', 'Telefone Comercial', $q->telefone_comercial); ?> </div>
					<div class="form-group col-md-4"> <?php get_input_text('cargo', 'Cargo', $q->cargo); ?> </div>
				</div>



				<h3 class="mt40">E-mails</h3>

				<div class="row mt20">
					<div class="form-group col-md-4"> <?php get_input_text('email', 'E-mail - Login', $q->email, 'required', null, null, (bool) $q ); ?> </div>
					<div class="form-group col-md-4"> <?php get_input_text('email_cobranca', 'E-mail de Cobrança', $q->email_cobranca); ?> </div>
					<div class="form-group col-md-4"> <?php get_input_text('email_propostas', 'E-mail de Propostas', $q->email_propostas); ?> </div>
				</div>


				<!-- <h3 class="mt40">Acesso ao Portal</h3>

				<div class="row mt20">
					<div class="form-group col-md-4"> <?php get_input_text('senha', 'Senha de acesso', ''); ?> </div>
					<div class="form-group col-md-4"> <?php get_input_text('senha_confirm', 'Confirmar senha de acesso', ''); ?> </div>
					<div class="form-group col-md-4">
						<p class="help-block mt30"><small>Deixe os campos em branco se não deseja alterar a senha de acesso ao portal do anunciante.</small></p>
					</div>
				</div> -->





				<h3 class="mt40">Plano / Financeiro</h3>

				<div class="row mt40">
					<div class="form-group col-md-3">
						<label for="id_plano">Plano de Anúncio *</label>
						<?php if (!empty($q->id)) : ?>
							<select class="form-control input-lg" id="id_plano" disabled>
								<option value="">Selecione</option>
								<?php echo getPlanosAnunciosOptions(($q ? $q->id_plano : ($_POST['id_plano'] ?? null))); ?>
							</select>
							<input type="hidden" name="id_plano" value="<?= (int) ($q->id_plano ?? 0); ?>">
						<?php else : ?>
							<select class="form-control input-lg" id="id_plano" name="id_plano" required>
								<option value="">Selecione</option>
								<?php echo getPlanosAnunciosOptions(($q ? $q->id_plano : ($_POST['id_plano'] ?? null))); ?>
							</select>
						<?php endif; ?>

						<?php if (!empty($q->id)) : ?>
							<label for="id_plano" class="mt20"><i class="fa fa-exclamation-triangle"></i> Atenção:<br> Para alterar o plano ou dados financeiros, utilize o módulo Financeiro</label>
							<p class="help-block mt10 mb0">
								<a class="btn btn-sm btn-success" href="<?= HTTP_GESTOR . 'form/financeiro.php?id=' . (int) $q->id; ?>">
									<i class="fa fa-cog"></i> Gerenciar Financeiro
								</a>
							</p>
						<?php endif; ?>
					</div>

					<div class="form-group col-md-2">
						<label for="dia_vencimento">Dia de Vencimento</label>
						<?php if (!empty($q->id)) : ?>
							<select class="form-control input-lg" id="dia_vencimento" disabled>
								<option value="">Selecione</option>
								<?php
								$diaVencimentoSelecionado = (string) ($q ? $q->dia_vencimento : ($_POST['dia_vencimento'] ?? ''));
								foreach ([1, 5, 10, 15, 20, 25] as $diaVencimento) {
									$selected = ((string) $diaVencimento === $diaVencimentoSelecionado) ? ' selected' : '';
									echo '<option value="' . $diaVencimento . '"' . $selected . '>' . $diaVencimento . '</option>';
								}
								?>
							</select>
							<input type="hidden" name="dia_vencimento" value="<?= (int) ($q->dia_vencimento ?? 10); ?>">
						<?php else : ?>
							<select class="form-control input-lg" id="dia_vencimento" name="dia_vencimento" required>
								<option value="">Selecione</option>
								<?php
								$diaVencimentoSelecionado = (string) ($q ? $q->dia_vencimento : ($_POST['dia_vencimento'] ?? ''));
								foreach ([1, 5, 10, 15, 20, 25] as $diaVencimento) {
									$selected = ((string) $diaVencimento === $diaVencimentoSelecionado) ? ' selected' : '';
									echo '<option value="' . $diaVencimento . '"' . $selected . '>' . $diaVencimento . '</option>';
								}
								?>
							</select>
						<?php endif; ?>
					</div>

					<!-- <div class="form-group col-md-2 mb0">
						<?php //get_input_text('qtd_anuncios_destaques', 'Quantidade de Destaques', ($q ? $q->qtd_anuncios_destaques : ($_POST['qtd_anuncios_destaques'] ?? 0)), '', 'number input-lg'); ?>
						<p class="help-block"><small id="qtd-destaques-help"></small></p>
					</div> -->

					<?php if (!empty($q->id)) : ?>
					<div class="form-group col-md-2">
						<label>Destaques Ativos</label>
						<h4 class="form-control-static"><?= $qtdDestaquesAtivos > 0 ? $qtdDestaquesAtivos : '-'; ?></h4>
					</div>
					<?php endif; ?>

				</div>












				<h3 class="mt40">Endereço</h3>

				<div class="row mt20">

					<div class="form-group col-md-2">
						<label for="cep">Cep *</label>
						<div style="position:relative;">
							<?php get_input_text('cep', null, $q->cep, 'required'); ?>
							<span id="cep-spinner" style="display:none; position:absolute; right:10px; top:50%; transform:translateY(-50%); font-size:12px; color:#999;">Buscando...</span>
						</div>
					</div>

					<div class="form-group col-md-3">
						<label>Estado *</label>
						<select class="form-control input-sm" name="uf" id="estado" required>
							<option value="">Selecione</option>
							<?php echo get_estado(($q ? $q->uf : $_POST['uf'])); ?>
						</select>
					</div>

					<div class="form-group col-md-3">
						<label>Cidade *</label>
						<select class="form-control input-sm" name="cidade" id="cidade" required>
							<option value="">Selecione</option>
							<?php if($q) if($q->uf) echo get_cidades(($q?$q->uf:$_POST['uf']), ($q?$q->cidade:$_POST['cidade'])); ?>
						</select>
					</div>

					<div class="form-group col-md-4"> <?php get_input_text('bairro', 'Bairro', $q->bairro); ?> </div>
				</div>

				<div class="row">
					<div class="form-group col-md-4"> <?php get_input_text('endereco', 'Endereço', $q->endereco); ?> </div>
					<div class="form-group col-md-2"> <?php get_input_text('numero', 'Número', $q->numero); ?> </div>
					<div class="form-group col-md-2"> <?php get_input_text('complemento', 'Complemento', $q->complemento); ?> </div>
				</div>




				<h3 class="mt40">Sobre a construtora</h3>

				<div class="row mt20">

					<div class="form-group col-md-12"> <?php get_input_text_link('site', 'Site', $q->site); ?> </div>

					<div class="form-group col-md-7">
						<?php get_input_textarea('descricao', 'Descrição', stripslashes( ($q ? $q->descricao : $_POST['descricao']) ?? '' ), null, null, null, null, 15); ?>
					</div>

					<div class="mt20 form-group col-md-5">
						<div class="well ">
							<?php
							$imgUpload = new ImageUploadComponent('logotipo', 'Logotipo', $q->logotipo);
							$imgUpload->setObs('A imagem será redimensionada para no máximo 400px de largura.');
							$imgUpload->setWidthHtml(400);
							$imgUpload->render();
							?>
						</div>
					</div>
				</div>

			</fieldset>
		</div>










		



		<?php $ID_TAB = 2; ?>

		<div id="tab<?=$ID_TAB?>" class="tab-pane <?=($_GET['tab']==$ID_TAB?'active':'');?> animation_bottom animated">

			<h3>Empreendimentos</h3>

			<div id="buttons">
	            <?php btn_add_item($id, 'construtoras-empreendimentos.php'); ?>
	        </div>

			<div class="table-responsive">
	            <table class="table table-sort table-striped table-hover" data-table="<?=$__TABLE__CHILD?>">
	                <thead>
		                <tr>
		                    <th data-sorter="false">Título</th>
		                    <th data-sorter="false">Categoria</th>
		                    <th data-sorter="false">Estágio</th>
		                    <th data-sorter="false">Cidade</th>
		                    <th data-sorter="false">Bairro</th>
                    		<th data-sorter="false">Status</th>
		                    <th data-sorter="false" class="actions text-center" >Ações</th>
		                    <!-- <th data-sorter="false" class="order text-center" >Ordenar</th> -->
		                </tr>
	                </thead>
	                <tbody>
	                <?php foreach($qItens as $rs) { ?>
	                    <tr id="<?=$rs->id; ?>" class="ui-state-default">
	                        <td class="pl-tb">
								<a class="thumb-imovel-link" href="<?= e(HTTP_GESTOR . 'form/construtoras-empreendimentos.php?id=' . $rs->id . '&id_pai=' . $id); ?>" title="Editar">
									<?php if (!empty($rs->thumb_arquivo)) : ?>
										<img class="thumb-imovel" src="<?= e(HTTP_UPLOADS_IMOVEIS . 'tb-' . $rs->thumb_arquivo); ?>" alt="<?= e($rs->titulo); ?>">
									<?php endif; ?>
									<strong><?= e($rs->titulo); ?></strong>
								</a>
	                        </td>
	                        <td><?=getImovelCategoria($rs->categoria); ?></td>
	                        <td><?=getImovelEstagioObra($rs->estagio_obra); ?></td>
	                        <td><?=get_cidade_nome($rs->cidade); ?></td>
	                        <td><?=$rs->bairro; ?></td>
                        	<td><?=get_status($rs->status); ?></td>
	                        <td class="text-center">
	                        	<?php
	                        	btn_edit_item($id, $rs->id, 'construtoras-empreendimentos.php');
	                        	btn_delete_item($id, $rs->id, 'del_item_3', $ID_TAB);
	                        	?>
	                        </td>
	                        <?php //btn_sort(); ?>
	                    </tr>
	                <?php } ?>
	                </tbody>
				</table>
	        </div>

		</div>



















		<?php $ID_TAB = 4; ?>

		<div id="tab<?=$ID_TAB?>" class="tab-pane <?=($_GET['tab']==$ID_TAB?'active':'');?> animation_bottom animated">

			<h3>Plantas</h3>

			<div class="table-responsive">
	            <table class="table table-sort table-striped table-hover">
	                <thead>
		                <tr>
		                    <th data-sorter="false">Ref.</th>
		                    <th data-sorter="false">Título</th>
		                    <th data-sorter="false">Empreendimento</th>
		                    <th data-sorter="false">Tipo</th>
		                    <th data-sorter="false">Metragem</th>
		                    <th data-sorter="false">Valor</th>
		                    <th data-sorter="false" class="text-center">Planta</th>
		                    <th data-sorter="false" class="text-center">Destaque</th>
		                    <th data-sorter="false">Status</th>
		                    <th data-sorter="false" class="actions text-center">Ações</th>
		                </tr>
	                </thead>
	                <tbody>
	                <?php if (!empty($qAnuncios)) { ?>
	                <?php foreach($qAnuncios as $rs) { ?>
	                    <tr id="<?=$rs->id; ?>">
	                        <td class="xpl-tb"><?=$rs->id ?: '-'; ?></td>
	                        <td class="pl-tb">
								<a class="thumb-imovel-link" href="<?= e(HTTP_GESTOR . 'form/imoveis.php?id=' . $rs->id); ?>" title="Editar">
									<?php if (!empty($rs->thumb_arquivo)) : ?>
										<img class="thumb-imovel" src="<?= e(HTTP_UPLOADS_IMOVEIS . 'tb-' . $rs->thumb_arquivo); ?>" alt="<?= e($rs->titulo); ?>">
									<?php endif; ?>
									<strong><?= e($rs->titulo); ?></strong>
								</a>
	                        </td>
	                        <td><?= e($rs->empreendimento); ?></td>
	                        <td><?= e($rs->planta_tipo ?: '-'); ?></td>
	                        <td><?= e($rs->carac_metragem ? $rs->carac_metragem . ' m²' : '-'); ?></td>
	                        <td>R$ <?=moeda($rs->preco ?: 0); ?></td>
	                        <td class="text-center"><?=((int) ($rs->qtd_plantas ?? 0) > 0 ? '<span class="label label-success">Sim</span>' : '<span class="label label-default">Não</span>'); ?></td>

	                        <td class="text-center"><?=((int) ($rs->destaque ?? 0) === 1 ? '<span class="label label-success">Sim</span>' : '<span class="label label-default">Não</span>'); ?></td>
	                        
							<td><?=get_status($rs->status); ?></td>

	                        <td class="text-center">
	                        	<a class="btn unlocked" href="<?=HTTP_GESTOR?>form/imoveis.php?id=<?=$rs->id; ?>" title="Editar">
	                        		<img src="<?=ASSETS_GESTOR?>img/edit.svg">
	                        	</a>

								<a class="btn xbtn-xs xbtn-default" href="<?=HTTP?>/imovel/<?=$rs->permalink; ?>/<?=$rs->id; ?>" target="_blank" title="Ver no site">
									<img src="<?=ASSETS_GESTOR?>img/external-link.svg">
								</a>
	                        </td>
	                    </tr>
	                <?php } ?>
	                <?php } else { ?>
	                    <tr>
	                        <td colspan="10" class="text-center">Nenhum anúncio cadastrado para esta construtora.</td>
	                    </tr>
	                <?php } ?>
	                </tbody>
				</table>
	        </div>

		</div>















		<?php $ID_TAB = 5; ?>

		<div id="tab<?=$ID_TAB?>" class="tab-pane <?=($_GET['tab']==$ID_TAB?'active':'');?> animation_bottom animated">

			<h3><i class="fa fa-history"></i> Histórico</h3>

			<?php
			$historicoResumo = [
				'total' 	=> 0,
				'cadastro' 	=> 0,
				'plano' 	=> 0,
				'emails' 	=> 0,
				'contrato' 	=> 0,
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











		<?php $ID_TAB = 6; ?>
		<div id="tab<?= $ID_TAB; ?>" class="tab-pane <?= ($_GET['tab'] == $ID_TAB ? 'active' : ''); ?> animation_bottom animated">

			<h3>Estatísticas</h3>

			<?php if (empty($q) || empty($q->id)) : ?>
				<div class="alert alert-info mt30 mb0">Salve a construtora para visualizar as estatísticas.</div>
			<?php else : ?>
				<div class="row dashboard-admin-cards mt20">
					<?php
					get_card_dashboard((int) ($qEstatisticasConstrutora->cards_exibidos_total ?? 0), 'Exibições de Cards', 'eye', 'blue', 3, '', ['featured' => true, 'hide_badge' => true]);
					get_card_dashboard((int) ($qEstatisticasConstrutora->pagina_imovel_total ?? 0), 'Visualizações Página do Imóvel', 'building', 'green', 3, '', ['featured' => true, 'hide_badge' => true]);
					get_card_dashboard((int) ($qEstatisticasConstrutora->cliques_total ?? 0), 'Cliques', 'mouse-pointer', 'yellow', 3, '', ['featured' => true, 'hide_badge' => true]);
					get_card_dashboard(number_format($ctrConstrutora, 2, ',', '.') . '%', 'CTR %', 'line-chart', 'purple', 3, '', ['featured' => true, 'hide_badge' => true]);
					get_card_dashboard((int) ($qEstatisticasConstrutora->propostas_total ?? 0), 'Propostas', 'envelope', 'red', 3, '', ['featured' => true, 'hide_badge' => true]);
					get_card_dashboard((int) ($qEstatisticasConstrutora->perguntas_total ?? 0), 'Perguntas', 'question-circle', 'blue', 3, '', ['featured' => true, 'hide_badge' => true]);
					get_card_dashboard((int) ($qEstatisticasConstrutora->simulacoes_total ?? 0), 'Simulações', 'usd', 'purple', 3, '', ['featured' => true, 'hide_badge' => true]);
					get_card_dashboard((int) ($qEstatisticasConstrutora->leads_whatsapp_total ?? 0), 'Lead WhatsApp', 'comment', 'green', 3, '', ['featured' => true, 'hide_badge' => true]);
					?>
				</div>

				<div class="row mt30">
					<div class="col-md-12">
						<div class="panel panel-default">
							<div class="panel-heading">
								<h4 class="panel-title">Exibições de Cards por Mês (todos os imóveis)</h4>
							</div>
							<div class="panel-body">
								<div class="chart-container" style="position: relative; height: 350px;">
									<canvas id="chart-cards-mensal-construtora"></canvas>
								</div>
								<?php if (empty($dadosGraficoCardsMensalConstrutora['labels'])) : ?>
									<div class="alert alert-info mt10 mb0 text-center">Sem dados de exibição mensal para esta construtora.</div>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>
			<?php endif; ?>
		</div>









		<?php $ID_TAB = 7; ?>
		<div id="tab<?= $ID_TAB; ?>" class="tab-pane <?= ($_GET['tab'] == $ID_TAB ? 'active' : ''); ?> animation_bottom animated">

			<h3><i class="fa fa-envelope"></i> Teste de Envio de E-mail</h3>

			<p class="help-block">Envie um e-mail de teste para verificar se as configurações de SMTP estão funcionando corretamente.</p>

			<?php if (empty($q) || empty($q->id)) : ?>
				<div class="alert alert-info mt30 mb0">Salve a construtora primeiro para poder enviar um e-mail de teste.</div>
			<?php else : ?>
				<div class="row mt20">
					<div class="col-md-5">
						<div class="panel panel-default">
							<div class="panel-body">
								<div class="form-group">
									<label for="teste-email-destino">E-mail de destino</label>
									<input type="email" class="form-control input-lg" id="teste-email-destino"
										value="<?= e($q->email); ?>"
										placeholder="email@construtora.com.br">
									<p class="help-block">O e-mail será enviado para este endereço. Por padrão, usa o e-mail de login da construtora.</p>
								</div>

								<hr>

								<div class="form-group">
									<button type="button" class="btn btn-primary btn-lg" id="btn-teste-email">
										<i class="fa fa-send"></i> Enviar Teste
									</button>
									<span id="teste-email-spinner" style="display:none; margin-left:10px;">
										<i class="fa fa-spinner fa-spin"></i> Enviando...
									</span>
								</div>

								<div id="teste-email-resultado" class="mt20" style="display:none;"></div>
							</div>
						</div>
					</div>
				</div>
			<?php endif; ?>
		</div>







</div>







	</div>

	<input type="hidden" name="id" 		id="id" value="<?php echo $id ?? ''; ?>" />
	<input type="hidden" name="action"  value="<?php echo $id ? 'alterar' : 'adicionar'; ?>" />
	<input type="hidden" name="tabela" id="tabela" value="<?php echo $__TABLE__; ?>" />

	<script type="application/json" id="chart-cards-mensal-construtora-data"><?php echo json_encode($dadosGraficoCardsMensalConstrutora, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>

		<script>
		// Confirmação de exclusão da construtora (duas etapas se houver anúncios)
		document.addEventListener('DOMContentLoaded', function () {
			var btn = document.querySelector('.btn-deletar-construtora');
			if (!btn) return;

			btn.addEventListener('click', function (e) {
				e.preventDefault();

				var qtdAnuncios = parseInt(btn.getAttribute('data-qtd-anuncios')) || 0;
				var deleteUrl   = btn.getAttribute('data-delete-url');
				var forceUrl    = btn.getAttribute('data-force-url');

				// Etapa 1: confirmação inicial
				Swal.fire({
					title: 'Atenção',
					text: 'Você realmente deseja excluir esta construtora?',
					icon: 'warning',
					showCancelButton: true,
					confirmButtonColor: '#d9534f',
					cancelButtonColor: '#37ba6b',
					confirmButtonText: 'Sim, excluir',
					cancelButtonText: 'Cancelar',
					focusCancel: true
				}).then(function (result1) {
					if (!result1.value) return;

					if (qtdAnuncios > 0) {
						// Etapa 2: construtora tem anúncios — confirmação reforçada
						Swal.fire({
							title: 'Cuidado!',
							html: 'Esta construtora possui <b>' + qtdAnuncios + ' anúncio(s)</b> vinculado(s).<br><br>'
								+ 'Você tem certeza que deseja excluir o cadastro da construtora<br>'
								+ '<b>e todos os seus anúncios</b>?',
							icon: 'error',
							showCancelButton: true,
							confirmButtonColor: '#d9534f',
							cancelButtonColor: '#37ba6b',
							confirmButtonText: 'Sim, excluir tudo',
							cancelButtonText: 'Cancelar',
							focusCancel: true
						}).then(function (result2) {
							if (result2.value) {
								window.location.href = forceUrl;
							}
						});
					} else {
						// Sem anúncios: vai direto para exclusão normal
						window.location.href = deleteUrl;
					}
				});
			});
		});
		</script>





<?php get_footer_gestor(); ?>
