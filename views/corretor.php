<?php

$nomeCorretor = trim((string) ($qCorretor->nome ?? ''));
$_SEO['title'] = $nomeCorretor . ' - ' . TITLE_SHORT;
$_SEO['description'] = 'Conheça ' . $nomeCorretor . ' e os imóveis anunciados por este corretor(a).';

add_style([
    'css/swiper-bundle.min.css',
]);

add_javascript([
    'swiper-bundle.min.js',
    'slide-section-imoveis.js',
    'page-corretor-view.js',
]);

$logoCorretor = trim((string) ($qCorretor->logotipo ?? ''));
$imoveisPorBloco = 12;

get_header();
?>

<section class="page-construtoras pt30 pt0-mobile pb60 pb30-mobile marginTopHead">
    <div class="wrap is-relative pt10">

        <div class="line-top"></div>

        <div class="columns is-vcentered is-mobile is-multiline mt40">
            <div class="column is-4-widescreen is-3-desktop is-3-tablet is-12-mobile has-text-centered">
                <?= getImg($logoCorretor !== '' ? $logoCorretor : 'no-image.jpg', $nomeCorretor, 'logo-construtora mt5-tablet', $logoCorretor !== '' ? HTTP_UPLOADS_IMG : null, $logoCorretor !== '' ? ROOT_UPLOADS_IMG : null, null, null, null, true); ?>
            </div>

            <div class="column is-8-widescreen is-9-desktop is-9-tablet is-12-mobile pl5 pl0-tablet pl12-mobile">
                <span class="fs-14 color-d-gray">Anunciante</span>
                <h1><?= e($nomeCorretor); ?></h1>

                <?php if (!empty($qCorretor->descricao)) : ?>
                    <p><?= nl2br(e($qCorretor->descricao)); ?></p>
                <?php endif; ?>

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
                            <i class="fa fa-usd color-primary mr10"></i>
                            <span class="color-d-gray">Faixa de preços:</span>
                            <strong><?= e($faixaPreco); ?></strong>
                        </p>
                    </div>
                </div>

                <div class="columns mt20 is-mobile is-multiline is-variable is-2-desktop is-1-tablet is-1-mobile">
                    <div class="column is-narrow pb0-mobile">
                        <?php
                        renderBtn([
                            'href'  => '#',
                            'text'  => 'Enviar mensagem',
                            'icon'  => 'envelope-o',
                            'class' => 'is-primary mt0 mb0 bt-fale-conosco',
                            'attrs' => [
                                'data-id-construtora'   => $qCorretor->id,
                                'data-id-conta-corretor' => $qCorretor->id,
                                'data-construtora-nome' => $nomeCorretor,
                                'data-tipo-construtora' => 1,
                            ],
                        ]);
                        ?>
                    </div>

                    <div class="column is-narrow pb0-mobile">
                        <?php
                        renderBtn([
                            'href'  => route('busque-no-mapa') . '?id_conta_corretor=' . (int) $qCorretor->id,
                            'text'  => $MOBILE ? 'Ver mapa' : 'Ver imóveis no mapa',
                            'icon'  => 'map-marker',
                            'class' => 'is-primary mt0 mb0',
                        ]);
                        ?>
                    </div>

                    <?php if (!empty($qEmpreendimentos)) : ?>
                        <div class="column is-narrow pb0-mobile">
                            <?php
                            renderBtn([
                                'href' => route('corretor-empreendimentos', [
                                    'permalink' => $permalinkCorretor,
                                    'id' => (int) $qCorretor->id,
                                ]),
                                'text' => 'Ver empreendimentos',
                                'icon' => 'building',
                                'class' => 'is-primary mt0 mb0',
                            ]);
                            ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</section>

<?php if (!empty($qImoveis)) : ?>
    <section class="section-imoveis pt0 mb30">
        <div class="wrap is-relative pt30">

            <div class="line-top is-2"></div>

            <div class="columns is-vcentered">
                <div class="column is-6">
                    <h2 class="mb0">Anúncios</h2>
                </div>

                <div class="column is-6 has-text-right has-text-left-mobile pt0-mobile">
                    <p class="color-primary">
                        <strong><?= count($qImoveis); ?></strong>
                        <span class="color-d-gray">Imóveis anunciados.</span>
                    </p>
                </div>
            </div>

            <div
                class="columns is-mobile is-multiline is-variable is-2 mt20"
                data-corretor-imoveis-grid
                data-batch-size="<?= $imoveisPorBloco; ?>"
            >
                <?php foreach ($qImoveis as $rs) { $isDestaque = false; unset($IMGS); include SECTIONS . 'card-imovel.php'; } ?>
            </div>

            <?php if (count($qImoveis) > $imoveisPorBloco) : ?>
                <div data-corretor-imoveis-sentinel style="height: 1px;" aria-hidden="true"></div>
            <?php endif; ?>

        </div>
    </section>
<?php endif; ?>

<?php get_footer(); ?>
