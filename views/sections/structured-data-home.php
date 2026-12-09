<?php
/**
 * Dados Estruturados JSON-LD — Home Page
 * 
 * Schema.org types:
 *   - ItemList (imóveis em destaque)
 * 
 * Organization e WebSite estão em structured-data-global.php (incluído no header).
 */

if (empty($qImoveis)) return;

$siteUrl = rtrim(HTTP, '/');
$itemList = [];

foreach ($qImoveis as $index => $rs) {
  $imovelUrl = route('imovel', ['permalink' => $rs->permalink, 'id_imovel' => $rs->id]);
  $imovelNome = (string) ($rs->titulo ?? '');
  $imageUrl = '';

  // Imagem de capa
  if (!empty($rs->imagem_capa)) {
    $capaRaw = trim((string) $rs->imagem_capa);
    $imgName = '';
    if (isset($imagesEmpCache)) {
      $cacheKey = 'imovel_' . (int) ($rs->id ?? 0);
      $imgs = $imagesEmpCache[$cacheKey] ?? $imagesEmpCache[$rs->id_empreendimento] ?? [];
      if ($imgs) {
        // Procura pela capa ou usa a primeira
        $found = false;
        foreach ($imgs as $img) {
          if (ctype_digit($capaRaw) && (int) ($img->id ?? 0) === (int) $capaRaw) {
            $imgName = $img->arquivo ?? '';
            $found = true;
            break;
          } elseif ($capaRaw !== '' && trim((string) ($img->arquivo ?? '')) === $capaRaw) {
            $imgName = $img->arquivo ?? '';
            $found = true;
            break;
          }
        }
        if (!$found && !empty($imgs[0]->arquivo)) {
          $imgName = $imgs[0]->arquivo;
        }
      }
    }
    if ($imgName) {
      $imageUrl = HTTP_UPLOADS_IMOVEIS . $imgName;
    }
  }

  // Fallback: usa path direto da capa
  if (!$imageUrl && !empty($rs->imagem_capa)) {
    $imageUrl = $siteUrl . '/uploads/imoveis/' . $rs->imagem_capa;
  }

  $preco = !empty($rs->preco) ? (float) $rs->preco : 0;
  $bairro = (string) ($rs->bairro ?? '');
  $cidade = (string) (get_cidade_nome($rs->cidade ?? '') ?? '');
  $estado = strtoupper((string) ($rs->estado ?? ''));
  $metragem = !empty($rs->carac_metragem) ? (float) $rs->carac_metragem : null;
  $descricaoParts = [$imovelNome];

  if ($bairro !== '') $descricaoParts[] = 'no bairro ' . $bairro;
  if ($cidade !== '') $descricaoParts[] = $cidade;
  if ($estado !== '') $descricaoParts[] = '- ' . $estado;
  if ($metragem) $descricaoParts[] = 'com ' . $metragem . 'm²';

  $item = [
    '@type'       => 'RealEstateListing',
    'name'        => $imovelNome,
    'url'         => $imovelUrl,
    'identifier'  => (string) ((int) $rs->id),
    'description' => implode(' ', $descricaoParts),
  ];

  if ($imageUrl !== '') {
    $item['image'] = $imageUrl;
  }
  if ($preco > 0) {
    $item['offers'] = [
      '@type'         => 'Offer',
      'price'         => $preco,
      'priceCurrency' => 'BRL',
      'availability'  => 'https://schema.org/InStock',
    ];
    if (!empty($rs->construtora_nome)) {
      $item['offers']['seller'] = [
        '@type' => 'Organization',
        'name'  => (string) $rs->construtora_nome,
      ];
    }
  }

  $itemList[] = [
    '@type'    => 'ListItem',
    'position' => $index + 1,
    'item'     => $item,
  ];
}

$structuredData = [
  '@context'      => 'https://schema.org',
  '@type'         => 'ItemList',
  'name'          => 'Imóveis em destaque',
  'description'   => 'Empreendimentos com maior visibilidade no portal',
  'numberOfItems' => count($itemList),
  'itemListElement' => $itemList,
];
?>
<script type="application/ld+json"><?= json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
