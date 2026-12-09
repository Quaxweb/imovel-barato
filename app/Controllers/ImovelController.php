<?php

namespace App\Controllers;

require_once APP_MODELS . 'Imovel.php';
require_once APP_MODELS . 'Construtora.php';
require_once APP_MODELS . 'BannerPublicidade.php';

use App\Models\BaseModel;
use App\Models\Imovel;
use App\Models\Construtora;
use App\Models\BannerPublicidade;


class ImovelController {
    
    public static function index($viewFile) {
        global $tables, $_SEO, $qConfig;

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $qImovel = [];
        $csrfImovelEvento = $_SESSION['csrf_imovel_evento'] ?? '';

        if ($csrfImovelEvento === '') {
            $csrfImovelEvento = bin2hex(random_bytes(32));
            $_SESSION['csrf_imovel_evento'] = $csrfImovelEvento;
        }

        $ID_IMOVEL = $_GET["id_imovel"] ?? null;

        if( !empty($ID_IMOVEL) ) {

            # GET IMOVEL DATA
            $qImovel = BaseModel::find(Imovel::getTable() . ' AS i')
            ->select('
                i.id, 
                i.id_empreendimento, 
                i.titulo, 
                i.permalink, 
                i.seo_title,
                i.seo_description, 
                i.planta_tipo, 
                i.referencia,
                i.preco, 
                i.carac_metragem, 
                i.carac_quartos, 
                i.carac_suites, 
                i.carac_banheiros, 
                i.carac_garagens,
                i.destaque,
                i.valor_abaixo_mercado,
                i.percentual_abaixo_mercado,
                i.qtd_imoveis_comparados_abaixo_mercado,
                i.valor_abaixo_mercado_atualizado_em,
                
                e.estagio_obra, 
                e.data_entrega, 
                e.caracteristicas_imovel, 
                e.id_construtora, 
                e.id_construtora_corretor,
                e.categoria, 
                e.texto_1, 
                e.bairro, 
                e.cidade, 
                e.estado, 
                e.endereco, 
                e.numero, 
                e.busca_bairro,
                e.busca_cidade,
                e.busca_endereco,
                e.latitude, 
                e.longitude, 
                e.data_lancamento,
                e.titulo AS empreendimento_titulo,
                e.permalink AS empreendimento_permalink,
                e.para_investidor,
                e.incorporacao
            ')
            ->join($tables['EMPREENDIMENTOS'] . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
            ->where('i.id', $ID_IMOVEL)
            ->where('i.status', 1)
            ->first();

            if(!$qImovel) {
                header("HTTP/1.1 404 Not Found");
                header("Status: 404 Not Found");
                require VIEWS . '404.php';
                exit;
            }

            $ID_EMPREENDIMENTO = $qImovel->id_empreendimento ?? null;


            # GET EMPREENDIMENTO GALLERY
            $qEmpreendimentoGaleria = getImovelImagens($ID_EMPREENDIMENTO, null, (int) $qImovel->id);

            # GET EMPREENDIMENTO VIDEOS
            $qEmpreendimentoVideos = Imovel::getVideos($ID_EMPREENDIMENTO);

            # GET IMOVEL PLANTAS
            $qImovelPlantas = Imovel::getPlantas($ID_IMOVEL);


            # GET CONSTRUTORA DATA
            $idConstrutoraCorretor = (int) ($qImovel->id_construtora_corretor ?? 0);
            if ($idConstrutoraCorretor > 0) {
                $qConstrutora = BaseModel::find($tables['CORRETORES_CONSTRUTORAS'] . ' AS cco')
                    ->select('cco.id, cco.permalink, COALESCE(NULLIF(ac.nome_fantasia, \'\'), ac.nome) AS nome_fantasia, ac.id AS id_corretor, ac.creci, ac.celular, up.email, ac.logotipo, ac.id_plano, cco.criado, p.titulo AS plano_titulo, 1 AS tipo_construtora, cco.id AS id_construtora_corretor')
                    ->join($tables['ANUNCIANTE_CONTAS'] . ' AS ac', 'ac.id = cco.id_conta', 'INNER')
                    ->join($tables['ANUNCIANTE_CONTAS_USUARIOS'] . ' AS acu', 'acu.id_conta = ac.id AND acu.status = 1', 'LEFT')
                    ->join($tables['USUARIOS_PORTAL'] . ' AS up', 'up.id = acu.id_usuario', 'LEFT')
                    ->join($tables['PLANOS_ANUNCIOS'] . ' AS p', 'p.id = ac.id_plano', 'LEFT')
                    ->where('cco.id', $idConstrutoraCorretor)
                    ->where('cco.status', 1)
                    ->where('ac.status', 1)
                    ->first();
            } else {
                $qConstrutora = BaseModel::find(Construtora::getTable() . ' AS c')
                    ->select('c.id, c.permalink, c.nome_fantasia, c.celular, c.email, c.logotipo, c.id_plano, c.criado, p.titulo AS plano_titulo, 0 AS tipo_construtora')
                    ->join($tables['PLANOS_ANUNCIOS'] . ' AS p', 'p.id = c.id_plano', 'LEFT')
                    ->where('c.id', (int) ($qImovel->id_construtora ?? 0))
                    ->where('c.status', 1)
                    ->first();
            }

            # CONTAGEM DE IMÓVEIS CADASTRADOS PELA CONSTRUTORA
            $qtdImoveisConstrutora = 0;
            if ($qConstrutora) {
                $countResult = BaseModel::find(Imovel::getTable() . ' AS i')
                ->select('COUNT(i.id) AS total')
                ->join($tables['EMPREENDIMENTOS'] . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
                ->where(
                    (int) ($qConstrutora->tipo_construtora ?? 0) === 1
                        ? 'e.id_construtora_corretor'
                        : 'e.id_construtora',
                    $qConstrutora->id
                )
                ->where('i.status', 1)
                ->first();
                $qtdImoveisConstrutora = $countResult ? (int)$countResult->total : 0;
            }


            # CARACTERISTICAS
            $qImovelCaracteristicas = Imovel::getCaracteristicas($qImovel->caracteristicas_imovel);


            # CHECK IF EXISTS SAME ADDRESS
            $existsImoveisMesmoEndereco = self::checkExistsSameAddress($qImovel->endereco, $qImovel->cidade, $qImovel->id);


            # GET NEARBY IMOVEIS (1.5km radius e até 50 resultados)
            $qImoveisSimilaresProximos   = [];
            $imoveisSimilaresMapDataJson = null;
            
            if (!empty($qImovel->latitude) && !empty($qImovel->longitude)) {
                $qImoveisSimilaresProximos = self::getImoveisSimilarNearby($qImovel->id, $qImovel->carac_quartos, $qImovel->categoria, $qImovel->latitude, $qImovel->longitude, 1500, 50);
                
                // Prepare Google Maps data for JS
                if (!empty($qImoveisSimilaresProximos)) {
                    // Temporarily set numeric locale to C (American standard with dot decimal)
                    $localeBackup = setlocale(LC_NUMERIC, 0);
                    setlocale(LC_NUMERIC, 'C');
                    
                    $mapData = [
                        'refProperty' => [
                            'lat' => (float)$qImovel->latitude,
                            'lng' => (float)$qImovel->longitude
                        ],
                        'similarProperties' => array_map(function($rs) {
                            return [
                                'lat'      => (float)$rs->latitude ?? 0,
                                'lng'      => (float)$rs->longitude ?? 0,
                                'title'    => $rs->endereco . ', ' . $rs->numero,
                                'preco'    => 'R$ ' . moeda($rs->preco),
                                'url'      => route('imovel', ['permalink' => $rs->permalink, 'id_imovel' => $rs->id]),
                                'distance' => $rs->distance_text,
                                'img'      => $rs->img ?? ''
                            ];
                        }, $qImoveisSimilaresProximos),
                        'categoria' => getImovelCategoria($qImoveisSimilaresProximos[0]->categoria)
                    ];
                    
                    $imoveisSimilaresMapDataJson = json_encode($mapData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                    
                    // Restore original locale
                    setlocale(LC_NUMERIC, $localeBackup);
                }
            }


            # GET IMOVEIS IN SAME NEIGHBORHOOD
            $qImoveisMesmoBairro = self::getImoveisSameNeighborhoodInternal($qImovel->id, $qImovel->bairro, $qImovel->cidade, 10);


            # VERIFICA SE EXISTEM OUTROS IMÓVEIS NO MESMO EMPREENDIMENTO
            $temOutrosImoveisEmpreendimento = false;
            $linkEmpreendimento = '';

            if (!empty($ID_EMPREENDIMENTO) && !empty($qImovel->empreendimento_permalink) && $qConstrutora && !empty($qConstrutora->permalink)) {
                $countOutrosImoveis = BaseModel::find(Imovel::getTable())
                    ->select('COUNT(id) AS total')
                    ->where('id_empreendimento', $ID_EMPREENDIMENTO)
                    ->where('id', '!=', $qImovel->id)
                    ->where('status', 1)
                    ->first();

                $totalOutros = $countOutrosImoveis ? (int)$countOutrosImoveis->total : 0;

                if ($totalOutros > 0) {
                    $temOutrosImoveisEmpreendimento = true;
                    $linkEmpreendimento = route('construtora-emp-anuncios', [
                        'permalink' => $qConstrutora->permalink,
                        'perma_emp' => $qImovel->empreendimento_permalink
                    ]);
                }
            }


            # SET VARS FOR VIEW


            # VARS FOR LOCATION/MAP
            $cidade = get_cidade_nome($qImovel->cidade);

            $enderecoCompleto = $qImovel->endereco.", ".$qImovel->numero." - ".$qImovel->bairro." - ".$cidade." - ".strtoupper($qImovel->estado);

            $enderecoUrl     = str_replace(' ', '%20', $qImovel->endereco.", ".$qImovel->numero);
            $endCompletoUrl  = $enderecoUrl.",".$qImovel->bairro.",".$cidade.",".$qImovel->estado;
            $endCompletoMaps = $qImovel->endereco.", ".$qImovel->numero.", ".$qImovel->bairro.", ".$cidade.", ".$qImovel->estado;

            # PREPARE PROPERTY LOCATION DATA FOR PROXIMIDADES MAP
            $propertyLocationJson = null;
            if (!empty($qImovel->latitude) && !empty($qImovel->longitude)) {
                $localeBackup = setlocale(LC_NUMERIC, 0);
                setlocale(LC_NUMERIC, 'C');
                
                $propertyLocationJson = json_encode([
                    'lat' => (float)$qImovel->latitude,
                    'lng' => (float)$qImovel->longitude,
                    'address' => $enderecoCompleto
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                
                setlocale(LC_NUMERIC, $localeBackup);
            }

            $imageShareUrl = IMG . 'logo-direto-na-planta-full.svg';
            if (!empty($qEmpreendimentoGaleria) && is_array($qEmpreendimentoGaleria)) {
                $primeiraImagemShare = (string) ($qEmpreendimentoGaleria[0]->arquivo ?? '');
                if ($primeiraImagemShare !== '') {
                    $imageShareUrl = HTTP_UPLOADS_IMOVEIS . 'tb-' . ltrim($primeiraImagemShare, '/\\');
                }
            }


        } else {
            header("HTTP/1.1 404 Not Found");
            header("Status: 404 Not Found");
            require VIEWS . '404.php';
            exit;
        }



        # SEO

        $seoTitleBase = !empty($qImovel->seo_title) ? $qImovel->seo_title : $qImovel->titulo;
        
        $_SEO["active-og"]   = true;
        $_SEO["image-share"] = $imageShareUrl ?? (IMG . 'logo-direto-na-planta-full.svg');
        $_SEO["title_share"] = abrevia(strip_tags($seoTitleBase), 53) . " - " . TITLE_SHORT;
        $_SEO["desc-share"]  = abrevia(html_entity_decode(strip_tags($qImovel->seo_description)), 300);
        
        # SE TIVER SEO TITLE, USAR ELE. SE NÃO, GERAR A PARTIR DO TÍTULO + NOME DA EMPRESA
        $_SEO["title"]       = $seoTitleBase . " - " . TITLE_SHORT;
        $_SEO["description"] = $qImovel->seo_description;


        # PUBLICIDADES

        $qPublicidades = BannerPublicidade::getPublicidadesAgrupadas();



        return view($viewFile, [
            'qImovel'                       => $qImovel, 
            'qEmpreendimentoGaleria'        => $qEmpreendimentoGaleria, 
            'qEmpreendimentoVideos'         => $qEmpreendimentoVideos,
            'qImovelPlantas'                => $qImovelPlantas,
            'qImovelCaracteristicas'        => $qImovelCaracteristicas, 
            'qConstrutora'                  => $qConstrutora,
            'qtdImoveisConstrutora'         => $qtdImoveisConstrutora,
            'existeImoveisMesmoEndereco'    => $existsImoveisMesmoEndereco,
            'qImoveisSimilaresProximos'     => $qImoveisSimilaresProximos,
            'imoveisSimilaresMapDataJson'   => $imoveisSimilaresMapDataJson,
            'propertyLocationJson'          => $propertyLocationJson,
            'qImoveisMesmoBairro'           => $qImoveisMesmoBairro,
            'cidade'                        => $cidade,
            'enderecoCompleto'              => $enderecoCompleto,
            'endCompletoMaps'               => $endCompletoMaps,
            'csrfImovelEvento'              => $csrfImovelEvento,
            'qPublicidades'                 => $qPublicidades,
            'temOutrosImoveisEmpreendimento'=> $temOutrosImoveisEmpreendimento,
            'linkEmpreendimento'            => $linkEmpreendimento,
            'otimoPreco'                    => self::montarDadosOtimoPreco(
                $qImovel,
                $qConfig->raio_otimo_preco_metros ?? null
            ),
        ]);

    }

    private static function montarDadosOtimoPreco($imovel, $raioOtimoPrecoMetros): array
    {
        $ativo = !empty($imovel->valor_abaixo_mercado);
        $raioMetros = filter_var($raioOtimoPrecoMetros, FILTER_VALIDATE_INT);
        $percentual = is_numeric($imovel->percentual_abaixo_mercado ?? null)
            ? (float) $imovel->percentual_abaixo_mercado
            : null;
        $quantidade = max(0, (int) ($imovel->qtd_imoveis_comparados_abaixo_mercado ?? 0));
        $timestamp = !empty($imovel->valor_abaixo_mercado_atualizado_em)
            ? strtotime((string) $imovel->valor_abaixo_mercado_atualizado_em)
            : false;
        $mesAno = '';

        if ($timestamp !== false) {
            $mes = get_mes(date('n', $timestamp));
            $mesAno = strtoupper(substr($mes, 0, 3)) . '/' . date('Y', $timestamp);
        }

        $texto = '';
        if ($ativo && $percentual !== null && $percentual >= 0 && $quantidade > 0 && $mesAno !== ''
            && $raioMetros !== false && $raioMetros > 0) {
            $categoria = trim((string) getImovelCategoria($imovel->categoria ?? ''));
            $categoriaSimilar = trim(explode(',', $categoria)[0] ?? '');
            if ($categoriaSimilar !== '' && mb_substr($categoriaSimilar, -1) !== 's') {
                $categoriaSimilar .= 's';
            }
            if ($categoriaSimilar === '') {
                $categoriaSimilar = 'imóveis';
            }
            $categoriaSimilar = $quantidade === 1
                ? 'imóvel'
                : mb_strtolower($categoriaSimilar, 'UTF-8');
            $percentualTexto = rtrim(rtrim(number_format($percentual, 2, ',', '.'), '0'), ',');
            $tipoSimilar = $quantidade === 1 ? 'similar' : 'similares';
            $texto = $percentualTexto . '% abaixo da média de '
                . number_format($quantidade, 0, ',', '.') . ' '
                . $categoriaSimilar . ' ' . $tipoSimilar
                . ', num raio de ' . number_format($raioMetros, 0, ',', '.') . ' metros. Atualizado em ' . $mesAno.'.';
        }

        return [
            'ativo' => $ativo,
            'mostrar_info' => $texto !== '',
            'texto' => $texto,
        ];
    }






    /**
     * Get imoveis with same address (for AJAX requests)
     * Returns imoveis at the same address excluding the current one
     * 
     * @return void (outputs JSON)
     */
    public static function getImoveisSameAddress()
    {
        header('Content-Type: application/json');
        global $tables;

        // Get parameters
        $idImovel = isset($_GET['id_imovel']) ? (int)$_GET['id_imovel'] : 0;
        $endereco = isset($_GET['endereco']) ? trim($_GET['endereco']) : '';
        $cidade   = isset($_GET['cidade']) ? trim($_GET['cidade']) : '';
        $limit    = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;

        // Validation
        if (empty($idImovel)) {
            echo json_encode([
                'success' => false,
                'message' => 'ID do imóvel é obrigatório'
            ]);
            exit;
        }

        if (empty($endereco)) {
            echo json_encode([
                'success' => false,
                'message' => 'Endereço é obrigatório'
            ]);
            exit;
        }

        if (empty($cidade)) {
            echo json_encode([
                'success' => false,
                'message' => 'Cidade é obrigatória'
            ]);
            exit;
        }

        // Query using BaseModel
        $query = BaseModel::find(Imovel::getTable() . ' AS i')
            ->select('i.id, i.titulo, i.permalink, i.preco, i.carac_metragem, i.carac_quartos, i.carac_suites, i.carac_banheiros, i.carac_garagens, i.planta_tipo, i.id_empreendimento, e.titulo AS empreendimento_titulo, e.categoria')
            ->join($tables['EMPREENDIMENTOS'] . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
            ->where('i.status', 1)
            ->where('i.id', '!=', $idImovel)
            ->where('e.endereco', $endereco)
            ->where('e.cidade', $cidade);

        $results = $query->orderBy('i.preco', 'asc')
            ->limit($limit)
            ->get();

        // Format results
        $imoveis = [];

        if ($results) {
            foreach ($results as $rs) {

                $img = getImovelImagens($rs->id_empreendimento, 1, (int) $rs->id);
                if (!empty($img) && is_array($img)) {
                    $img = (string) ($img[0]->arquivo ?? '');
                }

                if( empty($img) ) {
                    $img = '';
                }else{
                    $img = HTTP_UPLOADS_IMOVEIS.'tb-'.$img;
                }

                $imoveis[] = [
                    'id'               => $rs->id,
                    'titulo'           => $rs->titulo,
                    'empreendimento'   => $rs->empreendimento_titulo,
                    'categoria'        => getImovelCategoria($rs->categoria, true),
                    'preco'            => moeda($rs->preco),
                    'carac_metragem'   => $rs->carac_metragem,
                    'carac_quartos'    => (int)$rs->carac_quartos,
                    'carac_suites'     => (int)$rs->carac_suites,
                    'carac_banheiros'  => $rs->carac_banheiros,
                    'carac_garagens'   => (int)$rs->carac_garagens,
                    'planta_tipo'      => $rs->planta_tipo ?? '',
                    'url'              => route('imovel', ['permalink' => $rs->permalink, 'id_imovel' => $rs->id]),
                    'img'              => $img
                ];
            }
        }

        echo json_encode([
            'success' => true,
            'count'   => count($imoveis ?? []),
            'data'    => $imoveis
        ]);
        exit;
    }



    private static function checkExistsSameAddress($endereco, $cidade, $id_exclude = null) {
        global $tables;

        $query = BaseModel::find(Imovel::getTable() . ' AS i')
            ->join($tables['EMPREENDIMENTOS'] . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
            ->where('e.endereco', $endereco)
            ->where('e.cidade', $cidade)
            ->where('i.status', 1);

        if ($id_exclude) {
            $query->where('i.id', '!=', $id_exclude);
        }

        $result = $query->first();

        return $result ? true : false;
    }


    /**
     * Get nearby IMOVEIS within radius
     * Uses Haversine formula to calculate distance
     * 
     * @param int $idImovel ID of current IMOVEL to exclude
     * @param float $latitude Latitude of reference point
     * @param float $longitude Longitude of reference point
     * @param int $radius Search radius in meters
     * @param int $limit Maximum results
     * @return array Array of nearby IMOVEIS with distance
     */
    private static function getImoveisSimilarNearby($idImovel, $num_quartos, $categoria, $latitude, $longitude, $radius = 1000, $limit = 20)
    {
        global $db, $tables;

        // Convert radius from meters to kilometers
        $radiusKm = $radius / 1000;

        // Categoria pode ser valor único ('16') ou múltiplo ('16,17')
        $categoriaCondition = '';
        $categoriaTrim = trim((string) $categoria);
        if ($categoriaTrim !== '') {
            $categoriaIds = array_filter(array_map('intval', explode(',', $categoriaTrim)));
            if (!empty($categoriaIds)) {
                $conds = [];
                foreach ($categoriaIds as $catId) {
                    $conds[] = "FIND_IN_SET('{$catId}', e.categoria) > 0";
                }
                $categoriaCondition = 'AND (' . implode(' OR ', $conds) . ')';
            }
        }

        // Haversine formula in SQL
        $query = "
            SELECT 
                i.id,
                i.id_empreendimento,
                i.permalink,
                i.preco,
                i.carac_metragem,
                i.carac_quartos,
                i.carac_suites,
                i.carac_banheiros,
                i.carac_garagens,
                i.planta_tipo,
                e.latitude,
                e.longitude,
                e.categoria,
                e.endereco,
                e.numero,
                e.bairro,
                (
                    6371 * acos(
                        cos(radians({$latitude})) 
                        * cos(radians(e.latitude)) 
                        * cos(radians(e.longitude) - radians({$longitude})) 
                        + sin(radians({$latitude})) 
                        * sin(radians(e.latitude))
                    )
                ) AS distance_km
            FROM {$tables['IMOVEIS']} i
            LEFT JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
            WHERE i.status = 1
                AND i.id != {$idImovel}
                AND i.carac_quartos = '{$num_quartos}'
                {$categoriaCondition}
                AND e.latitude IS NOT NULL
                AND e.longitude IS NOT NULL
                AND e.latitude != 0
                AND e.longitude != 0
            HAVING distance_km <= {$radiusKm}
            ORDER BY distance_km ASC
            LIMIT {$limit}
        ";

        $results = $db->get_results($query);

        // Format results as objects (similar to BaseModel)
        $imoveis = [];
        if ($results) {
            foreach ($results as $rs) {
                $distanceM    = round($rs->distance_km * 1000);
                $distanceText = $distanceM < 1000 
                    ? $distanceM . ' m' 
                    : round($rs->distance_km, 1) . ' km';

                // Get first image
                $img = getImovelImagens($rs->id_empreendimento, 1, (int) $rs->id);
                if (!empty($img) && is_array($img)) {
                    $img = (string) ($img[0]->arquivo ?? '');
                }

                if (empty($img)) {
                    $img = '';
                } else {
                    $img = HTTP_UPLOADS_IMOVEIS . 'tb-' . $img;
                }

                $metragem = str_replace(',', '.', trim((string) $rs->carac_metragem));
                $precoM2 = is_numeric($metragem) && (float) $metragem > 0
                    ? (float) $rs->preco / (float) $metragem
                    : null;

                $imoveis[] = (object)[
                    'id'               => $rs->id,
                    'permalink'        => $rs->permalink,
                    'categoria'        => $rs->categoria,
                    'preco'            => (float)$rs->preco,
                    'preco_m2'         => $precoM2,
                    'carac_metragem'   => $rs->carac_metragem,
                    'carac_quartos'    => (int)$rs->carac_quartos,
                    'carac_suites'     => (int)$rs->carac_suites,
                    'carac_banheiros'  => $rs->carac_banheiros,
                    'carac_garagens'   => (int)$rs->carac_garagens,
                    'planta_tipo'      => $rs->planta_tipo ?? '',
                    'endereco'         => $rs->endereco,
                    'numero'           => $rs->numero,
                    'bairro'           => $rs->bairro,
                    'latitude'         => (float)$rs->latitude,
                    'longitude'        => (float)$rs->longitude,
                    // 'distance_km'      => round($rs->distance_km, 2),
                    // 'distance_m'       => $distanceM,
                    'distance_text'    => $distanceText,
                    'img'              => $img
                ];
            }
        }

        return $imoveis;
    }


    /**
     * Get imoveis in same neighborhood via AJAX
     * Public method for AJAX requests
     * Generates HTML using card-imovel.php template
     * 
     * @return void (outputs JSON)
     */
    public static function getImoveisSameNeighborhood()
    {
        header('Content-Type: application/json');
        
        // Get parameters
        $idImovel = isset($_GET['id_imovel']) ? (int)$_GET['id_imovel'] : 0;
        $bairro   = isset($_GET['bairro']) ? trim($_GET['bairro']) : '';
        $cidade   = isset($_GET['cidade']) ? trim($_GET['cidade']) : '';
        $limit    = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;

        // Validation
        if (empty($idImovel)) {
            echo json_encode([
                'success' => false,
                'message' => 'ID do imóvel é obrigatório'
            ]);
            exit;
        }

        if (empty($bairro)) {
            echo json_encode([
                'success' => false,
                'message' => 'Bairro é obrigatório'
            ]);
            exit;
        }

        if (empty($cidade)) {
            echo json_encode([
                'success' => false,
                'message' => 'Cidade é obrigatória'
            ]);
            exit;
        }

        // Get data
        $qImoveisMesmoBairro = self::getImoveisSameNeighborhoodInternal($idImovel, $bairro, $cidade, $limit);

        // Build HTML using card template
        $html = '';
        
        if ($qImoveisMesmoBairro && count($qImoveisMesmoBairro ?? []) > 0) {

            # PRELOAD IMAGES EMP IN RESULTS - BEST PERFORMANCE (LIMIT 5 IMAGES EMP)
            $empreendimentosIds = array_unique(array_column($qImoveisMesmoBairro, 'id_empreendimento'));
            $imagesEmpCache = Imovel::preloadImagensPorEmpreendimentos($empreendimentosIds, 5, $qImoveisMesmoBairro);


            foreach ($qImoveisMesmoBairro as $rs) {
                // Set layout for card template
                $layout = 'vertical';
                
                // Capture output buffer
                ob_start();
                include SECTIONS . 'card-imovel.php';
                $cardHtml = ob_get_clean();
                
                // Wrap in swiper-slide
                $html .= '<div class="swiper-slide">' . $cardHtml . '</div>';
            }

            echo json_encode([
                'success' => true,
                'count'   => count($qImoveisMesmoBairro ?? []),
                'html'    => $html
            ]);
        } else {
            echo json_encode([
                'success' => true,
                'count'   => 0,
                'html'    => '<div class="swiper-slide"><p class="pt50">Nenhum imóvel encontrado nesta região</p></div>'
            ]);
        }
        
        exit;
    }


    /**
     * Get imoveis in same neighborhood (bairro) - Internal
     * Returns imoveis in the same neighborhood and city
     * 
     * @param int $idImovel ID of current imovel to exclude
     * @param string $bairro Neighborhood name
     * @param string $cidade City ID
     * @param int $limit Maximum results
     * @return array Array of imoveis in same neighborhood
     */
    private static function getImoveisSameNeighborhoodInternal($idImovel, $bairro, $cidade, $limit = 10)
    {
        global $tables;

        $query = BaseModel::find(Imovel::getTable() . ' AS i')
            ->select('i.id, i.titulo, i.permalink, i.preco, i.carac_metragem, i.carac_quartos, i.carac_suites, i.carac_banheiros, i.carac_garagens, i.id_empreendimento, i.imagem_capa, i.planta_tipo, e.titulo AS empreendimento, e.categoria, e.endereco, e.numero, e.bairro, e.cidade, e.estado, c.nome_fantasia AS construtora_nome')
            ->join($tables['EMPREENDIMENTOS'] . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
            ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'LEFT')
            ->where('i.status', 1)
            ->where('i.id', '!=', $idImovel)
            ->where('e.bairro', $bairro)
            ->where('e.cidade', $cidade);

        $results = $query->orderBy('i.preco', 'asc')
            ->limit($limit)
            ->get();

        return $results;
    }

}