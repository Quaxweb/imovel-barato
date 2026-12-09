<?php 
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;


# HEADERS
$_header['titulo'] = ($id?'Editar' : 'Nova').' Página';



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
		<div class="row">
			<div class="form-group col-md-3">
				<?php get_input_text('titulo', 'Título', $q->titulo, 'required'); ?>
			</div>

			<div class="form-group col-md-3">
				<?php get_input_text('permalink', 'Permalink', $q->permalink, 'required'); ?>
			</div>

			<div class="form-group col-md-3">
				<label>Arquivo *</label>
				<select class="form-control input-sm" name="arquivo" required>
					<option value="">Selecione</option>
					<?php get_views(($q ? $q->arquivo : $_POST['arquivo'])); ?>
				</select>
			</div>

			<div class="form-group col-md-3">
				<?php get_input_text('alias', 'Alias', $q->alias, 'required'); ?>
			</div>
		</div>


		<div class="row">
			<div class="form-group col-md-6">
				<?php get_input_text('controller', 'Controller', $q->controller); ?>

				<div class="mt20">
					<label>Controller File Location</label>
					<pre><?php if( $q->controller ){ echo APP_CONTROLLERS . ( $q->controller ? $q->controller.'.php' : ''); } ?></pre>
					<?php
					if( $q->controller ){
						if( file_exists(APP_CONTROLLERS.$q->controller.'.php') ) echo '<i class="fa fa-check alert-success"></i> File Found';
						else echo '<i class="fa fa-close alert-danger"></i> File Not Found';
					}
					?>
				</div>
			</div>

			<div class="form-group col-md-6 mt5">
				<div class="form-control input-sm mt20">
					<h4><i class="fa fa-info-circle"></i> Como usar parâmetros no Permalink</h4>
					<ul class="mb0" style="font-family: 'Courier New', Courier, monospace;">
						<li>1 parâmetro - pagina/{param}</li>
						<li>2 parâmetros ou mais - pagina/{param1}/{param2}...</li>
						<li>Use o (?) para parâmetros opcionais - pagina/{param1?}/{param2?}</li>
						<li>Não use barra (/) no início ou fim.</li>
					</ul>
				</div>
			</div>
		</div>

		<!-- <div class="form-group">
			<label>Conteúdo</label>
			<textarea name="conteudo" class="tinymce-small"><?php echo stripslashes( ($q ? $q->conteudo : ($_POST['conteudo'] ?? '')) ); ?></textarea>
		</div> -->
		
		<h3 class="mt50">Configurações de SEO</h3>

		<div class="form-group">
			<?php get_input_textarea('description', 'Description <small>(Máximo 320 caracteres)</small>', $q->description, null, 'form-control input-sm', null,null, 2, 320); ?>
		</div>
		

		<input type="hidden" name="id" value="<?php echo $id ?? ''; ?>" />
		<input type="hidden" name="action" value="<?php echo $id ? 'alterar' : 'adicionar'; ?>" />
		<input type="hidden" name="tabela" id="tabela" value="<?php echo $__TABLE__; ?>" />
	</fieldset>


	<?php if ( !empty($sqlGeradoHtml) && LOCALHOST ) : ?>
		<div class="mt20">
			<strong>SQL gerado:</strong><br>
			<pre style="white-space:pre-wrap;word-break:break-word;margin:0;"><?php echo htmlspecialchars($sqlGeradoHtml, ENT_QUOTES, 'UTF-8'); ?></pre>
		</div>
	<?php endif; ?>
</form>

<?php get_footer_gestor(); ?>