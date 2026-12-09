<?php

# LIST PAGES WITH COLUMN

$aListPagesWithColumn = [
    'construtora',
    'construtora-emp-anuncios',
    'corretor',
    'corretor-emp-anuncios',
    'imoveis-visitados',
];

if (in_array($_SEO["permalink"], $aListPagesWithColumn)) {
    $classCol = "column is-4-widescreen is-4-desktop is-6-tablet is-12-mobile mb40";
}

# FOR PAGE - BUSQUE NO MAPA 
if( !empty($_GET["west"]) ) $classCol = "column is-6-widescreen is-6-desktop is-12-tablet is-12-mobile mb15 mb0-mobile pt0-mobile pb0-mobile";


$LINK = route('imovel', ['permalink' => $rs->permalink, 'id_imovel' => $rs->id]);

# BUSCAR IMAGENS: Usar cache se disponível (otimização N+1), senão fazer query tradicional
$IMGS = null;
if (isset($imagesEmpCache) && is_array($imagesEmpCache)) {
    $cacheKeyImovel = 'imovel_' . (int) ($rs->id ?? 0);

    if (isset($imagesEmpCache[$cacheKeyImovel]) && is_array($imagesEmpCache[$cacheKeyImovel])) {
        $IMGS = $imagesEmpCache[$cacheKeyImovel];
    } elseif (isset($imagesEmpCache[$rs->id_empreendimento]) && is_array($imagesEmpCache[$rs->id_empreendimento])) {
        $IMGS = $imagesEmpCache[$rs->id_empreendimento];
    }
}

if (is_array($IMGS)) {

    // Reordenar para que a imagem de capa do imóvel fique primeiro.
    $capaRaw = trim((string) ($rs->imagem_capa ?? ''));
    $capaId  = ctype_digit($capaRaw) ? (int) $capaRaw : 0;

    if ($capaId > 0 && is_array($IMGS)) {
        $capaIdx = null;
        foreach ($IMGS as $idx => $img) {
            if ((int) ($img->id ?? 0) === $capaId) {
                $capaIdx = $idx;
                break;
            }
        }
        if ($capaIdx !== null && $capaIdx > 0) {
            $capaImg = array_splice($IMGS, $capaIdx, 1);
            array_unshift($IMGS, $capaImg[0]);
        }
    } elseif ($capaRaw !== '' && is_array($IMGS)) {
        $capaIdx = null;
        foreach ($IMGS as $idx => $img) {
            if (trim((string) ($img->arquivo ?? '')) === $capaRaw) {
                $capaIdx = $idx;
                break;
            }
        }
        if ($capaIdx !== null && $capaIdx > 0) {
            $capaImg = array_splice($IMGS, $capaIdx, 1);
            array_unshift($IMGS, $capaImg[0]);
        }
    }
} else {
    $IMGS = getImovelImagens($rs->id_empreendimento, 5, (int) $rs->id);
}

if (!is_array($IMGS)) {
    $IMGS = [];
}

# SET LAYOUT: 'vertical' OR 'horizontal'
$layout = $layout ?? 'vertical';

$hideCardFavoriteIcon = $hideCardFavoriteIcon ?? false;

# PROCESSES COMMON DATA
$tagsHtml 			 = renderCardTags($rs);
$figureMetaHtml      = renderCardFigureMeta($rs);
$caracteristicasHtml = renderCardCaracteristicas($rs, $layout, $hideCardFavoriteIcon);
$enderecoHtml 		 = renderCardEndereco($rs, $cidadesCache ?? null);
$slidesHtml 		 = renderCardSlides($IMGS, $rs->titulo, $layout);



$aListViewBGdestaque = [
    'imoveis-na-planta',
    'imoveis-lancamentos',
    'imoveis-destaques',
];

if (in_array($_SEO["permalink"], $aListViewBGdestaque)) {
    $isDestaque = ((int) ($rs->destaque ?? 0) === 1);
}

$classDestaque  = $isDestaque ? 'is-destaque' : '';

# INCLUDE TEMPLATE SPECIFIC
if ($layout === 'horizontal') {
    include __DIR__ . '/card-imovel-horizontal.php';
} else {
    include __DIR__ . '/card-imovel-vertical.php';
}