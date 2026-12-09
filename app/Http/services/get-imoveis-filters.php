<?php

header('Content-Type: application/json');

require __DIR__ . '/../../config.php';
require APP_CONTROLLERS . 'ImoveisController.php';
require_once APP_MODELS . 'BannerPublicidade.php';

use App\Controllers\ImoveisController;
use App\Models\BannerPublicidade;

global $_param;

if ($_SERVER['REQUEST_METHOD'] == 'GET') {

    # COLLECT FILTER PARAMETERS
    $tipo_imovel     = isset($_GET['tipo_imovel']) ? $_GET['tipo_imovel'] : '';
    $estado          = isset($_GET['estado']) ? strtolower($_GET['estado']) : '';
    $cidade          = isset($_GET['cidade']) ? clean_string($_GET['cidade']) : '';
    $bairro          = isset($_GET['bairro']) ? clean_string($_GET['bairro']) : '';
    $endereco        = isset($_GET['rua'])    ? clean_string($_GET['rua']) : '';

    $precoMin        = isset($_GET['preco-min']) ? (int) $_GET['preco-min'] : 0;
    $precoMax        = isset($_GET['preco-max']) ? (int) $_GET['preco-max'] : 0;
    $areaMin         = isset($_GET['area-min']) ? (int) $_GET['area-min'] : 0;
    $areaMax         = isset($_GET['area-max']) ? (int) $_GET['area-max'] : 0;
    $quartos         = isset($_GET['quartos']) ? (int) $_GET['quartos'] : 0;
    $banheiros       = isset($_GET['banheiros']) ? (int) $_GET['banheiros'] : 0;
    $garagens        = isset($_GET['garagens']) ? (int) $_GET['garagens'] : 0;
    $caracteristicas = isset($_GET['caracteristicas']) ? $_GET['caracteristicas'] : '';
    $diferenciais    = isset($_GET['diferenciais']) ? $_GET['diferenciais'] : '';
    $estagioObra     = isset($_GET['estagio-obra']) ? $_GET['estagio-obra'] : '';
    $destaque        = isset($_GET['destaque']) ? (int) $_GET['destaque'] : 0;
    $ordem           = isset($_GET['ordem']) ? $_GET['ordem'] : 'relevantes';
    $get_mobile      = filter_var($_GET['mobile'] ?? false, FILTER_VALIDATE_BOOLEAN);

    # VALIDATE AND SET PAGE NUMBER
    $page = max(1, isset($_GET['page']) ? (int) $_GET['page'] : 1);

    # BUILD WHERE CLAUSE
    $where = ["i.status = 1"];

    # TIPO IMOVEIS
    if (!empty($tipo_imovel)) {
        $catArray = preg_split('/[,-]+/', (string) $tipo_imovel, -1, PREG_SPLIT_NO_EMPTY);
        $catArray = array_map(function ($cat) {
            return (int) trim($cat);
        }, $catArray);

        $catConditions = [];
        foreach ($catArray as $catId) {
            if ($catId === 20) {
                $catConditions[] = 'i.cobertura = 1';
            } elseif ($catId > 0) {
                $catConditions[] = "FIND_IN_SET('{$catId}', e.categoria) > 0";
            }
        }

        if (!empty($catConditions)) {
            $where[] = "(" . implode(' OR ', $catConditions) . ")";
        }
    }

    # LOCATION FILTERS
    if (!empty($estado)) {
        $where[] = "e.estado = '" . $db->escape($estado) . "'";
    }
    if (!empty($cidade)) {
        $where[] = "e.busca_cidade = '" . $db->escape($cidade) . "'";
    }
    if (!empty($bairro)) {
        $where[] = "e.busca_bairro LIKE '%" . $db->escape($bairro) . "%'";
    }
    if (!empty($endereco)) {
        $where[] = "e.busca_endereco LIKE '%" . $db->escape($endereco) . "%'";
    }

    # PRICE FILTERS
    if ($precoMin > 0) {
        $where[] = "i.preco >= {$precoMin}";
    }
    if ($precoMax > 0) {
        $where[] = "i.preco <= {$precoMax}";
    }

    # AREA FILTERS
    if ($areaMin > 0) {
        $where[] = "i.carac_metragem >= {$areaMin}";
    }
    if ($areaMax > 0) {
        $where[] = "i.carac_metragem <= {$areaMax}";
    }

    # FEATURES FILTERS
    if (!empty($caracteristicas)) {
        $caracArray = array_map('intval', explode('-', $caracteristicas));
        foreach ($caracArray as $carac) {
            $where[] = "FIND_IN_SET('{$carac}', e.caracteristicas_imovel) > 0";
        }
    }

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

    if ($destaque === 1) {
        $where[] = 'i.destaque = 1';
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

    # ESTAGIO_OBRA FILTER
    if (!empty($estagioObra)) {
        $estagioArray = explode('-', $estagioObra);
        $estagioArray = array_map('intval', $estagioArray);
        $estagioConditions = [];
        foreach ($estagioArray as $estagio) {
            $estagioConditions[] = "e.estagio_obra = {$estagio}";
        }
        $where[] = "(" . implode(' OR ', $estagioConditions) . ")";
    }

    # ORDER BY
    # Ordem "relevantes" (padrão):
    #   1. i.destaque DESC → Destaques primeiro
    #   2. p.ordem_visibilidade DESC → Prioridade pública do plano
    #   3. RAND()          → Aleatório dentro de cada grupo de plano
    #      (evita que os mesmos imóveis apareçam sempre nas mesmas posições)
    switch ($ordem) {
        case 'recentes'     : $order = " i.id DESC"; break;
        case 'menor-preco'  : $order = " i.preco ASC"; break;
        case 'maior-preco'  : $order = " i.preco DESC"; break;
        case 'relevantes'   : default:
            $order = " i.destaque DESC, p.ordem_visibilidade DESC, RAND()";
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
    $ipp = ImoveisController::getItemsPerPage();

    # CALCULATE TOTAL PAGES
    $totalPages = $totalItems > 0 ? ceil($totalItems / $ipp) : 1;

    # ENSURE PAGE IS WITHIN VALID RANGE
    if ($page > $totalPages) {
        $page = $totalPages;
    }

    # CALCULATE OFFSET
    $offset = ($page - 1) * $ipp;

    $hasNextPage = $page < $totalPages;
    $hasPrevPage = $page > 1;

    $qImoveis = [];
    $imagesEmpCache = [];

    if ($totalItems > 0) {

        # QUERY
        $sql = "
            SELECT
                i.id,
                i.id_empreendimento,
                i.titulo,
                i.permalink,
                i.preco,
                i.carac_metragem,
                i.carac_quartos,
                i.carac_banheiros,
                i.carac_garagens,
                i.destaque,
                i.valor_abaixo_mercado,
                i.planta_tipo,
                i.imagem_capa,
                e.categoria,
                e.bairro,
                e.cidade,
                e.estado,
                e.endereco,
                e.numero,
                e.data_lancamento,
                e.titulo AS empreendimento,
                e.para_investidor,
                COALESCE(c.id_plano, ac.id_plano) AS id_plano,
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

        # LIMIT
        $sql .= " LIMIT {$ipp} OFFSET {$offset}";

        $qImoveis = $db->get_results($sql);

        # OTIMIZACAO: PRE-CARREGAR IMAGENS
        if (!empty($qImoveis)) {
            $empreendimentosIds = array_unique(array_column($qImoveis, 'id_empreendimento'));
            $imagesEmpCache = ImoveisController::preloadImagensEmpreendimentos($empreendimentosIds, 5, $qImoveis);
        }
    }

    # SAVE SEARCH HISTORY
    $urlCustom = isset($_GET['url']) ? $_GET['url'] : null;
    // ImoveisController::saveSearchHistory($qImoveis);
    ImoveisController::saveSearchHistory($qImoveis, $urlCustom);

    # SAVE RECENT SEARCH IN COOKIES
    ImoveisController::saveRecentSearch(5);

    # SAVE FILTER PREFERENCES TO COOKIES (for personalization)
    ImoveisController::saveFilterPreferences();
    

    # BUILD HTML
    $html = '';
    $layout = $get_mobile ? 'vertical' : 'horizontal';
    $MOBILE = $get_mobile ? true : false;
    $qBannersPublicidadesImoveis = BannerPublicidade::getPublicidadesImoveis($_GET);

    # BUILD LOCATION TITLE
    $addressComplete = ImoveisController::buildCompleteAddress($qImoveis);
    $titleLocation   = ImoveisController::buildLocationTitle($totalItems, $addressComplete);

    # BUILD PRICE RANGE TEXT
    $priceRangeText = ImoveisController::buildPriceRange();

    # META TITLE E DESCRIPTION DINÂMICOS
    $metaTitle       = ImoveisController::buildMetaTitle($addressComplete);
    $metaDescription = ImoveisController::buildMetaDescription($addressComplete);

    if( !empty($metaTitle) ) $metaTitle .= ' - ' . TITLE_SHORT;     

    # BUILD PAGINATION HTML
    $paginationMetadata = [
        'current_page'  => $page,
        'per_page'      => $ipp,
        'total_items'   => $totalItems,
        'total_pages'   => $totalPages,
        'has_next_page' => $hasNextPage,
        'has_prev_page' => $hasPrevPage,
        'next_page'     => $hasNextPage ? $page + 1 : null,
        'prev_page'     => $hasPrevPage ? $page - 1 : null,
        'from'          => $totalItems > 0 ? $offset + 1 : 0,
        'to'            => $totalItems > 0 ? min($offset + $ipp, $totalItems) : 0,
    ];

    $paginationHtml = ImoveisController::renderPagination($paginationMetadata);

    if ($qImoveis && $totalItems > 0) {
        ob_start();
        renderListaImoveisPublicidades($qImoveis, $qBannersPublicidadesImoveis ?? [], $layout, $imagesEmpCache ?? [], $offset);
        $html = ob_get_clean();

        echo json_encode([
            'status'          => 1,
            'total'           => $totalItems,
            'html'            => $html,
            'pagination'      => $paginationHtml,
            'titleLocation'   => $titleLocation,
            'priceRange'      => $priceRangeText,
            'metaTitle'       => $metaTitle,
            'metaDescription' => $metaDescription
        ]);
    } else {

        $html = '
        <div class="no-results">
            <h3>Nenhum imóvel encontrado</h3>
            <p>Tente ajustar seus filtros de busca para encontrar mais resultados.</p>
        </div>';

        echo json_encode([
            'status'          => 0,
            'html'            => $html,
            'pagination'      => '',
            'titleLocation'   => $titleLocation,
            'priceRange'      => $priceRangeText,
            'metaTitle'       => $metaTitle,
            'metaDescription' => $metaDescription
        ]);
    }
} else {
    header('HTTP/1.1 405 Method Not Allowed');
    echo json_encode(['status' => 0, 'message' => 'Method Not Allowed']);
}