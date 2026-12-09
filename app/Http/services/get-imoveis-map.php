<?php

header('Content-Type: application/json');

require __DIR__ . '/../../config.php';
require APP_CONTROLLERS . 'ImoveisController.php';

use App\Controllers\ImoveisController;

global $_param;




if ($_SERVER['REQUEST_METHOD'] == 'GET')
{
    # COLLECT FILTER PARAMETERS
    $tipo_imovel     = isset($_GET['tipo_imovel']) ? $_GET['tipo_imovel'] : '';
    $estado          = isset($_GET['estado'])    ? strtolower($_GET['estado']) : '';
    $cidade          = isset($_GET['cidade'])    ? clean_string($_GET['cidade']) : '';
    $bairro          = isset($_GET['bairro'])    ? clean_string($_GET['bairro']) : '';
    $endereco        = isset($_GET['q'])         ? clean_string($_GET['q']) : '';

    $precoMin        = isset($_GET['preco-min']) ? (int)$_GET['preco-min'] : 0;
    $precoMax        = isset($_GET['preco-max']) ? (int)$_GET['preco-max'] : 0;
    $areaMin         = isset($_GET['area-min'])  ? (int)$_GET['area-min'] : 0;
    $areaMax         = isset($_GET['area-max'])  ? (int)$_GET['area-max'] : 0;
    $quartos         = isset($_GET['quartos'])   ? (int)$_GET['quartos'] : 0;
    $banheiros       = isset($_GET['banheiros']) ? (int)$_GET['banheiros'] : 0;
    $garagens        = isset($_GET['garagens'])  ? (int)$_GET['garagens'] : 0;
    $caracteristicas = isset($_GET['caracteristicas']) ? $_GET['caracteristicas'] : '';
    $diferenciais    = isset($_GET['diferenciais']) ? $_GET['diferenciais'] : '';
    $estagioObra     = isset($_GET['estagio-obra']) ? $_GET['estagio-obra'] : '';
    $ordem           = isset($_GET['ordem'])     ? $_GET['ordem'] : 'relevantes';
    $idConstrutora   = isset($_GET['id_construtora']) ? (int)$_GET['id_construtora'] : 0;
    $tipoConstrutora = isset($_GET['tipo_construtora']) ? (int)$_GET['tipo_construtora'] : 0;
    $idContaCorretor = isset($_GET['id_conta_corretor']) ? (int) $_GET['id_conta_corretor'] : 0;

    # MAP BOUNDS (for filtering by visible area)
    $north = isset($_GET['north']) ? (float)$_GET['north'] : null;
    $south = isset($_GET['south']) ? (float)$_GET['south'] : null;
    $east  = isset($_GET['east'])  ? (float)$_GET['east']  : null;
    $west  = isset($_GET['west'])  ? (float)$_GET['west']  : null;


    # VALIDATE AND SET PAGE NUMBER
    $page = max(1, isset($_GET['page']) ? (int)$_GET['page'] : 1);
    $includeMarkers = !isset($_GET['include_markers']) || $_GET['include_markers'] !== '0';


    # BUILD WHERE CLAUSE
    $where = ["i.status = 1"];

    # FILTER BY MAP BOUNDS (if provided)
    if ($north !== null && $south !== null && $east !== null && $west !== null) {
        $where[] = "e.latitude BETWEEN {$south} AND {$north}";
        $where[] = "e.longitude BETWEEN {$west} AND {$east}";
        $where[] = "e.latitude IS NOT NULL AND e.longitude IS NOT NULL";
    }

    # CONSTRUTORA FILTER
    if ($idConstrutora > 0) {
        $campoConstrutora = $tipoConstrutora === 1
            ? 'e.id_construtora_corretor'
            : 'e.id_construtora';
        $where[] = "{$campoConstrutora} = {$idConstrutora}";
    }

    if ($idContaCorretor > 0) {
        $where[] = "EXISTS (
            SELECT 1
            FROM {$tables['ANUNCIANTE_CONTAS']} AS conta_corretor
            WHERE conta_corretor.id = {$idContaCorretor}
              AND conta_corretor.status = 1
              AND conta_corretor.tipo_conta = 'corretor'
        )";
        $where[] = "(
            EXISTS (
                SELECT 1
                FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                INNER JOIN {$tables['CONSTRUTORAS']} AS conta_c
                    ON conta_c.id = acc.id_construtora
                   AND conta_c.status = 1
                WHERE acc.id_conta = {$idContaCorretor}
                  AND acc.id_construtora = e.id_construtora
                  AND acc.status = 1
            )
            OR EXISTS (
                SELECT 1
                FROM {$tables['CORRETORES_CONSTRUTORAS']} AS conta_cco
                WHERE conta_cco.id = e.id_construtora_corretor
                  AND conta_cco.id_conta = {$idContaCorretor}
                  AND conta_cco.status = 1
            )
        )";
    }

    # TIPO IMOVEIS
    if (!empty($tipo_imovel)) {
        // Handle both string (dash-separated) and array formats
        if (is_array($tipo_imovel)) {
            $catArray = $tipo_imovel; // Already an array from PHP
        } else {
            $catArray = preg_split('/[,-]+/', (string) $tipo_imovel, -1, PREG_SPLIT_NO_EMPTY); // String format
        }
        
        $catArray = array_map(function($cat) {
            return (int)trim($cat);
        }, $catArray);

        $catConditions = [];
        foreach ($catArray as $catId) {
            if ($catId > 0) { // Ensure valid ID
                if ($catId === 20) {
                    $catConditions[] = 'i.cobertura = 1';
                } else {
                    $catConditions[] = "FIND_IN_SET('{$catId}', e.categoria) > 0";
                }
            }
        }
        
        if (!empty($catConditions)) {
            $where[] = "(" . implode(' OR ', $catConditions) . ")";
        }
    }

    # LOCATION FILTERS
    if (!empty($estado))    $where[] = "e.estado = '" . $db->escape($estado) . "'";
    if (!empty($cidade))    $where[] = "e.busca_cidade = '" . $db->escape($cidade) . "'";
    if (!empty($bairro))    $where[] = "e.busca_bairro LIKE '%" . $db->escape($bairro) . "%'";
    if (!empty($endereco))  $where[] = "e.busca_endereco LIKE '%" . $db->escape($endereco) . "%'";

    # PRICE FILTERS
    if ($precoMin > 0) $where[] = "i.preco >= {$precoMin}";
    if ($precoMax > 0) $where[] = "i.preco <= {$precoMax}";

    # AREA FILTERS
    if ($areaMin > 0) $where[] = "i.carac_metragem >= {$areaMin}";
    if ($areaMax > 0) $where[] = "i.carac_metragem <= {$areaMax}";


    # FEATURES FILTERS
    if( !empty($caracteristicas) ) {
        // Handle both string (dash-separated) and array formats
        if (is_array($caracteristicas)) {
            $caracArray = $caracteristicas; // Already an array from PHP
        } else {
            $caracArray = explode('-', $caracteristicas); // String format
        }
        
        $caracArray = array_map('intval', $caracArray);
        
        foreach ($caracArray as $carac) {
            if ($carac > 0) { // Ensure valid ID
                $where[] = "FIND_IN_SET('{$carac}', e.caracteristicas_imovel) > 0";
            }
        }
    }

    # DIFFERENTIALS FILTERS
    if (!empty($diferenciais)) {
        $diferenciaisArray = preg_split('/[-,]+/', (string) $diferenciais, -1, PREG_SPLIT_NO_EMPTY);
        $diferenciaisConditions = [];
        $lancamentoDias = (int) ($_param['imovel-lancamento-dias'] ?? 180);

        foreach ($diferenciaisArray as $diferencial) {
            $diferencial = trim((string) $diferencial);

            if ($diferencial === 'para_investidor') {
                $diferenciaisConditions[] = 'e.para_investidor = 1';
            }

            if ($diferencial === 'destaques') {
                $diferenciaisConditions[] = 'i.destaque = 1';
            }

            if ($diferencial === 'valor_abaixo_mercado') {
                $diferenciaisConditions[] = 'i.valor_abaixo_mercado = 1';
            }

            if ($diferencial === 'lancamentos') {
                $diferenciaisConditions[] = "e.data_lancamento IS NOT NULL AND e.data_lancamento <> '' AND DATEDIFF(CURDATE(), e.data_lancamento) <= {$lancamentoDias}";
            }
        }

        if (!empty($diferenciaisConditions)) {
            $where[] = '(' . implode(' OR ', $diferenciaisConditions) . ')';
        }
    }

    # ESTAGIO OBRA FILTER
    if (!empty($estagioObra)) {
        $estagioArray = preg_split('/[-,]+/', (string) $estagioObra, -1, PREG_SPLIT_NO_EMPTY);
        $estagioArray = array_map('intval', $estagioArray);
        $estagioConditions = [];

        foreach ($estagioArray as $estagio) {
            if ($estagio > 0) {
                $estagioConditions[] = "e.estagio_obra = {$estagio}";
            }
        }

        if (!empty($estagioConditions)) {
            $where[] = '(' . implode(' OR ', $estagioConditions) . ')';
        }
    }

    if ($quartos > 0) {
        if ($quartos >= 4) {
            $where[] = "i.carac_quartos >= {$quartos}";
        } else {
            $where[] = "i.carac_quartos = {$quartos}";
        }
    }

    if ($garagens > 0) {
        if ($garagens >= 4) {
            $where[] = "i.carac_garagens >= {$garagens}";
        } else {
            $where[] = "i.carac_garagens = {$garagens}";
        }
    }

    if ($banheiros > 0) {
        if ($banheiros >= 4) {
            $where[] = "i.carac_banheiros >= {$banheiros}";
        } else {
            $where[] = "i.carac_banheiros = {$banheiros}";
        }
    }


    # ORDER BY
    switch ($ordem) {
        case 'recentes'     : $order = " i.id DESC"; break;
        case 'menor-preco'  : $order = " i.preco ASC"; break;
        case 'maior-preco'  : $order = " i.preco DESC"; break;
        case 'relevantes'   : default:
            $order = " i.destaque DESC, p.ordem_visibilidade DESC, i.id DESC";
            break;
    }



    # FINAL WHERE CLAUSE
    $whereClause = implode(' AND ', $where);


    



    # COUNT TOTAL RESULTS
    $countSql = "
        SELECT COUNT(*) AS total
        FROM {$tables['IMOVEIS']} i
        LEFT JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
        WHERE {$whereClause}
    ";

    $totalItems = $db->get_var($countSql);



    # SET PAGINATION
    $ipp = 12;
    $mapMarkersLimit = 1000;

    # CALCULATE TOTAL PAGES
    $totalPages  = $totalItems > 0 ? ceil($totalItems / $ipp) : 1;

    # ENSURE PAGE IS WITHIN VALID RANGE
    if ($page > $totalPages) $page = $totalPages;

    # CALCULATE OFFSET
    $offset = ($page - 1) * $ipp;

    $hasNextPage = $page < $totalPages;

    $qImoveis = [];
    $qMarkers = [];
    $imagesEmpCache = [];

    if( $totalItems > 0 ) {

        # QUERY BASE - Usada na listagem paginada e nos marcadores do mapa
        $sql = "
            SELECT 
                i.id,
                i.id_empreendimento,
                i.titulo,
                i.imagem_capa,
                i.planta_tipo,
                i.destaque,
                i.valor_abaixo_mercado,
                i.permalink,
                i.preco,
                i.carac_metragem,
                i.carac_quartos,
                i.carac_banheiros,
                i.carac_garagens,
                e.categoria,
                e.bairro,
                e.cidade,
                e.estado,
                e.endereco,
                e.numero,
                e.latitude,
                e.longitude,
                e.data_lancamento,
                e.titulo AS empreendimento,
                e.para_investidor,
                p.ordem_visibilidade,
                COALESCE(cco.nome, c.nome_fantasia) AS construtora_nome
            FROM {$tables['IMOVEIS']} i
            LEFT JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
            LEFT JOIN {$tables['CONSTRUTORAS']} c ON c.id = e.id_construtora
            LEFT JOIN {$tables['CORRETORES_CONSTRUTORAS']} cco ON cco.id = e.id_construtora_corretor
            LEFT JOIN {$tables['ANUNCIANTE_CONTAS']} ac ON ac.id = cco.id_conta
            LEFT JOIN {$tables['PLANOS_ANUNCIOS']} p ON p.id = COALESCE(c.id_plano, ac.id_plano)
            WHERE {$whereClause}
            ORDER BY {$order}
        ";

        $sqlListagem = $sql . " LIMIT {$ipp} OFFSET {$offset}";
        $qImoveis = $db->get_results($sqlListagem);

        if ($includeMarkers) {
            $qMarkers = $totalItems <= $ipp && $page === 1
                ? $qImoveis
                : $db->get_results($sql . " LIMIT {$mapMarkersLimit} OFFSET 0");
        }

        $imoveisParaImagens = !empty($qMarkers) ? $qMarkers : $qImoveis;
        if (!empty($imoveisParaImagens)) {
            $empreendimentosIds = array_unique(array_column($imoveisParaImagens, 'id_empreendimento'));
            $imagesEmpCache = ImoveisController::preloadImagensEmpreendimentos($empreendimentosIds, 5, $imoveisParaImagens);
        }

    }
    

    # SAVE SEARCH HISTORY
    $urlCustom = isset($_GET['url']) ? $_GET['url'] : null;
    // DESABILITADO PARA EVITAR EXCESSO DE HISTÓRICO DE BUSCAS, REATIVAR SE NECESSÁRIO
    //ImoveisController::saveSearchHistory($qImoveis, $urlCustom);

    # SAVE RECENT SEARCH IN COOKIES
    ImoveisController::saveRecentSearch(5);








    # BUILD HTML
    $html = '';

    # BUILD LOCATION TITLE
    $titleLocation = ImoveisController::buildLocationTitle($totalItems, ImoveisController::buildCompleteAddress($qImoveis)) . ' na área do mapa';

    # BUILD PRICE RANGE TEXT
    $priceRangeText = ImoveisController::buildPriceRange();


    # METADADOS DO CARREGAMENTO INCREMENTAL
    $paginationMetadata = [
        'current_page'   => $page,
        'per_page'       => $ipp,
        'total_items'    => $totalItems,
        'total_pages'    => $totalPages,
        'has_next_page'  => $hasNextPage,
        'next_page'      => $hasNextPage ? $page + 1 : null,
        'from'           => $totalItems > 0 ? $offset + 1 : 0,
        'to'             => $totalItems > 0 ? min($offset + $ipp, $totalItems) : 0,
    ];

    # PREPARE MAP MARKERS DATA
    $markers = [];

    if ($qImoveis && $totalItems > 0) {
        
        foreach ($qImoveis as $rs) {
            # Build card HTML
            $layout = 'vertical';

            // Capture output buffer
            ob_start();
            include SECTIONS . '/card-imovel.php';
            $html .= ob_get_clean();
        }

        foreach ($qMarkers as $rs) {
            if (empty($rs->latitude) || empty($rs->longitude)) {
                continue;
            }

            $imgCapa = null;
            $cacheKeyImovel = 'imovel_' . (int) ($rs->id ?? 0);

            if (isset($imagesEmpCache[$cacheKeyImovel]) && !empty($imagesEmpCache[$cacheKeyImovel])) {
                $imgCapa = $imagesEmpCache[$cacheKeyImovel][0]->arquivo ?? null;
            } elseif (isset($imagesEmpCache[$rs->id_empreendimento]) && !empty($imagesEmpCache[$rs->id_empreendimento])) {
                $imgCapa = $imagesEmpCache[$rs->id_empreendimento][0]->arquivo ?? null;
            } else {
                $imgCapa = getImovelImagens($rs->id_empreendimento, 1, (int) $rs->id);
            }

            $markers[] = [
                'id'             => $rs->id,
                'lat'            => (float)$rs->latitude,
                'lng'            => (float)$rs->longitude,
                'titulo'         => $rs->titulo,
                'empreendimento' => $rs->empreendimento ?? '',
                'preco'          => moeda($rs->preco),
                'categoria'      => getImovelCategoria($rs->categoria),
                'endereco'       => $rs->endereco . ', ' . $rs->numero . ' - ' . $rs->bairro . ' - ' . get_cidade_nome($rs->cidade),
                'url'            => route('imovel', ['permalink' => $rs->permalink, 'id_imovel' => $rs->id]),
                'img'            => $imgCapa ? HTTP_UPLOADS_IMOVEIS . 'tb-' . $imgCapa : null,
                'favorited'      => isClienteImovelFavorito((int) $rs->id),
            ];
        }

        echo json_encode([
            'status'        => 1,
            'total'         => $totalItems,
            'html'          => $html,
            'paginationData'=> $paginationMetadata,
            'titleLocation' => $titleLocation,
            'priceRange'    => $priceRangeText,
            'markers'       => $markers,
        ]);

    } else {
        
        $html = '
        <div class="column is-12 no-results animation_bottom animated">
            <h3>Nenhum imóvel encontrado</h3>
            <p>Tente ajustar seus filtros de busca ou mova o mapa para encontrar mais resultados.</p>
        </div>';

        echo json_encode([
            'status'        => 0,
            'total'         => $totalItems,
            'html'          => $html,
            'paginationData'=> $paginationMetadata,
            'titleLocation' => $titleLocation,
            'priceRange'    => $priceRangeText,
            'markers'       => [],
        ]);
    }

} else {
    header('HTTP/1.1 405 Method Not Allowed');
    echo json_encode(['status' => 0, 'message' => 'Method Not Allowed']);
}