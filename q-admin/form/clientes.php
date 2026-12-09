<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;



# HEADERS
$_header['titulo'] = ($id ? 'Editar' : 'Novo').' Cliente';


// add_javascript([
// 	"script.textarea.js"
// ]);

// add_style([
// 	"css/jquery-ui.css",
// ]);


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
			//btn_add();
			btn_back();
			?>
		</div>
	</div>


	<ul id="tab-nav" class="nav nav-tabs">
		<?php get_tab_item('1', 'Geral'); ?>
	</ul>


	<div class="tab-content">
		<div id="tab1" class="tab-pane <?=(isset($_POST['tab']) && $_POST['tab']=='2'?'':'active');?> animation_bottom animated">
			<fieldset>
				<div class="row">
					<div class="form-group col-md-1"> <?php get_checkbox_switch('status', 'Status', $q->status); ?> </div>
					<div class="form-group col-md-2"> <?php get_input_text('id', 'ID', $q->id, '', null, null, true); ?> </div>
					<div class="form-group col-md-3"> <?php get_input_text('criado', 'Cadastro em', data($q->criado), '', null, null, true); ?> </div>
					<div class="form-group col-md-3"> <?php get_input_text('data_ativacao', 'Ativado em', data($q->data_ativacao), '', null, null, true); ?> </div>
					<div class="form-group col-md-3"> <?php get_input_text('atualizado', 'Atualizado em', data($q->atualizado), '', null, null, true); ?> </div>
				</div>

				<div class="row mt40">
					<!-- <div class="form-group col-md-4"> <?php get_input_text('razao_social', 'Razão Social', $q->razao_social, '', null, null, true); ?> </div> -->
					<div class="form-group col-md-4"> <?php get_input_text('nome', 'Nome', $q->nome, '', null, null, true); ?> </div>
					<div class="form-group col-md-4"> <?php get_input_text('email', 'E-mail', $q->email, '', null, null, true); ?> </div>
					<!-- <div class="form-group col-md-4"> <?php get_input_text('cpf_cnpj', 'CPF', formata_cpf_cnpj($q->cpf_cnpj), '', null, null, true); ?> </div> -->
					<div class="form-group col-md-4"> <?php get_input_text('celular', 'Telefone', $q->celular, '', null, null, true); ?> </div>
					<!-- <div class="form-group col-md-2"> <?php get_input_text('telefone_comercial', 'Telefone Comercial', $q->telefone_comercial, '', null, null, true); ?> </div> -->
					<!-- <div class="form-group col-md-2"> <?php get_input_text('ie', 'Inscrição Estadual', $q->ie, '', null, null, true); ?> </div> -->
				</div>


				<!-- <h3 class="mt40">Endereço</h3>

				<div class="row mt20">

					<div class="form-group col-md-4"> <?php get_input_text('endereco', 'Endereço', $q->endereco, '', null, null, true); ?> </div>
					<div class="form-group col-md-4"> <?php get_input_text('bairro', 'Bairro', $q->bairro, '', null, null, true); ?> </div>
					<div class="form-group col-md-4"> <?php get_input_text('complemento', 'Complemento', $q->complemento, '', null, null, true); ?> </div>
					<div class="form-group col-md-4"> <?php get_input_text('cidade', 'Cidade', $q->cidade, '', null, null, true); ?> </div>
					<div class="form-group col-md-2"> <?php get_input_text('uf', 'UF', $q->uf, '', null, null, true); ?> </div>
					<div class="form-group col-md-2"> <?php get_input_text('cep', 'Cep', $q->cep, '', null, null, true); ?> </div>

				</div> -->

			</fieldset>
		</div>


	</div>

	<input type="hidden" name="id"     id="id" value="<?php echo $id ?? ''; ?>" />
	<input type="hidden" name="action" value="<?php echo $id ? 'alterar' : 'adicionar'; ?>" />
	<input type="hidden" name="tabela" id="tabela" value="<?php echo $__TABLE__; ?>" />
</form>



<?php get_footer_gestor(); ?>