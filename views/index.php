<?php

# ADD JS & CSS EXTRA
if (!IS_LIGHTHOUSE) {
    add_style([
        'css/swiper-bundle.min.css',
    ]);

    add_javascript([
        'jquery.cycle2.min.js', 
        'swiper-bundle.min.js',
        'slide-section-imoveis.js', 
        'page-home.js', 
    ]);
}


get_header();

// Dados estruturados JSON-LD para SEO (Schema.org)
include SECTIONS . 'structured-data-home.php';
?>


<!-- BANNER -->
<section class="section-banners z-index-0">

    <div
        class="cycle-slideshow"
        data-cycle-slides=".li"
        data-cycle-timeout="8000"
        data-cycle-pause-on-hover="false"
        data-cycle-log="false"
        data-cycle-speed="1000"
    >

    <?php // if (count($qBanners) > 1) { ?>
        <!-- <div class="cycle-pager is-hidden-mobile"></div> -->
        <div class="cycle-prev is-hidden-tablet"><?php //echo get_svg_arrow_prev(); ?></div>
        <div class="cycle-next is-hidden-tablet"><?php //echo get_svg_arrow_next(); ?></div>
    <?php // } ?>


    <?php
    foreach ($qBanners as $rs)
    {
        if (empty($rs->video)) {
    ?>
        <div class="li" style="background-image: url(<?php echo set_image_banner($rs); ?>); ">

            <div class="wrap is-relative">
                <div class="txt-banner">

                    <?php if ($rs->titulo_menor) { ?> <div class="tag is-inline-block mb10"><?= $rs->titulo_menor; ?></div> <?php } ?>

                    <?php if ($rs->titulo) { ?> <h1><?= nl2br(str_replace(['<p>', '</p>'], '', $rs->titulo)); ?></h1> <?php } ?>

                    <hr class="is-small is-hidden-mobile">

                    <?php if ($rs->subtitulo) { ?> <h3><?= nl2br(str_replace(['<p>', '</p>'], '', $rs->subtitulo)); ?></h3> <?php } ?>



                    <?php if ($rs->link && !$MOBILE) {

                    renderBtn([
                        'href'   => $rs->link,
                        'text'   => $rs->texto_cta,
                        'class'  => 'mb0 mt5-mobile',
                        'icon'   => 'angle-right',
                        'target' => ($rs->destino_cta == "_self" ? "_self" : "_blank"),
                        'attrs'  => ['rel' => 'noopener']
                    ]);

                    } ?>

                </div>
            </div>

        </div>
    <?php } else { ?>

        <div class="li video waypoint animation_top_d1">

            <?php
            $VIDEO = ($MOBILE && $rs->video_mobile ? $rs->video_mobile : $rs->video);
            $CLASS = ($MOBILE && $rs->video_mobile ? 'is-video-mob' : '');
            ?>

            <iframe width="100%" height="760" class="<?= $CLASS ?>"
                src="https://www.youtube.com/embed/<?= $VIDEO ?>?autoplay=1&mute=1&loop=1&playlist=<?= $VIDEO ?>&controls=0&modestbranding=1&showinfo=0"
                title="test" frameborder="0"
                allow="loop; accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; modestbranding"
                allowfullscreen></iframe>

        </div>

    <?php
        }
    }
    ?>
    </div>

</section>






<?php include SECTIONS . "form-search.php"; ?>






<section class="quick-links mt50 pt0 pb0" aria-label="Links rápidos para cidades">
    <div class="wrap">

        <div class="links is-flex fs-16 has-text-weight-semibold">
            <a href="<?=route('busque-no-mapa'); ?>"        class="item color-primary"><i class="fa fa-map-marker fa-lg mr5"></i> Busque no mapa por região</a>
            <?php foreach ($qQuickLinksCidades as $cidade) { ?>
                <a href="<?=e($cidade['url']); ?>" class="item"><?=e($cidade['nome']); ?></a>
            <?php } ?>
        </div>

    </div>
</section>



<!-- BANNERS P U B -->

<?php if (!IS_LIGHTHOUSE) { ?>

<?php if (!empty($qPublicidades[\App\Models\BannerPublicidade::POSICAO_HOME_HORIZONTAL_TOPO])) { ?>
<div class="wrap mt70 mt50-tablet mt50-mobile" aria-label="Banner Cliente">
    <?php renderBannerCliente($qPublicidades[\App\Models\BannerPublicidade::POSICAO_HOME_HORIZONTAL_TOPO]); ?>
</div>
<?php } ?>

<?php } ?>








<?php
# IMOVEIS EM LANCAMENTO ORDENADOS POR DATA DE CRIACAO DESC E PLANO DESC
if (!IS_LIGHTHOUSE) include SECTIONS . 'imoveis-lancamentos.php';
?>











<section class="banner-promo is-busca-regiao mt10 mt30-mobile pt0 pb0">
    <div class="wrap pl60 pl40-tablet pl25-mobile pt50 pt40-tablet pb40-mobile has-text-centered-mobile">

        <h2 class="mb10 mb20-mobile mt90-mobile">Encontre imóveis<br class="is-hidden-tablet"> pelo mapa</h2>

        <p class="fs-20 fs-20-mobile">Navegue pela cidade e descubra empreendimentos por localização.</p>

        <?php
        renderBtn([
            'href'  =>  route('busque-no-mapa'),
            'text'  => 'Explorar no mapa',
            'class' => 'is-primary mb0 mt30-mobile mb20-mobile',
            'icon'  => 'map-marker',
        ]);
        ?>

    </div>
</section>











<!-- OPORTUNIDADES DESTAQUE -->
<section class="section-imoveis">
    <div class="wrap is-relative">

        <h2 class="mb10">Oportunidades em destaque</h2>
        <p class="fs-20 fs-20-mobile">Empreendimentos com maior visibilidade no portal</p>


        <div class="swiper slide-imoveis swiper-imoveis mt50 mt20-mobile mb90">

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
                'href'   => route('imoveis-destaques'),
                'text'   => 'Ver todos',
                'class'  => 'is-primary btn-all mt0 mb0',
                'target' => '_blank',
                'attrs'  => [
                    'rel'   => 'noopener',
                    'title' => 'Ver todos os destaques'
                ]
            ]);
            ?>

		</div>

    </div>
</section>












<!-- FINANCIAMENTO -->
<section class="banner-promo is-financiamento mt10 mb30 mb10-tablet mt30-mobile pt0 pb0">
    <div class="wrap pl60 pl40-tablet pl25-mobile pt40 pt30-tablet is-relative has-text-centered-mobile">

        <h2>Financiamento<br class="is-hidden-tablet"> imobiliário</h2>

        <div class="columns">
            <div class="column is-6-widescreen is-5-desktop is-6-tablet pr30">
                <p class="fs-20 fs-20-mobile">Preencha seus dados e receba orientações para financiar seu imóvel, inclusive pelo Minha Casa Minha Vida.</p>
            </div>
        </div>

        <?php
        renderBtn([
            'href'  =>  route('financiamento'),
            'text'  => 'Simule agora',
            'class' => 'is-primary mt20 mt0-tablet mt10-mobile mb0 mb90-mobile',
        ]);
        ?>

        <div class="is-relative mt80 pt5">
            <div class="line-hor"></div>
        </div>

    </div>
</section>











<!-- BANNERS  P U B  DUPLO -->

<?php if (!IS_LIGHTHOUSE) { ?>

<?php if (!empty($qPublicidades[\App\Models\BannerPublicidade::POSICAO_HOME_DUPLO])) { ?>
<div class="banner pt60" aria-label="Banner Cliente">
    <div class="wrap">
        <?php renderBannerCliente($qPublicidades[\App\Models\BannerPublicidade::POSICAO_HOME_DUPLO], 'duplo'); ?>
    </div>
</div>
<?php } ?>

<?php } ?>










<?php if (!IS_LIGHTHOUSE) { ?>

<!-- IMÓVEIS APARTAMENTOS / STUDIOS / FLATS / COBERTURAS DOS PLANOS 5-4-3 -->
<section class="section-imoveis imoveis-apartamentos">
    <div class="wrap is-relative">

        <h2 class="mb10 mt30-mobile">Apartamentos na planta</h2>
        <p class="fs-20 fs-20-mobile">Encontre opções conforme o seu perfil</p>


        <div class="swiper slide-imoveis swiper-imoveis mt50 mt30-tablet mt20-mobile mb90">
			
	 		<div class="swiper-wrapper">
	 			<?php foreach ($qImoveisApartamentos as $rs) { 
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
                'href'   => $linkSectionApartamentos,
                'text'   => 'Ver todos',
                'class'  => 'is-primary btn-all mt0 mb0',
                'target' => '_blank',
                'attrs'  => [
                    'rel'   => 'noopener',
                    'title' => 'Ver todos os apartamentos'
                ]
            ]);
            ?>

		</div>


    </div>
</section>

<?php } ?>









<!-- CONSTRUTORAS -->
<section class="section-imoveis bg-ll-gray mt30-mobile">
    <div class="wrap is-relative">

        <h2 class="mb10">Construtoras</h2>
        <p class="fs-20 fs-20-mobile">Conheça as empresas responsáveis pelos empreendimentos disponíveis no portal.</p>


        <div class="swiper slide-imoveis swiper-construtoras mt50 mt30-tablet mt20-mobile mb100">
			
	 		<div class="swiper-wrapper">
                <?php foreach ($qConstrutoras as $rs) { 
                    echo '<div class="swiper-slide">';
                    $homeConstrutoraCard = true;
                    include SECTIONS . 'card-construtora.php';
                    unset($homeConstrutoraCard);
                    echo '</div>';
                } ?>
			</div>


            <div class="swiper-button-prev outer-prev"></div>
	 		<div class="swiper-button-next outer-next"></div>
            <div class="swiper-scrollbar"></div>


            <?php
            renderBtn([
                'href'   => route('construtoras'),
                'text'   => 'Ver todos',
                'class'  => 'is-primary btn-all mt0 mb0',
                'target' => '_blank',
                'attrs'  => [
                    'rel'   => 'noopener',
                    'title' => 'Ver todas as construtoras'
                ]
            ]);
            ?>

		</div>

    </div>
</section>








<?php include SECTIONS . 'junte-se-a-nos.php'; ?>








<section class="section-blog pb0">
    <div class="wrap">

        <h2 class="mb15">Conteúdos e novidades</h2>
        <p class="fs-20 fs-20-mobile">Dicas, tendências e informações para você comprar bem e pagar menos pelo seu imóvel.</p>

        <div class="columns is-mobile is-multiline is-variable is-3-desktop is-1-tablet mt30 mt20-tablet mt20-mobile">
            <?php foreach ($qBlog as $rs) include SECTIONS . "card-blog.php"; ?>
        </div>

    </div>
</section>






<?php include SECTIONS . 'form-newsletter.php'; ?>



<!-- BANNERS  P U B  BASE -->

<?php if (!IS_LIGHTHOUSE) { ?>

<?php if (!empty($qPublicidades[\App\Models\BannerPublicidade::POSICAO_HOME_HORIZONTAL_BASE])) { ?>
<div class="wrap mt70 mt50-tablet mt50-mobile mb30 mb20-mobile" aria-label="Banner Cliente">
    <?php renderBannerCliente($qPublicidades[\App\Models\BannerPublicidade::POSICAO_HOME_HORIZONTAL_BASE]); ?>
</div>
<?php } ?>

<?php } ?>


<?php get_footer(); ?>