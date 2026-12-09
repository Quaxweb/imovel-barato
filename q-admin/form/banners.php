<?php 
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;
require_once GESTOR_CLASS . 'imageUploadComponent.php';


# HEADERS
$_header['titulo'] = ($id ? 'Editar' : 'Novo').' Banner';


add_javascript([
	"jquery.tinymce.js",
	"script.textarea.js",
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

	<fieldset>
		<br>
		<div class="row">
			<div class="form-group col-md-4">
				<?php get_input_text('titulo_menor', 'Título Menor', $q->titulo_menor); ?>
			</div>
		</div>


		<div class="row">

			<div class="form-group col-md-5">
				<?php //get_input_text('titulo', 'Título', $q->titulo); ?>

				<?php get_input_textarea('titulo', 'Título 1', $q->titulo, null, 'tinymce-basic'); ?>
			</div>

			<div class="form-group col-md-5">
				<?php //get_input_text('subtitulo', 'Título 2', $q->subtitulo); ?>

				<?php get_input_textarea('subtitulo', 'Título 2', $q->subtitulo, null, 'tinymce-basic'); ?>
			</div>

			<div class="form-group col-md-3">
				<?php get_input_text('texto_cta', 'Texto Botão', $q->texto_cta); ?>
			</div>

			<div class="form-group col-md-3">
				<?php get_checkbox_switch('status', 'Status', $q->status); ?>
			</div>
		</div>

		<div class="row">
			<div class="form-group col-md-9">
				<?php get_input_text_link('link', 'Link', $q->link); ?>
			</div>
			<div class="form-group col-md-3">
				<label>Destino</label>
				<select class="form-control input-sm" name="destino_cta" id="destino_cta">
					<?php echo get_link_destino(($q ? $q->destino_cta : $_POST['destino_cta']), 'option'); ?>
				</select>
			</div>
		</div>


		<hr>


		<div class="well">
			<?php
			$imgUpload = new ImageUploadComponent('imagem', 'Imagem', $q->imagem);
			$imgUpload->setObs('A imagem deve ter '.WIDTH_IMG_DESKTOP.'x'.HEIGHT_IMG_DESKTOP.'px.');
			$imgUpload->render();
			?>
		</div>



		<div class="well">
			<?php
			$imgUpload = new ImageUploadComponent('imagem_mobile', 'Imagem Mobile', $q->imagem_mobile);
			$imgUpload->setObs('A imagem deve ter '.WIDTH_IMG_MOBILE.'x'.HEIGHT_IMG_MOBILE.'px.');
			$imgUpload->render();
			?>
		</div>


		<hr>



		<div class="row">
			<div class="form-group col-md-12">
				<label>Link do Vídeo do YouTube - Desktop</label>
				<div class="input-group">
					<span class="input-group-addon"><span class="glyphicon glyphicon-link"></span></span>
					<input type="text" class="form-control input-sm" name="video" value="<?php echo ($url_video ? $url_video : $_POST['video']); ?>" />
				</div>
			</div>
		</div>

		<?php if($q->video){ ?>
			<br>
			<iframe width="1200" height="500" src="https://www.youtube.com/embed/<?php echo $q->video; ?>" frameborder="0" allowfullscreen></iframe>
			<br><br>

			<a class="btn btn-sm btn-danger deletar" href="<?=HTTP_GESTOR.'form/'.SELF_PAG;?>?id=<?php echo $id; ?>&del_video=1" title="Deletar" rel="tipsy"><span class="glyphicon glyphicon-trash"></span></a>

		<?php } ?>


		<hr class="mt40">


		<div class="row mt40">
			<div class="form-group col-md-12">
				<label>Link do Vídeo do YouTube - Mobile</label>
				<div class="input-group">
					<span class="input-group-addon"><span class="glyphicon glyphicon-link"></span></span>
					<input type="text" class="form-control input-sm" name="video_mobile" value="<?php echo ($url_video_mob?$url_video_mob:$_POST['video_mobile']);?>" />
				</div>
			</div>
		</div>

		<?php if($q->video_mobile){ ?>
			<br>
			<iframe width="375" height="660" src="https://www.youtube.com/embed/<?php echo $q->video_mobile; ?>" frameborder="0" allowfullscreen></iframe>
			<br><br>

			<a class="btn btn-sm btn-danger deletar" href="<?=HTTP_GESTOR.'form/'.SELF_PAG;?>?id=<?php echo $id; ?>&del_video_mob=1" title="Deletar" rel="tipsy"><span class="glyphicon glyphicon-trash"></span></a>

		<?php } ?>



		<input type="hidden" name="id" 	   value="<?php echo ($id ? $id : false); ?>" />
		<input type="hidden" name="action" value="<?php echo ($id ? 'alterar' : 'adicionar'); ?>" />
	</fieldset>
</form>

<?php get_footer_gestor(); ?>