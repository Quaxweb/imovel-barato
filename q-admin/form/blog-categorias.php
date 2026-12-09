<?php 
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;


# HEADERS
$_header['titulo'] = ($id?'Editar Categoria / Blog':'Nova Categoria / Blog');

get_header_gestor();
get_barra_header();
?>

<form name="form" id="form" action="" method="post" enctype="multipart/form-data" role="form">
	<div id="buttons">
		<div class="pull-left">
			<?
			btn_save();
			if ($query) btn_delete_form($id);
			?>
		</div>
		<div class="pull-right">
			<?
			btn_add();
			btn_back();
			?>
		</div>
	</div>

	<ul id="tab-nav" class="nav nav-tabs">
		<li class="active"><a href="#tab1" data-toggle="tab">Geral</a></li>
	</ul>

	<div class="tab-content">
		<div id="tab1">
			<fieldset>
				<div class="row">
					<div class="form-group col-md-6">
						<? get_input_text('titulo', 'Título', $q->titulo, 'required') ?>
					</div>

					<div class="form-group col-md-6">
						<? get_input_text('permalink', 'Permalink', $q->permalink, 'required') ?>
					</div>
				</div>
			</fieldset>
		</div>
	</div>

	<input type="hidden" name="id" value="<?php echo ($id?$id:false); ?>" />
	<input type="hidden" name="action" value="<?php echo ($id?'alterar':'adicionar'); ?>" />
	<input type="hidden" name="tabela" id="tabela" value="<?=$__TABLE__?>" />
</form>

<?php get_footer_gestor(); ?>