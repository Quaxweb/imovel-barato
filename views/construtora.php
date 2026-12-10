<?php

$_SEO['title']       = $qConstrutora->nome_fantasia . ' - ' . TITLE_SHORT;
$_SEO['description'] = 'Conheça a ' . $qConstrutora->nome_fantasia . ' e seus imóveis até R$ 1 milhão no litoral e Vale do Itajaí. Compare empreendimentos no Imóvel Barato.';


add_style([
    'css/swiper-bundle.min.css',
]);

add_javascript([
    'swiper-bundle.min.js',
    'slide-section-imoveis.js', 
]);

$dt = $qConstrutora->criado;
$isConstrutoraCorretor  = (int) ($qConstrutora->tipo_construtora ?? 0) === 1;
$nomeAnunciante         = trim((string) ($qConstrutora->nome_anunciante ?? $qConstrutora->nome_fantasia ?? ''));
$temEnderecoConstrutora = trim((string) ($qConstrutora->endereco ?? '')) !== ''
    || trim((string) ($qConstrutora->numero ?? '')) !== ''
    || trim((string) ($qConstrutora->bairro ?? '')) !== ''
    || (int) ($qConstrutora->cidade ?? 0) > 0
    || trim((string) ($qConstrutora->uf ?? '')) !== '';

get_header();
?>

<section class="page-construtoras pt30 pt0-mobile pb60 pb30-mobile marginTopHead">
	<div class="wrap is-relative pt10">

        <div class="line-top"></div>


        <div class="columns is-vcentered is-mobile is-multiline mt40">
            <div class="column is-4-widescreen is-3-desktop is-3-tablet is-12-mobile has-text-centered">
                <?= getImg($qConstrutora->logotipo, $qConstrutora->nome_fantasia, 'logo-construtora mt5-tablet', HTTP_UPLOADS_IMG, ROOT_UPLOADS_IMG, null, null, null, true); ?>
            </div>


            <div class="column is-8-widescreen is-9-desktop is-9-tablet is-12-mobile pl5 pl0-tablet pl12-mobile">
                <span class="fs-14 color-d-gray">Construtora</span>
                <h1> <?=e($qConstrutora->nome_fantasia); ?> </h1>

                <p><?=nl2br($qConstrutora->descricao); ?></p>


                <div class="columns mt25">
                    <?php if (!$isConstrutoraCorretor && $temEnderecoConstrutora) : ?>
                    <div class="column is-6">
                        <p class="fs-14">
                            <i class="fa fa-map-marker color-primary mr5"></i> <?=$qConstrutora->endereco; ?>, <?=$qConstrutora->numero; ?><br>
                            <?=$qConstrutora->bairro . ' - ' . get_cidade_nome($qConstrutora->cidade) . ' - ' . strtoupper($qConstrutora->uf); ?>
                        </p>
                    </div>
                    <?php endif; ?>

                    <div class="column <?= $isConstrutoraCorretor ? 'is-12' : 'is-6'; ?>">
                        <p class="fs-14"><i class="fa fa-user color-primary mr5"></i> <span class="color-d-gray">Anunciado por: </span>
                        <strong class="mr10"><?= e($nomeAnunciante); ?></strong>
                        <?php if (!empty($qConstrutora->creci)) : ?>
                            - <span class="ml10"> <i class="fa fa-id-card-o color-primary mr5"></i> CRECI: <?= e($qConstrutora->creci); ?></span>
                        <?php endif; ?>
                        </p>

                        <p class="fs-14"><i class="fa fa-usd color-primary mr10"></i> <span class="color-d-gray">Faixa de preços:</span> <strong><?= $faixaPreco; ?></strong></p>
                    </div>
                </div>

                


                <div class="columns mt20 is-mobile is-multiline is-variable is-2-desktop is-1-tablet is-1-mobile">
                    <div class="column is-narrow pb0-mobile">
                    <?php
                        renderBtn([
                            'href'  =>  route('construtoras'),
                            'text'  => 'Voltar',
                            'icon'  => 'angle-left',
                            'class' => 'is-gray mt0 mb0',
                        ]);
                    ?>
                    </div>

                    <div class="column is-narrow pb0-mobile">
                    <?php
                        renderBtn([
                            'href'  => '#',
                            'text'  => 'Enviar mensagem',
                            'icon'  => 'envelope-o',
                            'class' => 'is-primary mt0 mb0 bt-fale-conosco',
                            'attrs' => [
                                'data-id-construtora'   => $qConstrutora->id,
                                'data-construtora-nome' => $qConstrutora->nome_fantasia,
                                'data-tipo-construtora' => (int) ($qConstrutora->tipo_construtora ?? 0),
                            ],
                        ]);
                    ?>
                    </div>

                    <div class="column is-narrow pb0-mobile">
                    <?php
                        renderBtn([
                            'href'  =>  route('busque-no-mapa') . '?id_construtora=' . $qConstrutora->id . '&tipo_construtora=' . (int) ($qConstrutora->tipo_construtora ?? 0),
                            'text'  => $MOBILE ? 'Ver mapa' : 'Ver imóveis no mapa',
                            'icon'  => 'map-marker',
                            'class' => 'is-primary mt0 mb0',
                        ]);
                    ?>
                    </div>

                    <div class="column is-narrow">
                    <?php
                        renderBtn([
                            'href'  =>  route('construtora-empreendimentos', ['permalink' => $qConstrutora->permalink]) . '#section-imoveis',
                            'text'  =>  'Ver Empreendimentos',
                            'icon'  =>  'building-o',
                            'class' => 'is-primary mt0 mb0',
                        ]);
                    ?>
                    </div>
                </div>

            </div>
        </div>

	</div>
</section>





<?php if( !empty($qImoveis) ){ ?>

<section class="section-imoveis pt0 mb30">
    <div class="wrap is-relative pt30">

        <div class="line-top is-2"></div>


        <div class="columns is-vcentered">
            <div class="column is-6">
                <h2 class="mb0">Anúncios</h2>
            </div>

            <div class="column is-6 has-text-right has-text-left-mobile pt0-mobile">
                <p class="color-primary"><strong><?= count($qImoveis ?? []) ?></strong> <span class="color-d-gray">Imóveis anunciados.</span></p>
            </div>
        </div>

        <div class="columns is-mobile is-multiline is-variable is-2 mt20">
            <?php foreach ($qImoveis as $rs) include SECTIONS . 'card-imovel.php'; ?>
        </div>

    </div>
</section>

<?php } ?>



<?php get_footer(); ?>