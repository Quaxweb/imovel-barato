<?php 
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;


# HEADERS
$_header['titulo'] = "Imóveis {$separador} {$titulo_pai} {$separador} " . ($id ? 'Editar' : 'Nova').' Planta';

add_javascript([
	"jquery.lightbox.min.js",
	"form-imoveis-plantas.js",
]);

add_style([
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
			if ($q) btn_delete_form_item($_GET['id_pai'], $id, '4');
			?>
		</div>
		<div class="pull-right">
			<?php
			btn_add_item($_GET['id_pai'], SELF_PAG);
			btn_back_item($_GET['id_pai'], $__PAGE_PARENT__, '4');
			?>
		</div>
	</div>



	<!-- TABS -->
	
	<ul id="tab-nav" class="nav nav-tabs">
		<?php get_tab_item('1',  'Geral'); ?>
	</ul>

	<!-- END - TABS -->



	
	<div class="tab-content">
		<div id="tab1" class="tab-pane active animation_bottom animated">
			<fieldset>

				<div class="row mt10">
					<div class="form-group col-md-4"> <?php get_input_text('titulo', 'Título', $q->titulo, 'required'); ?> </div>
					<div class="form-group col-md-2"> <?php get_checkbox_switch('status', 'Status', $q->status); ?> </div>
				</div>


				<div class="row mt20">
					<div class="form-group col-md-4">
						<div class="well">
							<?php
							require_once GESTOR_CLASS . 'imageUploadComponent.php';

							$imgUpload = new ImageUploadComponent('imagem', 'Imagem Planta', $q->imagem, $id_pai, true);
							$imgUpload->setPathFile(HTTP_UPLOADS_IMOVEIS.'lg-');
							$imgUpload->setObs('A imagem deve ser PNG com fundo transparente.');
							$imgUpload->render();
							?>
						</div>
					</div>
				</div>


				<input type="hidden" name="id" 	   value="<?php echo $id ?? ''; ?>" />
				<input type="hidden" name="action" value="<?php echo $id ? 'alterar' : 'adicionar'; ?>" />
				<input type="hidden" name="id_pai" id="id_pai" value="<?php echo $_GET['id_pai']; ?>">
				<input type="hidden" name="tabela" id="tabela" value="<?php echo $__TABLE__; ?>" />
			</fieldset>

		</div>




	</div>

</form>



<?php get_footer_gestor(); ?>