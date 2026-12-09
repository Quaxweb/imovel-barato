<?php 
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;
require_once GESTOR_CLASS . 'imageUploadComponent.php';


# HEADERS
$_header['titulo'] = ($id?'Editar':'Novo') . " Depoimento";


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
			<div class="form-group col-md-5">
				<?php get_input_text('titulo', 'Nome', $q->titulo, 'required') ?>
			</div>
			<div class="form-group col-md-3">
				<?php get_input_text('subtitulo', 'Função/Cargo', $q->subtitulo) ?>
			</div>
			<div class="form-group col-md-2">
				<?php get_checkbox_switch('status', 'Status', $q->status); ?>
			</div>

			<div class="form-group col-md-12">
				<label>Depoimento</label>
				<textarea name="conteudo" class="tinymce-basic"><?=stripslashes( ($q ? $q->conteudo : $_POST['conteudo']) ); ?></textarea>
			</div>
		</div>


		<hr>


		<div class="well">
			<?php
			$imgUpload = new ImageUploadComponent('imagem', 'Imagem', $q->imagem);
			$imgUpload->setObs("A imagem será redimensionada para {$WIDTH_IMG}x{$HEIGHT_IMG}px.");
			$imgUpload->render();
			?>
		</div>



		<div class="row">
			<div class="form-group col-md-12">
				<label>Link do Vídeo do YouTube</label>
				<div class="input-group">
					<span class="input-group-addon"><span class="glyphicon glyphicon-link"></span></span>
					<input type="text" class="form-control input-sm" name="video" value="<?php echo ($url?$url:$_POST['video']);?>" />
				</div>
			</div>
		</div>


		<?php if($q->video){ ?>
			<!-- <br>
			<iframe width="630" height="345" src="https://www.youtube.com/embed/<?php echo $q->video; ?>" frameborder="0" allowfullscreen></iframe>
			<br><br>

			<a class="btn btn-sm btn-danger deletar" href="<?=HTTP_GESTOR.'form/'.SELF_PAG;?>?id=<?php echo $id; ?>&del_video=1" title="Deletar" rel="tipsy"><span class="glyphicon glyphicon-trash"></span></a> -->

		<?php } ?>





		<input type="hidden" name="id" 	   value="<?php echo ($id?$id:false); ?>" />
		<input type="hidden" name="action" value="<?php echo ($id?'alterar':'adicionar'); ?>" />
	</fieldset>
</form>

<?php get_footer_gestor(); ?>