<?php
/**
 * Dados Estruturados JSON-LD — Listagem do Blog
 * 
 * Adiciona um ItemList com BlogPosting para cada post da listagem,
 * ajudando o Google a entender a relação entre a página de listagem e
 * os posts individuais (potencialmente gerando rich results de carrossel).
 * 
 * Schema.org types:
 *   - ItemList
 *   - BlogPosting (para cada post)
 *   - Organization (publisher)
 * 
 * Incluído no <body> da listagem do blog (blog.php).
 * Google processa JSON-LD em qualquer lugar do DOM.
 * 
 * Organization e WebSite já estão no <head> via structured-data-global.php.
 */

if (empty($qBlog) || !is_array($qBlog)) return;

$siteUrl  = rtrim(HTTP, '/');
$itemList = [];

// O primeiro item ($qBlog[0]) é tratado como destaque na view, 
// mas aqui todos entram como item da lista
foreach ($qBlog as $index => $post) {
    $idPost     = (int) ($post->id ?? 0);
    $permalink  = $post->permalink ?? '';
    $titulo     = $post->titulo ?? '';
    $resumo     = $post->resumo ?? '';
    $dataPub    = $post->data ?? '';

    if ($idPost <= 0 || empty($permalink)) continue;

    $urlPost = $siteUrl . '/post/' . $permalink;

    // Busca a imagem de capa do post
    $imagemUrl = '';
    $imgArquivo = get_blog_imagens($idPost, 1);
    if ($imgArquivo) {
        $imagemUrl = rtrim(HTTP_UPLOADS_BLOG, '/') . '/tb-' . $imgArquivo;
    }

    $item = [
        '@type'         => 'BlogPosting',
        '@id'           => $urlPost . '#blogposting',
        'headline'      => $titulo,
        'url'           => $urlPost,
    ];

    if ($dataPub !== '') {
        $item['datePublished'] = $dataPub;
    }

    if (!empty($resumo)) {
        $item['description'] = html_entity_decode(strip_tags($resumo));
    }

    if ($imagemUrl !== '') {
        $item['image'] = $imagemUrl;
    }

    // Publisher (Organization) — referência ao @id global
    $item['publisher'] = [
        '@type' => 'Organization',
        '@id'   => $siteUrl . '/#organization',
        'name'  => EMPRESA,
    ];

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
