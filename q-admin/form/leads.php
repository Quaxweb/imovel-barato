<?php 
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;


# HEADERS
$_header['titulo'] = ($id ? 'Visualizar' : 'Novo').' Lead';



get_header_gestor();
get_barra_header();
?>

<form name="form" id="form" action="" method="post" enctype="multipart/form-data" role="form">
	<div id="buttons">
		<div class="pull-left">
			<?php
			//btn_save();
			if ($q) btn_delete_form($id);
			?>
		</div>
		<div class="pull-right">
			<?php
			//btn_add();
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

				<div class="row mt40">
					<div class="form-group col-md-4">
						<h4> Criado em <strong><?php echo data($q->criado); ?></strong> </h4>
					</div>
					<div class="form-group col-md-4">
						<h4> Origem: <strong><?php echo ucfirst($q->origem); ?></strong> </h4>
					</div>
				</div>



				<div class="row mt40">

					<?php if( $q->plano ){ ?>
					<div class="form-group col-md-3"> <?php get_input_text('plano', 'Plano', $q->plano, '', '', '', true); ?> </div>
					<?php } ?>

					<?php if( $q->construtora ){ ?>
					<div class="form-group col-md-3"> <?php get_input_text('construtora', 'Construtora', $q->construtora, '', '', '', true); ?> </div>
					<?php } ?>

					<div class="form-group col-md-6"> <?php get_input_text('titulo', 'Nome', $q->titulo, '', '', '', true); ?> </div>
					<div class="form-group col-md-6"> <?php get_input_text('email', 'E-mail', $q->email, '', '', '', true); ?> </div>
					<div class="form-group col-md-3"> <?php get_input_text('telefone', 'Telefone', $q->telefone, '', '', '', true); ?> </div>

					<?php if( $q->cidade ){ ?>
					<div class="form-group col-md-3"> <?php get_input_text('cidade', 'Cidade', $q->cidade, '', '', '', true); ?> </div>
					<?php } ?>

					<?php if( $q->setor ){ ?>
					<div class="form-group col-md-3"> <?php get_input_text('setor', 'Setor', ucfirst($q->setor), '', '', '', true); ?> </div>
					<?php } ?>
				</div>

				<?php if( $q->mensagem ){ ?>

				<div class="row">
					<div class="form-group col-md-6"> <?php get_input_textarea('mensagem', 'Mensagem', $q->mensagem, '', '', '', true); ?> </div>
				</div>

				<?php } ?>

				<hr>

				

				<input type="hidden" name="id" 	   value="<?php echo ($id ? $id : false); ?>" />
				<input type="hidden" name="action" value="<?php echo ($id ? 'alterar' : 'adicionar'); ?>" />
			</fieldset>
		</div>
	</div>
</form>

<?php get_footer_gestor(); ?>