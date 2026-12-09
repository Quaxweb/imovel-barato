<?php 
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;


# HEADERS
$_header['titulo'] = "Índice de Reajuste {$separador} IPCA {$separador} " . ($id ? 'Editar' : 'Novo').' Registro';



get_header_gestor();
get_barra_header();

add_javascript(["jquery.money.js", "form-reajuste-precos.js"]);
?>

<form name="form" id="form" action="" method="post" enctype="multipart/form-data" role="form" data-indice="IPCA">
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
					<div class="form-group col-md-2">
						<label for="mes" class="label-form">Mês</label>
						<select name="mes" id="mes" class="form-control input-sm">
							<option value="">Selecione</option>
							<?= get_mes($q->mes ?? null, 'opt'); ?>
						</select>
					</div>

					<div class="form-group col-md-2">
						<label for="ano" class="label-form">Ano</label>
						<select name="ano" id="ano" class="form-control input-sm">
							<option value="">Selecione</option>
							<?php
							$anoAtual = (int) date('Y');
							for ($y = $anoAtual; $y <= 2036; $y++) {
								$sel = ((int) ($q->ano ?? 0)) === $y ? 'selected' : '';
								echo "<option value=\"{$y}\" {$sel}>{$y}</option>\n";
							}
							?>
						</select>
					</div>

					<div class="form-group col-md-2"> <?php get_input_text_percentage('percentual', 'Percentual', $q->percentual, 'required', 'mask-percentual', 'Ex.: 0,50'); ?> </div>
				</div>

				<hr>

				<div class="row">
					<div class="form-group col-md-9">
						<label class="label-form mb10">Ação ao salvar</label>
						<div class="reajuste-check-group">
							<label class="reajuste-check-option <?= !$id ? 'is-active' : ''; ?>">
								<input type="radio" name="acao_reajuste" value="salvar" <?= !$id ? 'checked' : ''; ?>>
								<span class="reajuste-check-box"><i class="fa fa-check"></i></span>
								<span class="reajuste-check-label">Apenas salvar</span>
							</label>

							<label class="reajuste-check-option <?= $id ? 'is-active' : ''; ?>">
								<input type="radio" name="acao_reajuste" value="aplicar" <?= $id ? 'checked' : ''; ?>>
								<span class="reajuste-check-box"><i class="fa fa-check"></i></span>
								<span class="reajuste-check-label">Salvar e aplicar reajuste nos imóveis</span>
							</label>
						</div>
					</div>
				</div>

				<input type="hidden" name="submit" value="1" />
				<input type="hidden" name="id" 	   value="<?php echo $id ?? ''; ?>" />
				<input type="hidden" name="action" value="<?php echo $id ? 'alterar' : 'adicionar'; ?>" />
			</fieldset>
		</div>
	</div>
</form>

<?php get_footer_gestor(); ?>
