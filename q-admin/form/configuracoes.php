<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . 'configuracoes.php';


add_javascript([
	'jquery.money.js',
	'form-config.js'
]);


# HEADERS
$_header['titulo'] = 'Editar Configurações';
$_header['icon']   = 'cog';


get_header_gestor();
get_barra_header();
?>

<form name="form" id="form" action="" method="post" enctype="multipart/form-data" role="form">
	<input type="hidden" name="csrf_configuracoes_token" value="<?= e($csrfConfiguracoesToken); ?>" />
	<div id="buttons">
		<div class="pull-left">
			<button class="btn btn-sm btn-success" type="submit" name="submit"><span class="glyphicon glyphicon-ok"></span> Salvar</button>
		</div>
	</div>

	<ul id="tab-nav" class="nav nav-tabs">
		<?php get_tab_item('1', 'Dados do Site'); ?>
		<?php get_tab_item('2', 'Envio de E-mails', true); ?>
		<?php get_tab_item('3', 'Google Analytics e Código Html', true); ?>
		<?php get_tab_item('6', 'Preços', true); ?>
		<?php get_tab_item('8', 'Imóveis - Ótimo Preço', true); ?>
		
		<?php if( LOCALHOST ) get_tab_item('5', 'Banco de Dados', true); ?>
		
		<?php get_tab_item('4', 'Ações', true); ?>
		<?php get_tab_item('7', 'Agendamentos ativos', true); ?>
	</ul>

	


	<div class="tab-content">
		<div id="tab1" class="tab-pane <?=($_GET["tab"]=="" && !isset($_POST['reset_valor_abaixo_mercado'])?"active":""); ?> waypoint animation_bottom animated">

			<fieldset>
			
				<h3>Dados do Site</h3>
				<br>

				<div class="row">

					<div class="form-group col-md-6">
						<?php get_input_text('nome_empresa', 'Título do Site <small>( Usado no título da página - Title )</small>', $q->nome_empresa, 'required'); ?>
					</div>

					<div class="form-group col-md-3">
						<label>Telefone Fixo</label>
						<input type="text" class="form-control input-sm" name="telefone" value="<?php echo $q->telefone; ?>" />
					</div>
					<div class="form-group col-md-3">
						<label>Celular e WhatsApp</label>
						<input type="text" class="form-control input-sm" name="celular" required value="<?php echo $q->celular; ?>" />
					</div>
					<!-- <div class="form-group col-md-3">
						<label>Celular Adicional</label>
						<input type="text" class="form-control input-sm" name="celular2" value="<?php echo $q->celular2; ?>" />
					</div> -->
				</div>



				<div class="row">
					<div class="form-group col-md-6">
						<?php get_input_text('texto_whatsapp', 'Texto Botão WhatsApp', $q->texto_whatsapp) ?>
					</div>
					<!-- <div class="form-group col-md-6">
						<label>E-mail de recebimento do Trabalhe Conosco *</label>
						<input type="text" class="form-control input-sm" name="email_trabalhe_conosco" required value="<?php echo $q->email_trabalhe_conosco; ?>" />
					</div> -->
				</div>


				<div class="row">
					<div class="form-group col-md-6">
						<label>Endereço</label>
						<textarea name="endereco" class="form-control" rows="3"><?php echo ($q ? $q->endereco : $_POST['endereco']); ?></textarea>
					</div>

					<div class="form-group col-md-2">
						<?php get_checkbox_switch('show_pre_load', 'Mostra tela de abertura', $q->show_pre_load); ?>
					</div>

					<div class="form-group col-md-2">
						<?php get_checkbox_switch('show_btn_whatsapp_fixed', 'Mostrar botão flutuante WhatsApp', $q->show_btn_whatsapp_fixed); ?>
					</div>
				</div>





				<h3 class="mt50">Redes Sociais</h3>
				<br>

				<div class="row">
					<div class="form-group col-md-6">
						<?php get_input_text_link('instagram', 'INSTAGRAM', $q->instagram); ?>
					</div>
					<div class="form-group col-md-6">
						<?php get_input_text_link('facebook', 'FACEBOOK', $q->facebook); ?>
					</div>
					<div class="form-group col-md-6">
						<?php get_input_text_link('youtube', 'YOUTUBE', $q->youtube); ?>
					</div>
					<div class="form-group col-md-6">
						<?php get_input_text_link('twitter', 'X / TWITTER', $q->twitter); ?>
					</div>
					<div class="form-group col-md-6">
						<?php get_input_text_link('linkedin', 'LINKEDIN', $q->linkedin); ?>
					</div>
					<div class="form-group col-md-6">
						<?php get_input_text_link('behance', 'BEHANCE', $q->behance); ?>
					</div>
					<div class="form-group col-md-6">
						<?php get_input_text_link('tiktok', 'TIKTOK', $q->tiktok); ?>
					</div>
				</div>

				<br>

				<input type="hidden" name="id" value="<?php echo ($id?$id:""); ?>" />
				<input type="hidden" name="action" value="<?php echo ($id?'alterar':'adicionar'); ?>" />
			</fieldset>

		</div>




	





		<div id="tab2" class="tab-pane <?=($_GET["tab"]=="2" ? "active" : ""); ?> waypoint animation_bottom animated">

			<h3>Definição dos E-mails para recebimento</h3>
			<strong>Atenção:</strong> Certifique-se que os e-mails informados abaixo estão corretos e funcionando, caso tenha sido informado errado, o envio no site não funcionará.
			<br><br>
			Obs: Utilize a vírgula para separar os e-mails. Exemplo: email@mail.com, email2@mail.com


			<div class="row mt40">
				<div class="form-group col-md-4"> <?php get_input_text('email_contato', 'Formulário de Contato', $q->email_contato, 'required'); ?> </div>
				<div class="form-group col-md-4"> <?php get_input_text('email_anuncie', 'Formulário de Anuncie', $q->email_anuncie, 'required'); ?> </div>
				<div class="form-group col-md-4"> <?php get_input_text('email_newsletter', 'Formulário de Newsletter', $q->email_newsletter, 'required'); ?> </div>
			</div>

			<div class="row mt30">
				<div class="form-group col-md-6"> <?php get_input_text('email_tenho_interesse', 'Formulário de Tenho Interesse - Imóvel', $q->email_tenho_interesse, 'required'); ?> </div>
				<div class="form-group col-md-6"> <?php get_input_text('email_duvidas', 'Formulário de Dúvidas - Imóvel', $q->email_duvidas, 'required'); ?> </div>
				<div class="form-group col-md-6"> <?php get_input_text('email_denuncia', 'Formulário de Denúncia - Imóvel', $q->email_denuncia, 'required'); ?> </div>
				<div class="form-group col-md-6"> <?php get_input_text('email_financiamento', 'Formulário de Financiamento - Imóvel', $q->email_financiamento, 'required'); ?> </div>
			</div>







			<h3 class="mt50">Dados de SMTP <small>(E-mail de envio)</small></h3>
			<br>

			<div class="row">
				<div class="form-group col-md-4">
					<label>Servidor de saída</label>
					<input type="text" class="form-control input-sm" name="smtp_host" required value="<?php echo $q->smtp_host; ?>" />
				</div>
				<div class="form-group col-md-1">
					<label>Porta</label>
					<input type="text" class="form-control input-sm" name="smtp_port" required value="<?php echo $q->smtp_port; ?>" />
				</div>
				<div class="form-group col-md-4">
					<label>Nome de usuário</label>
					<input type="text" class="form-control input-sm" name="smtp_user" required value="<?php echo $q->smtp_user; ?>" />
				</div>
				<div class="form-group col-md-3">
					<label>Senha</label>
					<input type="text" class="form-control input-sm" name="smtp_pass" required value="<?php echo $q->smtp_pass; ?>" />
				</div>
				<div class="form-group col-md-12">
					<label>Responder para ( Reply )</label>
					<input type="text" class="form-control input-sm" name="email_reply" required value="<?php echo $q->email_reply; ?>" />
				</div>
			</div>

			<div class="mt30">
				<a href="<?=HTTP?>/app/Mailers/test.php" target="_blank" class="btn btn-sm btn-primary">
					<span class="glyphicon glyphicon-envelope"></span> Testar Envio de E-mail
				</a>
			</div>

		</div>











		<div id="tab3" class="tab-pane <?=($_GET["tab"]=="3" ? "active" : ""); ?> waypoint animation_bottom animated">
			<h3>Inserir código na tag HEAD <small>(O código será adicionado em todas as páginas.)</small></h3>
			<div class="row">
				<div class="form-group col-md-12">
					<textarea class="form-control input-sm" rows="6" name="incorporar_head" placeholder="Cole o código aqui"><?php echo $q->incorporar_head; ?></textarea>
				</div>
			</div>
			
			<h3>Inserir código na tag BODY <small>(O código será adicionado em todas as páginas.)</small></h3>
			<div class="row">
				<div class="form-group col-md-12">
					<textarea class="form-control input-sm" rows="6" name="incorporar_body" placeholder="Cole o código aqui"><?php echo $q->incorporar_body; ?></textarea>
				</div>
			</div>


			<h3 class="mt50"><i class="fa fa-google"></i> Google Analytics</h3>
			<br>

			<div class="row">
				<div class="form-group col-md-3">
					<label>ID da Métrica</label>
					<input type="text" class="form-control input-lg" name="google_analytics" value="<?php echo $q->google_analytics; ?>" />
				</div>

				<div class="form-group col-md-3">
					<label>ID da Propriedade - API</label>
					<input type="text" class="form-control input-lg" name="ga_property_id" value="<?php echo $q->ga_property_id; ?>" />
				</div>

				<div class="form-group col-md-3">
					<label>Quantidade de dias para o relatório</label>
					<input type="text" class="form-control input-lg" name="ga_days_ago" value="<?php echo $q->ga_days_ago; ?>" />
				</div>

				<div class="form-group col-md-3">
					<br>
					Utilize valores de 1 a no máximo 60 dias.<br>
					Valores maiores pode gerar lentidão na resposta.
				</div>
			</div>

		</div>

		<div id="tab6" class="tab-pane <?=($_GET["tab"]=="6" ? "active" : ""); ?> waypoint animation_bottom animated">
			<h3><i class="fa fa-money"></i> Preços</h3>
			<br>

			<div class="row">
				<div class="form-group col-md-4">
					<?php get_input_text_currency('valor_destaque_anuncio', 'Valor do Destaque de Anúncio', $q->valor_destaque_anuncio ?? 0); ?>
				</div>

				<div class="form-group col-md-4">
					<?php get_input_text_currency('valor_empreendimento_adicional', 'Valor do Empreendimento Adicional', $q->valor_empreendimento_adicional ?? 0); ?>
				</div>
			</div>

			<div class="row">
				<div class="form-group col-md-8">
					<p class="help-block">Esses valores serão usados como referência para cobranças de destaques e empreendimentos adicionais.</p>
				</div>
			</div>
		</div>



		<div id="tab8" class="tab-pane <?=($_GET["tab"]=="8" || isset($_POST['reset_valor_abaixo_mercado']) ? "active" : ""); ?> waypoint animation_bottom animated">

			<h3><i class="fa fa-tag"></i> Imóveis - Indicador de Ótimo Preço</h3>

			<?php
			$cronSimularValorAbaixoMercadoUrl = HTTP
				. '/app/Cron/avaliar-imoveis-valor-abaixo-mercado.php?token='
				. rawurlencode(cron_valor_abaixo_mercado_token())
				. '&mode=json&simular=1';
			?>

			<div class="row">
				<div class="col-md-12 mt20">
					<div class="well">
						<h4 class="mt10"><i class="fa fa-info-circle"></i> Como é feita a avaliação</h4>
						<p class="mt10">O indicador é aplicado quando o preço por m² do imóvel fica pelo menos o percentual configurado abaixo da mediana de referência.</p>
						<ul class="mt10">
							<li>Considera anúncios ativos e atualizados nos últimos 180 dias.</li>
							<li>Compara imóveis da mesma categoria e quantidade de quartos, com metragem dentro da variação configurada e localizados no raio definido.</li>
							<li>Em categorias combinadas, considera somente a primeira categoria cadastrada; por exemplo, "apartamento|cobertura" é avaliado como "apartamento".</li>
							<li>Na mediana ponderada, imóveis com a mesma quantidade de suítes recebem peso 1,00; a cada suíte de diferença, o peso diminui: 0,80, 0,60 e 0,40 para diferenças de 3 ou mais.</li>
							<li>Campos de suítes vazios ou NULL são considerados como 0.</li>
							<li>Não usa anúncios do próprio empreendimento como comparáveis.</li>
							<li>Calcula a mediana ponderada dos preços por m² dos imóveis comparáveis dentro do raio.</li>
							<li>Exige imóveis comparáveis válidos de pelo menos 5 empreendimentos distintos no raio; a amostra pode conter mais de um imóvel por empreendimento.</li>
						</ul>
					</div>
				</div>
			</div>

			<div class="row">
				<div class="form-group col-md-4 mt20">
					<label for="percentual_otimo_preco">Percentual mínimo abaixo da mediana</label>
					<div class="input-group">
						<input
							type="number"
							class="form-control input-sm"
							id="percentual_otimo_preco"
							name="percentual_otimo_preco"
							min="0"
							max="100"
							step="0.01"
							value="<?= e($_POST['percentual_otimo_preco'] ?? number_format((float) ($q->percentual_otimo_preco ?? 5), 2, '.', '')); ?>"
							required
						/>
						<span class="input-group-addon">%</span>
					</div>
					<p class="help-block">Informe um valor entre 0 e 100. O padrão é 5%.</p>
				</div>

				<div class="form-group col-md-4 mt20">
					<label for="variacao_metragem_otimo_preco">Variação máxima de metragem</label>
					<div class="input-group">
						<input
							type="number"
							class="form-control input-sm"
							id="variacao_metragem_otimo_preco"
							name="variacao_metragem_otimo_preco"
							min="0"
							max="100"
							step="0.01"
							value="<?= e($_POST['variacao_metragem_otimo_preco'] ?? number_format((float) ($q->variacao_metragem_otimo_preco ?? 15), 2, '.', '')); ?>"
							required
						/>
						<span class="input-group-addon">%</span>
					</div>
					<p class="help-block">Variação para mais ou para menos. O padrão é 15%.</p>
				</div>

				<div class="form-group col-md-4 mt20">
					<label for="raio_otimo_preco_metros">Raio máximo dos comparáveis</label>
					<div class="input-group">
						<input
							type="number"
							class="form-control input-sm"
							id="raio_otimo_preco_metros"
							name="raio_otimo_preco_metros"
							min="1"
							step="1"
							value="<?= e($_POST['raio_otimo_preco_metros'] ?? (int) ($q->raio_otimo_preco_metros ?? 300)); ?>"
							required
						/>
						<span class="input-group-addon">metros</span>
					</div>
					<p class="help-block">A distância é calculada entre as coordenadas dos empreendimentos. O padrão é 300 m.</p>
				</div>
			</div>

			<div class="row">
				<div class="col-md-4">
					<div class="well">
						<p>Simula a avaliação com os parâmetros configurados e lista as alterações previstas, sem atualizar os imóveis.</p>
						<button
							type="button"
							class="btn btn-sm btn-info mt10 js-simular-valor-abaixo-mercado"
							data-cron-url="<?= e($cronSimularValorAbaixoMercadoUrl); ?>"
						>
							<i class="fa fa-eye"></i> Simular avaliação
						</button>
					</div>
				</div>

				<div class="col-md-4 col-md-offset-4">
					<div class="well">
						<p>Remove o indicador de Ótimo Preço de todos os imóveis. A avaliação poderá aplicá-lo novamente na próxima execução da rotina.</p>
						<button type="button" class="btn btn-sm btn-danger mt10 js-reset-valor-abaixo-mercado">
							<i class="fa fa-eraser"></i> Limpar indicador de todos os imóveis
						</button>
					</div>
				</div>
			</div>
		</div>





		<div id="tab4" class="tab-pane <?=($_GET["tab"]=="4" ? "active" : ""); ?> waypoint animation_bottom animated">
			<h3><i class="fa fa-toggle-on"></i> Ações</h3>

			<?php
			$cronInadimplenciaToken  = cron_inadimplencia_token();
			$cronInadimplenciaRunUrl = HTTP . '/app/Cron/desativar-anuncios-inadimplencia.php?token=' . rawurlencode($cronInadimplenciaToken) . '&mode=json';

			$cronAlertasImoveisToken  = cron_alertas_imoveis_token();
			$cronAlertasImoveisRunUrl = HTTP . '/app/Cron/disparar-alertas-imoveis.php?token=' . rawurlencode($cronAlertasImoveisToken) . '&mode=json';

			$cronEmpreendimentosEntreguesToken  = cron_empreendimentos_entregues_token();
			$cronEmpreendimentosEntreguesRunUrl = HTTP . '/app/Cron/desativar-anuncios-empreendimentos-entregues.php?token=' . rawurlencode($cronEmpreendimentosEntreguesToken) . '&mode=json';

			$cronValorAbaixoMercadoToken  = cron_valor_abaixo_mercado_token();
			$cronValorAbaixoMercadoRunUrl = HTTP . '/app/Cron/avaliar-imoveis-valor-abaixo-mercado.php?token=' . rawurlencode($cronValorAbaixoMercadoToken) . '&mode=json';
			?>

			<div class="row mt20">

				<!-- COLUNA 1: Rotinas Automáticas -->
				<div class="col-md-4">
					<div class="well">
						<h4 class="mt0"><i class="fa fa-clock-o"></i> Rotinas Automáticas</h4>
						<hr>

						<div class="form-group">
							<a href="#" class="btn btn-sm btn-warning btn-block btn-cron-gradient js-run-cron-inadimplencia" data-cron-url="<?= e($cronInadimplenciaRunUrl); ?>">
								<i class="fa fa-play-circle"></i> Verificar inadimplência
							</a>
						</div>

						<div class="form-group">
							<a href="#" class="btn btn-sm btn-warning btn-block btn-cron-gradient js-run-cron-alertas-imoveis" style="background:linear-gradient(135deg,#368fa8 0%,#456bdd 55%,#8446dc 100%);" data-cron-url="<?= e($cronAlertasImoveisRunUrl); ?>">
								<i class="fa fa-play-circle"></i> Enviar alertas de imóveis
							</a>
						</div>

						<div class="form-group">
							<a href="#" class="btn btn-sm btn-warning btn-block btn-cron-gradient js-run-cron-empreendimentos-entregues" style="background:linear-gradient(135deg,#db8b34 0%,#e9584b 52%,#883fd0 100%);" data-cron-url="<?= e($cronEmpreendimentosEntreguesRunUrl); ?>">
								<i class="fa fa-play-circle"></i> Desativação de anúncios de emp. entregues 90 dias
							</a>
						</div>

						<div class="form-group mb0">
							<a href="#" class="btn btn-sm btn-warning btn-block btn-cron-gradient js-run-cron-valor-abaixo-mercado" style="background:linear-gradient(135deg,#4caa84 0%,#2787b7 55%,#6952d8 100%);box-shadow:0 10px 24px rgba(39,135,183,.3);" data-cron-url="<?= e($cronValorAbaixoMercadoRunUrl); ?>">
								<i class="fa fa-play-circle"></i> Aplicar indicador de Ótimo Preço em imóveis
							</a>
							<p class="help-block small mb0">Compara anúncios semelhantes e registra os imóveis que receberam ou perderam o indicador.</p>
						</div>
					</div>
				</div>

				<!-- COLUNA 2: Limpeza de Dados -->
				<div class="col-md-4">
					<div class="well">
						<h4 class="mt0"><i class="fa fa-trash-o"></i> Limpeza de Dados</h4>
						<hr>

						<div class="form-group">
							<a class="btn btn-sm btn-danger btn-block deletar" href="<?=HTTP_GESTOR.'form/'.SELF_PAG.'?clear_recent_searches=1';?>">
								<i class="fa fa-trash-o"></i> Limpar cookies de buscas recentes
							</a>
						</div>

						<div class="form-group">
							<a class="btn btn-sm btn-danger btn-block deletar" href="<?=HTTP_GESTOR.'form/'.SELF_PAG.'?clear_user_preferences=1';?>">
								<i class="fa fa-trash-o"></i> Limpar cookies de preferências de usuário
							</a>
						</div>

						<div class="form-group">
							<a class="btn btn-sm btn-danger btn-block deletar" href="<?=HTTP_GESTOR.'form/'.SELF_PAG.'?clear_search_history=1';?>">
								<i class="fa fa-trash-o"></i> Limpar histórico de buscas (Site)
							</a>
						</div>

						<div class="form-group mb0">
							<a class="btn btn-sm btn-danger btn-block deletar" href="<?=HTTP_GESTOR.'form/'.SELF_PAG.'?clear_imoveis_events=1';?>">
								<i class="fa fa-trash-o"></i> Limpar histórico de eventos de imóveis
							</a>
						</div>
					</div>
				</div>


				
				<!-- COLUNA 3: Ferramentas -->
				<div class="col-md-4">
					<div class="well">
						<h4 class="mt0"><i class="fa fa-wrench"></i> Ferramentas</h4>
						<hr>

						<div class="form-group">
							<div class="row">
								<div class="col-xs-6">
									<a class="btn btn-sm btn-primary btn-block js-gerar-llms-txt" href="<?=HTTP_GESTOR.'form/'.SELF_PAG.'?gerar_llms_txt=1';?>">
										<i class="fa fa-file-text-o"></i> Gerar llms.txt (para IA)
									</a>
								</div>
								<div class="col-xs-6">
									<a class="btn btn-sm btn-default btn-block" href="<?=HTTP;?>/llms.txt" target="_blank">
										<i class="fa fa-external-link"></i> Abrir llms.txt
									</a>
								</div>
							</div>
							<p class="help-block small">Gera arquivo de índice do site para ferramentas de IA.</p>
						</div>

						<hr>

						<div class="form-group">
							<div class="row">
								<div class="col-xs-6">
									<a class="btn btn-sm btn-success btn-block js-gerar-robots-txt" href="<?=HTTP_GESTOR.'form/'.SELF_PAG.'?gerar_robots_txt=1';?>">
										<i class="fa fa-file-text-o"></i> Gerar robots.txt
									</a>
								</div>
								<div class="col-xs-6">
									<a class="btn btn-sm btn-default btn-block" href="<?=HTTP;?>/robots.txt" target="_blank">
										<i class="fa fa-external-link"></i> Abrir robots.txt
									</a>
								</div>
							</div>
							<p class="help-block small">Gera arquivo robots.txt para orientar mecanismos de busca.</p>
						</div>

						<hr>

						<div class="form-group">
							<div class="row">
								<div class="col-xs-6">
									<a class="btn btn-sm btn-warning btn-block js-gerar-sitemap-beta" href="<?=HTTP;?>/app/Cron/gerar-sitemap.php?token=<?=rawurlencode(cron_sitemap_beta_token());?>&mode=json">
										<i class="fa fa-sitemap"></i> Gerar sitemap.xml
									</a>
								</div>
								<div class="col-xs-6">
									<a class="btn btn-sm btn-default btn-block" href="<?=HTTP;?>/sitemap.xml" target="_blank">
										<i class="fa fa-external-link"></i> Abrir sitemap.xml
									</a>
								</div>
							</div>
							<p class="help-block small">Atualiza o sitemap.xml com as URLs públicas atuais.</p>
						</div>
					</div>
				</div>

			</div>
			<!-- FIM .row mt20 -->

		</div>
		<!-- FIM tab4 -->



		<?php if( LOCALHOST ) { ?>

		<div id="tab5" class="tab-pane <?=($_GET["tab"]=="5" ? "active" : ""); ?> waypoint animation_bottom animated">
			<h3><i class="fa fa-database"></i> Banco de Dados</h3>

			<div class="row mt30">
				<div class="form-group col-md-3">
					<label>Banco de Dados</label>
					<input type="text" class="form-control input-lg" readonly value="<?php echo DB_NAME; ?>" />
				</div>

				<div class="form-group col-md-2">
					<a href="http://localhost/phpmyadmin/index.php?route=/database/structure&db=<?php echo DB_NAME?>" target="_blank" class="mt30 btn btn-primary">Acessar o phpMyAdmin local</a>
				</div>

				<div class="form-group col-md-3">
					<a href="http://localhost/phpmyadmin/index.php?route=/database/export&db=<?php echo DB_NAME?>" target="_blank" class="mt30 btn btn-success">Exportar banco de dados</a>
				</div>
			</div>



			<h3 class="mt50"><i class="fa fa-table"></i> Tabelas</h3>

			<div class="row ">
				<div class="form-group col-md-3">

					<div class="well mt30" style="font-family: monospace">
					<?php foreach ($qTables as $rs) {
						echo '<p><a target="_blank" href="http://localhost/phpmyadmin/index.php?route=/sql&db='.DB_NAME.'&table='.$rs->{'Tables_in_'.DB_NAME}.'&pos=0" >'.$rs->{'Tables_in_'.DB_NAME}.'</a></p>';
					} ?>
					</div>

				</div>
			</div>

		</div>

		<?php } ?>













		<div id="tab7" class="tab-pane <?=($_GET["tab"]=="7" ? "active" : ""); ?> waypoint animation_bottom animated">
			<h3><i class="fa fa-clock-o"></i> Agendamentos ativos (cron jobs)</h3>
			<br>

			<?php
			$cronJobs    = [];
			$apiError    = '';

		// Traduz expressão cron para texto legível em português
		if (!function_exists('cronParaTextoHumano')) {
			function cronParaTextoHumano(string $minute, string $hour, string $day, string $month, string $weekday): string {
				$diasSemana = [
					0 => 'domingo',
					1 => 'segunda-feira',
					2 => 'terça-feira',
					3 => 'quarta-feira',
					4 => 'quinta-feira',
					5 => 'sexta-feira',
					6 => 'sábado',
					7 => 'domingo',
				];

				$meses = [
					1 => 'janeiro', 2 => 'fevereiro', 3 => 'março', 4 => 'abril',
					5 => 'maio', 6 => 'junho', 7 => 'julho', 8 => 'agosto',
					9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro',
				];

				// Formata hora:minuto
				$horaFormatada = str_pad($hour, 2, '0', STR_PAD_LEFT) . ':' . str_pad($minute, 2, '0', STR_PAD_LEFT);

				// --- Caso: a cada N minutos ---
				if (strpos($minute, '*/') === 0 && $hour === '*' && $day === '*' && $month === '*' && $weekday === '*') {
					$n = (int) substr($minute, 2);
					if ($n === 1) return 'A cada minuto';
					return 'A cada ' . $n . ' minutos';
				}

				// --- Caso: a cada N horas ---
				if (strpos($hour, '*/') === 0 && $day === '*' && $month === '*' && $weekday === '*' && $minute !== '*' && strpos($minute, '*/') === false) {
					$n = (int) substr($hour, 2);
					return 'A cada ' . $n . ' horas (no minuto ' . $minute . ')';
				}

				// --- Caso: dias da semana específicos ---
				if ($weekday !== '*' && $day === '*' && $month === '*') {
					$partes = explode(',', $weekday);
					$nomes = [];
					foreach ($partes as $p) {
						$p = trim($p);
						// Range: 1-5
						if (strpos($p, '-') !== false) {
							[$ini, $fim] = explode('-', $p, 2);
							$nomes[] = 'de ' . $diasSemana[(int) $ini] . ' a ' . $diasSemana[(int) $fim];
						} else {
							$nomes[] = $diasSemana[(int) $p] ?? $p;
						}
					}

					if (count($nomes) === 1) {
						return 'Toda ' . $nomes[0] . ' às ' . $horaFormatada;
					}
					$ultimo = array_pop($nomes);
					return 'Toda ' . implode(', ', $nomes) . ' e ' . $ultimo . ' às ' . $horaFormatada;
				}

				// --- Caso: dia do mês específico ---
				if ($day !== '*' && $month === '*' && $weekday === '*') {
					return 'Todo dia ' . $day . ' de cada mês às ' . $horaFormatada;
				}

				// --- Caso: mês específico ---
				if ($month !== '*' && $day !== '*') {
					return 'Todo dia ' . $day . ' de ' . ($meses[(int) $month] ?? $month) . ' às ' . $horaFormatada;
				}

				// --- Caso: todo dia ---
				if ($day === '*' && $month === '*' && $weekday === '*') {
					return 'Todos os dias às ' . $horaFormatada;
				}

				// Fallback: formato técnico
				return 'Min ' . $minute . ' H ' . $hour . ' D ' . $day . ' M ' . $month . ' S ' . $weekday;
			}
		}

		if (!LOCALHOST) {
			if (function_exists('exec')) {
				$cronOutput = [];
				exec('crontab -l 2>&1', $cronOutput, $exitCode);

				if ($exitCode === 0 && !empty($cronOutput)) {
					foreach ($cronOutput as $line) {
						$line = trim($line);
						if ($line === '' || strpos($line, '#') === 0) continue;

						// Parse: min hour day month weekday command
						$parts = preg_split('/\s+/', $line, 6);
						if (count($parts) >= 6) {
							$cronJobs[] = [
								'command'  => $parts[5],
								'execucao' => cronParaTextoHumano($parts[0], $parts[1], $parts[2], $parts[3], $parts[4]),
							];
						}
					}
				} elseif ($exitCode !== 0) {
					$apiError = implode("\n", $cronOutput);
				}
			} else {
				$apiError = 'Função exec() bloqueada no servidor. Não é possível listar os crons.';
			}
		}
		?>

			<?php if (LOCALHOST): ?>
				<div class="alert alert-info show">
					<strong>Ambiente local:</strong> Os agendamentos não podem ser listados em localhost. Acesse o painel de produção para visualizar os crons ativos.
				</div>
			<?php elseif (!empty($apiError)): ?>
				<div class="alert alert-danger show">
					<strong>Erro ao consultar cPanel:</strong> <?= e($apiError); ?>
					<p class="mt10">Verifique se o token da API está correto em <code>config-parameters.php</code> (<code>cpanel-api-key</code>) e se o usuário cPanel está correto (<code>cpanel-username</code>).</p>
				</div>
			<?php elseif (empty($cronJobs)): ?>
				<div class="alert alert-warning show">Nenhum agendamento encontrado no cPanel.</div>
			<?php else: ?>
				<p class="mb20">Agendamentos ativos no servidor <strong>diretonaplanta.com.br</strong>:</p>
				<div class="table-responsive">
					<table class="table table-striped table-hover">
						<thead>
							<tr>
								<th data-sorter="false">Comando</th>
								<th data-sorter="false">Execução</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($cronJobs as $job): ?>
							<tr>
								<td style="font-family: monospace; font-size: 12px;"><?= e($job['command']); ?></td>
								<td><?= e($job['execucao']); ?></td>
							</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>

	</div>

</form>

<?php get_footer_gestor(); ?>