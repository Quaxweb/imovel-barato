<?php

global $db, $tables;

$estadoInicialMapa = strtoupper(trim((string) ($_GET['estado'] ?? '')));
$cidadeInicialMapa = trim((string) ($_GET['cidade'] ?? ''));
$nomeCidadeInicialMapa = $cidadeInicialMapa !== ''
    ? get_nome_cidade_by_slug($cidadeInicialMapa, $estadoInicialMapa)
    : '';
$localizacaoInicialMapa = $nomeCidadeInicialMapa !== ''
    ? $nomeCidadeInicialMapa . ($estadoInicialMapa !== '' ? ' - ' . $estadoInicialMapa : '')
    : '';

if (!empty($_GET['id_conta_corretor']) && is_numeric($_GET['id_conta_corretor'])) {
    $idContaCorretor = (int) $_GET['id_conta_corretor'];
    $corretorNome = $db->get_var("SELECT COALESCE(NULLIF(nome_fantasia, ''), nome) FROM {$tables['ANUNCIANTE_CONTAS']} WHERE id = {$idContaCorretor} AND status = 1 AND tipo_conta = 'corretor'");

    if (!empty($corretorNome)) {
        $_SEO['title'] = 'Imóveis anunciados por ' . $corretorNome . ' - ' . TITLE_SHORT;
        $_SEO['description'] = 'Explore os imóveis anunciados por ' . $corretorNome . ' no mapa.';
    }
} elseif( !empty($_GET['id_construtora']) && is_numeric($_GET['id_construtora'])) {
    $idConstrutora   = (int) $_GET['id_construtora'];
    $tipoConstrutora = (int) ($_GET['tipo_construtora'] ?? 0);

    if ($tipoConstrutora === 1) {
        $construtoraNome = $db->get_var("SELECT nome FROM {$tables['CORRETORES_CONSTRUTORAS']} WHERE id = {$idConstrutora} AND status = 1");
    } else {
        $construtoraNome = getConstrutoraField($idConstrutora, 'nome_fantasia');
    }

    $construtoraNome = !empty($construtoraNome) ? $construtoraNome : 'construtora';

    $_SEO['title']       = 'Mapa dos empreendimentos da ' . $construtoraNome . ' - ' . TITLE_SHORT;
    $_SEO['description'] = 'Explore no mapa os empreendimentos da ' . $construtoraNome . '. Encontre a localização ideal para o seu próximo imóvel.';
} elseif ($nomeCidadeInicialMapa !== '') {
    $_SEO['title']       = 'Imóveis no mapa em ' . $nomeCidadeInicialMapa . ' - ' . TITLE;
    $_SEO['description'] = 'Veja no mapa os imóveis até R$ 1 milhão em ' . $localizacaoInicialMapa . ' e descubra o que fica perto de praia, centro e serviços.';
}

add_style([
    'css/swiper-bundle.min.css',
]);

add_javascript([
    'swiper-bundle.min.js',
    'jquery.maskMoney.min.js',
    'page-busque-mapa.js',
]);

get_header();
?>


<section class="section-imoveis page-imoveis page-busque-mapa pt0 pb0 marginTopHead">

    <div class="wrap is-relative pt10 pt0-mobile pr0-mobile pl0-mobile">
        <div class="line-top is-hidden-mobile"></div>

        <div class="columns is-mobile is-multiline section-search mb10 mt10 mt0-mobile mb0-mobile <?= $MOBILE ? 'bg-gradient' : 'is-vcentered' ?> pl20-mobile pr20-mobile pt25-mobile pb10-mobile">

            <div class="column is-3-tablet is-8-mobile form-location pt0-mobile pb10-mobile">

                <div class="field mt10 mt0-mobile is-relative pb0 pt0 pl0">
                    <div class="control has-icons-left w100 control-location">
                        <input 
                            type="text" 
                            name="localizacao" 
                            placeholder="Digite bairro, rua ou cidade" 
                            class="pl35 pl30-mobile pr25-mobile input input-location radius-sm" 
                            id="input-location-autocomplete"
                            value="<?=e($localizacaoInicialMapa); ?>"
                            data-value="<?=e($localizacaoInicialMapa); ?>"
                            data-cidade="<?=e($nomeCidadeInicialMapa); ?>"
                            data-estado="<?=e($estadoInicialMapa); ?>"
                            autocomplete="off"
                        >
                        <span class="icon is-left"> <i class="fa fa-search color-primary"></i> </span>
                        <span class="icon-right bt-close" ><?php echo get_svg_close(); ?></span>
                    </div>









                    <div class="box-select box-location <?= $MOBILE ? 'bg-l-gray' : 'bg-white' ?> radius-md is-clipped">

                        <div class="box-location-mobile-head is-hidden-tablet">
                            <div class="box-location-mobile-title color-primary"> Selecionar localização </div>

                            <button type="button" class="icon-right bt-close-mobile color-primary mr5"><i class="fa fa-lg fa-times is-block"></i></button>
                        </div>

                        <div class="box-location-mobile-search is-hidden-tablet">
                            <div class="control has-icons-right is-relative">
                                <input
                                    type="text"
                                    name="location_mobile_input"
                                    placeholder="Digite bairro, rua ou cidade"
                                    class="input-location input-location-mobile radius-sm pl15 pr25"
                                    id="input-location-autocomplete-mobile"
                                    autocomplete="off"
                                    value="<?=e($localizacaoInicialMapa); ?>"
                                    data-value="<?=e($localizacaoInicialMapa); ?>"
                                    data-cidade="<?=e($nomeCidadeInicialMapa); ?>"
                                    data-estado="<?=e($estadoInicialMapa); ?>"
                                >

                                <span class="icon is-right icon-search-mobile"> <?php echo get_svg_search(); ?> </span>
                            </div>
                        </div>


                        <div class="box-select-into">
                            <div class="my-location color-primary mt10 mb15 ml0 is-clickable is-hidden-tablet">
                                <i class="fa fa-lg fa-map-marker mr5"></i> Próximo a mim
                            </div>

                            <ul class="autocomplete-results location-results" id="location-results">
                                <?php include INCLUDES . 'location-most-searched.php'; ?>
                            </ul>
                        </div>

                    </div>


                </div>

            </div>



            <div class="column is-2-tablet is-6-mobile form-location is-hidden-mobile">

                <div class="my-location mt10 ml5 fs-14 is-clickable">
                    <i class="fa fa-map-marker mr5 color-primary"></i> Próximo a mim
                </div>

            </div>







            <div class="column is-2-widescreen is-narrow-desktop is-narrow-tablet is-4-mobile is-relative has-text-right pr40 pr20-tablet pr12-mobile pt0-mobile pb10-mobile">


                <!-- ONLY MOBILE -->

                <div class="btn is-primary w100 mt0 mb0 btn-open-filters is-hidden-tablet">
                    <i class="fa fa-tasks"></i> Filtros
                    <span class="btn-open-filters__count bg-white color-primary is-hidden"></span>
                </div>

                <!-- /ONLY MOBILE -->



                <button class="btn btn-open-filters mt0 mb0 is-hidden-mobile" data-text="Filtros">
                    <span>Filtros</span>
                </button>

                <!-- MODAL FILTERS -->
                <?php include SECTIONS . 'modal-filters-map.php'; ?>
            </div>




            <div class="column is-4-tablet is-12-mobile pl0 pl12-mobile pt5-mobile pb0-mobile">
                <h1 class="fs-20 mb0 has-text-weight-bold " id="title-page">Carregando imóveis...</h1>
            </div>

            <div class="column is-narrow-tablet is-12-mobile pt0-mobile pb20-mobile"><p class="fs-16" id="price-range"></p></div>
        </div>
    </div>





    <div class="container-map-list mt20 mt0-mobile pl30-tablet is-block-mobile">

        <div class="map-imoveis"></div>

        <div class="list-imoveis pt40-mobile">

            <div class="list-imoveis-results columns is-multiline is-variable is-3-widescreen is-2-desktop">
                <!-- Imoveis will be loaded here via AJAX -->
                <div class="column is-12">
                    <p class="has-text-centered pt50">Carregando imóveis...</p>
                </div>
            </div>

        </div>

    </div>

    <!-- Botão toggle mapa/lista (somente mobile) -->
    <button type="button" class="btn-toggle-map-list is-hidden-tablet">
        <i class="fa fa-list mr5"></i>
        <span>Ver Lista</span>
    </button>


</section>



<div class="is-hidden"> <?php include SECTIONS . 'card-imovel-skeleton-vertical.php'; ?> </div>


<?php get_footer(); ?>