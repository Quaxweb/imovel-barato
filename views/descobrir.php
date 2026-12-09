<?php

add_style([
    'css/swiper-bundle.min.css',
]);

add_javascript([
    'swiper-bundle.min.js', 
    'slide-section-imoveis.js', 
]);


get_header();
?>


<!-- IMÓVEIS APARTAMENTOS -->
<section class="section-imoveis pt30 pb0 marginTopHead">
    <div class="wrap is-relative pt10">

        <div class="line-top"></div>


        <h1 class="mt20">Descobrir</h1>



        <h2 class="mt80 mb10 mt30-mobile">Apartamentos na planta</h2>


        <div class="swiper slide-imoveis swiper-imoveis mt50 mb90 mb0-tablet mb10-mobile">
			
	 		<div class="swiper-wrapper">
	 			<?php foreach ($qImoveis as $rs) { 
                    echo '<div class="swiper-slide">';
                    include SECTIONS . 'card-imovel.php';
                    echo '</div>';
                } ?>
			</div>


            <div class="swiper-button-prev outer-prev"></div>
	 		<div class="swiper-button-next outer-next"></div>
            <div class="swiper-scrollbar"></div>


            <?php
            renderBtn([
                'href'  => route('imoveis').'?tipo_imovel=14-13-16-20',
                'text'  => 'Ver todos',
                'class' => 'is-primary btn-all mt0 mb0',
            ]);
            ?>

		</div>


    </div>
</section>






<!-- BANNERS P U B -->

<?php if (!empty($qPublicidades[\App\Models\BannerPublicidade::POSICAO_HOME_HORIZONTAL_TOPO])) { ?>
<section class="wrap mt70 mt50-tablet mt50-mobile pt0 pb0">
    <?php renderBannerCliente($qPublicidades[\App\Models\BannerPublicidade::POSICAO_HOME_HORIZONTAL_TOPO]); ?>
</section>
<?php } ?>






<!-- OPORTUNIDADES DESTAQUE -->
<section class="section-imoveis">
    <div class="wrap is-relative">

        <h2 class="mb10 mt30-mobile">Oportunidades em destaque</h2>
        <p class="fs-20">Empreendimentos com maior visibilidade no portal</p>


        <div class="swiper slide-imoveis swiper-imoveis mt50 mb90 mb0-tablet mb10-mobile">

	 		<div class="swiper-wrapper">
	 			<?php foreach ($qImoveis as $rs) { 
                    echo '<div class="swiper-slide">';
                    include SECTIONS . 'card-imovel.php';
                    echo '</div>';
                } ?>
			</div>


            <div class="swiper-button-prev outer-prev"></div>
	 		<div class="swiper-button-next outer-next"></div>
            <div class="swiper-scrollbar"></div>


            <?php
            renderBtn([
                'href'  => route('imoveis-destaques'),
                'text'  => 'Ver todos',
                'class' => 'is-primary btn-all mt0 mb0',
            ]);
            ?>

		</div>

    </div>
</section>















<?php if (!IS_LIGHTHOUSE) include SECTIONS . 'imoveis-lancamentos.php'; ?>










<!-- BANNERS  P U B  DUPLO -->

<?php if (!empty($qPublicidades[\App\Models\BannerPublicidade::POSICAO_HOME_DUPLO])) { ?>
<section class="banner pt60 pb0">
    <div class="wrap">
        <?php renderBannerCliente($qPublicidades[\App\Models\BannerPublicidade::POSICAO_HOME_DUPLO], 'duplo'); ?>
    </div>
</section>
<?php } ?>
















<?php get_footer(); ?>