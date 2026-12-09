<?php

add_style([
    'css/swiper-bundle.min.css',
]);

add_javascript([
    'swiper-bundle.min.js', 
    'slide-section-imoveis.js', 
]);

$_SEO['title'] = $_SEO['page-title'] . ' - ' . TITLE_SHORT;

get_header();
?>

<section class="section-imoveis xpage-imoveis pt30 pt0 marginTopHead">
    <div class="wrap pt10 is-relative">

        <div class="line-top"></div>

        <h1 class="mt20 mb15 color-primary has-text-weight-bold"><?= e($_SEO['page-title']); ?></h1>
        <p class="fs-18 color-secondary">Os imóveis que você visitou recentemente.</p>


        <div class="columns mt20">
            <div class="column is-12">

                <?php if (!empty($qImoveis)) : ?>
                <div class="columns is-mobile is-multiline is-variable is-2 mt20">
                    <?php foreach ($qImoveis as $rs) : ?>
                        <?php
                        $layout   = 'vertical';
                        $classCol = 'column is-4-desktop is-6-tablet is-12-mobile mb25';
                        $hideCardButtons = true;
                        $hideCardFavoriteIcon = true;
                        $disableCardImpressionTracking = true;
                        $IMGS = null;

                        include SECTIONS . 'card-imovel.php';
                        ?>
                    <?php endforeach; ?>
                </div>
                <?php else : ?>
                <div class="dashboard-card mt30">
                    <div class="card-empty">
                        <p>Você ainda não visualizou imóveis por aqui.</p>
                        <?php
                        renderBtn([
                            'href'  => route('imoveis'),
                            'text'  => 'Explorar Imóveis',
                            'class' => 'is-primary button',
                        ]);
                        ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</section>

<?php get_footer(); ?>