<?php

add_style([
    'css/dashboard.min.css',
    'css/swiper-bundle.min.css',
]);

add_javascript([
    'swiper-bundle.min.js',
    'slide-section-imoveis.js',
]);

$_SEO['title'] = $_SEO['page-title'] . ' - ' . TITLE_SHORT;

get_header();
?>

<div class="page-dashboard page-dashboard-favoritos">

    <?php include INCLUDES . 'dashboard-sidebar.php'; ?>

    <main class="dashboard-main section-imoveis">

        <div class="dashboard-page-header">
            <h1>Imóveis Visitados</h1>
            <p>Os imóveis que você acessou recentemente.</p>
        </div>


        <?php if (!empty($qVisitados)) : ?>
        <div class="columns is-multiline dashboard-favoritos-grid">
            <?php foreach ($qVisitados as $rs) : ?>
                <?php
                $layout   = 'vertical';
                $classCol = 'column is-4-widescreen is-4-desktop is-6-tablet mb25 dashboard-favorito-item';
                $hideCardButtons = true;
                $hideCardFavoriteIcon = true;
                $disableCardImpressionTracking = true;

                include SECTIONS . 'card-imovel.php';
                ?>
            <?php endforeach; ?>
        </div>
        <?php else : ?>
        <div class="dashboard-card">
            <div class="card-empty">
                <i class="fa fa-eye"></i>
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

    </main>

</div>

<?php get_footer(); ?>