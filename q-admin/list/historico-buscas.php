<?php
require __DIR__ . '/../config.php';
require GESTOR_MODELS . SELF_PAG;
require APP_CLASS . 'Class.paginacao-admin.php';


/*
|--------------------------------------------------------------------------
| CONFIG TABLE
|--------------------------------------------------------------------------
|
*/

$table_config = [
    'show_check_delete'  => false,
    'show_status_switch' => false,
    'size_medium' 		 => false,
];

/* ---------------------------------------------------------------------- */


get_header_gestor();
get_barra_header();


include GESTOR_INCLUDES . 'list-controls.php';
?>


<?php
if ($count>0)
{
	# PAGINATION
	$navbar = new Paginator;
	$navbar->items_total = $count;
	$navbar->mid_range = 9;
	$navbar->items_per_page = $items_page;
	$navbar->paginate();

	$query = $db->get_results("SELECT * FROM {$tables[$__TABLE__]} ORDER BY total_buscas DESC $navbar->limit");
?>



<div class="table-responsive <?php echo $table_config['size_medium'] ? 'table-size-md' : ''; ?> ">
	<table class="table table-striped table-hover" data-table="<?=$__TABLE__?>">
		<thead>
			<tr>
				<?php if( $table_config['show_check_delete'] ) table_th_check(); ?>

				<!-- <th data-sorter="false">Tipo</th> -->
				<th data-sorter="false">Cidade / UF</th>
				<th data-sorter="false">Bairro</th>
				<th data-sorter="false">Rua</th>
				<th data-sorter="false">Filtros aplicados</th>
				<th data-sorter="false">Total Buscas</th>
				<th data-sorter="false">Última Busca</th>

				<!-- <th class="actions text-center" data-sorter="false">Ações</th> -->
			</tr>
		</thead>

		<tbody>
		<?php 
		foreach($query as $rs)
		{

			$filtros_aplicados = '';

			if( !empty( $rs->filtros_aplicados ) ) {

				$filtrosArray = json_decode( $rs->filtros_aplicados, true );
				$filtros_list = [];

				// TIPO DE IMÓVEL / CATEGORIA
				$tipoImovelFiltro = $filtrosArray['tipo_imovel'] ?? ($filtrosArray['categoria'] ?? null);
				if( $tipoImovelFiltro !== null && $tipoImovelFiltro !== '' ){
					$categorias = preg_split('/[,-]+/', (string) $tipoImovelFiltro, -1, PREG_SPLIT_NO_EMPTY);
					$categorias = array_filter(array_map('trim', $categorias));
					$categorias = array_filter(array_map(function ($categoriaId) {
						return getImovelCategoria($categoriaId);
					}, $categorias));

					if (!empty($categorias)) {
						$filtros_list[] = implode(', ', $categorias);
					}
				}

				// QUARTOS
				if( isset( $filtrosArray['quartos'] ) ){
					$filtros_list[] = $filtrosArray['quartos'] . " quarto" . ( $filtrosArray['quartos'] > 1 ? "s" : "" );
				}

				// BANHEIROS
				if( isset( $filtrosArray['banheiros'] ) ){
					$filtros_list[] = $filtrosArray['banheiros'] . " banheiro" . ( $filtrosArray['banheiros'] > 1 ? "s" : "" );
				}

				// GARAGENS
				if( isset( $filtrosArray['garagens'] ) ){
					$filtros_list[] = $filtrosArray['garagens'] . " vaga" . ( $filtrosArray['garagens'] > 1 ? "s" : "" ) . " de garagem";
				}

				// ÁREA
				if( isset( $filtrosArray['area-min'] ) && isset( $filtrosArray['area-max'] ) ) {
				    $filtros_list[] = "Área de {$filtrosArray['area-min']}m² até {$filtrosArray['area-max']}m²";
				} elseif( isset( $filtrosArray['area-min'] ) ) {
				    $filtros_list[] = "Área a partir de {$filtrosArray['area-min']}m²";
				} elseif( isset( $filtrosArray['area-max'] ) ) {
				    $filtros_list[] = "Área até {$filtrosArray['area-max']}m²";
				}

				// PREÇO
				if( isset( $filtrosArray['preco-min'] ) && isset( $filtrosArray['preco-max'] ) ) {
				    $filtros_list[] = "Preço de R$ " . moeda( $filtrosArray['preco-min'] ) . " até R$ " . moeda( $filtrosArray['preco-max'] );
				} elseif( isset( $filtrosArray['preco-min'] ) ) {
				    $filtros_list[] = "Preço a partir de R$ " . moeda( $filtrosArray['preco-min'] );
				} elseif( isset( $filtrosArray['preco-max'] ) ) {
				    $filtros_list[] = "Preço até R$ " . moeda( $filtrosArray['preco-max'] );
				}

				// JUNTAR TODOS OS FILTROS
				if( !empty($filtros_list) ) {
					$filtros_aplicados = implode('<br>', $filtros_list);
				}
			}

		?>
			<tr id="<?php echo $rs->id; ?>" class="ui-state-default">
				<?php if( $table_config['show_check_delete'] ) table_td_check($rs->id); ?>

				<!-- <td class="locked"><?php echo $rs->tipo_busca; ?></td> -->
				<td class="locked"><?php echo $rs->nome_cidade . ' / ' . $rs->estado; ?></td>
				<td class="locked"><?php echo $rs->nome_bairro; ?></td>
				<td class="locked"><?php echo $rs->nome_rua; ?></td>
				<td class="locked"><?php echo $filtros_aplicados; ?></td>
				<td class="locked"><?php echo $rs->total_buscas; ?></td>
				<td class="locked"><?php echo data($rs->ultima_busca); ?></td>
				<!-- <td class="locked text-center">
					<?php btn_edit($rs->id); ?>
					<?php btn_delete($rs->id); ?>
				</td> -->
			</tr>
		<?php } ?>
		</tbody>
	</table>

</div>

<?php
	echo ($query != '' && $navbar->num_pages>1 ) ? $navbar->display_pages() : '';
} else {
?>

	<div class="alert alert-warning show">
		<strong>Nenhum registro existente</strong>
	</div>

<?php 
	} 
get_footer_gestor();