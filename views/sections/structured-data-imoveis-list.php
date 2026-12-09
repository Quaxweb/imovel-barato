<?php
/**
 * Dados Estruturados JSON-LD — ItemList de Imóveis
 * 
 * Adiciona um ItemList com RealEstateListing para cada imóvel da listagem,
 * ajudando o Google a entender a relação entre a página de listagem e os
 * imóveis individuais (potencialmente gerando rich results de carrossel).
 * 
 * Schema.org types:
 *   - ItemList
 *   - RealEstateListing (para cada imóvel)
 *   - Offer (preço de cada imóvel)
 *   - PostalAddress (endereço de cada imóvel)
 * 
 * Incluído no <body> da listagem de imóveis (imoveis.php).
 * Google processa JSON-LD em qualquer lugar do DOM.
 */

if (empty($qImoveis)) return;

$siteUrl   = rtrim(HTTP, '/');
$itemList = [];

foreach ($qImoveis as $index => $imovel) {
    $idImovel   = (int) ($imovel->id ?? 0);
    $permalink  = $imovel->permalink ?? '';
    $titulo     = (string) ($imovel->titulo ?? '');
    $preco      = (int) ($imovel->preco ?? 0);
    $bairro     = $imovel->bairro ?? '';
    $cidade     = $imovel->cidade ?? '';
    $estado     = strtoupper($imovel->estado ?? '');

    if ($idImovel <= 0 || empty($permalink)) continue;

    $urlImovel = $siteUrl . '/imovel/' . $permalink . '/' . $idImovel;

    // Busca a primeira imagem do cache (se disponível)
    $imagemUrl = '';
    if (!empty($imagesEmpCache)) {
        $cacheKeyImovel = 'imovel_' . $idImovel;
        $cacheKeyEmp    = (int) ($imovel->id_empreendimento ?? 0);

        $imgs = $imagesEmpCache[$cacheKeyImovel] 
             ?? $imagesEmpCache[$cacheKeyEmp] 
             ?? [];

        if (!empty($imgs) && !empty($imgs[0]->arquivo)) {
            $imagemUrl = rtrim(HTTP_UPLOADS_IMOVEIS, '/') . '/tb-' . $imgs[0]->arquivo;
        }
    }

    $construtora = !empty($imovel->construtora_nome) ? $imovel->construtora_nome : '';

    $item = [
        '@type' => 'RealEstateListing',
        '@id'   => $urlImovel . '#realestatelisting',
        'name'  => $titulo,
        'url'   => $urlImovel,
        'identifier' => (string) $idImovel,
    ];

    if ($imagemUrl !== '') {
        $item['image'] = $imagemUrl;
    }

    // Oferta / preço
    if ($preco > 0) {
        $item['offers'] = [
            '@type'         => 'Offer',
            'price'         => $preco,
            'priceCurrency' => 'BRL',
            'url'           => $urlImovel,
        ];
        if ($construtora) {
            $item['offers']['seller'] = [
                '@type' => 'Organization',
                'name'  => $construtora,
            ];
        }
    }

    // Endereço
    $addressParts = [];
    if (!empty($cidade)) {
        $cidadeNome = function_exists('get_cidade_nome') ? get_cidade_nome($cidade) : $cidade;
        $addressParts['addressLocality'] = $cidadeNome;
    }
    if (!empty($estado)) {
        $addressParts['addressRegion'] = $estado;
    }
    $addressParts['addressCountry'] = 'BR';

    if (count($addressParts ?? []) > 1) { // mais que só o país
        $item['address'] = array_merge(['@type' => 'PostalAddress'], $addressParts);
    }

    $itemList[] = $item;
}

if (empty($itemList)) return;

$structuredData = [
        '@context'      => 'https://schema.org',
        '@type'         => 'ItemList',
        'numberOfItems' => count($itemList),
        'itemListElement' => $itemList,
];
?>
<script type="application/ld+json"><?= json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
