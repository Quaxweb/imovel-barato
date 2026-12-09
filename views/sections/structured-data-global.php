<?php
/**
 * Dados Estruturados JSON-LD — Global (todas as páginas)
 * 
 * Schema.org types:
 *   - Organization
 *   - WebSite (somente na home)
 * 
 * Incluído no <head> via header.php.
 * Organization pode ser referenciada em todas as páginas. WebSite é descrito
 * na página inicial, onde representa o site como um todo.
 */

// ─── Dados base da empresa ───
$siteUrl       = rtrim(HTTP, '/');
$siteName      = TITLE_SHORT;
$siteNameFull  = EMPRESA;
$organizationDescription = defined('DESCRICAO_EMPRESA') ? trim((string) DESCRICAO_EMPRESA) : '';
$logotipoUrl   = $siteUrl . '/assets/img/logo-direto-na-planta.svg';
$imageShareUrl = $siteUrl . '/assets/img/image-share.jpg';
$pageUrl       = function_exists('PageCanomical') ? rtrim(PageCanomical(), '/') : $siteUrl;
$pageTitle     = (string) ($_SEO['title'] ?? $siteNameFull);
$pageDescription = trim((string) ($_SEO['description'] ?? ''));

// ─── Telefones (formato E.164 internacional: +55 DDD número) ───
$telefoneFixo = defined('TELEFONE_FIXO') ? TELEFONE_FIXO : '';
$celular      = defined('CELULAR') ? CELULAR : '';

// Remove tudo que não for dígito
$foneFixoDigits = preg_replace('/\D/', '', $telefoneFixo);
$celularDigits  = preg_replace('/\D/', '', $celular);

// ─── Redes sociais ───
$sameAs = [];
if (defined('INSTAGRAM') && INSTAGRAM) $sameAs[] = INSTAGRAM;
if (defined('FACEBOOK') && FACEBOOK)   $sameAs[] = FACEBOOK;
if (defined('YOUTUBE') && YOUTUBE)     $sameAs[] = YOUTUBE;
if (defined('LINKEDIN') && LINKEDIN)   $sameAs[] = LINKEDIN;

// ─── Endereço ───
$enderecoRaw = 'Avenida Sete de Setembro, 1439 - Sala 107';
$cidade      = 'Itajaí';
$estado      = 'SC';
$cep         = '88301-205';

// Monta o objeto como array para preservar caracteres e URLs corretamente no JSON-LD.
$organization = [
    '@type'         => 'Organization',
    '@id'           => $siteUrl . '/#organization',
    'name'          => $siteNameFull,
    'alternateName' => $siteName,
    'url'           => $siteUrl,
    'logo'          => [
        '@type'  => 'ImageObject',
        'url'    => $logotipoUrl,
        'width'  => 200,
        'height' => 60,
    ],
    'image'         => $imageShareUrl,
];

if ($organizationDescription !== '') {
    $organization['description'] = $organizationDescription;
}

if ($foneFixoDigits !== '') {
    $organization['telephone'] = '+55' . $foneFixoDigits;
}

if (!empty($sameAs)) {
    $organization['sameAs'] = $sameAs;
}

if ($enderecoRaw !== '') {
    $organization['address'] = [
        '@type'           => 'PostalAddress',
        'streetAddress'   => $enderecoRaw,
        'addressLocality' => $cidade,
        'addressRegion'   => $estado,
        'postalCode'      => $cep,
        'addressCountry'  => 'BR',
    ];
}

$contactPoints = [];
if ($foneFixoDigits !== '') {
    $contactPoints[] = [
        '@type'            => 'ContactPoint',
        'telephone'        => '+55' . $foneFixoDigits,
        'contactType'      => 'customer service',
        'availableLanguage' => 'Portuguese',
    ];
}
if ($celularDigits !== '') {
    $contactPoints[] = [
        '@type'            => 'ContactPoint',
        'telephone'        => '+55' . $celularDigits,
        'contactType'      => 'sales',
        'availableLanguage' => 'Portuguese',
    ];
}
if (!empty($contactPoints)) {
    $organization['contactPoint'] = $contactPoints;
}

$page = [
    '@type'       => 'WebPage',
    '@id'         => $pageUrl . '/#webpage',
    'url'         => $pageUrl,
    'name'        => $pageTitle,
    'inLanguage'  => 'pt-BR',
    'about'       => [
        '@id' => $siteUrl . '/#organization',
    ],
];
if (($pg ?? '') === 'index') {
    $page['isPartOf'] = [
        '@id' => $siteUrl . '/#website',
    ];
}
if ($pageDescription !== '') {
    $page['description'] = $pageDescription;
}

$structuredDataGraph = [$organization, $page];
if (($pg ?? '') === 'index') {
    $structuredDataGraph[] = [
        '@type'       => 'WebSite',
        '@id'         => $siteUrl . '/#website',
        'url'         => $siteUrl,
        'name'        => $siteNameFull,
        'inLanguage'  => 'pt-BR',
        'publisher'   => [
            '@id' => $siteUrl . '/#organization',
        ],
    ];
}

$structuredData = [
    '@context' => 'https://schema.org',
    '@graph'   => $structuredDataGraph,
];
?>
<script type="application/ld+json"><?= json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
