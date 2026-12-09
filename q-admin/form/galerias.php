<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;
require_once GESTOR_CLASS . 'imageUploadComponent.php';


# HEADERS
$_header['titulo'] = ($id?'Editar':'Nova').' Galeria: '.$q->titulo;


add_javascript([
	"jquery.lightbox.min.js",
	"jquery.ui.widget.js",
	"jquery.iframe-transport.js",
	"jquery.fileupload.js",
	"jquery.tinymce.js",
	"jquery.rsv.js",
	"script.imagens.js",
	"script.textarea.js"
]);

add_style([
	"css/lightbox.css",
	"css/jquery-ui.css",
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
		<?php get_tab_item('2', 'Galeria de Imagens', $q); ?>
	</ul>


	<div class="tab-content">
		<div id="tab1" class="tab-pane <?=(isset($_POST['tab']) && $_POST['tab']=='2'?'':'active'); ?> animation_bottom animated">
			<fieldset>
				<div class="row">
					<div class="form-group col-md-4"> <?php get_input_text('titulo_pt', 'Ponto da Cidade - PT', $q->titulo_pt, 'required'); ?> </div>
					<div class="form-group col-md-4"> <?php get_input_text('titulo_en', 'Ponto da Cidade - EN', $q->titulo_en ); ?> </div>
					<div class="form-group col-md-4"> <?php get_input_text('titulo_es', 'Ponto da Cidade - ES', $q->titulo_es ); ?> </div>
				</div>

                <div class="row">
                    <div class="form-group col-md-4">
                        <label>Estado *</label>
                        <select class="form-control input-sm" name="estado" id="estado" required>
                            <option value="">Selecione</option>
                            <?php echo get_estado(($q?$q->estado:$_POST['estado'])); ?>
                        </select>
                    </div>

                    <div class="form-group col-md-4">
                        <label>Cidade *</label>
                        <select class="form-control input-sm" name="cidade" id="cidade" required>
                            <option value="">Selecione</option>
                            <?php if($q) if($q->estado) echo get_cidades(($q?$q->estado:$_POST['estado']),($q?$q->cidade:$_POST['cidade'])); ?>
                        </select>
                    </div>

					<div class="form-group col-md-2">
                        <label>Status *</label>
                        <select class="form-control input-sm" name="status" required >
                            <option value="">Selecione</option>
                            <?php echo get_not_status(($q ? $q->status : $_POST['status'])); ?>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="form-group col-md-4"> <?php get_input_textarea('descricao_pt', 'Descrição PT', $q->descricao_pt, null, 'tinymce-basic'); ?> </div>
					<div class="form-group col-md-4"> <?php get_input_textarea('descricao_en', 'Descrição EN', $q->descricao_en, null, 'tinymce-basic'); ?> </div>
					<div class="form-group col-md-4"> <?php get_input_textarea('descricao_es', 'Descrição ES', $q->descricao_es, null, 'tinymce-basic'); ?> </div>
                </div>

			</fieldset>
		</div>

		<?php $CAT_GAL = 'galeria-regiao'; ?>

        <div id="tab2" class="tab-pane animation_bottom animated">
            <?php include GESTOR_INCLUDES . 'upload-gallery.php'; ?>
        </div>

	</div>

	<input type="hidden" name="id" value="<?php echo ($id?$id:false); ?>" />
	<input type="hidden" name="action" value="<?php echo ($id?'alterar':'adicionar'); ?>" />
	<input type="hidden" name="cat_imagens" id="cat_imagens" value="<?php echo $CAT_GAL; ?>" />
	<input type="hidden" name="tabela" id="tabela" value="<?php echo $__TABLE__; ?>" />
	<input type="hidden" name="tabela_img" id="tabela_img" value="<?php echo $__TABLE__IMG; ?>" />
</form>




<?php include GESTOR_INCLUDES . 'modal-upload.php'; ?>


<?php get_footer_gestor(); ?>