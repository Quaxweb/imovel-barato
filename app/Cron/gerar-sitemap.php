<?php
/*
CPANEL (Cron Job) - executar para atualizar o sitemap oficial:

curl -s -o /dev/null "https://diretonaplanta.com.br/app/Cron/gerar-sitemap.php?token=91b2f59780a4aa860fd650c9566166818c001fdd453949d3d8fc9c8a486e2872&mode=json"


O arquivo gerado fica em /sitemap.xml.
*/

if (PHP_SAPI === 'cli') {
    if (empty($_SERVER['DOCUMENT_ROOT'])) {
        $_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__, 3);
    }
    if (empty($_SERVER['HTTP_HOST'])) {
        $_SERVER['HTTP_HOST'] = 'localhost';
    }
    if (empty($_SERVER['REQUEST_URI'])) {
        $_SERVER['REQUEST_URI'] = '/';
    }
}

require_once __DIR__ . '/../config.php';

$isCli = PHP_SAPI === 'cli';
$outputMode = $isCli ? 'text' : strtolower(trim((string) ($_GET['mode'] ?? 'text')));
$mensagens = [];

if (!in_array($outputMode, ['text', 'json'], true)) {
    $outputMode = 'text';
}

if (!$isCli) {
    $providedToken = (string) ($_GET['token'] ?? '');
    $expectedToken = function_exists('cron_sitemap_beta_token') ? cron_sitemap_beta_token() : '';

    if ($expectedToken === '' || $providedToken === '' || !hash_equals($expectedToken, $providedToken)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo '[ERRO] Token inválido.' . PHP_EOL;
        exit;
    }

    header($outputMode === 'json' ? 'Content-Type: application/json; charset=UTF-8' : 'Content-Type: text/plain; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
}

$canonicalBase = 'https://diretonaplanta.com.br';
$arquivoSitemapFinal = ROOT . '/sitemap.xml';
$arquivoSitemapAtual = ROOT . '/sitemap.xml';
$arquivoRelatorio = APP_LOGS . '/cron-sitemap-' . date('Y-m-d') . '.log';

function sitemapBetaMensagem(string $mensagem): void {
    global $mensagens, $outputMode;

    $linha = '[' . date('Y-m-d H:i:s') . '] ' . $mensagem;
    $mensagens[] = $linha;

    if ($outputMode === 'text') {
        echo $linha . PHP_EOL;
    }
}

function sitemapBetaSlug(?string $valor): string {
    return trim((string) $valor, " /\t\r\n");
}

function sitemapBetaLastmod(?string $valor, string $fallback): string {
    $timestamp = $valor ? strtotime($valor) : false;

    return $timestamp ? gmdate('c', $timestamp) : $fallback;
}

function sitemapBetaAdicionar(array &$urls, string $url, ?string $lastmod, string $fallback, string $changefreq, string $priority): void {
    $url = trim($url);

    if ($url === '' || isset($urls[$url])) {
        return;
    }

    $urls[$url] = [
        'lastmod'    => sitemapBetaLastmod($lastmod, $fallback),
        'changefreq' => $changefreq,
        'priority'   => $priority,
    ];
}

function sitemapBetaXmlText(DOMDocument $xml, string $element, string $value): DOMElement {
    $node = $xml->createElement($element);
    $node->appendChild($xml->createTextNode($value));

    return $node;
}

function sitemapBetaCriarXml(array $urls): string {
    if (!class_exists('DOMDocument')) {
        throw new RuntimeException('A extensão DOM do PHP é necessária para gerar o XML.');
    }

    $xml = new DOMDocument('1.0', 'UTF-8');
    $xml->formatOutput = true;
    $urlset = $xml->createElement('urlset');
    $urlset->setAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
    $xml->appendChild($urlset);

    foreach ($urls as $loc => $dados) {
        $urlNode = $xml->createElement('url');
        $urlNode->appendChild(sitemapBetaXmlText($xml, 'loc', $loc));
        $urlNode->appendChild(sitemapBetaXmlText($xml, 'lastmod', $dados['lastmod']));
        $urlNode->appendChild(sitemapBetaXmlText($xml, 'changefreq', $dados['changefreq']));
        $urlNode->appendChild(sitemapBetaXmlText($xml, 'priority', $dados['priority']));
        $urlset->appendChild($urlNode);
    }

    return $xml->saveXML();
}

function sitemapBetaLerLocais(string $arquivo): array {
    if (!is_file($arquivo) || !class_exists('DOMDocument')) {
        return [];
    }

    $xml = new DOMDocument();
    $xml->preserveWhiteSpace = false;

    if (!@$xml->load($arquivo)) {
        return [];
    }

    $locais = [];
    foreach ($xml->getElementsByTagName('loc') as $loc) {
        $valor = trim((string) $loc->nodeValue);
        if ($valor !== '') {
            $locais[$valor] = true;
        }
    }

    return $locais;
}

function sitemapBetaSalvarRelatorio(string $arquivo, array $mensagens): void {
    $diretorio = dirname($arquivo);

    if (!is_dir($diretorio)) {
        @mkdir($diretorio, 0775, true);
    }

    if (is_dir($diretorio) && is_writable($diretorio)) {
        $conteudo = str_repeat('-', 72) . PHP_EOL;
        $conteudo .= implode(PHP_EOL, $mensagens) . PHP_EOL . PHP_EOL;
        @file_put_contents($arquivo, $conteudo, FILE_APPEND);
    }
}

try {
    $fallbackLastmod = gmdate('c');
    $urls = [];
    $rotasPublicas = [
        'index'                    => '',
        'imoveis'                  => 'imoveis-na-planta',
        'imoveis-lancamentos'      => 'imoveis-lancamentos',
        'imoveis-destaques'        => 'imoveis-destaques',
        'cadastro-cliente'         => 'cadastro-cliente',
        'imoveis-visitados'        => 'imoveis-visitados',
        'empreendimentos'          => '',
        'construtoras'             => '',
        'financiamento'            => '',
        'blog'                     => '',
        'anuncie'                  => '',
        'contato'                  => '',
        'busque-no-mapa'           => 'busque-no-mapa',
        'mapa-do-site'             => '',
        'empresa'                  => '',
        'politica-de-privacidade'  => '',
        'termos-de-uso'            => '',
        'politica-de-cookies'      => '',
    ];

    $rotas = $db->get_results("SELECT alias, permalink, atualizado FROM {$tables['PAGINAS']}") ?: [];
    $rotasPorAlias = [];

    foreach ($rotas as $rota) {
        $rotasPorAlias[(string) $rota->alias] = $rota;
    }

    foreach ($rotasPublicas as $alias => $fallbackPermalink) {
        $rota = $rotasPorAlias[$alias] ?? null;
        $permalink = sitemapBetaSlug($rota->permalink ?? '') ?: $fallbackPermalink;

        if (strpos($permalink, '{') !== false) {
            $permalink = $fallbackPermalink;
        }

        if ($permalink === '') {
            sitemapBetaMensagem("[AVISO] Rota ignorada: {$alias}");
            continue;
        }

        $loc = $alias === 'index' ? $canonicalBase . '/' : $canonicalBase . '/' . $permalink;
        $rotasComerciais = ['imoveis', 'imoveis-lancamentos', 'imoveis-destaques', 'empreendimentos'];
        $prioridade = $alias === 'index' ? '1.0000' : (in_array($alias, $rotasComerciais, true) ? '0.8000' : '0.7000');
        sitemapBetaAdicionar($urls, $loc, $rota->atualizado ?? null, $fallbackLastmod, 'weekly', $prioridade);
    }

    $cidadesQuickLinksMapa = $db->get_results(<<<SQL
SELECT e.estado, e.busca_cidade AS cidade_slug, ci.nome AS cidade_nome,
       COUNT(i.id) AS total_imoveis, MAX(i.atualizado) AS atualizado
FROM {$tables['IMOVEIS']} i
INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
LEFT JOIN {$tables['CIDADES']} ci ON ci.id = e.cidade
WHERE i.status = 1
  AND e.busca_cidade IS NOT NULL AND TRIM(e.busca_cidade) <> ''
  AND e.estado IS NOT NULL AND TRIM(e.estado) <> ''
GROUP BY e.estado, e.busca_cidade, ci.nome
ORDER BY total_imoveis DESC, ci.nome ASC
LIMIT 7
SQL
    ) ?: [];

    foreach ($cidadesQuickLinksMapa as $cidade) {
        $estado = strtolower(sitemapBetaSlug($cidade->estado ?? ''));
        $cidadeSlug = sitemapBetaSlug($cidade->cidade_slug ?? '');

        if ($estado === '' || $cidadeSlug === '') {
            continue;
        }

        sitemapBetaAdicionar(
            $urls,
            $canonicalBase . '/busque-no-mapa/' . rawurlencode($estado) . '/' . rawurlencode($cidadeSlug),
            $cidade->atualizado ?? null,
            $fallbackLastmod,
            'daily',
            '0.8000'
        );
    }

    $construtoras = $db->get_results(<<<SQL
SELECT c.id, c.permalink, MAX(COALESCE(e.atualizado, c.atualizado)) AS atualizado
FROM {$tables['CONSTRUTORAS']} c
LEFT JOIN {$tables['EMPREENDIMENTOS']} e ON e.id_construtora = c.id AND e.status = 1
WHERE c.status = 1
  AND c.permalink IS NOT NULL AND c.permalink <> ''
GROUP BY c.id, c.permalink, c.atualizado
ORDER BY c.id ASC
SQL
    ) ?: [];

    foreach ($construtoras as $construtora) {
        $slug = sitemapBetaSlug($construtora->permalink ?? '');
        if ($slug === '') {
            continue;
        }

        $lastmod = $construtora->atualizado ?? null;
        sitemapBetaAdicionar($urls, $canonicalBase . '/construtora-empreendimentos/' . rawurlencode($slug), $lastmod, $fallbackLastmod, 'weekly', '0.7000');
        sitemapBetaAdicionar($urls, $canonicalBase . '/construtora/' . rawurlencode($slug), $lastmod, $fallbackLastmod, 'weekly', '0.6000');
    }

    $construtorasCorretores = $db->get_results(<<<SQL
SELECT cco.id, cco.permalink, MAX(COALESCE(e.atualizado, cco.atualizado)) AS atualizado
FROM {$tables['CORRETORES_CONSTRUTORAS']} cco
INNER JOIN {$tables['ANUNCIANTE_CONTAS']} ac
    ON ac.id = cco.id_conta
   AND ac.status = 1
   AND ac.tipo_conta = 'corretor'
LEFT JOIN {$tables['EMPREENDIMENTOS']} e
    ON e.id_construtora_corretor = cco.id AND e.status = 1
WHERE cco.status = 1
  AND cco.permalink IS NOT NULL AND cco.permalink <> ''
GROUP BY cco.id, cco.permalink, cco.atualizado
ORDER BY cco.id ASC
SQL
    ) ?: [];

    foreach ($construtorasCorretores as $construtora) {
        $slug = sitemapBetaSlug($construtora->permalink ?? '');
        if ($slug === '') {
            continue;
        }

        $lastmod = $construtora->atualizado ?? null;
        sitemapBetaAdicionar($urls, $canonicalBase . '/construtora-empreendimentos/' . rawurlencode($slug), $lastmod, $fallbackLastmod, 'weekly', '0.7000');
        sitemapBetaAdicionar($urls, $canonicalBase . '/construtora/' . rawurlencode($slug), $lastmod, $fallbackLastmod, 'weekly', '0.6000');
    }

    $corretores = $db->get_results(<<<SQL
SELECT ac.id, COALESCE(NULLIF(ac.nome_fantasia, ''), ac.nome) AS nome,
       MAX(COALESCE(e.atualizado, cco.atualizado, ac.atualizado)) AS atualizado
FROM {$tables['ANUNCIANTE_CONTAS']} ac
INNER JOIN {$tables['CORRETORES_CONSTRUTORAS']} cco
    ON cco.id_conta = ac.id AND cco.status = 1
LEFT JOIN {$tables['EMPREENDIMENTOS']} e
    ON e.id_construtora_corretor = cco.id AND e.status = 1
WHERE ac.status = 1 AND ac.tipo_conta = 'corretor'
GROUP BY ac.id, ac.nome_fantasia, ac.nome, ac.atualizado
ORDER BY ac.id ASC
SQL
    ) ?: [];

    foreach ($corretores as $corretor) {
        $slug = clean_string((string) ($corretor->nome ?? ''));
        if ($slug === '') {
            continue;
        }

        sitemapBetaAdicionar(
            $urls,
            $canonicalBase . '/corretor-empreendimentos/' . rawurlencode($slug) . '/' . (int) $corretor->id,
            $corretor->atualizado ?? null,
            $fallbackLastmod,
            'weekly',
            '0.7000'
        );

        sitemapBetaAdicionar(
            $urls,
            $canonicalBase . '/corretor/' . rawurlencode($slug) . '/' . (int) $corretor->id,
            $corretor->atualizado ?? null,
            $fallbackLastmod,
            'weekly',
            '0.6000'
        );
    }

    $empreendimentosCorretores = $db->get_results(<<<SQL
SELECT e.id, e.permalink, ac.id AS corretor_id,
       MAX(COALESCE(e.atualizado, cco.atualizado, ac.atualizado)) AS atualizado,
       COALESCE(NULLIF(ac.nome_fantasia, ''), ac.nome) AS nome_corretor
FROM {$tables['EMPREENDIMENTOS']} e
INNER JOIN {$tables['CORRETORES_CONSTRUTORAS']} cco
    ON cco.status = 1
INNER JOIN {$tables['ANUNCIANTE_CONTAS']} ac
    ON ac.id = cco.id_conta
   AND ac.status = 1
   AND ac.tipo_conta = 'corretor'
WHERE e.status = 1
  AND e.permalink IS NOT NULL AND e.permalink <> ''
  AND (
      e.id_construtora_corretor = cco.id
      OR EXISTS (
          SELECT 1
          FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} acc
          INNER JOIN {$tables['CONSTRUTORAS']} c
              ON c.id = acc.id_construtora
             AND c.status = 1
          WHERE acc.id_conta = ac.id
            AND acc.id_construtora = e.id_construtora
            AND acc.status = 1
      )
  )
GROUP BY e.id, e.permalink, ac.id, ac.nome_fantasia, ac.nome
ORDER BY e.id ASC
SQL
    ) ?: [];

    foreach ($empreendimentosCorretores as $empreendimento) {
        $slugCorretor = clean_string((string) ($empreendimento->nome_corretor ?? ''));
        $slugEmpreendimento = sitemapBetaSlug($empreendimento->permalink ?? '');

        if ($slugCorretor === '' || $slugEmpreendimento === '') {
            continue;
        }

        sitemapBetaAdicionar(
            $urls,
            $canonicalBase . '/corretor-emp-anuncios/' . rawurlencode($slugCorretor) . '/' . (int) $empreendimento->corretor_id . '/' . rawurlencode($slugEmpreendimento),
            $empreendimento->atualizado ?? null,
            $fallbackLastmod,
            'daily',
            '0.8000'
        );
    }

    $empreendimentos = $db->get_results(<<<SQL
SELECT e.id, e.permalink, e.atualizado, c.permalink AS construtora_permalink
FROM {$tables['EMPREENDIMENTOS']} e
INNER JOIN {$tables['CONSTRUTORAS']} c ON c.id = e.id_construtora
WHERE e.status = 1 AND c.status = 1
  AND e.permalink IS NOT NULL AND e.permalink <> ''
  AND c.permalink IS NOT NULL AND c.permalink <> ''
ORDER BY e.id ASC
SQL
    ) ?: [];

    foreach ($empreendimentos as $empreendimento) {
        $slugEmpreendimento = sitemapBetaSlug($empreendimento->permalink ?? '');
        $slugConstrutora = sitemapBetaSlug($empreendimento->construtora_permalink ?? '');

        if ($slugEmpreendimento === '' || $slugConstrutora === '') {
            continue;
        }

        sitemapBetaAdicionar(
            $urls,
            $canonicalBase . '/construtora-emp-anuncios/' . rawurlencode($slugConstrutora) . '/' . rawurlencode($slugEmpreendimento),
            $empreendimento->atualizado ?? null,
            $fallbackLastmod,
            'daily',
            '0.8000'
        );
    }

    $empreendimentosConstrutorasCorretores = $db->get_results(<<<SQL
SELECT e.id, e.permalink, e.atualizado, cco.permalink AS construtora_permalink
FROM {$tables['EMPREENDIMENTOS']} e
INNER JOIN {$tables['CORRETORES_CONSTRUTORAS']} cco
    ON cco.id = e.id_construtora_corretor AND cco.status = 1
INNER JOIN {$tables['ANUNCIANTE_CONTAS']} ac
    ON ac.id = cco.id_conta
   AND ac.status = 1
   AND ac.tipo_conta = 'corretor'
WHERE e.status = 1
  AND e.permalink IS NOT NULL AND e.permalink <> ''
  AND cco.permalink IS NOT NULL AND cco.permalink <> ''
ORDER BY e.id ASC
SQL
    ) ?: [];

    foreach ($empreendimentosConstrutorasCorretores as $empreendimento) {
        $slugEmpreendimento = sitemapBetaSlug($empreendimento->permalink ?? '');
        $slugConstrutora = sitemapBetaSlug($empreendimento->construtora_permalink ?? '');

        if ($slugEmpreendimento === '' || $slugConstrutora === '') {
            continue;
        }

        sitemapBetaAdicionar(
            $urls,
            $canonicalBase . '/construtora-emp-anuncios/' . rawurlencode($slugConstrutora) . '/' . rawurlencode($slugEmpreendimento),
            $empreendimento->atualizado ?? null,
            $fallbackLastmod,
            'daily',
            '0.8000'
        );
    }

    $imoveis = $db->get_results(<<<SQL
SELECT i.id, i.permalink, i.atualizado
FROM {$tables['IMOVEIS']} i
WHERE i.status = 1
  AND i.permalink IS NOT NULL AND i.permalink <> ''
ORDER BY i.id ASC
SQL
    ) ?: [];

    foreach ($imoveis as $imovel) {
        $slug = sitemapBetaSlug($imovel->permalink ?? '');
        if ($slug === '') {
            continue;
        }

        sitemapBetaAdicionar($urls, $canonicalBase . '/imovel/' . rawurlencode($slug) . '/' . (int) $imovel->id, $imovel->atualizado ?? null, $fallbackLastmod, 'daily', '0.8000');
    }

    $posts = $db->get_results(<<<SQL
SELECT id, permalink, atualizado, data
FROM {$tables['BLOG']}
WHERE status = 1 AND data <= CURDATE()
  AND permalink IS NOT NULL AND permalink <> ''
ORDER BY id ASC
SQL
    ) ?: [];

    foreach ($posts as $post) {
        $slug = sitemapBetaSlug($post->permalink ?? '');
        if ($slug === '') {
            continue;
        }

        sitemapBetaAdicionar($urls, $canonicalBase . '/post/' . rawurlencode($slug), $post->atualizado ?? $post->data ?? null, $fallbackLastmod, 'weekly', '0.7000');
    }

    $categoriasBlog = $db->get_results(<<<SQL
SELECT c.id, c.permalink, MAX(b.atualizado) AS atualizado
FROM {$tables['BLOG_CATEGORIAS']} c
INNER JOIN {$tables['BLOG']} b ON FIND_IN_SET(c.id, REPLACE(b.categorias, '-', ',')) > 0
WHERE b.status = 1 AND b.data <= CURDATE()
  AND c.permalink IS NOT NULL AND c.permalink <> ''
GROUP BY c.id, c.permalink
ORDER BY c.id ASC
SQL
    ) ?: [];

    foreach ($categoriasBlog as $categoriaBlog) {
        $slug = sitemapBetaSlug($categoriaBlog->permalink ?? '');
        if ($slug === '') {
            continue;
        }

        sitemapBetaAdicionar($urls, $canonicalBase . '/blog/' . rawurlencode($slug), $categoriaBlog->atualizado ?? null, $fallbackLastmod, 'weekly', '0.6000');
    }

    $estados = $db->get_results(<<<SQL
SELECT e.estado, MAX(i.atualizado) AS atualizado
FROM {$tables['IMOVEIS']} i
INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
WHERE i.status = 1
  AND e.estado IS NOT NULL AND e.estado <> ''
GROUP BY e.estado
ORDER BY e.estado
SQL
    ) ?: [];

    foreach ($estados as $estadoRow) {
        $estado = strtolower(sitemapBetaSlug($estadoRow->estado ?? ''));
        if ($estado === '') {
            continue;
        }

        sitemapBetaAdicionar($urls, $canonicalBase . '/imoveis-na-planta/' . rawurlencode($estado), $estadoRow->atualizado ?? null, $fallbackLastmod, 'weekly', '0.8000');
    }

    $localizacoes = $db->get_results(<<<SQL
SELECT e.estado, e.busca_cidade, e.busca_bairro, MAX(i.atualizado) AS atualizado
FROM {$tables['IMOVEIS']} i
INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
WHERE i.status = 1
  AND e.estado IS NOT NULL AND e.estado <> ''
  AND e.busca_cidade IS NOT NULL AND e.busca_cidade <> ''
GROUP BY e.estado, e.busca_cidade, e.busca_bairro
ORDER BY e.estado, e.busca_cidade, e.busca_bairro
SQL
    ) ?: [];

    $cidadesAdicionadas = [];
    $bairrosAdicionados = [];

    foreach ($localizacoes as $localizacao) {
        $estado = strtolower(sitemapBetaSlug($localizacao->estado ?? ''));
        $cidade = sitemapBetaSlug($localizacao->busca_cidade ?? '');
        $buscaBairro = sitemapBetaSlug($localizacao->busca_bairro ?? '');

        if ($estado === '' || $cidade === '') {
            continue;
        }

        $chaveCidade = $estado . '/' . $cidade;
        if (!isset($cidadesAdicionadas[$chaveCidade])) {
            sitemapBetaAdicionar($urls, $canonicalBase . '/imoveis-na-planta/' . $estado . '/' . rawurlencode($cidade), $localizacao->atualizado ?? null, $fallbackLastmod, 'daily', '0.8000');
            $cidadesAdicionadas[$chaveCidade] = true;
        }

        $partesBairro = explode('_', $buscaBairro);
        $bairro = count($partesBairro) >= 3 ? $partesBairro[count($partesBairro) - 2] : '';
        $chaveBairro = $chaveCidade . '/' . $bairro;

        if ($bairro !== '' && !isset($bairrosAdicionados[$chaveBairro])) {
            sitemapBetaAdicionar($urls, $canonicalBase . '/imoveis-na-planta/' . $estado . '/' . rawurlencode($cidade) . '/' . rawurlencode($bairro), $localizacao->atualizado ?? null, $fallbackLastmod, 'weekly', '0.7000');
            $bairrosAdicionados[$chaveBairro] = true;
        }
    }

    uksort($urls, 'strnatcasecmp');
    $xml = sitemapBetaCriarXml($urls);
    $atuais = sitemapBetaLerLocais($arquivoSitemapAtual);

    if (@file_put_contents($arquivoSitemapFinal, $xml, LOCK_EX) === false) {
        throw new RuntimeException('Não foi possível gravar ' . $arquivoSitemapFinal);
    }

    $novos = array_fill_keys(array_keys($urls), true);
    $faltantes = array_keys(array_diff_key($atuais, $novos));
    $adicionais = array_keys(array_diff_key($novos, $atuais));
    $mantidas = count(array_intersect_key($atuais, $novos));
    $ambiente = LOCALHOST ? 'local' : 'producao';

    sitemapBetaMensagem('Sitemap oficial gerado: ' . $arquivoSitemapFinal);
    sitemapBetaMensagem('Base usada: ' . $ambiente . (LOCALHOST ? ' (pode estar diferente da base online)' : ''));
    sitemapBetaMensagem('URLs no sitemap atual: ' . count($atuais));
    sitemapBetaMensagem('URLs no sitemap oficial: ' . count($novos));
    sitemapBetaMensagem('URLs mantidas: ' . $mantidas);
    sitemapBetaMensagem('URLs ausentes no beta: ' . count($faltantes));
    sitemapBetaMensagem('URLs novas no beta: ' . count($adicionais));

    if ($faltantes) {
        sitemapBetaMensagem('Primeiras ausentes: ' . implode(' | ', array_slice($faltantes, 0, 10)));
    }

    if ($adicionais) {
        sitemapBetaMensagem('Primeiras novas: ' . implode(' | ', array_slice($adicionais, 0, 10)));
    }

    sitemapBetaSalvarRelatorio($arquivoRelatorio, $mensagens);

    if ($outputMode === 'json') {
        echo json_encode([
            'ok'               => true,
            'ambiente'         => $ambiente,
            'observacao'       => LOCALHOST ? 'A base local pode estar diferente da base que gerou o sitemap atual.' : null,
            'arquivo'          => $arquivoSitemapFinal,
            'total_atual'      => count($atuais),
            'total_beta'       => count($novos),
            'mantidas'         => $mantidas,
            'ausentes_no_beta' => count($faltantes),
            'novas_no_beta'    => count($adicionais),
            'relatorio'        => $arquivoRelatorio,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (Throwable $e) {
    sitemapBetaMensagem('[ERRO] ' . $e->getMessage());
    sitemapBetaSalvarRelatorio($arquivoRelatorio, $mensagens);

    if (!$isCli) {
        http_response_code(500);
    }
}