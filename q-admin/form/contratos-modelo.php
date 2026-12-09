<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;


# HEADERS
$_header['titulo'] = ($id ? 'Editar' : 'Novo') . ' Contrato';


add_javascript([
	'jquery.tinymce.js',
	'script.textarea.js',
]);

add_style([
	'css/jquery-ui.css',
]);


get_header_gestor();
get_barra_header();
?>

<form name="form" id="form" action="" method="post" enctype="multipart/form-data" role="form">
	<div id="buttons">
		<div class="pull-left">
			<?php
			btn_save();
			if ($q) btn_delete_form($id);
			?>
		</div>
		<div class="pull-right">
			<?php
			// btn_add();
			btn_back();
			?>
		</div>
	</div>

	<ul id="tab-nav" class="nav nav-tabs">
		<?php get_tab_item('1', 'Geral'); ?>
	</ul>

	<div class="tab-content">
		<div id="tab1" class="tab-pane <?=( $_GET['tab']==''?'active':'');?> animation_bottom animated">
			<fieldset>
				<div class="row">
					<div class="form-group col-md-2"> <?php get_checkbox_switch('status', 'Status', $q->status); ?> </div>
					<div class="form-group col-md-10"></div>
				</div>

				<div class="row mt20">
					<div class="form-group col-md-6"> <?php get_input_text('titulo', 'Título', $q->titulo, 'required'); ?> </div>
					<div class="form-group col-md-6">
						<?php get_input_text('atualizado_em', 'Atualizado em', !empty($q->atualizado) ? data($q->atualizado, DATETIME_FORMAT) : '-', null, null, null, true); ?>
					</div>
				</div>

				<div class="row mt20">
					<div class="form-group col-md-12">
						<div class="well mb15">
							<strong>Placeholders disponíveis</strong>
							<p class="help-block mt10 mb10">Use estes marcadores no conteúdo do contrato. Eles serão substituídos automaticamente pelos dados da construtora.</p>
							
                            <div class="row mt20">
								<div class="col-md-4">
									<h4><strong>Dados da construtora</strong></h4>

									<ul class="list-unstyled mt20 mb10" style="line-height: 1.8;">
										<li class="mb5"><strong class="label label-primary">{{razao_social}}</strong> Razão social</li>
										<li class="mb5"><strong class="label label-primary">{{nome_fantasia}}</strong> Nome fantasia</li>
										<li class="mb5"><strong class="label label-primary">{{nome_responsavel}}</strong> Nome do responsável</li>
										<li class="mb5"><strong class="label label-primary">{{cargo}}</strong> Cargo</li>
										<li class="mb5"><strong class="label label-primary">{{cnpj}}</strong> CNPJ formatado</li>
										<li class="mb5"><strong class="label label-primary">{{ie}}</strong> Inscrição estadual</li>
										<li class="mb5"><strong class="label label-primary">{{email}}</strong> E-mail principal</li>
										<li class="mb5"><strong class="label label-primary">{{telefone_comercial}}</strong> Telefone comercial</li>
										<li class="mb5"><strong class="label label-primary">{{celular}}</strong> Celular</li>
									</ul>
								</div>

								<div class="col-md-4">
									<h4><strong>Endereço</strong></h4>

									<ul class="list-unstyled mt20 mb10" style="line-height: 1.8;">
										<li class="mb5"><strong class="label label-primary">{{endereco}}</strong> Logradouro</li>
										<li class="mb5"><strong class="label label-primary">{{numero}}</strong> Número</li>
										<li class="mb5"><strong class="label label-primary">{{complemento}}</strong> Complemento</li>
										<li class="mb5"><strong class="label label-primary">{{bairro}}</strong> Bairro</li>
										<li class="mb5"><strong class="label label-primary">{{cidade}}</strong> Cidade</li>
										<li class="mb5"><strong class="label label-primary">{{uf}}</strong> UF</li>
										<li class="mb5"><strong class="label label-primary">{{cep}}</strong> CEP</li>
									</ul>
								</div>

                                <div class="col-md-4">
									<h4><strong>Dados do plano</strong></h4>

									<ul class="list-unstyled mt20 mb10" style="line-height: 1.8;">
                                        <li class="mb5"><strong class="label label-primary">{{plano_contratado}}</strong> Plano contratado</li>
										<li class="mb5"><strong class="label label-primary">{{valor_plano}}</strong> Valor do plano base</li>
										<li class="mb5"><strong class="label label-primary">{{valor_mensal}}</strong> Valor mensal total (plano + adicionais)</li>
										<li class="mb5"><strong class="label label-primary">{{empreendimentos_cadastrados}}</strong> Empreendimentos cadastrados</li>
										<li class="mb5"><strong class="label label-primary">{{destaques_contratados}}</strong> Destaques contratados</li>
										<li class="mb5"><strong class="label label-primary">{{destaques_bonificados}}</strong> Destaques bonificados</li>
										<li class="mb5"><strong class="label label-primary">{{empreendimentos_adicionais}}</strong> Empreendimentos adicionais</li>
										<li class="mb5"><strong class="label label-primary">{{data_vencimento}}</strong> Data de vencimento</li>
                                        <li class="mb5"><strong class="label label-primary">{{data_geracao}}</strong> Data de geração</li>
									</ul>
								</div>
							</div>
						</div>
						<label>Conteúdo do Contrato</label>
						<textarea name="conteudo" class="tinymce"><?= stripslashes(($q ? $q->conteudo : ($_POST['conteudo'] ?? ''))); ?></textarea>
					</div>
				</div>

				<div class="alert alert-info mt20 mb0">
					O conteúdo salvo aqui será usado como base para gerar contratos imutáveis para cada construtora.
				</div>

				<input type="hidden" name="id" value="<?php echo $id ?? ''; ?>" />
				<input type="hidden" name="action" value="<?php echo $id ? 'alterar' : 'adicionar'; ?>" />
			</fieldset>
		</div>
	</div>
</form>

<?php get_footer_gestor();