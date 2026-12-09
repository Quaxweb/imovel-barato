<?php
/**
 * Dados Estruturados JSON-LD — Página de Detalhe do Post (Blog)
 * 
 * Schema.org types:
 *   - Article (post do blog com autor, imagem, publisher)
 *   - BreadcrumbList (caminho de navegação)
 * 
 * Incluído no <body> da view post.php.
 * Organization e WebSite já estão no <head> via structured-data-global.php.
 */

// ═══════════════════════════════════════════
// VALIDAÇÃO DOS DADOS OBRIGATÓRIOS
// ═══════════════════════════════════════════
if (empty($qBlog) || empty($qBlog->id)) return;

$siteUrl   = rtrim(HTTP, '/');
$postUrl   = $siteUrl . '/post/' . $qBlog->permalink;

// ─── Título ───
$tituloPost = $qBlog->titulo ?? '';

// ─── Descrição ───
$descricaoPost = !empty($qBlog->resumo) 
    ? html_entity_decode(strip_tags($qBlog->resumo)) 
    : html_entity_decode(strip_tags($qBlog->conteudo ?? ''));

// Limita descrição para ~300 caracteres
if (mb_strlen($descricaoPost) > 300) {
    $descricaoPost = mb_substr($descricaoPost, 0, 300) . '...';
}

// ─── Imagem principal (capa) ───
$imagemPrincipal = '';
if (!empty($qImgCapa) && !empty($qImgCapa->arquivo)) {
    $imagemPrincipal = rtrim(HTTP_UPLOADS_BLOG, '/') . '/lg-' . ltrim($qImgCapa->arquivo, '/\\');
}
if ($imagemPrincipal === '') {
    $imagemPrincipal = $siteUrl . '/assets/img/image-share.jpg';
}

// ─── Data de publicação ───
$dataPublicacao = (string) ($qBlog->data ?? '');

// ─── Categoria (primeira categoria do post) ───
global $db, $tables;
$catIds        = !empty($qBlog->categorias) ? explode('-', $qBlog->categorias) : [];
$nomeCategoria = '';
$catPermalink  = '';
if (!empty($catIds[0])) {
    $nomeCategoria = get_categorias_blog_values($catIds[0]);
    $catRow = $db->get_row("SELECT permalink FROM {$tables['BLOG_CATEGORIAS']} WHERE id='" . antiSQL($catIds[0]) . "'");
    $catPermalink = $catRow->permalink ?? '';
}

// ─── Imagens adicionais (galeria, até 10) ───
$imagensAdicionais = [];
if (!empty($qImagens) && is_array($qImagens)) {
    $count = 0;
    foreach ($qImagens as $img) {
        if ($count >= 10) break;
        $imgFile = (string) ($img->arquivo ?? '');
        if ($imgFile !== '') {
            $imagensAdicionais[] = rtrim(HTTP_UPLOADS_BLOG, '/') . '/lg-' . ltrim($imgFile, '/\\');
            $count++;
        }
    }
}
$article = [
    '@type'              => 'BlogPosting',
    '@id'                => $postUrl . '/#blogposting',
    'headline'           => $tituloPost,
    'description'        => $descricaoPost,
    'url'                => $postUrl,
    'image'              => $imagemPrincipal,
    'inLanguage'         => 'pt-BR',
    'isAccessibleForFree' => true,
    'author'             => [
        '@type' => 'Organization',
        '@id'   => $siteUrl . '/#organization',
        'name'  => EMPRESA,
    ],
    'publisher'          => [
        '@type' => 'Organization',
        '@id'   => $siteUrl . '/#organization',
        'name'  => EMPRESA,
        'logo'  => [
            '@type' => 'ImageObject',
            'url'   => $siteUrl . '/assets/img/logo-direto-na-planta.svg',
        ],
    ],
];

if ($dataPublicacao !== '') {
    $article['datePublished'] = $dataPublicacao;
}
if ($nomeCategoria !== '') {
    $article['articleSection'] = $nomeCategoria;
}
if (!empty($imagensAdicionais)) {
    $article['associatedMedia'] = array_map(
        static function ($imgUrl, $idx) use ($tituloPost) {
            return [
                '@type'  => 'ImageObject',
                'url'    => $imgUrl,
                'caption' => $tituloPost . ' - Imagem ' . ($idx + 1),
            ];
        },
        $imagensAdicionais,
        array_keys($imagensAdicionais)
    );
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
        'name'     => 'Blog',
        'item'     => $siteUrl . '/blog',
    ],
];

if ($nomeCategoria !== '' && $catPermalink !== '') {
    $breadcrumbItems[] = [
        '@type'    => 'ListItem',
        'position' => 3,
        'name'     => $nomeCategoria,
        'item'     => route('blog-categoria', ['categoria' => $catPermalink]),
    ];
}

$structuredData = [
    '@context' => 'https://schema.org',
    '@graph'   => [
        $article,
        [
            '@type'           => 'BreadcrumbList',
            'itemListElement' => $breadcrumbItems,
        ],
    ],
];
?>
<script type="application/ld+json"><?= json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
