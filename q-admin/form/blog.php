<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;



# HEADERS
$_header['titulo'] = ($id ? 'Editar' : 'Novo').' Post';


add_javascript([
	"jquery.lightbox.min.js",
	// "jquery.ui.widget.js",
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
			if ($q && $q->status == 1) btn_view_site(HTTP.'/post/'.$q->permalink);
			if ($q && $q->status != 1) btn_preview_draft(HTTP.'/post/'.$q->permalink.'?preview=1');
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
		<div id="tab1" class="tab-pane <?=(isset($_POST['tab']) && $_POST['tab']=='2'?'':'active');?> animation_bottom animated">
			<fieldset>
				<div class="row">
					<div class="form-group col-md-6">
						<?php get_input_text('titulo', 'Título', $q->titulo, 'required') ?>
					</div>

					<div class="form-group col-md-6">
						<?php get_input_text('permalink', 'Permalink', $q->permalink, 'required'); ?>
					</div>
				</div>

				<div class="row">

					<div class="form-group col-md-3">
						<?php get_input_date('data', 'Data da Publicação', $q->data, 'required', 'datepicker'); ?>
					</div>
					
					<div class="form-group col-md-3">
						<label>Status *</label>
						<select class="form-control input-sm" name="status" required >
							<option value="">Selecione</option>
							<?php echo get_not_status(($q ? $q->status : $_POST['status'])); ?>
						</select>
					</div>


					<br>

					<div class="form-group col-md-6">
						<div class="well">
							<h3 class="mt0"><i class="fa fa-folder-open-o "></i> Categorias *</h3>

							<div class="box-checkboxs">
								<?=get_categorias_blog(($q?$q->categorias:$_POST['categorias'])); ?>
							</div>

							<a class="btn btn-sm btn-default" href="<?=HTTP_GESTOR.'list/blog-categorias.php';?>">
								<i class="fa fa-folder-open-o"></i> Gerenciar Categorias
							</a>
						</div>
					</div>
				</div>

				<div class="form-group">
					<?php get_input_textarea('resumo', 'Resumo', stripslashes( ($q ? $q->resumo : ($_POST['resumo'] ?? '')) ), null, 'form-control input-sm', null, null, 2); ?>
				</div>

				<div class="form-group">
					<?php get_input_textarea('conteudo', 'Conteúdo', stripslashes( ($q ? $q->conteudo : ($_POST['conteudo'] ?? '')) ), null, 'tinymce'); ?>
				</div>

				
			</fieldset>
		</div>





		<?php $CAT_GAL = 'blog'; ?>

		<div id="tab2" class="tab-pane animation_bottom animated">
			<?php include GESTOR_INCLUDES . 'upload-gallery.php'; ?>
		</div>

		
	</div>

	<input type="hidden" name="id" 				id="id" value="<?php echo $id ?? ''; ?>" />
	<input type="hidden" name="action" 			value="<?php echo $id ? 'alterar' : 'adicionar'; ?>" />
	<input type="hidden" name="cat_imagens" 	id="cat_imagens" value="<?php echo $CAT_GAL; ?>" />
	<input type="hidden" name="tabela" 			id="tabela" value="<?php echo $__TABLE__; ?>" />
	<input type="hidden" name="tabela_img"  	id="tabela_img" value="<?php echo $__TABLE__IMG; ?>" />
	<input type="hidden" name="http_path_img"  	id="http_path_img" value="<?php echo $HTTP_UPLOADS_IMG; ?>" />
	<input type="hidden" name="root_path_img"  	id="root_path_img" value="<?php echo $ROOT_UPLOADS_IMG; ?>" />
</form>




<?php include GESTOR_INCLUDES . 'modal-upload.php'; ?>


<?php get_footer_gestor(); ?>