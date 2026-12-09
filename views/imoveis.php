<?php

# ADD JS & CSS EXTRA
add_style([
	'css/swiper-bundle.min.css',
]);

if( !IS_LIGHTHOUSE ){
	add_javascript([
		'swiper-bundle.min.js', 
		'slide-section-imoveis.js',
		'page-imoveis.js',
		'bt-share-float.js',
	]);
}




if (session_status() !== PHP_SESSION_ACTIVE) {
	session_start();
}

if (empty($_SESSION['csrf_cliente_alerta'])) {
	$_SESSION['csrf_cliente_alerta'] = bin2hex(random_bytes(32));
}

$csrfClienteAlerta = $_SESSION['csrf_cliente_alerta'];


get_header();

# DADOS ESTRUTURADOS - LISTAGEM DE IMÓVEIS (ItemList + RealEstateListing)
include SECTIONS . 'structured-data-imoveis-list.php';
?>


<section class="section-imoveis page-imoveis pt0 marginTopHead">
	<div class="wrap pt50 is-relative pt0-mobile pl0-mobile pr0-mobile">

		<div class="line-top is-hidden-mobile"></div>


		<div class="columns is-mobile is-multiline mt0-mobile">

			<!-- FILTERS -->

			<div class="column is-4-widescreen is-4-desktop is-5-tablet is-12-mobile pt0-mobile">
				<?php include SECTIONS . 'sidebar-filters-imoveis.php'; ?>
			</div>







			<!-- LIST IMOVEIS -->

			<div class="column is-8-widescreen is-8-desktop is-7-tablet is-12-mobile pl50 pl60-tablet pr15-tablet pt0-mobile list-imoveis">

				<h1 class="mb15 color-primary has-text-weight-bold" id="title-page"><?=$titleLocation;?></h1>

				<div class="columns is-mobile">
					<div class="column is-narrow-tablet is-12-mobile"><p class="fs-18" id="price-range"><?=$priceRangeText;?></p></div>
					
					<div class="column is-hidden-mobile">&nbsp;</div>
				</div>




				<div class="columns is-mobile is-variable is-1">
					<div class="column is-6">

						<!-- BTN ALERTA -->
						<?php
						renderBtn([
							'elm'   => 'button',
							'text'  => $MOBILE ? 'Criar alerta' : 'Criar alerta de novos imóveis',
							'class' => 'is-primary mt0 mb0 bt-open-alerta-imoveis',
							'icon'  => 'bell-o',
							'attrs' => [
								'type' => 'button',
								'data-csrf-token' => e($csrfClienteAlerta),
							],
						]);
						?>

					</div>

					<div class="column is-6">

						<!-- ORDENACAO -->
						<div class="columns is-vcentered">
							<label for="ordenacao-imoveis" class="column is-narrow fs-18 is-hidden-mobile mb0">Ordenar por</label>
							<label for="ordenacao-imoveis" class="sr-only is-hidden-tablet">Ordenar por</label>
							<div class="column">
								<div class="select">
									<select name="ordem" id="ordenacao-imoveis" class="ordenacao bg-ll-gray">
										<option value="relevantes"  <?= (!empty($_GET['ordem']) && $_GET['ordem'] === 'relevantes')  ? 'selected' : ''; ?>>Mais relevantes</option>
										<option value="recentes"    <?= (!empty($_GET['ordem']) && $_GET['ordem'] === 'recentes')   ? 'selected' : ''; ?>>Mais recentes</option>
										<option value="menor-preco" <?= (!empty($_GET['ordem']) && $_GET['ordem'] === 'menor-preco') ? 'selected' : ''; ?>>Menor preço</option>
										<option value="maior-preco" <?= (!empty($_GET['ordem']) && $_GET['ordem'] === 'maior-preco') ? 'selected' : ''; ?>>Maior preço</option>
									</select>
								</div>
							</div>
						</div>

					</div>
				</div>


				

				





				<div class="mt30 mt15-mobile list-imoveis-results">
					<?php
					$layout = $MOBILE ? 'vertical' : 'horizontal';
					renderListaImoveisPublicidades($qImoveis, $qBannersPublicidadesImoveis ?? [], $layout, $imagesEmpCache ?? [], $offsetImoveis ?? 0);
					?>
				</div>

				<?php if (empty($qImoveis)) { ?>
					<p class="color-secondary fs-18 mt50">Nenhum imóvel encontrado para os filtros selecionados.</p>
				<?php } ?>

				<?php if (!empty($qImoveis)) {
					
					echo $pagination;
				}
				?>

				</div>

			</div>

		</div>

	</div>











	<div id="modal-alerta-imoveis" class="modal-alerta-imoveis" aria-hidden="true">
		<div class="modal-alerta-imoveis__overlay bt-close-alerta-imoveis"></div>

		<div class="modal-alerta-imoveis__dialog bg-white radius-lg" role="dialog" aria-modal="true" aria-labelledby="modal-alerta-imoveis-titulo">

			<div class="modal-alerta-imoveis__close bt-close-alerta-imoveis is-clickable" aria-label="Fechar">
				<i class="fa fa-times"></i>
			</div>

			<div class="modal-alerta-imoveis__content">

				<div class="columns is-variable is-2 is-vcentered">
					<div class="column is-narrow color-primary">
						<i class="fa fa-envelope-o bg-ll-gray"></i>
					</div>
					<div class="column">
						<h3 class="color-primary has-text-weight-bold mb0">Criar alerta de novos imóveis</h3>
						<p class="color-secondary fs-16 mb0">Receba por e-mail os novos imóveis que correspondem a esta busca.</p>
					</div>
				</div>


				<div class="modal-alerta-imoveis__rows mt25">
					<div class="modal-alerta-imoveis__row">
						<p class="label mb5">Tipo</p>
						<p class="modal-alerta-imoveis__value" id="alerta-resumo-tipo">Todos os imóveis</p>
					</div>

					<div class="modal-alerta-imoveis__row">
						<p class="label mb5">Localização</p>
						<p class="modal-alerta-imoveis__value" id="alerta-resumo-localizacao">Nenhuma informação definida</p>
					</div>

					<div class="modal-alerta-imoveis__row">
						<p class="label mb5">Faixa de preço</p>
						<p class="modal-alerta-imoveis__value" id="alerta-resumo-preco">Nenhuma informação definida</p>
					</div>

					<div class="modal-alerta-imoveis__row">
						<p class="label mb5">Quartos, Banheiros e Vagas</p>
						<p class="modal-alerta-imoveis__value" id="alerta-resumo-qbv">Nenhuma informação definida</p>
					</div>

					<div class="modal-alerta-imoveis__row">
						<p class="label mb5">Características</p>
						<p class="modal-alerta-imoveis__value" id="alerta-resumo-carac">Nenhuma informação definida</p>
					</div>
				</div>

				<div class="mt25">
					<?php
					renderBtn([
						'elm'   => 'button',
						'text'  => 'Criar alerta',
						'class' => 'is-primary mt0 mb0 bt-criar-alerta-imoveis',
						'attrs' => [
							'type' => 'button',
							'data-csrf-token' => e($csrfClienteAlerta),
						],
					]);
					?>
				</div>
			</div>
		</div>
	</div>

</section>






<div class="is-hidden"> <?php include SECTIONS . 'card-imovel-skeleton.php'; ?> </div>



<?php get_footer(); ?>