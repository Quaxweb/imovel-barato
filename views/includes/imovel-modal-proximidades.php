<div class="modal-fullscreen proximidades bg-gradient animation_bottom">
	
	<?php include VIEWS . 'includes/btn-close.php'; ?>
	
	<h2 class="mb10">Proximidades</h2>
	<hr class="is-light mt10 xmb0">


	<div class="columns is-mobile">
		<div class="column is-9-widescreen is-9-desktop is-9-tablet is-12-mobile pr15">

            <!-- TABS GALLERY / MAP -->
            <div class="columns is-mobile is-multiline is-variable is-2 tabs-modal has-text-weight-semibold">
                <div class="column is-narrow"> <a class="tab box-special" data-poi="restaurant" aria-label="Alimentação" title="Alimentação"><?=getImg('icons/poi-restaurant.svg'); ?> Alimentação</a> </div>
                <div class="column is-narrow"> <a class="tab box-special" data-poi="gym" aria-label="Academias" title="Academias"><?=getImg('icons/poi-gym.svg'); ?> Academias</a> </div>
                <div class="column is-narrow"> <a class="tab box-special" data-poi="school" aria-label="Escolas" title="Escolas"><?=getImg('icons/poi-school.svg'); ?> Escolas</a> </div>
                <div class="column is-narrow"> <a class="tab box-special" data-poi="pharmacy" aria-label="Farmácias" title="Farmácias"><?=getImg('icons/poi-pharmacy.svg'); ?> Farmácias</a> </div>
                <div class="column is-narrow"> <a class="tab box-special" data-poi="hospital" aria-label="Hospitais" title="Hospitais"><?=getImg('icons/poi-hospital.svg'); ?> Hospitais</a> </div>
                <div class="column is-narrow"> <a class="tab box-special" data-poi="supermarket" aria-label="Mercados" title="Mercados"><?=getImg('icons/poi-supermarket.svg'); ?> Mercados</a> </div>
                <div class="column is-narrow"> <a class="tab box-special" data-poi="park" aria-label="Parques" title="Parques"><?=getImg('icons/poi-park.svg'); ?> Parques</a> </div>
                <div class="column is-narrow"> <a class="tab box-special" data-poi="bus_stop" aria-label="Transporte" title="Transporte"><?=getImg('icons/poi-bus.svg'); ?> Transporte</a> </div>
            </div>



			<div class="modal-content">

				<!-- MAP -->
				<div class="map-container radius-sm is-clipped">
					<div id="map-proximidades" style="width: 100%; height: 100%;"></div>
				</div>

			</div> <!-- END MODAL CONTENT -->
			
		</div>





		<!-- FORM CONTACT MODAL -->
		<div class="column is-3-widescreen is-3-desktop is-12-tablet is-12-mobile">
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