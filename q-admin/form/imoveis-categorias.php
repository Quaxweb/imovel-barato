<?php 
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;


# HEADERS
$_header['titulo'] = "Empreendimentos {$separador} " . ($id ? 'Editar' : 'Nova').' Categoria';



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
					<div class="form-group col-md-5"> <?php get_input_text('titulo', 'Título', $q->titulo, 'required'); ?> </div>

					<div class="form-group col-md-2">
						<label>Tipo *</label>
						<select class="form-control input-sm" name="tipo" required>
							<option value="">Selecione</option>
							<?php echo getImovelTiposCategoria(($q ? $q->tipo : $_POST['tipo']), 'option'); ?>
						</select>
					</div>

					<div class="form-group col-md-2"> <?php get_checkbox_switch('status', 'Status', $q->status); ?> </div>
				</div>


				<hr>


				<input type="hidden" name="id" 	   value="<?php echo $id ?? ''; ?>" />
				<input type="hidden" name="action" value="<?php echo $id ? 'alterar' : 'adicionar'; ?>" />
			</fieldset>
		</div>
	</div>
</form>

<?php get_footer_gestor(); ?>