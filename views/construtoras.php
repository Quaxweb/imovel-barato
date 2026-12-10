<?php

$_SEO['title'] = 'Construtoras - '.TITLE_SHORT;

$bannerConstrutorasBase   = IMG . 'banners/banner-construtoras';
$bannerConstrutorasSuffix = $MOBILE ? '-mobile' : '';

get_header();
?>

<div class="banner-sub" 
    style="background-image: url('<?= $bannerConstrutorasBase . '.jpg'; ?>'); 
    background-image: image-set(url('<?= $bannerConstrutorasBase . $bannerConstrutorasSuffix . '.webp'; ?>') type('image/webp'), 
    url('<?= $bannerConstrutorasBase . $bannerConstrutorasSuffix . '.jpg'; ?>') type('image/jpeg'));
">
	<div class="wrap">
		<h1 class="txt">
            <span class="color-root">Conheça as construtoras com imóveis</span> até R$ 1 milhão
		</h1>
	</div>
</div>



<section class="section-search is-simple-search is-construtoras-search is-relative z-index-1 mb30 pt0 pb0">
    <div class="wrap">
        <div class="columns">
            <div class="column is-12 pt30 pb30 pt40-mobile is-relative">
                <div class="bg bg-primary"></div>

                <form method="GET" action="<?= e(route('construtoras')); ?>" autocomplete="off" aria-label="Busca de construtoras" class="form-location is-relative">
                    <div class="columns is-vcentered is-mobile is-multiline">
                        <div class="column is-narrow-tablet is-12-mobile title-search">
                            <h3 class="color-white mb0">Buscar</h3>
                        </div>

                        <div class="column is-4-tablet is-12-mobile">
                            <label for="nome-construtora" class="sr-only">Nome da construtora</label>
                            <input
                                type="text"
                                id="nome-construtora"
                                name="nome_construtora"
                                class="input bg-white"
                                placeholder="Nome da construtora"
                                value="<?= e($nomeConstrutoraFiltro); ?>"
                            >
                        </div>

                        <div class="column is-3-tablet is-12-mobile">
                            <label for="cidade-construtora" class="sr-only">Cidade</label>
                            <div class="select is-fullwidth">
                                <select id="cidade-construtora" name="cidade" class="input bg-white">
                                    <option value="">Todas as cidades</option>
                                    <?php foreach ($qCidades ?? [] as $cidade) : ?>
                                        <option value="<?= e($cidade->id); ?>" <?= ((string) ($cidade->id ?? '') === $cidadeFiltro) ? 'selected' : ''; ?>><?= e($cidade->nome); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="column is-3-tablet is-12-mobile">
                            <div class="columns is-mobile is-variable is-1">
                                <div class="column is-6">
                                    <?php
                                    renderBtn([
                                        'elm'   => 'button',
                                        'text'  => 'Buscar',
                                        'icon'  => 'search',
                                        'class' => 'is-secondary is-hover-white mt0 mb0 w100',
                                        'attrs' => [
                                            'type' => 'submit',
                                        ],
                                    ]);
                                    ?>
                                </div>
                                <div class="column is-6">
                                    <?php
                                    renderBtn([
                                        'href'  => route('construtoras'),
                                        'text'  => 'Limpar',
                                        'icon'  => 'times',
                                        'class' => 'is-white is-hover-white mt0 mb0 w100',
                                    ]);
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>


<section class="page-construtoras is-list pt50">
	<div class="wrap">

        <p class="has-text-right color-d-gray mb40">
            <strong><?= (int) $totalConstrutoras; ?> registro<?= $totalConstrutoras === 1 ? '' : 's'; ?> encontrado<?= $totalConstrutoras === 1 ? '' : 's'; ?></strong>
        </p>

        <?php if (empty($qConstrutoras)) : ?>
            <p class="has-text-centered mt30 mb30">Nenhuma construtora encontrada com os filtros informados.</p>
        <?php endif; ?>

        <div class="columns is-mobile is-multiline is-vcentered">


        <?php
        foreach ($qConstrutoras as $rs) {

            $LINK = route('construtora', ['permalink' => $rs->permalink]);
            $logo = trim((string) ($rs->logotipo ?? ''));
        ?>

            <div class="column is-4-widescreen is-4-desktop is-3-tablet is-12-mobile box-construtora has-text-centered mb20-mobile mb30">
                <a href="<?= $LINK; ?>" class="logo-construtora-wrapper" title="<?= $rs->nome_fantasia; ?>">
                    <?= getImg($logo !== '' ? $logo : 'no-image.jpg', $rs->nome_fantasia, 'logo-construtora', $logo !== '' ? HTTP_UPLOADS_IMG : null, $logo !== '' ? ROOT_UPLOADS_IMG : null, null, null, null, true); ?>
                </a>

                <div class="info-construtora mt20">
                    
                    <h3 class="color-primary has-text-weight-bold fs-18 mb15"><?= $rs->nome_fantasia; ?></h3>

                    <!-- <p class="fs-14"><?//= get_cidade_nome($rs->cidade); ?> / <?= strtoupper((string) ($rs->uf ?? '')); ?></p> -->

                    <?php
                        renderBtn([
                            'href'  =>  $LINK,
                            'text'  => 'Mais informações e imóveis',
                            'icon'  => 'angle-right',
                            'icon-pos' => 'is-right',
                            'class' => 'is-primary mt20 mb0 w100-mobile',
                        ]);
                    ?>
                </div>

            </div>
                
            
            <?php } ?>
            
        </div>

	</div>
</section>







<?php get_footer(); ?>