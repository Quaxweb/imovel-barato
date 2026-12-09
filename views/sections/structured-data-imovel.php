<?php
/**
 * Dados Estruturados JSON-LD — Página de Detalhe do Imóvel
 * 
 * Schema.org types:
 *   - Product (imóvel com oferta, localização e marca/construtora)
 *   - BreadcrumbList (caminho de navegação)
 * 
 * Incluído no <body> da view imovel.php.
 * Organization e WebSite já estão no <head> via structured-data-global.php.
 */

// ═══════════════════════════════════════════
// VALIDAÇÃO DOS DADOS OBRIGATÓRIOS
// ═══════════════════════════════════════════
if (empty($qImovel) || empty($qImovel->id)) return;

$siteUrl    = rtrim(HTTP, '/');
$imovelUrl  = route('imovel', ['permalink' => $qImovel->permalink, 'id_imovel' => $qImovel->id]);

// ─── Título (SEO title ou título padrão) ───
$tituloImovel = !empty($qImovel->seo_title) ? $qImovel->seo_title : ($qImovel->titulo ?? '');

// ─── Descrição (SEO description ou fallback) ───
$descricaoImovel = $qImovel->seo_description ?? $qImovel->titulo ?? '';

// ─── Preço ───
$preco = !empty($qImovel->preco) ? (int) $qImovel->preco : 0;

// ─── Imagem principal (primeira da galeria do empreendimento) ───
$imagemPrincipal = '';
if (!empty($qEmpreendimentoGaleria) && is_array($qEmpreendimentoGaleria)) {
    $imgFile = (string) ($qEmpreendimentoGaleria[0]->arquivo ?? '');
    if ($imgFile !== '') {
        $imagemPrincipal = HTTP_UPLOADS_IMOVEIS . 'md-' . ltrim($imgFile, '/\\');
    }
}
// Fallback: logo
if ($imagemPrincipal === '') {
    $imagemPrincipal = $siteUrl . '/assets/img/logo-direto-na-planta-full.svg';
}

// ─── Categoria ───
$categoriaRaw     = (string) ($qImovel->categoria ?? '');
$categoriaStr     = getImovelCategoria($categoriaRaw);
$categoriaNomes   = $categoriaStr ? array_map('trim', explode(',', $categoriaStr)) : [];
$categoriaPrincipal = $categoriaNomes[0] ?? '';

// ─── Endereço ───
$cidadeNome = $cidade ?? '';
$estadoUf   = strtoupper($qImovel->estado ?? '');
$rua        = $qImovel->endereco ?? '';
$numero     = $qImovel->numero ?? '';
$bairro     = $qImovel->bairro ?? '';

// ─── Construtora ───
$nomeConstrutora      = $qConstrutora->nome_fantasia ?? '';
$permalinkConstrutora = $qConstrutora->permalink ?? '';

// ─── Imagens adicionais (até 10, schema PhotoGallery) ───
$imagensAdicionais = [];
if (!empty($qEmpreendimentoGaleria) && is_array($qEmpreendimentoGaleria)) {
    $count = 0;
    foreach ($qEmpreendimentoGaleria as $img) {
        if ($count >= 10) break;
        $imgFile = (string) ($img->arquivo ?? '');
        if ($imgFile !== '') {
            $imagensAdicionais[] = HTTP_UPLOADS_IMOVEIS . 'md-' . ltrim($imgFile, '/\\');
            $count++;
        }
    }
}
$additionalProperty = [];
if ($categoriaPrincipal !== '') {
    $additionalProperty[] = [
        '@type' => 'PropertyValue',
        'name'  => 'Tipo de imóvel',
        'value' => $categoriaPrincipal,
    ];
}
if (!empty($qImovel->carac_metragem)) {
    $additionalProperty[] = [
        '@type'    => 'PropertyValue',
        'name'     => 'Área útil',
        'value'    => (int) $qImovel->carac_metragem,
        'unitCode' => 'MTK',
    ];
}
if (!empty($qImovel->carac_quartos)) {
    $additionalProperty[] = [
        '@type' => 'PropertyValue',
        'name'  => 'Quartos',
        'value' => (int) $qImovel->carac_quartos,
    ];
}

$listing = [
    '@type'       => 'RealEstateListing',
    '@id'         => $imovelUrl . '/#real-estate-listing',
    'name'        => $tituloImovel,
    'description' => $descricaoImovel,
    'url'         => $imovelUrl,
    'image'       => $imagemPrincipal,
    'identifier'  => (string) ((int) $qImovel->id),
];

$streetAddress = trim((string) $rua . ' ' . (string) $numero);
$address = [
    '@type'          => 'PostalAddress',
    'addressCountry' => 'BR',
];
if ($streetAddress !== '') {
    $address['streetAddress'] = $streetAddress;
}
if ($estadoUf !== '') {
    $address['addressRegion'] = $estadoUf;
}
if ($cidadeNome !== '') {
    $address['addressLocality'] = $cidadeNome;
} elseif ($bairro !== '') {
    $address['addressLocality'] = $bairro;
}
if (count($address) > 2) {
    $listing['address'] = $address;
}

if (!empty($additionalProperty)) {
    $listing['additionalProperty'] = $additionalProperty;
}

if ($preco > 0) {
    $listing['offers'] = [
        '@type'         => 'Offer',
        'price'         => $preco,
        'priceCurrency' => 'BRL',
        'availability'  => 'https://schema.org/InStock',
        'url'           => $imovelUrl,
    ];
    if ($nomeConstrutora !== '') {
        $listing['offers']['seller'] = [
            '@type' => 'Organization',
            'name'  => $nomeConstrutora,
            'url'   => $siteUrl . '/construtora/' . $permalinkConstrutora,
        ];
    }
}

if (!empty($imagensAdicionais)) {
    $listing['subjectOf'] = [
        '@type' => 'ImageGallery',
        'image' => array_map(
            static function ($imgUrl, $idx) use ($tituloImovel) {
                return [
                    '@type'  => 'ImageObject',
                    'url'    => $imgUrl,
                    'caption' => $tituloImovel . ' - Imagem ' . ($idx + 1),
                ];
            },
            $imagensAdicionais,
            array_keys($imagensAdicionais)
        ),
    ];
}

$breadcrumbItems = [
    [
        '@type'    => 'ListItem',
        'position' => 1,
        'name'     => 'Home',
        'item'     => $siteUrl,
    ],
    [
        '@type'    => 'ListItem',
        'position' => 2,
        'name'     => 'Imóveis na planta',
        'item'     => $siteUrl . '/imoveis-na-planta',
    ],
];

if (!empty($qImovel->estado)) {
    $breadcrumbItems[] = [
        '@type'    => 'ListItem',
        'position' => 3,
        'name'     => $estadoUf,
        'item'     => route('imoveis', ['estado' => $qImovel->estado]),
    ];
}
if (!empty($qImovel->cidade)) {
    $breadcrumbItems[] = [
        '@type'    => 'ListItem',
        'position' => 4,
        'name'     => $cidadeNome,
        'item'     => route('imoveis', ['estado' => $qImovel->estado, 'cidade' => $qImovel->busca_cidade]),
    ];
}
if (!empty($qImovel->bairro)) {
    $breadcrumbItems[] = [
        '@type'    => 'ListItem',
        'position' => 5,
        'name'     => $bairro,
        'item'     => route('imoveis', ['estado' => $qImovel->estado, 'cidade' => $qImovel->busca_cidade, 'bairro' => clean_string($bairro)]),
    ];
}

$structuredData = [
    '@context' => 'https://schema.org',
    '@graph'   => [
        $listing,
        [
            '@type'           => 'BreadcrumbList',
            'itemListElement' => $breadcrumbItems,
        ],
    ],
];
?>
<script type="application/ld+json"><?= json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
