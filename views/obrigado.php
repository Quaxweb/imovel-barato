<?php
get_header();
?>

<script>
    setTimeout(function() {
		window.history.back();
    }, 5000);
</script>


<section class="page-contato marginTopHead">
	<div class="wrap is-relative">

		<div class="columns is-centered is-relative">
			<div class="column is-7 pb80">

				<h1 class="mt90 mb10 mt10-mobile waypoint animation_bottom">
					CONFIRMAÇÃO DE <strong>CONTATO</strong>
				</h1>

				<hr class="is-small bg-primary mt40 waypoint animation_scale">

                <p class="mt40 mb40 waypoint animation_bottom">
					Muito obrigado pelo seu contato. Nossa equipe o responderá em breve.
				</p>

                <a href="#" onclick="window.history.back()" class="btn is-primary waypoint animation_right_d2" data-text="VOLTAR">
                    <span>VOLTAR</span>
                </a>

			</div>


			<div class="column is-5 is-relative">
				<?=getImg('symbol-logo-big.webp', '', 'img1 mt30 ml50 waypoint animation_right_dd1'); ?>
			</div>
		</div>

	</div>
</section>



<?php get_footer(); ?>