<div class="modal-fullscreen gallery bg-gradient animation_bottom">
	<?php include VIEWS . 'includes/btn-close.php'; ?>
	

	<!-- ADDRESS IMOVEL -->
	<div class="address-imovel">
		<div class="fs-18 pr20-mobile"><?=$enderecoCompleto; ?></div>
		<hr class="is-light mt10">
	</div>
	<!-- END ADDRESS IMOVEL -->


	<div class="columns is-mobile">
		<div class="column is-9-widescreen is-9-desktop is-8-tablet is-12-mobile pr30 pr15-tablet pr12-mobile gallery-map-column">


			<!-- GENERAL CHARACTERISTICS -->
			<div class="columns is-mobile is-multiline mb0 is-variable is-3-widescreen is-2-desktop is-3-tablet">

				<div class="column is-6-widescreen is-7-desktop is-12-tablet is-12-mobile pb0-tablet pb0-mobile">
					<div class="fs-16 is-flex gp25 gp15-tablet gp13-mobile has-text-weight-bold">
						<?php echo showCaracteristica('icons/metragem.svg', $qImovel->carac_metragem, 'm²', 'Metragem'); ?>
						<?php echo showCaracteristica('icons/bed.svg', $qImovel->carac_quartos, '', 'Quartos'); ?>
						<?php echo showCaracteristica('icons/bed.svg', $qImovel->carac_suites, '', 'Suítes'); ?>
						<?php echo showCaracteristica('icons/bathroom.svg', $qImovel->carac_banheiros, '', 'Banheiros'); ?>
						<?php echo showCaracteristica('icons/car.svg', $qImovel->carac_garagens, '', 'Garagens'); ?>
					</div>
				</div>


				<!-- TABS GALLERY / MAP -->
				<div class="column is-narrow-widescreen is-4-desktop is-7-tablet is-9-mobile pt0-tablet pt0-mobile">
					<div class="columns is-mobile is-variable is-2 tabs-modal has-text-weight-semibold mt10 mt0-tablet mt0-mobile">
						<div class="column is-6-widescreen is-7-desktop pt0-tablet pt0-mobile"> <div role="button" class="tab box-special is-active" data-tab="gallery" title="Fotos e vídeos">Fotos e vídeos</div> </div>

						<div class="column is-6-widescreen is-5-desktop pt0-tablet pt0-mobile"> <div role="button" class="tab box-special" data-tab="map" title="Ver no mapa">Mapa</div> </div>
					</div>
				</div>


				<!-- SHARE / FAVORITE -->
				<div class="column is-1-widescreen is-1-desktop is-2-tablet is-3-mobile pt0-tablet pt0-mobile">
					<div class="columns is-vcentered is-mobile mt25 mt0-tablet mt5-mobile">

						<?php $isFavoritoModal = isClienteImovelFavorito((int) $qImovel->id); ?>
						<div class="column is-narrow pr5 pr10-mobile">
							<div role="button" class="bt-favorite color-primary is-clickable <?= $isFavoritoModal ? 'is-active' : ''; ?>" data-imovel-id="<?= (int) $qImovel->id; ?>" title="Adicionar aos favoritos"><i class="fa fa-lg fa-2x <?= $isFavoritoModal ? 'fa-heart' : 'fa-heart-o'; ?>"></i>
							</div>
						</div>

						<div class="column is-relative">
							<div role="button" class="bt-share color-d-gray is-clickable" title="Compartilhar"><i class="fa fa-lg fa-2x fa-share"></i></div>
						
							<div class="box-share-float animation_bottom">
								<?php include SECTIONS . 'share-card.php'; ?>
							</div>
						</div>
					</div>
				</div>

			</div>

			<!-- END GENERAL CHARACTERISTICS -->





			<div class="modal-content">

				<!-- GALLERY IMAGES -->
				<div class="wrap-gallery pr15 pr0-mobile tab-content tab-gallery is-active">
					<div class="columns is-mobile is-multiline is-variable is-2">


						<?php

						if( $qEmpreendimentoVideos )
						{
							foreach ($qEmpreendimentoVideos as $rs)
							{
								$videoID = $rs->video;
						?>

						<div class="column is-6-widescreen is-6-desktop is-12-tablet is-12-mobile pb5">
							<a data-fancybox href="https://youtu.be/<?=$videoID?>">
								<div class="tb-video is-clipped is-relative radius-md">
									<img src="https://img.youtube.com/vi/<?=$videoID?>/sddefault.jpg" class="placeholder is-block" alt="video">

									<?=getImg('icons/play.svg', '', 'play'); ?>
								</div>
							</a>
						</div>

						<?php
							}
						}
						?>



						<?php foreach ($qEmpreendimentoGaleria as $index => $rs) { 
							echo '<div class="column is-6-widescreen is-6-desktop is-12-tablet is-12-mobile pb5">';

							$IMG        = $rs->arquivo;
							$tbImgPath  = HTTP_UPLOADS_IMOVEIS.'md-'.$IMG;
							$lgImgPath  = HTTP_UPLOADS_IMOVEIS.'lg-'.$IMG;
							$IMG_WEBP   = altera_ext_webp($tbImgPath);
							$lgWebp     = altera_ext_webp($lgImgPath);
							$altText    = e($qImovel->titulo ?? '') . ' - Foto '. ($index + 1);
						?>
							<a href="<?= $lgWebp; ?>" data-fancybox="gallery-fullscreen" data-caption="<?= e($rs->legenda ?? ''); ?>" title="Ampliar imagem">
							<picture>
								<source srcset="<?= $IMG_WEBP; ?>"  type="image/webp">
								<source srcset="<?= $tbImgPath; ?>" type="image/jpeg">
								<img src="<?= $IMG_WEBP; ?>" alt="<?= $altText; ?>" class="radius-md is-block" loading="lazy">
							</picture>
							</a>

						<?php
							echo '</div>';
						} ?>
					</div>
				</div>



				<!-- MAP -->
				<div class="map-container radius-sm is-clipped tab-content tab-map">
					<div id="map-galeria-imovel" class="map-galeria-imovel"></div>
				</div>

			</div> <!-- END MODAL CONTENT -->
			
		</div>





		<!-- FORM CONTACT MODAL -->
		<div class="column is-3-widescreen is-3-desktop is-4-tablet is-12-mobile is-hidden-mobile pl0">
			<div class="box-form mt30 mt20-tablet pr5 pr0-mobile">
				<?php include VIEWS . 'includes/form-contact-imovel.php'; ?>

				<?php
				$cardConstrutoraImovelSemLogo    = true;
				$cardConstrutoraImovelSemPadding = true;
				$cardConstrutoraImovelSemBg      = true;

				echo '<hr class="mt20 mb20">';

				include VIEWS . 'includes/card-construtora-imovel.php';
				unset($cardConstrutoraImovelSemLogo, $cardConstrutoraImovelSemPadding, $cardConstrutoraImovelSemBg);
				?>
			</div>
		</div>
	</div>

</div>

<!-- END MODAL FULLSCREEN GALLERY -->
