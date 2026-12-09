<?php 
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;


# HEADERS
$_header['titulo'] = ($id ? 'Editar' : 'Novo').' Plano de Anúncio';

$tipoPlanoAtual 		= $_POST['tipo_plano'] ?? ($q->tipo_plano ?? 'construtora');
$qtdConstrutorasAtual   = $_POST['qtd_construtoras'] ?? ($q->qtd_construtoras ?? 0);
$qtdDestaquesTotalAtual = $_POST['qtd_destaques_total'] ?? ($q->qtd_destaques_total ?? 0);
$ordemVisibilidadeAtual = $_POST['ordem_visibilidade'] ?? ($q->ordem_visibilidade ?? 0);



add_javascript([
	"jquery.tinymce.js",
	"script.textarea.js",
	"jquery.money.js",
	"form-planos.js"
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
			btn_add();
			btn_back();
			?>
		</div>
	</div>


	<ul id="tab-nav" class="nav nav-tabs">
		<?php get_tab_item('1', 'Geral'); ?>
	</ul>


	<div class="tab-content">
		<div id="tab1" class="tab-pane <?=($_GET['tab']==''?'active':'');?> animation_bottom animated">

			<fieldset>
				<br>
				<div class="row">
					<div class="form-group col-md-2"> <?php get_checkbox_switch('status', 'Status', $q->status); ?> </div>

					<div class="form-group col-md-2"> <?php get_checkbox_switch('permitir_destaques', 'Permitir Destaques', $q->permitir_destaques); ?> </div>
					<div class="form-group col-md-2"> <?php get_checkbox_switch('permitir_empreendimento_adicional', 'Permitir Empreendimento Adicional', $q->permitir_empreendimento_adicional); ?> </div>
					<div class="form-group col-md-2"> <?php get_checkbox_switch('mais_escolhido', 'Mais Escolhido', $q->mais_escolhido); ?> </div>
					<div class="form-group col-md-3">
						<label for="tipo_plano">Tipo do Plano</label>
						<select name="tipo_plano" id="tipo_plano" class="form-control">
							<option value="construtora" <?= $tipoPlanoAtual === 'construtora' ? 'selected' : ''; ?>>Construtora</option>
							<option value="corretor" <?= $tipoPlanoAtual === 'corretor' ? 'selected' : ''; ?>>Corretor</option>
						</select>
					</div>
				</div>

				<div class="row mt20">
					<div class="form-group col-md-4"> <?php get_input_text('titulo', 'Título', $q->titulo, 'required'); ?> </div>
                    <div class="form-group col-md-3"> <?php get_input_text_currency('valor', 'Valor', $q->valor, 'required', 'currency'); ?> </div>
                    <div class="form-group col-md-3"> <?php get_input_text_currency('valor_promocional', 'Valor Promocional', $q->valor_promocional); ?> </div>
					<div class="form-group col-md-2"> <?php get_input_text('qtd_empreendimentos', 'Qtd. Empreendimentos', $q->qtd_empreendimentos, '', 'number'); ?> </div>
				</div>

				<div class="row mt20">
					<div class="form-group col-md-1"> <?php get_checkbox_switch('gratuito', 'Gratuito', $q->gratuito); ?> </div>

					<div class="form-group col-md-3">
						<?php get_input_text('periodo_gratuito', 'Período promocional (meses)', $q->periodo_gratuito, '', 'number'); ?>
						<p class="help-block">Deixe vazio para uma promoção sem prazo definido.</p>
					</div>
					<div class="form-group col-md-3"> <?php get_input_text('ordem_visibilidade', 'Ordem de Visibilidade', $ordemVisibilidadeAtual, '', 'number'); ?> </div>
				</div>


				<div class="well mt20 animation_bottom animated" id="configuracoes-plano-corretor"<?= $tipoPlanoAtual === 'corretor' ? '' : ' hidden'; ?>>
					<h3 class="mt0">Configurações do Plano de Corretor</h3>
					<p class="help-block">As configurações abaixo são utilizadas somente pelos planos destinados a corretores.</p>

					<div class="row mt20">
						<div class="form-group col-md-3"> <?php get_input_text('qtd_construtoras', 'Limite de Construtoras', $qtdConstrutorasAtual, '', 'number'); ?> </div>
						<div class="form-group col-md-3"> <?php get_input_text('qtd_destaques_total', 'Limite Total de Destaques', $qtdDestaquesTotalAtual, '', 'number'); ?> </div>
					</div>

				</div>

				<div class="row mt20">
					<div class="form-group col-md-6"> <?php get_input_text('frase', 'Frase', $q->frase, '', 'text'); ?> </div>
				</div>

				

				<div class="row">
					<div class="form-group col-md-12">
						<label>Conteúdo</label>
						<textarea name="conteudo" class="tinymce"><?=stripslashes( ($q ? $q->conteudo : $_POST['conteudo']) ?? ''); ?></textarea>
					</div>
				</div>


				<hr>


				<input type="hidden" name="id" 	   value="<?php echo $id ?? ''; ?>" />
				<input type="hidden" name="action" value="<?php echo $id ? 'alterar' : 'adicionar'; ?>" />
			</fieldset>
		</div>
	</div>
</form>

<?php get_footer_gestor(); ?>