<?php 
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;


// HEADERS
$_header['titulo'] = ($id?'Editar':'Novo').' Popup';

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
			<?
			btn_save();
			if ($q) btn_delete_form($id);
			?>
		</div>
		<div class="pull-right">
			<?
			btn_add();
			btn_back();
			?>
		</div>
	</div>

	<fieldset>
		<br>
		<div class="row">
			<div class="form-group col-md-4">
				<label>Título *</label>
				<input type="text" class="form-control input-sm" name="titulo" value="<?php echo ($q?$q->titulo:$_POST['titulo']); ?>" required/>
			</div>

			<div class="form-group col-md-3">
				<? get_checkbox_switch('status', 'Status', $q->status); ?>
			</div>

			<div class="form-group col-md-12">
				<label>Conteúdo</label>
				<textarea name="conteudo" class="tinymce-basic"><?=stripslashes( ($q ? $q->conteudo : $_POST['conteudo']) ); ?></textarea>
			</div>
			<div class="form-group col-md-4">
				<label>Texto Botão</label>
				<input type="text" class="form-control input-sm" name="subtitulo" value="<?php echo ($q?$q->subtitulo:$_POST['subtitulo']); ?>" />
			</div>

			
		</div>

		<div class="row">
			<div class="form-group col-md-9">
				<label>Link</label>
				<div class="input-group">
					<span class="input-group-addon"><span class="glyphicon glyphicon-link"></span></span>
					<input type="text" class="form-control input-sm" name="link" value="<?php echo ($q ? $q->link:$_POST['link']); ?>" />
				</div>
			</div>
			<div class="form-group col-md-3">
				<label>Destino</label>
				<select class="form-control input-sm" name="destino_cta" id="destino_cta">
					<?php echo get_link_destino(($q ? $q->destino_cta : $_POST['destino_cta']), 'option'); ?>
				</select>
			</div>
		</div>


		<hr>


		<div class="row">
			<div class="form-group col-md-6">
				<div class="well">
					<h3 class="mt0"><i class="fa fa-picture-o"></i> Imagem Desktop</h3>
					<?php if ($q->imagem) { ?>
					<p><img class="img-thumbnail" src="<?=HTTP_UPLOADS_IMG.$q->imagem; ?>" /></p>
					<a class="btn btn-sm btn-danger" href="<?=HTTP_GESTOR.'form/'.SELF_PAG;?>?id=<?=$id?>&imagem=1&del_img=1" title="Excluir"><span class="glyphicon glyphicon-trash"></span> Deletar imagem</a>
					<?php } else { ?>
					<input type="file" name="imagem">
					<?php } ?>
					<p class="help-block">A imagem será redimensionada para 700px de largura.</p>
				</div>
			</div>

			<div class="form-group col-md-6">
				<div class="well">
					<h3 class="mt0"><i class="fa fa-picture-o"></i> Imagem Mobile</h3>
					<?php if ($q->imagem_mobile) { ?>
					<p><img class="img-thumbnail" src="<?=HTTP_UPLOADS_IMG.$q->imagem_mobile;?>" /></p>
					<a class="btn btn-sm btn-danger" href="<?=HTTP_GESTOR.'form/'.SELF_PAG;?>?id=<?=$id?>&imagem_mobile=1&del_img=1" title="Excluir"><span class="glyphicon glyphicon-trash"></span> Deletar Imagem Mobile</a>
					<?php } else { ?>
					<input type="file" name="imagem_mobile">
					<?php } ?>
					<p class="help-block">A imagem deve ter 540x850px.</p>
				</div>
			</div>
		</div>

		<input type="hidden" name="id" 	   value="<?php echo ($id?$id:false); ?>" />
		<input type="hidden" name="action" value="<?php echo ($id?'alterar':'adicionar'); ?>" />
	</fieldset>
</form>

<?php get_footer_gestor(); ?>