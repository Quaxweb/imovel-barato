<?php

$nomeCorretor = trim((string) ($qCorretor->nome ?? ''));
$_SEO['title'] = 'Empreendimentos de ' . $nomeCorretor . ' - ' . TITLE_SHORT;
$_SEO['description'] = 'Conheça os empreendimentos e anúncios de ' . $nomeCorretor . '.';

$logoCorretor = trim((string) ($qCorretor->logotipo ?? ''));
$idCorretor = (int) $qCorretor->id;
$perfilCorretorUrl = route('corretor', [
    'permalink' => $permalinkCorretor,
    'id' => $idCorretor,
]);
$routeEmpreendimentoAlias = 'corretor-emp-anuncios';

add_style([
    'css/swiper-bundle.min.css',
]);

add_javascript([
    'swiper-bundle.min.js',
    'slide-section-imoveis.js',
]);

get_header();
?>

<section class="page-construtoras pt30 pb60 marginTopHead">
    <div class="wrap is-relative pt10">
        <div class="line-top"></div>

        <div class="columns is-vcentered is-mobile is-multiline mt40">
            <div class="column is-4-widescreen is-3-desktop is-3-tablet is-12-mobile has-text-centered">
                <?= getImg($logoCorretor !== '' ? $logoCorretor : 'no-image.jpg', $nomeCorretor, 'logo-construtora', $logoCorretor !== '' ? HTTP_UPLOADS_IMG : null, $logoCorretor !== '' ? ROOT_UPLOADS_IMG : null, null, null, null, true); ?>
            </div>

            <div class="column is-8-widescreen is-9-desktop is-9-tablet is-12-mobile pl5 pl0-tablet">
                <span class="fs-14 color-d-gray">Corretor</span>
                <h1><?= e($nomeCorretor); ?></h1>

                <div class="columns mt25">
                    <div class="column is-12">
                        <?php if (!empty($qCorretor->creci)) : ?>
                            <p class="fs-14">
                                <i class="fa fa-id-card-o color-primary mr5"></i>
                                <span class="color-d-gray">CRECI:</span>
                                <strong><?= e($qCorretor->creci); ?></strong>
                            </p>
                        <?php endif; ?>

                        <p class="fs-14">
                            <i class="fa fa-home color-primary mr5"></i>
                            <span class="color-d-gray">Empreendimentos cadastrados:</span>
                            <strong><?= count($qEmpreendimentos ?? []); ?></strong>
                        </p>
                    </div>
                </div>

                <div class="columns mt20 is-mobile is-multiline is-variable is-2-desktop is-1-tablet is-1-mobile">
                    <div class="column is-narrow pb0-mobile">
                        <?php
                        renderBtn([
                            'href' => $perfilCorretorUrl,
                            'text' => 'Voltar',
                            'icon' => 'angle-left',
                            'class' => 'is-gray mt0 mb0',
                        ]);
                        ?>
                    </div>

                    <div class="column is-narrow pb0-mobile">
                        <?php
                        renderBtn([
                            'href' => '#',
                            'text' => 'Enviar mensagem',
                            'icon' => 'envelope-o',
                            'class' => 'is-primary mt0 mb0 bt-fale-conosco',
                            'attrs' => [
                                'data-id-construtora' => (int) $qCorretor->id,
                                'data-id-conta-corretor' => (int) $qCorretor->id,
                                'data-construtora-nome' => $nomeCorretor,
                                'data-tipo-construtora' => 1,
                            ],
                        ]);
                        ?>
                    </div>

                    <div class="column is-narrow pb0-mobile">
                        <?php
                        renderBtn([
                            'href' => route('busque-no-mapa') . '?id_conta_corretor=' . (int) $qCorretor->id,
                            'text' => 'Ver imóveis no mapa',
                            'icon' => 'map-marker',
                            'class' => 'is-primary mt0 mb0',
                        ]);
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($qEmpreendimentos)) : ?>
    <section class="section-imoveis pt0 mb30">
        <div class="wrap is-relative pt30">
            <div class="line-top is-2"></div>

            <div class="columns is-vcentered">
                <div class="column is-6">
                    <h2 class="mb0">Empreendimentos</h2>
                </div>

                <div class="column is-6 has-text-right has-text-left-mobile pt0-mobile">
                    <p class="color-primary">
                        <strong><?= count($qEmpreendimentos); ?></strong>
                        <span class="color-d-gray">Empreendimentos.</span>
                    </p>
                </div>
            </div>

            <div class="columns is-mobile is-multiline is-variable is-2 mt20">
                <?php foreach ($qEmpreendimentos as $rs) include SECTIONS . 'card-empreendimento.php'; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php get_footer(); ?>
