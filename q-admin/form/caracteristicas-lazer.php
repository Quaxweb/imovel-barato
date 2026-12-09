<?php 
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;


# HEADERS
$_header['titulo'] = "Característica de Lazer e Esporte {$separador} " . ($id ? 'Editar' : 'Nova').' Característica';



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
					<div class="form-group col-md-4"> <?php get_input_text('titulo', 'Título', $q->titulo, 'required'); ?> </div>

					<div class="form-group col-md-2"> <?php get_checkbox_switch('status', 'Status', $q->status); ?> </div>
				</div>


				<hr>


				<div class="well">
					<?php
					require_once GESTOR_CLASS . 'imageUploadComponent.php';

					$imgUpload = new ImageUploadComponent('imagem', 'Imagem', $q->imagem);
					$imgUpload->setPathFile(HTTP_UPLOADS_ICO);
					$imgUpload->setObs('A imagem será redimensionada para 160x160px.');
					$imgUpload->render();
					?>
				</div>

				<h3>Sugestão - Site de Ícones</h3>
				<div class="well">
					<a href="https://www.svgrepo.com/" target="_blank"><strong>https://www.svgrepo.com/</strong></a>
					<br><br>
					Possui uma grande diversidade de ícones e no momento do download é possível alterar a cor do mesmo.
					<br><br>
					Código da cor: <strong style="color: var(--primary-color)"> #00c65e</strong>
				</div>



				

				<input type="hidden" name="id" 	   value="<?php echo $id ?? ''; ?>" />
				<input type="hidden" name="action" value="<?php echo $id ? 'alterar' : 'adicionar'; ?>" />
			</fieldset>
		</div>
	</div>
</form>

<?php get_footer_gestor(); ?>