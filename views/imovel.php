<?php

$categoriaRaw = (string) ($qImovel->categoria ?? '');

// getImovelCategoria já suporta múltiplos IDs: "16,17" → "Apartamentos, Coberturas"
$categoriaTodas = getImovelCategoria($categoriaRaw);

// Quebra em nomes individuais para usar nas tags e no texto descritivo
$categoriaNomes = $categoriaTodas ? array_map('trim', explode(',', $categoriaTodas)) : [];

// Nomes no plural (para o texto descritivo: "Apartamentos, Lofts, Coberturas")
$categoriaNomesPlural = array_map(function($nome) {
    return $nome . (mb_substr($nome, -1) !== 's' ? 's' : '');
}, $categoriaNomes);

$categoriaImovel = $categoriaNomes[0] ?? '';          // compatibilidade (singular, primeira categoria)
$cat_similares   = implode(', ', $categoriaNomesPlural); // todas no plural
$tooltipParaInvestidor = $_param['investidor-tooltip'];

# -----------------------------------------------------------------------------------------------------------------

add_style([
	'css/swiper-bundle.min.css',
]);


if( !IS_LIGHTHOUSE ){
	add_style([
		'css/fancybox-v4.css',
	]);

	add_javascript([
		'swiper-bundle.min.js',
		'page-imovel.js',  			// Base utilities
	]);
}

add_javascript([
	'page-imovel-core.js',  		// Core functionality
	'page-imovel-events.js', 		// Métricas e eventos do imóvel
	'page-imovel-lazy.js',  		// Lazy-loaded via Intersection Observer
	'page-imovel-maps.js',  		// Lazy-loaded via Intersection Observer
	'page-imovel-proximidades.js',  // Lazy-loaded via Intersection Observer
]);


if( !IS_LIGHTHOUSE ){
	add_javascript([
		'slide-section-imoveis.js',
		'fancybox-v4.js',
		'bt-share-float.js',
	]);
}



get_header();
?>

<!-- DADOS ESTRUTURADOS (Product + BreadcrumbList) -->
<?php include SECTIONS . 'structured-data-imovel.php'; ?>

<div id="imovel-event-context"
	data-imovel-id="<?= (int) ($qImovel->id ?? 0); ?>"
	data-csrf-token="<?= $csrfImovelEvento ?? ''; ?>"
	data-endpoint="<?= SERVICES . 'imovel-evento-log.php'; ?>"
	class="is-hidden"
	aria-hidden="true"></div>


<div id="imovel-modals-overlay" class="imovel-modals-overlay" aria-hidden="true"></div>








<!-- BREADCRUMB -->

<div class="section-imovel marginTopHead" aria-label="Breadcrumb">
	<div class="wrap pt30 pt15-mobile pb15-mobile <?= $MOBILE ? 'bg-ll-gray' : ''; ?> ">
		<?php echo renderBreadcrumb($qImovel, ['showHome' => ($MOBILE ? false : true), 'mobile' => $MOBILE]); ?>
	</div>
</div>






<section class="section-imovel gallery pt30 pb40 pt25-mobile pb50-mobile" aria-label="Galeria de Imagens">
    <div class="wrap is-relative">

		<h2 class="sr-only">Galeria de Imagens</h2>

        <div class="swiper slide-gallery swiper-gallery mb30 mb0-tablet mb10-mobile">
			
	 		<div class="swiper-wrapper">
	 			<?php foreach ($qEmpreendimentoGaleria as $index => $rs) { 
                    echo '<div class="swiper-slide btn-open-modal-gallery is-clickable">';

					$IMG        = $rs->arquivo;
                    $tbImgPath  = HTTP_UPLOADS_IMOVEIS . (!$MOBILE ? 'md-' : 'tb-') . $IMG;
                    $IMG_WEBP   = altera_ext_webp($tbImgPath);
                    $altText    = e($qImovel->titulo ?? '') . ' - Foto '. ($index + 1);
					
					if( $MOBILE ){
						$dimensions = 'width="364" height="206"';
					}else{
						$dimensions = 'width="632" height="359"';
					}
				?>

					<div class="box-img skeleton radius-md" title="Ampliar imagem">
						<picture>
							<source srcset="<?= $IMG_WEBP; ?>"  type="image/webp">
							<source srcset="<?= $tbImgPath; ?>" type="image/jpeg">
							<img src="<?= $IMG_WEBP; ?>" alt="<?= $altText; ?>" class="radius-md is-block" <?= $dimensions; ?> fetchpriority="high">
						</picture>
					</div>

				<?php
                    echo '</div>';
                } ?>
			</div>

            <div class="swiper-button-prev outer-prev"></div>
	 		<div class="swiper-button-next outer-next"></div>
            <div class="swiper-scrollbar"></div>

		</div>

    </div>
</section>










<section class="section-imovel details pt20 pb60 is-relative <?= !$MOBILE ? 'z-index-1' : ''; ?>  <?= !empty($otimoPreco['ativo']) ? 'otimo-preco' : ''; ?>" aria-label="Detalhes do Imóvel">
	<div class="wrap">


		<div class="columns mb0">

			<!-- SIDE LEFT -->

			<div class="column is-8 pr60 pr20-tablet pr12-mobile side-left">


				<!-- CATEGORIES / CODE -->

				<div class="columns is-vcentered is-mobile is-multiline mb0-mobile">
					
					<div class="column is-narrow-tablet is-9-mobile fs-16 mr40 mr0-mobile">Código: <?= $qImovel->id; ?> </div>


					<!-- SHARE / FAVORITE  / MOBILE -->

					<div class="column is-3 is-hidden-tablet has-text-right">

						<div class="columns is-mobile is-vcentered">
							
							<?php $isFavoritoImovel = isClienteImovelFavorito((int) $qImovel->id); ?>
							<div class="column is-narrow">
								<div role="button" class="bt-favorite color-primary <?= $isFavoritoImovel ? 'is-active' : ''; ?>" data-imovel-id="<?= (int) $qImovel->id; ?>" title="Adicionar aos favoritos"><i class="fa fa-lg <?= $isFavoritoImovel ? 'fa-heart' : 'fa-heart-o'; ?>"></i></div>
							</div>

							<div class="column is-narrow is-relative pt0 pb0 pl0 pr0">
								<div role="button" class="bt-share color-d-gray pt10 pb10 pl12-mobile pr12-mobile" title="Compartilhar"><i class="fa fa-lg fa-share"></i></div>
							
								<div class="box-share-float animation_bottom">
									<?php include SECTIONS . 'share-card.php'; ?>
								</div>
							</div>
						</div>

					</div>					
					

					



					<div class="column is-narrow-tablet is-12-mobile tags color-primary is-uppercase pt0-mobile">
						<?php foreach ($categoriaNomes as $nomeCat): ?>
						<div class="tag is-inline-block mb5-mobile"> <?= $nomeCat; ?> </div>
						<?php endforeach; ?>

						<?php if (!empty($qImovel->para_investidor)) : ?>
						<div class="tag is-2 is-inline-flex tag-para-investidor mb5-mobile">
							<span>Para Investidor</span>
							<span class="differential-label__info" tabindex="0" aria-label="<?= e($tooltipParaInvestidor); ?>">
								<svg width="15px" height="15px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
									<circle cx="12" cy="12" r="10" stroke="#ff2c50" stroke-width="1.5"/>
									<path d="M12 17V11" stroke="#ff2c50" stroke-width="1.5" stroke-linecap="round"/>
									<circle cx="1" cy="1" r="1" transform="matrix(1 0 0 -1 11 9)" fill="#ff2c50"/>
								</svg>
								<span class="differential-label__tooltip fs-12"><?= e($tooltipParaInvestidor); ?></span>
							</span>
						</div>
						<?php endif; ?>

						<?php if (isImovelLancamento($qImovel->data_lancamento ?? null)) : ?> <div class="tag is-1 is-inline-block mb5-mobile"> Lançamento </div> <?php endif; ?>
							
					</div>
				</div>


				<!-- SHARE / FAVORITE / DESKTOP -->

				<div class="columns is-mobile is-vcentered  is-hidden-mobile">
					<?php $isFavoritoImovel = isClienteImovelFavorito((int) $qImovel->id); ?>
					<div class="column is-narrow pr5">
						<div role="button" class="bt-favorite color-primary is-clickable <?= $isFavoritoImovel ? 'is-active' : ''; ?>" data-imovel-id="<?= (int) $qImovel->id; ?>" title="Adicionar aos favoritos"><i class="fa fa-lg <?= $isFavoritoImovel ? 'fa-heart' : 'fa-heart-o'; ?>"></i></div>
					</div>

					<div class="column is-relative">
						<div role="button" class="bt-share color-d-gray is-clickable" title="Compartilhar"><i class="fa fa-lg fa-share"></i></div>
					
						<div class="box-share-float animation_bottom">
							<?php include SECTIONS . 'share-card.php'; ?>
						</div>
					</div>
					<div class="column is-full fs-14 color-d-gray">Compartilhe com seu consultor de confiança</div>
				</div>


				<!-- PLANT TYPE -->

				<?php if (!empty($qImovel->planta_tipo)) : ?>
				<div class="planta-tipo fs-16 mb20 mt10-mobile bg-primary color-white is-inline-block">Planta <?= e($qImovel->planta_tipo); ?> </div>
				<?php endif; ?>
				

				<!-- TITLE -->

				<div class="fs-16 construct"> <?= e($qImovel->empreendimento_titulo . " - " . $qConstrutora->nome_fantasia); ?> </div>
				<h1 class="mt5 mb15 mb10-mobile"><?= e($qImovel->titulo); ?></h1>
				


				<!-- VALUE -->

				<div class="columns is-vcentered is-mobile mt15 mb0 mt10-mobile">
					<div class="column is-narrow fs-16 fs-16-mobile pt5-mobile pb5"> A partir de </div>
					<div class="column is-narrow color-primary price pt5-mobile pl0-mobile pb5">
						<span>R$ <?= moeda($qImovel->preco); ?></span>
					</div>

					<?php if (!empty($otimoPreco['ativo'])) : ?>
					<div class="column is-12-mobile pt5-mobile pl0-mobile pb5">
						<span class="tags is-inline-flex mb0"><span class="tag is-3 is-inline-flex mb0">ÓTIMO PREÇO</span></span>
					</div>
					<?php endif; ?>
				</div>

				<?php if (!empty($otimoPreco['mostrar_info'])) : ?>
				<div class="notification is-success is-light fs-12 mb20 mt5-mobile mb30-mobile pt10 pb10 pl15"><?= e($otimoPreco['texto']); ?></div>
				<?php endif; ?>


				<?php if (empty($otimoPreco['mostrar_info'])) : ?>
				<hr class="is-light mt10">
				<?php endif; ?>


				<!-- GENERAL CHARACTERISTICS -->

				<div class="columns is-mobile">
					<div class="column is-8-widescreen is-10-desktop is-12-tablet is-12-mobile">

						<div class="fs-16 is-flex gp25 xgp20-mobile has-text-weight-bold box-carac">
							<?php echo showCaracteristica('icons/metragem.svg', $qImovel->carac_metragem, 'm²', 'Metragem'); ?>
							<?php echo showCaracteristica('icons/bed.svg', $qImovel->carac_quartos, '', 'Quartos'); ?>
							<?php echo showCaracteristica('icons/bed.svg', $qImovel->carac_suites, '', 'Suítes'); ?>
							<?php echo showCaracteristica('icons/bathroom.svg', $qImovel->carac_banheiros, '', 'Banheiros'); ?>
							<?php echo showCaracteristica('icons/car.svg', $qImovel->carac_garagens, '', 'Garagens'); ?>
						</div>

					</div>
				</div>








				<!-- NAVIGATION -->

				<nav class="nav mt50 is-hidden-mobile">
					<ul>
						<?php if( $qImovelPlantas ){ ?> <li><a href="#plantas" title="Plantas">Plantas</a></li> <?php } ?>
						<li><a href="#proximidades" title="Proximidades">Proximidades</a></li>
						<li><a href="#perguntas" 	title="Perguntas">Perguntas</a></li>
						<li><a role="button" class="btn-open-modal-gallery" title="Fotos e Vídeos">Fotos e Vídeos</a></li>
						<li><a role="button" class="btn-open-modal-map" title="Ver no mapa">Ver no mapa</a></li>
						<li><a href="#financiamento" title="Financiamento">Financiamento</a></li>
					</ul>
				</nav>

				<div class="is-relative mt25 is-hidden-mobile">
					<div class="line-hor is-2"></div>
				</div>

				<!-- END NAVIGATION -->







				<!-- LOCATION / MAP -->

				<div class="columns is-mobile is-multiline mt50 mt40-mobile">
					<div class="column is-9-widescreen is-8-desktop is-8-tablet is-12-mobile">
						<p class="fs-22">Localização</p>
						<p class="fs-16 color-d-gray"><?php echo $enderecoCompleto; ?></p>
					</div>

					<div class="column has-text-right pt5-mobile pb0-mobile">
					<?php
						renderBtn([
							'elm'   => 'div',
							'text'  => 'Ver no mapa',
							'class' => 'is-primary mt10 is-small-mobile mt0-mobile mb0 btn-open-modal-map',
							'attrs' => [
								'role' => 'button',
								'aria-label' => 'Ver localização do imóvel no mapa',
							],
						]);
					?>
					</div>
				</div>

				<div class="map-container radius-sm is-clipped mt10 btn-open-modal-map is-clickable">
					<div id="map-endereco-imovel" class="map-endereco-imovel"></div>
				</div>

				<!-- END LOCATION -->







				<!-- DESCRIPTION -->

				<div class="box-descricao is-clipped is-relative mt50 mt40-mobile" aria-label="Descrição do Imóvel">
					<p class="is-relative"><?=nl2br(e($qImovel->texto_1)); ?></p>

					<div class="gradient-bottom"></div>
				</div>

				<div class="mt20">
					<div role="button" class="btn-expand-descricao is-uppercase color-primary has-text-weight-bold">
						<span class="text-expand">Mostrar a descrição completa</span>
						<i class="fa fa-chevron-down ml5"></i>
					</div>
				</div>
			
				<!-- END DESCRIPTION -->









				<!-- OTHER CHARACTERISTICS -->

				<?php if($qImovelCaracteristicas){ ?>

				<?php
				$hasTipo1 = false;
				$hasTipo2 = false;
				$hasTipo3 = false;
				$hasTipo4 = false;

				foreach($qImovelCaracteristicas as $carac)
				{
					if ((int) $carac->tipo === 1) $hasTipo1 = true;
					if ((int) $carac->tipo === 2) $hasTipo2 = true;
					if ((int) $carac->tipo === 3) $hasTipo3 = true;
					if ((int) $carac->tipo === 4) $hasTipo4 = true;

					if ($hasTipo1 && $hasTipo2 && $hasTipo3 && $hasTipo4) break;
				}
				?>



				<?php if ($hasTipo1) { ?>
				<p class="fs-18 mt30">Características do apartamento</p>
				<div class="carac-items fs-16 mt20">
					<?php
					foreach($qImovelCaracteristicas AS $rs)
					{
						if( $rs->tipo != 1 ) continue;

						$IMG = IMG.'icons/check.svg';
						if( $rs->imagem ) $IMG = HTTP_UPLOADS_ICO.$rs->imagem;
					?>

					<div class="item">
						<img src="<?=$IMG; ?>" alt="icone" loading="lazy" width="19" height="18">
						<div class="ml5"><?=$rs->titulo; ?></div>
					</div>

					<?php } ?>
				</div>
				<?php } ?>

				
				<?php if ($hasTipo2) { ?>
				<p class="fs-18 mt30">Características do empreendimento</p>
				<div class="carac-items fs-16 mt20">
					<?php
					foreach($qImovelCaracteristicas AS $rs)
					{
						if( $rs->tipo != 2 ) continue;

						$IMG = IMG.'icons/check.svg';
						if( $rs->imagem ) $IMG = HTTP_UPLOADS_ICO.$rs->imagem;
					?>

					<div class="item">
						<img src="<?=$IMG; ?>" alt="icone" loading="lazy" width="19" height="18">
						<div class="ml5"><?=$rs->titulo; ?></div>
					</div>

					<?php } ?>
				</div>
				<?php } ?>


				<?php if ($hasTipo3) { ?>
				<p class="fs-18 mt30">Características de lazer</p>	
				<div class="carac-items fs-16 mt20">
					<?php
					foreach($qImovelCaracteristicas AS $rs)
					{
						if( $rs->tipo != 3 ) continue;

						$IMG = IMG . 'icons/check.svg';
						if( $rs->imagem ) $IMG = HTTP_UPLOADS_ICO.$rs->imagem;
					?>

					<div class="item">
						<img src="<?=$IMG; ?>" alt="icone" loading="lazy" width="19" height="18">
						<div class="ml5"><?=$rs->titulo; ?></div>
					</div>

					<?php } ?>
				</div>
				<?php } ?>


				<?php if ($hasTipo4) { ?>
				<p class="fs-18 mt30">Características de segurança</p>	
				<div class="carac-items fs-16 mt20">
					<?php
					foreach($qImovelCaracteristicas AS $rs)
					{
						if( $rs->tipo != 4 ) continue;

						$IMG = IMG . 'icons/check.svg';
						if( $rs->imagem ) $IMG = HTTP_UPLOADS_ICO.$rs->imagem;
					?>

					<div class="item">
						<img src="<?=$IMG; ?>" alt="icone" loading="lazy" width="19" height="18">
						<div class="ml5"><?=$rs->titulo; ?></div>
					</div>

					<?php } ?>
				</div>
				<?php } ?>

				<?php } ?>



				<p class="fs-14 mt50">Registro de Incorporação: <?=$qImovel->incorporacao; ?></p>





				<!-- CONSTRUCTION PROGRESS -->

				<div class="section-andamento-obras pb70" aria-label="Andamento da Obra">

					<div class="fs-18 mt60">Andamento da obra</div>

					<div class="is-flex is-justify-content-space-between mt20 fs-14 color-white">
						<div class="bx radius-md bg-primary pd15 pt5 pb5 pl10-mobile pr10-mobile">Em lançamento</div>
						<div class="bx radius-md <?=$qImovel->estagio_obra>=2 ? 'bg-primary' : ''; ?> pd15 pt5 pb5 pl10-mobile pr10-mobile">Em construção</div>
						<div class="bx radius-md <?=$qImovel->estagio_obra==3 ? 'bg-primary' : ''; ?> pd15 pt5 pb5 pl10-mobile pr10-mobile">Entrega</div>
					</div>

					<div class="bx-line is-relative">
						<div class="line-hor line1 <?=$qImovel->estagio_obra>=2 ? 'is-active' : ''; ?> mt10 mb30"></div>
						<div class="line-hor line2 <?=$qImovel->estagio_obra==3 ? 'is-active' : ''; ?> mt10 mb30"></div>

						<div class="circle is-active"></div>
						<div class="circle c2 <?=$qImovel->estagio_obra>=2 ? 'is-active' : ''; ?>"></div>
						<div class="circle c3 <?=$qImovel->estagio_obra==3 ? 'is-active' : ''; ?>"></div>
						
						<?php if($qImovel->data_entrega){ ?>
						<div class="dt-entrega fs-12 has-text-weight-bold has-text-centered">PREVISÃO<br><?=data($qImovel->data_entrega, 'm/Y'); ?></div>
						<?php } ?>
					</div>

				</div>








				<!-- LINKS PHOTOS AND MAP -->

				<div class="links-fotos-mapa mt60 mt40-mobile" aria-label="Links para Fotos e Mapa">
					<div class="columns is-mobile links has-text-weight-semibold">
						<div class="column is-6"> <div role="button" class="item box-special btn-open-modal-gallery" title="Fotos e vídeos" aria-label="Ver Fotos e vídeos"><img src="<?=IMG?>icons/camera.svg" alt="" loading="lazy" width="19" height="22"> Fotos e vídeos</div> </div>
						
						<div class="column is-6"> <div role="button" class="item box-special btn-open-modal-map" title="Ver no mapa" aria-label="Ver no mapa"><img src="<?=IMG?>icons/map.svg" alt="" loading="lazy" width="19" height="22"> Ver no mapa</div> </div>
					</div>
				</div>







				

				<!-- PLANTS -->
				
				<?php if($qImovelPlantas){ ?>
				<?php
				$plantaTituloPadrao 	= trim((string) ($qImovel->planta_tipo ?? ''));
				$primeiraPlantaTitulo 	= trim((string) ($qImovelPlantas[0]->titulo ?? ''));
				if ($primeiraPlantaTitulo === '') $primeiraPlantaTitulo = $plantaTituloPadrao;
				?>

				<div class="section-plantas pt80 pt60-mobile" id="plantas" aria-label="Plantas do Imóvel">

					<div class="columns is-vcentered is-mobile is-multiline">
						<div class="column is-narrow"> <h2 class="mb0">Plantas</h2> </div>

						<div class="column is-narrow">
							<div class="plantas-pagination fs-16 bg-primary radius-md has-text-centered color-white">
								<span class="planta-page-current">1</span> de <?=count($qImovelPlantas ?? []); ?>
							</div>
						</div>

						<div class="column is-5 planta-title fs-16 pr0-mobile"><?= e($primeiraPlantaTitulo); ?></div>

						<?php if (!empty($temOutrosImoveisEmpreendimento) && !empty($linkEmpreendimento)): ?>
						<div class="column has-text-right is-hidden-mobile">
							<?php renderBtn([
								'href'   => e($linkEmpreendimento),
								'text'   => 'Ver mais plantas',
								'class'  => 'is-primary mt0 mb0',
								'target' => '_blank',
								'attrs'  => [
									'rel' => 'noopener',
									'aria-label' => 'Ver mais plantas do empreendimento ' . e($qImovel->empreendimento_titulo),
								],
							]);?>
						</div>
						<?php endif; ?>

					</div>

					<div class="plantas-slide swiper swiper-plantas is-relative bd-left-top mt30">
						<div class="swiper-wrapper">
							<?php
							foreach ($qImovelPlantas as $rs) {
								$IMG          = $rs->imagem;
			                    $tbImgPath    = HTTP_UPLOADS_IMOVEIS . 'tb-' . $IMG;
			                    $IMG_WEBP     = altera_ext_webp($tbImgPath);
			                    $lgImgPath    = HTTP_UPLOADS_IMOVEIS . 'lg-' . $IMG;
			                    $lgWebp       = altera_ext_webp($lgImgPath);
								$tituloPlanta = trim((string) ($rs->titulo ?? ''));
								if ($tituloPlanta === '') $tituloPlanta = $plantaTituloPadrao;
								$tituloPlantaAttr = $tituloPlanta !== '' ? $tituloPlanta : 'Ampliar imagem';
							?>
							<div class="swiper-slide" data-title="<?= e($tituloPlanta); ?>">
								<div class="box-img has-text-centered">
									<a href="<?= $lgWebp; ?>" data-fancybox="gallery-plantas" data-caption="<?= e($tituloPlanta); ?>" title="<?= e($tituloPlantaAttr); ?>">

										<picture>
											<source srcset="<?= $IMG_WEBP; ?>"  type="image/webp">
											<source srcset="<?= $tbImgPath; ?>">
											<img src="<?= $tbImgPath; ?>" alt="planta <?= e($tituloPlanta); ?>" loading="lazy" width="600" height="350">
										</picture>

									</a>
								</div>
							</div>
							<?php } ?>
						</div>

						<div class="swiper-button-prev outer-prev"></div>
						<div class="swiper-button-next outer-next"></div>

						<?=getImg('icons/zoom.svg', '', 'zoom', null, null, null, '21', '21'); ?>
					</div>



					<?php if (!empty($temOutrosImoveisEmpreendimento) && !empty($linkEmpreendimento)): ?>
					<div class="is-hidden-tablet">
						<?php renderBtn([
							'href'   => e($linkEmpreendimento),
							'text'   => 'Ver mais plantas do empreendimento',
							'class'  => 'is-primary xmt0 mb0 w100',
							'target' => '_blank',
							'attrs'  => [
								'rel' => 'noopener',
								'aria-label' => 'Ver mais plantas do empreendimento ' . e($qImovel->empreendimento_titulo),
							],
						]);?>
					</div>
					<?php endif; ?>

				</div>

				<?php } ?>










				<!-- NEARBY PLACES - Loaded via AJAX on demand -->

				<div class="section-proximidades pt80 pt60-mobile" id="proximidades" data-lat="<?=$qImovel->latitude; ?>" data-lng="<?=$qImovel->longitude; ?>" data-address="<?=e($enderecoCompleto); ?>" aria-label="Proximidades do Imóvel">
					<h2 class="mb15">Proximidades</h2>

					<p class="box-proximidades mb20"> Conheça as vantagens e comodidades próximas a este imóvel no bairro <strong><?=$qImovel->bairro; ?></strong>, em <strong><?=$cidade;?></strong>. </p>

					<div id="proximidades-items-container">
						<!-- Skeleton loaders -->
						<?php for($i=0; $i < 3; $i++): ?>
						<div class="prox-item skeleton-prox">
							<div class="box-special">
								<div class="skeleton w-40 l-1 mb5 mr15"></div>
								<div class="skeleton w-30 l-1 mb5"></div>
							</div>
							<div class="list-items">
								<?php for($j=0; $j < 3; $j++): ?>
								<div class="columns is-mobile is-gapless item mb10">
									<div class="column is-10"><div class="skeleton w-75 l-1"></div></div>
									<div class="column dist"><div class="skeleton w-30 l-1"></div></div>
								</div>
								<?php endfor; ?>
							</div>
						</div>
						<?php endfor; ?>
					</div>

				</div>






				<!-- QUESTIONS -->

				<div class="section-duvidas pt80 pt50-tablet pt50-mobile" id="perguntas" aria-label="Seção de Dúvidas">
					<h2 class="mb15">Dúvidas? Faça uma<br class="is-hidden-tablet"> pergunta rápida</h2>

					<p class="box-duvidas mb20 fs-18">
						Escolha uma das perguntas rápidas, ou<br>
						escreva a sua própria pergunta ao anunciante.
					</p>

					<div class="columns is-multiline is-mobile is-variable is-1 mt10">
						<div class="column is-narrow pt10 pb0">
							<button class="btn btn-quest mt0 mb0">Aceita permuta?</button>
						</div>
						<div class="column is-narrow pt10 pb0">
							<button class="btn btn-quest mt0 mb0">Qual a previsão de entrega?</button>
						</div>
						<div class="column is-narrow pt10 pb0">
							<button class="btn btn-quest mt0 mb0">Posso visitar o decorado?</button>
						</div>
						<div class="column is-narrow pt5 pb0 mt3">
							<button class="btn btn-quest mt0 mb0">Oferece garantia pós-entrega?</button>
						</div>
					</div>


					<form class="form-duvidas mt30 mt20-mobile" action="" method="post">
						<div class="columns is-vcentered is-variable is-2">
							<div class="column is-10">
								<textarea name="pergunta" spellcheck="true" rows="<?= $MOBILE ? '4' : '2'; ?>" placeholder="Ou escreva aqui a sua pergunta" class="textarea bg-ll-gray" required ></textarea>
							</div>
							<div class="column is-narrow has-text-right-mobile">
								<?php renderBtn([
									'elm'   => "button",
									'text'  => 'Enviar',
									'class' => 'is-primary mt0 mb0',
								]);?>
							</div>
						</div>

						<input type="hidden" name="imovel"    value="<?=$qImovel->titulo; ?>"></input>
            			<input type="hidden" name="id_imovel" value="<?=$qImovel->id; ?>"></input>
					</form>

				</div>





				<!-- NOTICE PROTECTED DATA -->

				<div class="box-aviso-protecao-dados bg-gradient radius-md pd50 pt40 pb40 pd40-tablet pb30-tablet mt70 mt50-tablet mt40-mobile pl30-mobile pr30-mobile pt30-mobile pb30-mobile" aria-label="Seção de proteção de dados">

					<div class="columns is-mobile is-vcentered">
						<div class="column is-narrow pr0"> <?=getImg('icons/info.svg', 'icone', 'is-block', null, null, null, '21', '21'); ?> </div>
						<div class="column color-primary fs-20 pl10"> Para sua proteção: </div>
					</div>

					<p class="mb0 fs-14"> O Direto na Planta é uma plataforma de conexão. Pagamentos e negociações devem ocorrer exclusivamente com a construtora anunciante. Desconfie de solicitações de pagamento antecipado. </p>

					<?php renderBtn([
						'elm'   => "div",
						'text'  => 'Denunciar',
						'class' => 'mb0 btn-denunciar',
						'attrs' => [
							'role' => 'button',
							'aria-label' => 'Denunciar este imóvel',
						],
					]); ?>

				</div>


			</div> <!-- CLOSE COLUMN -->









			<!-- SIDE RIGHT FORM -->

			<div class="column is-4 is-relative pl0 pr30 pl10-tablet pr15-tablet " aria-label="Formulário de Contato"> 

				<div class="box-form-interesse <?= $MOBILE ? 'is-mobile-collapsed' : ''; ?>">
					<?php if ($MOBILE) : ?>
					<div class="box-form-interesse-topbar pl25 pr25">
						<h2 class="mb0">Fale conosco</h2>
						<button type="button" class="box-form-interesse-mobile-close" aria-label="Fechar formulário de contato">
							<i class="fa fa-2x fa-times" aria-hidden="true"></i>
						</button>
					</div>
					<?php endif; ?>

					<div class="box-form-interesse-content">
						<div class="box-form-contato bg-gradient2 pd30 pt25 pb25 pd25-tablet pl25-mobile pr25-mobile pt10-mobile radius-md">
							<?php include VIEWS . 'includes/form-contact-imovel.php'; ?>
						</div>

						<?php include VIEWS . 'includes/card-construtora-imovel.php'; ?>
					</div>
				</div>

			</div> <!-- CLOSE COLUMN -->

		</div> <!-- CLOSE COLUMNS -->


		<?php if ($MOBILE) : ?>
		<div class="barra-cta-mobile bg-white is-hidden-tablet">
			<a href="#" class="btn-whatsapp-barra bt-open-modal-whatsapp radius-md is-flex is-align-items-center is-justify-content-center">
				<i class="fa fa-lg fa-whatsapp"></i> WhatsApp
			</a>
			<button type="button" class="btn-contatar-barra btn-abrir-form-interesse bg-primary radius-md is-flex is-align-items-center is-justify-content-center">
				<i class="fa fa-lg fa-envelope-o"></i> Contatar
			</button>
		</div>
		<?php endif; ?>










		<!-- SIMULE SEU FINANCIAMENTO -->

		<div class="section-financiamento pt80 pt50-tablet pt30-mobile" id="financiamento">
			<h2 class="mb15 mb10-mobile">Simule seu financiamento</h2>

			<p class="box-financiamento mb20 fs-18"> Informe um valor de entrada e o número de parcelas para calcular </p>

			<div id="imovel-financiamento-notification" class="notification fs-14 is-small is-hidden mb20 waypoint animation_bottom" role="alert" aria-live="polite">
				<span class="imovel-financiamento-notification__content"></span>
			</div>

			<form class="form-financiamento mt30" action="" method="post">
				<div class="columns is-variable is-2 is-mobile is-multiline">
					<div class="column is-2-tablet is-6-mobile">
						<div class="leg">Valor do imóvel</div>
						<div class="box-special fs-16 pt10 pb5 pl15"> R$ <?=moeda($qImovel->preco); ?> </div>

						<input type="hidden" id="financiamento-valor-imovel" value="<?=$qImovel->preco; ?>" />
					</div>

					<div class="column is-2-tablet is-6-mobile">
						<div class="leg">Entrada</div>

						<div class="box-input-moeda is-relative">
							<span>R$</span>
							<input type="text" name="entrada" class="input moeda bg-ll-gray fs-16" id="financiamento-entrada" placeholder="Valor da entrada" value="<?=moeda($qImovel->preco * 0.2); ?>" required />
						</div>
					</div>

					<div class="column is-2-tablet is-12-mobile pt5-mobile">
						<div class="leg">Valor a financiar</div>
						<div class="box-special fs-16 pt10 pb5 pl15" id="financiamento-valor-financiar"> R$ <?=moeda($qImovel->preco * 0.8); ?> </div>
					</div>

					<div class="column is-4-widescreen is-3-desktop is-4-tablet is-12-mobile pt5-mobile">

						<div class="leg">Prazo em anos</div>
						<div class="row spacing group-btns">
							<button class="button prazo-anos" type="button" data-value="05">05</button>
							<button class="button prazo-anos" type="button" data-value="10">10</button>
							<button class="button prazo-anos" type="button" data-value="15">15</button>
							<button class="button prazo-anos" type="button" data-value="20">20</button>
							<button class="button prazo-anos" type="button" data-value="25">25</button>
							<button class="button prazo-anos is-active" type="button" data-value="30">30</button>
						</div>

						<input type="hidden" name="prazo-anos" value="30" id="financiamento-prazo-anos" />

					</div>

					<div class="column has-text-right mt2">
					<?php renderBtn([
						'elm'   => "button",
						'text'  => 'Calcular parcelas',
						'class' => 'is-primary mt30 mb0 mt0-mobile w100-mobile',
					]);?>
					</div>
				</div>
			</form>
		
		</div>




		<div class="is-relative mt20 pt50 pt20-tablet pt20-mobile">
			<div class="line-hor is-2"></div>
		</div>







		<!-- TABELA DE IMOVEIS NO MESMO ENDERECO -->
		
		<?php if( $existeImoveisMesmoEndereco ): ?>

		<div class="section-mesmo-endereco section-table mt70 mb50 mt50-mobile" 
			data-id-imovel="<?=$qImovel->id; ?>" 
			data-endereco="<?=e($qImovel->endereco); ?>"
			data-cidade="<?=e($qImovel->cidade); ?>">

			<h2 class="mb15">Consulte imóveis no<br class="is-hidden-tablet"> mesmo endereço</h2>
			<p class="fs-18"><?=$qImovel->endereco; ?></p>


			<!-- DESKTOP -->

			<div class="table-mesmo-endereco mt40 mt20-mobile is-hidden-mobile">
				<table class="table is-fullwidth is-striped fs-16"> 
					<thead>
						<tr>
							<th class="pl0">Anúncio</th>
							<th>Empreendimento</th>
							<th>Planta tipo</th>
							<th>A partir de</th>
							<th>Área útil</th>
							<th width="7%">Quartos</th>
							<th width="7%">Suítes</th>
							<th width="7%">Banheiros</th>
							<th width="7%">Garagens</th>
						</tr>
					</thead>

					<tbody id="tbody-mesmo-endereco" class="mt10">
						<!-- Skeleton loading -->
						<?php for($i=0; $i < 7; $i++): ?>
						<tr class="skeleton-row">
							<td class="pl0"><div class="skeleton w-75 l-1"></div></td>
							<td><div class="skeleton w-75 l-1"></div></td>
							<td><div class="skeleton w-75 l-1"></div></td>
							<td><div class="skeleton w-75 l-1"></div></td>
							<td><div class="skeleton w-75 l-1"></div></td>
							<td><div class="skeleton w-75 l-1"></div></td>
							<td><div class="skeleton w-75 l-1"></div></td>
							<td><div class="skeleton w-75 l-1"></div></td>
							<td><div class="skeleton w-75 l-1"></div></td>
						</tr>
						<?php endfor; ?>
					</tbody>
				</table>
			</div>



			
			<!-- MOBILE -->
			
			<div class="table-mesmo-endereco-mobile mt40 mt20-mobile is-hidden-tablet">
				<table class="table is-fullwidth is-striped fs-16 swiper swiper-table swiper-table-mesmo-endereco"> 
					<thead>
						<tr>
							<th>
								<div class="swiper-button-prev outer-prev"></div>
								<div class="swiper-button-next outer-next"></div>
							</th>
							<th>Emp.</th>
							<th>Planta tipo</th>
							<th>A partir de</th>
							<th>Área útil</th>
							<th width="7%">Quartos</th>
							<th width="7%">Suítes</th>
							<th width="7%">Banheiros</th>
							<th width="7%">Garagens</th>
						</tr>
					</thead>

					<tbody id="tbody-mesmo-endereco-mobile" class="swiper-wrapper">
						<tr class="swiper-slide skeleton-row">
							<td class="pl0"><div class="skeleton w-75 l-1"></div></td>
							<td><div class="skeleton w-75 l-1"></div></td>
							<td><div class="skeleton w-75 l-1"></div></td>
							<td><div class="skeleton w-75 l-1"></div></td>
							<td><div class="skeleton w-75 l-1"></div></td>
							<td><div class="skeleton w-75 l-1"></div></td>
							<td><div class="skeleton w-75 l-1"></div></td>
							<td><div class="skeleton w-75 l-1"></div></td>
						</tr>
					</tbody>
				</table>
			</div>





		</div>

		<?php endif ?>









		<!-- IMOVEIS SIMILARES NA MESMA REGIAO - RAIO 1.5KM e ATÉ 50 RESULTADOS -->

		<?php if( !empty($qImoveisSimilaresProximos) ): ?>

		<div class="section-similares-regiao  mt70">

			<h2 class="mb5 mb15-mobile">Veja imóveis similares na mesma região</h2>

			<div class="columns is-vcentered">
				<div class="column is-8">
					<p class="fs-18">
						<?= $cat_similares; ?> 
						com <?= $qImoveisSimilaresProximos[0]->carac_quartos;?> 
						quartos na planta na região próxima da 
						<?=$qImovel->endereco . ', ' . $qImovel->numero; ?>
					</p>
				</div>

				<div class="column is-4">

					<div class="columns is-mobile links has-text-weight-semibold">
						<div class="column is-6">
							<a role="button" id="btn-show-map-similares" class="item box-special is-active" title="Ver no mapa"><img src="<?=IMG?>icons/map.svg" class="mr10" alt="" loading="lazy"> Mapa</a>
					 	</div>

						<div class="column is-6">
							<a role="button" id="btn-show-table-similares" class="item box-special" title="Ver tabela"><img src="<?=IMG?>icons/camera.svg" class="mr10" alt="" loading="lazy"> Tabela</a>
						</div>
					</div>

				</div>
			</div>





			<!-- MAP OF SIMILAR IMOVEIS -->

			<div class="map-similares-regiao radius-md is-clipped mt20" >
				<div id="map-similares" style="width: 100%; height: 345px;"></div>
			</div>






			<!-- TABLE OF SIMILAR IMOVEIS -->

			<div class="table-similares-regiao section-table mt20" style="display: none;">


				<table class="table is-fullwidth is-striped fs-16 swiper swiper-table"> 
					<thead>
						<tr>
							<th>
							 	<div class="swiper-button-prev outer-prev"></div>
								<div class="swiper-button-next outer-next"></div>
							</th>
							<th>A partir de</th>
								<th>Valor m²</th>
							<th>Planta tipo</th>
							<th>Área útil</th>
							<th>Quartos</th>
							<th>Suítes</th>
							<th>Banheiros</th>
							<th>Garagens</th>
							<th>Distância</th>
							<th>Endereço</th>
							<th>Bairro</th>
						</tr>
					</thead>

					<tbody class="swiper-wrapper">
						<?php foreach ($qImoveisSimilaresProximos as $rs): 
							$urlImovel = route('imovel', ['permalink' => $rs->permalink, 'id_imovel' => $rs->id]);

							$imgHtml = '';
							if( $rs->img ){
								$imgWebp = altera_ext_webp($rs->img);

								$imgHtml = '<picture class="is-block">
									<source srcset="' . $imgWebp . '"  type="image/webp">
									<source srcset="' . $rs->img . '"  type="image/jpeg">
									<img src="' . $imgWebp . '" alt="" class="radius-md" width="120" height="88" loading="lazy">
								</picture>';
							}
						?>
						<tr class="swiper-slide">
							<td class="has-text-centered">
								<?= $imgHtml; ?>
								<a href="<?= $urlImovel; ?>" target="_blank" rel="noopener noreferrer" class="color-primary">Ver imóvel</a>
							</td>
							<td class="has-text-weight-bold">R$ <?= moeda($rs->preco); ?></td>
							<td><small><?= $rs->preco_m2 !== null ? 'R$ ' . moeda($rs->preco_m2, 2) : '-'; ?></small></td>
							<td><?= !empty($rs->planta_tipo) ? e($rs->planta_tipo) : '-'; ?></td>
							<td><?= $rs->carac_metragem ? $rs->carac_metragem . ' m²' : '-'; ?></td>
							<td><img src="<?=IMG?>icons/bed.svg" alt="" class="ic" loading="lazy"> <?= $rs->carac_quartos ?: '0'; ?></td>
							<td><img src="<?=IMG?>icons/bed.svg" alt="" class="ic" loading="lazy"> <?= $rs->carac_suites ?: '0'; ?></td>
							<td><img src="<?=IMG?>icons/bathroom.svg" alt="" class="ic" loading="lazy"> <?= $rs->carac_banheiros ?: '0'; ?></td>
							<td><img src="<?=IMG?>icons/car.svg" alt="" class="ic" loading="lazy"> <?= $rs->carac_garagens ?: '0'; ?></td>
							<td><?= $rs->distance_text; ?></td>
							<td><small><?= $rs->endereco . ', ' . $rs->numero; ?></small></td>
							<td><?= $rs->bairro; ?></td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>


			</div>

		</div>

		<?php endif; ?>


	</div>
</section>




<?php
# Data for Google Maps
if( !empty($imoveisSimilaresMapDataJson) ): ?>
<script> window.imovelsSimilaresProxMapData = <?= $imoveisSimilaresMapDataJson; ?>; </script>
<?php endif; ?>






<!-- P U B FULL -->

<?php if (!empty($qPublicidades[\App\Models\BannerPublicidade::POSICAO_HOME_HORIZONTAL_TOPO])) { ?>
<div class="wrap mb80 mb60-mobile" aria-label="Banner Cliente">
    <?php renderBannerCliente($qPublicidades[\App\Models\BannerPublicidade::POSICAO_HOME_HORIZONTAL_TOPO]); ?>
</div>
<?php } ?>




<!-- LISTA DE IMOVEIS NA REGIAO -->

<section class="section-imoveis anuncios-na-regiao pt0 mb80" 
	data-id-imovel="<?=$qImovel->id; ?>" 
	data-bairro="<?=e($qImovel->bairro); ?>" 
	data-cidade="<?=$qImovel->cidade; ?>">
	<div class="wrap">

		<h2 class="mb15">Anúncios na região</h2>
		<p class="fs-18 mb40 mb20-mobile">Oportunidades exclusivas na região do bairro <?=$qImovel->bairro;?>.</p>

		<div class="swiper slide-imoveis swiper-imoveis">
			
			<div class="swiper-wrapper" id="swiper-wrapper-anuncios-regiao">
				<!-- Skeleton loaders -->
				<?php for($i=0; $i < 6; $i++): ?>
				<div class="swiper-slide card-imovel-skeleton">
					<?php include SECTIONS . 'card-imovel-skeleton-vertical.php'; ?>
				</div>
				<?php endfor; ?>
			</div>

			<div class="swiper-button-prev outer-prev"></div>
			<div class="swiper-button-next outer-next"></div>
			<div class="swiper-scrollbar"></div>


			<?php
				// renderBtn([
				// 	'href'  => '',
				// 	'text'  => 'Ver todos',
				// 	'class' => 'is-primary btn-all mt0 mb0',
				// ]);
			?>

		</div>

	</div>
</section>





















<!-- PROPERTY LOCATION DATA FOR PROXIMIDADES MAP -->

<?php if( !empty($propertyLocationJson) ): ?>
<script>
// Property location data for Proximidades map
window.imovelLocationData = <?= $propertyLocationJson; ?>;
</script>
<?php endif; ?>





<!-- MODAL FULLSCREEN GALLERY / PROXIMIDADES -->

<?php
include VIEWS . 'includes/imovel-modal-gallery-map.php';
include VIEWS . 'includes/imovel-modal-proximidades.php';
?>





<!-- MODAL DE FINALIZACAO -->
<div id="modal-finalizacao" class="radius-md" style="display: none; max-width: <?= $MOBILE ? '100%' : '600px'; ?>;">
	<div class="box p30 pl0-mobile pr0-mobile pt0-mobile pb0-mobile mb0">
		<h2 class="mb10">Preencha seus dados</h2>
		<p class="fs-16 color-d-gray mb30 mb20-mobile" id="finalizacao-txt-modal">O anunciante será informado sobre seu interesse no imóvel.</p>

		<form class="form-finalizacao">
			<div class="field">
				<p class="control has-icons-left">
					<input class="input border" type="text" name="nome" placeholder="Nome" required />
					<span class="icon is-small is-left"> <i class="fa fa-user"></i> </span>
				</p>
			</div>

			<div class="field">
				<p class="control has-icons-left">
					<input class="input border" type="email" name="email" placeholder="E-mail" required />
					<span class="icon is-small is-left"> <i class="fa fa-envelope"></i> </span>
				</p>
			</div>

			<div class="field">
				<p class="control has-icons-left">
					<input class="input border telefone" type="tel" name="telefone" placeholder="WhatsApp" required />
					<span class="icon is-small is-left"> <i class="fa fa-phone"></i> </span>
				</p>
				<p class="notification is-danger is-light mt10 pd10 fs-12 is-hidden form-phone-error finalizacao-phone-error waypoint animation_bottom" role="alert" aria-live="polite"></p>
			</div>

			<div id="finalizacao-denuncia-fields" class="is-hidden mt20">
				<div class="field">
					<label class="label mb5">Problema no anúncio *</label>
					<div class="select is-fullwidth">
						<select id="finalizacao-denuncia-motivo" name="denuncia_motivo" class="border" required>
							<option value="">Selecione o problema encontrado</option>
							<option value="Informações falsas ou enganosas">Informações falsas ou enganosas</option>
							<option value="Preço divergente">Preço divergente</option>
							<option value="Imóvel já vendido ou indisponível">Imóvel já vendido ou indisponível</option>
							<option value="Fotos não correspondem ao imóvel">Fotos não correspondem ao imóvel</option>
							<option value="Endereço ou localização incorreta">Endereço ou localização incorreta</option>
							<option value="Dados de contato inválidos">Dados de contato inválidos</option>
							<option value="Conteúdo ofensivo ou inadequado">Conteúdo ofensivo ou inadequado</option>
							<option value="Suspeita de golpe ou fraude">Suspeita de golpe ou fraude</option>
							<option value="Outro problema">Outro problema</option>
						</select>
					</div>
				</div>

				<div class="field">
					<label class="label mb5">Descrição *</label>
					<textarea id="finalizacao-denuncia-descricao" class="bg-ll-gray textarea border" name="denuncia_descricao" spellcheck="true" rows="2" placeholder="Descreva o problema encontrado até 100 caracteres" required maxlength="100"></textarea>
				</div>
			</div>

			<input type="hidden" name="imovel"    value="<?= $qImovel->titulo; ?>">
			<input type="hidden" name="id_imovel" value="<?= $qImovel->id; ?>">
			<input type="hidden" name="mensagem"  id="finalizacao-mensagem" value="">
			<input type="hidden" name="origem"    id="finalizacao-origem"   value="">
			<input type="hidden" name="dados_adicionais" id="finalizacao-dados-adicionais" value="">
			<input type="hidden" name="page_url" id="finalizacao-page-url" value="">

			<div class="field mt30 mt15-mobile">
				<button type="submit" class="button btn is-primary is-fullwidth mt0-mobile mb0-mobile" id="finalizacao-btn-enviar">Enviar</button>
			</div>

			<p class="fs-14 color-d-gray mt20 mt10-mobile has-text-centered">
				Ao enviar, você afirma que leu, compreendeu e concordou com os nossos 
				<a href="<?= route('termos-de-uso'); ?>" target="_blank" class="color-primary">Termos de Uso</a> e 
				<a href="<?= route('politica-de-privacidade'); ?>" target="_blank" class="color-primary">Política de Privacidade</a>.
			</p>
		</form>
	</div>
</div>


<?php get_footer(); ?>
