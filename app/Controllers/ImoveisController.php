<?php

namespace App\Controllers;

require_once APP_MODELS . 'Imovel.php';
require_once APP_MODELS . 'BuscaHistorico.php';
require_once APP_MODELS . 'BannerPublicidade.php';

use App\Models\BaseModel;
use App\Models\Imovel;
use App\Models\BuscaHistorico;
use App\Models\BannerPublicidade;

class ImoveisController {

    /**
    * @var int Default items per page for pagination
    */
    private static $ItemsPerPage = 40;

    /**
    * @description Get items per page value
    * @return int Number of items per page
    */
    public static function getItemsPerPage() {
        return self::$ItemsPerPage;
    }

    /**
    * @description Pré-carrega imagens por empreendimento para evitar N+1 em listagens
    * @param array $empreendimentosIds IDs dos empreendimentos
    * @param int $limitPorEmpreendimento Quantidade máxima de imagens por empreendimento
    * @return array Cache indexado por id_empreendimento
    */
    public static function preloadImagensEmpreendimentos($empreendimentosIds = [], $limitPorEmpreendimento = 5, $imoveis = []) {
        return Imovel::preloadImagensPorEmpreendimentos($empreendimentosIds, $limitPorEmpreendimento, $imoveis);
    }

    /**
    * @description Aplica filtros padrão para rotas especiais da listagem
    * @return void
    */
    private static function applyDefaultRouteFilters() {
        global $_SEO;

        $routeAlias = $_SEO['alias'] ?? '';

        if ($routeAlias === 'imoveis-lancamentos' && empty($_GET['diferenciais'])) {
            $_GET['diferenciais'] = 'lancamentos';
        }

        if ($routeAlias === 'imoveis-destaques') {
            $_GET['destaque'] = '1';
        }
    }

    /**
    * @description Build base query with all filters applied
    * @return object Query builder instance
    */
    private static function buildQuery() {
        global $tables, $_param;

        $query = BaseModel::find(Imovel::getTable() . ' AS i')
            ->select('
            i.id, i.titulo, i.permalink, i.carac_metragem, i.carac_quartos, i.carac_banheiros, i.carac_garagens, i.preco, i.destaque, i.valor_abaixo_mercado, i.id_empreendimento, i.planta_tipo, i.imagem_capa,
            e.titulo AS empreendimento, e.categoria, e.bairro, e.cidade, e.estado, e.endereco, e.numero, e.data_lancamento, e.para_investidor, 
            COALESCE(c.id_plano, ac.id_plano) AS id_plano, p.ordem_visibilidade, COALESCE(cco.nome, c.nome_fantasia) AS construtora_nome
            ')
            ->join($tables['EMPREENDIMENTOS'] . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
            ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'LEFT')
            ->join($tables['CORRETORES_CONSTRUTORAS'] . ' AS cco', 'cco.id = e.id_construtora_corretor', 'LEFT')
            ->join($tables['ANUNCIANTE_CONTAS'] . ' AS ac', 'ac.id = cco.id_conta', 'LEFT')
            ->join($tables['PLANOS_ANUNCIOS'] . ' AS p', 'p.id = COALESCE(c.id_plano, ac.id_plano)', 'LEFT')
            ->where('i.status', 1);

        if (!empty($_GET['id_empreendimento'])) {
            $query->where('i.id_empreendimento', (int) $_GET['id_empreendimento']);
        }

        # APPLY FILTERS
        if (!empty($_GET['estado'])) $query->where('e.estado', $_GET['estado']);
        if (!empty($_GET['cidade'])) $query->where('e.busca_cidade', $_GET['cidade']);

        if (!empty($_GET['bairro'])) {
            $buscaBairro = $_GET['cidade'] . '_' . $_GET['bairro']. '_' . $_GET['estado'];
            $query->where('e.busca_bairro', $buscaBairro);
        }

        if (!empty($_GET['rua'])) {
            $enderecoNormalizado = clean_string($_GET['rua']);
            $query->where('e.busca_endereco', 'LIKE', '%' . $enderecoNormalizado . '%');
        }

        $tipoImovel = $_GET['tipo_imovel'] ?? $_GET['categoria'] ?? '';

        if (!empty($tipoImovel)) {
            $catArray = preg_split('/[,-]+/', (string) $tipoImovel, -1, PREG_SPLIT_NO_EMPTY);
            $catArray = array_map('intval', $catArray);

            $catConditions = [];
            foreach ($catArray as $catId) {
                if ($catId === 20) {
                    $catConditions[] = 'i.cobertura = 1';
                } elseif ($catId > 0) {
                    $catConditions[] = "FIND_IN_SET('{$catId}', e.categoria) > 0";
                }
            }

            if (!empty($catConditions)) {
                $query->whereRaw("(" . implode(' OR ', $catConditions) . ")");
            }
        }


        if( $_GET['destaque'] ?? '' ) {
            $query->where('i.destaque', 1);
        }


        if (!empty($_GET['preco-min'])) {
            $precoMin = (int)$_GET['preco-min'];
            $query->where('i.preco', '>=', $precoMin);
        }

        if (!empty($_GET['preco-max'])) {
            $precoMax = (int)$_GET['preco-max'];
            $query->where('i.preco', '<=', $precoMax);
        }

        if (!empty($_GET['quartos'])) {
            $quartos = (int)$_GET['quartos'];
            if ($quartos >= 4) {
                $query->where('i.carac_quartos', '>=', $quartos);
            } else {
                $query->where('i.carac_quartos', '=', $quartos);
            }
        }

        if (!empty($_GET['banheiros'])) {
            $banheiros = (int)$_GET['banheiros'];
            if ($banheiros >= 4) {
                $query->where('i.carac_banheiros', '>=', $banheiros);
            } else {
                $query->where('i.carac_banheiros', '=', $banheiros);
            }
        }

        if (!empty($_GET['garagens'])) {
            $garagens = (int)$_GET['garagens'];
            if ($garagens >= 4) {
                $query->where('i.carac_garagens', '>=', $garagens);
            } else {
                $query->where('i.carac_garagens', '=', $garagens);
            }
        }

        if (!empty($_GET['area-min'])) {
            $areaMin = (int)$_GET['area-min'];
            $query->where('i.carac_metragem', '>=', $areaMin);
        }

        if (!empty($_GET['area-max'])) {
            $areaMax = (int)$_GET['area-max'];
            $query->where('i.carac_metragem', '<=', $areaMax);
        }

        if (!empty($_GET['carac'])) {
            $caracArray = array_map('intval', explode('-', $_GET['carac']));

            $caracConditions = [];
            foreach ($caracArray as $carac) {
                $caracConditions[] = "FIND_IN_SET('{$carac}', e.caracteristicas_imovel) > 0";
            }

            $query->whereRaw("(" . implode(' OR ', $caracConditions) . ")");
        }

        if (!empty($_GET['estagio-obra'])) {
            $estagioArray = array_map('intval', explode('-', $_GET['estagio-obra']));

            $estagioConditions = [];
            foreach ($estagioArray as $estagio) {
                $estagioConditions[] = "e.estagio_obra = {$estagio}";
            }

            $query->whereRaw("(" . implode(' OR ', $estagioConditions) . ")");
        }

        if (!empty($_GET['diferenciais'])) {
            $diferenciaisArray = preg_split('/[-,]+/', (string) $_GET['diferenciais'], -1, PREG_SPLIT_NO_EMPTY);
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
                $query->whereRaw('(' . implode(' OR ', $diferenciaisConditions) . ')');
            }
        }

        # ORDEM DE EXIBIÇÃO DOS IMÓVEIS
        #
        # Relevantes (padrão):
        #   1. i.destaque DESC  → Imóveis destacados sempre primeiro
        #   2. p.ordem_visibilidade DESC  → Prioridade pública do plano
        #   3. RAND()           → Dentro de cada grupo de plano, ordem aleatória a cada load
        #      Isso evita que os mesmos imóveis apareçam sempre nas mesmas posições.
        #
        # Recentes:
        #   1. i.id DESC        → Os mais recentes primeiro (ID maior = mais recente)
        #
        # Preço (menor/maior):
        #   Ordenação linear por i.preco ASC ou DESC, sem agrupamentos.
        # ------------------------------------------------------------------------
        
        if (!empty($_GET['ordem'])) {
            $order = $_GET['ordem'];
            switch ($order) {
                case 'recentes'  : 
                    $query->orderBy('i.id', 'desc');
                    break;

                case 'menor-preco': $query->orderBy('i.preco', 'asc');      break;
                case 'maior-preco': $query->orderBy('i.preco', 'desc');     break;
                
                case 'relevantes' : default:
                    $query->orderBy('i.destaque', 'desc');
                    $query->orderBy('p.ordem_visibilidade', 'desc');
                    $query->orderBy('RAND()', '');
                    break;
            }
        } else {
            $query->orderBy('i.destaque', 'desc');
            $query->orderBy('p.ordem_visibilidade', 'desc');
            $query->orderBy('RAND()', '');
        }

        return $query;
    }




    public static function index($viewFile) {

        self::applyDefaultRouteFilters();

        # BUILD QUERY WITH FILTERS
        $query = self::buildQuery();


        # GET PAGINATION
        $infoPagination = self::getPagination($query);
        $totalItems     = $infoPagination['total_items'];

        # GET RESULTS
        $qImoveis = $query
            ->limit(self::$ItemsPerPage)
            ->offset($infoPagination['offset'])
            ->get();


        // BaseModel::debug();
        // if (!empty($_GET['debug_sql'])) {
        //     header('Content-Type: text/plain; charset=utf-8');
        //     echo "SQL:\n";
        //     echo $query->toSql() . "\n\n";
        //     echo "TOTAL ITEMS:\n";
        //     echo $totalItems . "\n\n";
        //     echo "RESULTS:\n";
        //     echo print_r($qImoveis, true);
        //     exit;
        // }

        # PRELOAD IMAGES EMP IN RESULTS - BEST PERFORMANCE (LIMIT 5 IMAGES EMP)
        $empreendimentosIds = array_unique(array_column($qImoveis ?? [], 'id_empreendimento'));

        $imagesEmpCache = Imovel::preloadImagensPorEmpreendimentos($empreendimentosIds, 5, $qImoveis);
        $qBannersPublicidadesImoveis = BannerPublicidade::getPublicidadesImoveis($_GET);


        # MOUNT TITLE AND ADDRESS
        $addressComplete  = self::buildCompleteAddress($qImoveis);
        $titleLocation    = self::buildLocationTitle($totalItems, $addressComplete, $qImoveis);
        $priceRangeText   = self::buildPriceRange();

        # TITLE AND META DESCRIPTION DYNAMIC (overwrite database if filters are applied)
        $metaTitle = self::buildMetaTitle($addressComplete);

        if (!empty($metaTitle)) {
            global $_SEO;
            $_SEO['title']       = $metaTitle . ' - ' . TITLE;
            $_SEO['description'] = self::buildMetaDescription($addressComplete);
        }


        # SAVE SEARCH HISTORY
        self::saveSearchHistory($qImoveis);

        # SAVE RECENT SEARCH IN COOKIES
        self::saveRecentSearch(5);

        # SAVE FILTER PREFERENCES TO COOKIES (for personalization)
        self::saveFilterPreferences();


        # RENDER VIEW
        return view($viewFile, [
            'qImoveis'          => $qImoveis,
            'pagination'        => $infoPagination['html'],
            'titleLocation'     => $titleLocation,
            'addressComplete'   => $addressComplete,
            'priceRangeText'    => $priceRangeText,
            // 'metaDescription'   => $metaDescription,
            'imagesEmpCache'    => $imagesEmpCache,
            'offsetImoveis'     => $infoPagination['offset'],
            'qBannersPublicidadesImoveis' => $qBannersPublicidadesImoveis
        ]);
    }





    /**
    * @description Mount complete address string (without count and preposition)
    * @param array $qImoveis results query
    * @return string Complete formatted address
    */
    public static function buildCompleteAddress($qImoveis) {
        $loc = [];

        # GET FIRST IMOVEL
        $qImovel = !empty($qImoveis) ? $qImoveis[0] : null;

        # Endereço
        if (!empty($_GET["rua"])) {
            $endereco = $qImovel && !empty($qImovel->endereco) 
                ? $qImovel->endereco 
                : ucwords($_GET["rua"]);
            $loc[] = $endereco;
        }

        # Bairro
        if (!empty($_GET["bairro"])) {
            $bairro = $qImovel && !empty($qImovel->bairro) 
                ? $qImovel->bairro 
                : ucwords($_GET["bairro"]);
            $loc[] = $bairro;
        }

        # Cidade
        if (!empty($_GET["cidade"])) {
            $cidade = $qImovel && !empty($qImovel->cidade) 
                ? get_cidade_nome($qImovel->cidade) 
                : ucwords($_GET["cidade"]);
            $loc[] = $cidade;
        }

        # Estado (separado para adicionar hífen depois)
        $estado = '';
        if (!empty($_GET["estado"])) {
            $estado = strtoupper($_GET["estado"]);
        }

        # IF NO RESULTS, USE ONLY GET DATA
        if (empty($qImoveis)) {
            $loc = [];
            if (!empty($_GET["rua"]))    $loc[] = ucwords($_GET["rua"]);
            if (!empty($_GET["bairro"])) $loc[] = ucwords($_GET["bairro"]);
            if (!empty($_GET["cidade"])) $loc[] = ucwords($_GET["cidade"]);
        }

        # MOUNT LOCATION TEXT
        $locTexto = implode(', ', $loc);
        
        # ADD STATE WITH HYPHEN
        if (!empty($estado)) {
            $locTexto .= ' - ' . $estado;
        }

        return $locTexto;
    }



    /**
    * @description Mount location title with count and preposition
    * @param array $qImoveis results query
    * @param string $addressComplete Complete formatted address
    * @return string Formatted title
    */
    public static function buildLocationTitle($totalItems, $addressComplete, $qImoveis = []) {

        $txtImoveis = $totalItems . " imóve" . ($totalItems != 1 ? "is" : "l");

        if (!empty($_GET['id_empreendimento'])) {
            $empreendimentoNome = '';

            if (!empty($qImoveis[0]->empreendimento)) {
                $empreendimentoNome = (string) $qImoveis[0]->empreendimento;
            }

            if (!empty($empreendimentoNome)) {
                return $txtImoveis . ' encontrados no empreendimento ' . $empreendimentoNome;
            }

            return $txtImoveis . ' encontrados no empreendimento';
        }
        
        # ADICIONA INFORMAÇÃO DE QUARTOS SE EXISTIR
        $txtQuartos = "";

        if (!empty($_GET["quartos"])) {
            $numQuartos = (int)$_GET["quartos"];
            $txtQuartos = " com " . $numQuartos . " quarto" . ($numQuartos != 1 ? "s" : "");
        }
        
        $txtEncontrado = " encontrado" . ($totalItems != 1 ? "s" : "");
        
        # Se não houver endereço completo, retorna apenas a contagem
        if (empty($addressComplete)) {
            return $txtImoveis . $txtQuartos . $txtEncontrado;
        }
        
        $preposicao = !empty($_GET["rua"]) ? 'na' : 'em';
        
        return $txtImoveis . $txtQuartos . $txtEncontrado . " {$preposicao} {$addressComplete}";
    }



    /**
    * @description Build dynamic meta title (same as description but without suffix)
    */
    public static function buildMetaTitle($addressComplete = '') {
        // Só cidade/bairro: modelo fixo de SEO
        $soLocalizacao = !empty($addressComplete)
            && empty($_GET['tipo_imovel']) && empty($_GET['categoria'])
            && empty($_GET['quartos']) && empty($_GET['rua']);

        if ($soLocalizacao) {
            // Bairro: "Praia Brava, Itajaí" (sem UF, para o title não ficar longo)
            $local = !empty($_GET['bairro']) ? preg_replace('/\s+-\s+[A-Z]{2}$/', '', $addressComplete) : $addressComplete;
            return 'Imóveis até R$ 1 milhão em ' . $local;
        }

        return self::buildMetaDescription($addressComplete, '');
    }



    /**
    * @description Build dynamic meta description based on active filters
    * @param string $addressComplete Endereço formatado
    * @param string $suffix Texto adicional no final (vazio = título, preenchido = description)
    * @return string Meta description (empty if no filters)
    */
    public static function buildMetaDescription($addressComplete = '', $suffix = 'Compare preços e bairros e encontre o seu para morar ou investir.') {

        // Filtros que disparam descrição dinâmica
        $hasFilters = !empty($_GET['cidade']) || !empty($_GET['bairro']) || !empty($_GET['rua'])
            || !empty($_GET['tipo_imovel']) || !empty($_GET['categoria'])
            || !empty($_GET['quartos']);

        if (!$hasFilters) {
            return '';
        }

        $parts = [];

        // Tipo de imóvel
        $tipoImovel = $_GET['tipo_imovel'] ?? $_GET['categoria'] ?? '';
        $tipoNomes  = [];

        if (!empty($tipoImovel)) {
            $catIds = array_filter(array_map('intval', preg_split('/[,-]+/', (string) $tipoImovel, -1, PREG_SPLIT_NO_EMPTY)));
            if (!empty($catIds)) {
                $tipoNomesRaw = getImovelCategoria(implode(',', $catIds));
                if (!empty($tipoNomesRaw)) {
                    $tipoNomes = array_map(function($nome) {
                        $nome = trim($nome);
                        return mb_strtolower($nome) . (mb_substr($nome, -1) !== 's' ? 's' : '');
                    }, explode(', ', $tipoNomesRaw));
                }
            }
        }

        if (!empty($tipoNomes)) {
            $parts[] = 'Encontre ' . implode(', ', $tipoNomes);
        } else {
            $parts[] = 'Encontre imóveis até R$ 1 milhão';
        }

        // Description de cidade/bairro sem outros filtros (modelos fixos de SEO)
        $soLocalizacao = empty($tipoNomes) && empty($_GET['quartos']) && empty($_GET['rua']);
        if (!empty($suffix) && $soLocalizacao && !empty($addressComplete)) {
            return !empty($_GET['bairro'])
                ? "Imóveis até R$ 1 milhão em {$addressComplete}. Compare plantas, preços e empreendimentos e encontre o seu para morar ou investir."
                : "Imóveis até R$ 1 milhão em {$addressComplete}: apartamentos, casas e lançamentos. Compare preços e bairros e encontre o seu. Aqui você acha.";
        }

        // Localização
        if (!empty($addressComplete)) {
            $parts[] = 'em ' . $addressComplete;
        }

        // Quartos
        if (!empty($_GET['quartos'])) {
            $q = (int) $_GET['quartos'];
            $parts[] = 'com ' . ($q >= 4 ? '4 ou mais' : $q) . ' quarto' . ($q > 1 ? 's' : '');
        }

        $text = implode(' ', $parts);

        if (!empty($suffix)) {
            $text .= '.';
            $text .= ' ' . $suffix;
        }

        // Limita a 320 caracteres
        if (mb_strlen($text) > 315) {
            $text = mb_substr($text, 0, 312) . '...';
        }

        return $text;
    }



    /**
    * @description Build price range text based on GET parameters
    * @return string Formatted price range text
    */
    public static function buildPriceRange() {
        $precoMin = !empty($_GET['preco-min']) ? (int)$_GET['preco-min'] : 0;
        $precoMax = !empty($_GET['preco-max']) ? (int)$_GET['preco-max'] : 0;

        if ($precoMin > 0 && $precoMax > 0) {
            return 'Preços à partir de R$ ' . moeda($precoMin) . 
                   ' a R$ ' . moeda($precoMax);
        } elseif ($precoMin > 0) {
            return 'Preços à partir de R$ ' . moeda($precoMin);
        } elseif ($precoMax > 0) {
            return 'Preços até R$ ' . moeda($precoMax);
        }

        return '';
    }



    /**
    * @description Save or update search history
    * @param array $qImoveis Query results
    * @param string|null $urlCustom Custom URL (for AJAX requests)
    * @return void
    */
    public static function saveSearchHistory($qImoveis, $urlCustom = null) {

        if( count($qImoveis ?? []) === 0 ) {
            return; // Não salva buscas sem resultados
        }

        # ONLY SAVE IF LOCATION FILTER APPLIED
        if (empty($_GET['estado']) && empty($_GET['cidade']) && empty($_GET['bairro']) && empty($_GET['rua'])) {
            return;
        }


        # ONLY SAVE IF LOCATION FILTER APPLIED
        if (empty($_GET['estado']) || empty($_GET['cidade']) ) {
            return;
        }


        # SET TYPE OF SEARCH
        $tipoBusca = 'cidade';

        if (!empty($_GET['rua'])) {
            $tipoBusca = 'rua';
        } elseif (!empty($_GET['bairro'])) {
            $tipoBusca = 'bairro';
        }

        # GET FIRST IMOVEL FOR CORRECT DATA
        $qImovel = !empty($qImoveis) ? $qImoveis[0] : null;

        # GET DATA - ONLY IF FILTER APPLIED
        $estado     = !empty($_GET['estado']) ? strtoupper($_GET['estado']) : '';
        $slugCidade = !empty($_GET['cidade']) ? clean_string($_GET['cidade']) : '';
        $nomeCidade = '';

        if (!empty($slugCidade)) {
            $nomeCidade = $qImovel && !empty($qImovel->cidade) ? get_cidade_nome($qImovel->cidade) : ucwords($slugCidade);
        }

        $bairroRaw = !empty($_GET['bairro']) ? trim((string) $_GET['bairro']) : '';
        $slugBairro = $bairroRaw !== '' ? clean_string($bairroRaw) : '';
        $nomeBairro = '';
        if (!empty($slugBairro)) {
            $nomeBairro = $qImovel && !empty($qImovel->bairro) ? $qImovel->bairro : ucwords($bairroRaw);
        }

        $slugRua = !empty($_GET['rua']) ? clean_string($_GET['rua']) : '';
        $nomeRua = '';
        if (!empty($slugRua)) {
            $nomeRua = $qImovel && !empty($qImovel->endereco) ? $qImovel->endereco : ucwords($_GET['rua'] ?? '');
        }

        # URL FULL (CUSTOM FOR AJAX OR DEFAULT REQUEST_URI)
        $urlCompleta = $urlCustom ?? $_SERVER['REQUEST_URI'];
        
        # NORMALIZED URL - REMOVE PROTOCOL, HOST AND DIR BASE
        if (strpos($urlCompleta, 'http') === 0) {
            # IF IT CAME WITH PROTOCOL (http://localhost/direto-na-planta/...)
            $urlCompleta = parse_url($urlCompleta, PHP_URL_PATH) . 
                          (parse_url($urlCompleta, PHP_URL_QUERY) ? '?' . parse_url($urlCompleta, PHP_URL_QUERY) : '');
        }
        # REMOVE DIR BASE ON BEGINNING IF EXISTS
        $urlCompleta = preg_replace('#^' . preg_quote(DIR_BASE, '#') . '/#', '', $urlCompleta);


        # REMOVE THE FILTER ORDEM FROM URL
        $urlCompleta = preg_replace('/([&?])ordem=[^&]*/', '', $urlCompleta);

        # CLEAN POSSIBLE TRAILING ? OR &   
        $urlCompleta = rtrim($urlCompleta, '?&');



        # FILTERS ADDS (JSON)
        $filtros = [];
        $tipoImovel = $_GET['tipo_imovel'] ?? $_GET['categoria'] ?? '';
        if (!empty($tipoImovel)) $filtros['tipo_imovel'] = $tipoImovel;
        if (!empty($_GET['preco-min'])) $filtros['preco-min'] = $_GET['preco-min'];
        if (!empty($_GET['preco-max'])) $filtros['preco-max'] = $_GET['preco-max'];
        if (!empty($_GET['quartos']))   $filtros['quartos']   = $_GET['quartos'];
        if (!empty($_GET['banheiros'])) $filtros['banheiros'] = $_GET['banheiros'];
        if (!empty($_GET['garagens']))  $filtros['garagens']  = $_GET['garagens'];
        if (!empty($_GET['area-min']))  $filtros['area-min']  = $_GET['area-min'];
        if (!empty($_GET['area-max']))  $filtros['area-max']  = $_GET['area-max'];
        
        $filtrosJson = !empty($filtros) ? json_encode($filtros, JSON_UNESCAPED_UNICODE) : null;


        # TOTAL RESULTS
        $totalResultados = count($qImoveis ?? []);

        # CHECK IF ALREADY EXISTS (SAME SEARCH - INCLUDING FILTERS)
        # USE RAW SQL TO HANDLE NULL AND EMPTY STRINGS CORRECTLY
        global $db;
        
        $bairroCondition = !empty($slugBairro) 
            ? "slug_bairro = '" . $db->escape($slugBairro) . "'" 
            : "(slug_bairro IS NULL OR slug_bairro = '')";
            
        $ruaCondition = !empty($slugRua) 
            ? "slug_rua = '" . $db->escape($slugRua) . "'" 
            : "(slug_rua IS NULL OR slug_rua = '')";
            
        $filtrosCondition = !empty($filtrosJson) 
            ? "filtros_aplicados = '" . $db->escape($filtrosJson) . "'" 
            : "(filtros_aplicados IS NULL OR filtros_aplicados = '')";
        
      

        $qCheck = BaseModel::find(BuscaHistorico::getTable())
        ->where('tipo_busca', $tipoBusca)
        ->where('estado', $estado)
        ->where('slug_cidade', $slugCidade)
        ->whereRaw($bairroCondition)
        ->whereRaw($ruaCondition)
        ->whereRaw($filtrosCondition);

        $existing = $qCheck->first();

        // BaseModel::debug();

        if ($existing) {

            # UPDATE: INCREMENT COUNTER
            $newCount = $existing->total_buscas + 1;
            
            $dataUpdate = [
                'total_buscas'       => $newCount,
                'total_resultados'   => $totalResultados,
                'filtros_aplicados'  => $filtrosJson
            ];

            BaseModel::update(BuscaHistorico::getTable(), $dataUpdate, $existing->id);

        } else {

            # INSERT: NEW SEARCH
            $dataInsert = [
                'tipo_busca'        => $tipoBusca,
                'estado'            => $estado,
                'slug_cidade'       => $slugCidade,
                'nome_cidade'       => $nomeCidade,
                'slug_bairro'       => $slugBairro,
                'nome_bairro'       => $nomeBairro,
                'slug_rua'          => $slugRua,
                'nome_rua'          => $nomeRua,
                'url_completa'      => $urlCompleta,
                'total_resultados'  => $totalResultados,
                'filtros_aplicados' => $filtrosJson,
                'total_buscas'      => 1
            ];
            
            BaseModel::insert(BuscaHistorico::getTable(), $dataInsert);
        }
    }



    /**
    * @description Get most searched locations from history
    * @param int $limit Number of results to return
    * @return array Formatted search history
    */
    public static function getSearchHistory($limit = 5, $hasFilters = false) {

        $query = BaseModel::find(BuscaHistorico::getTable())
            ->select('tipo_busca, estado, slug_cidade, nome_cidade, slug_bairro, nome_bairro, slug_rua, nome_rua, total_buscas, filtros_aplicados, url_completa')
            ->orderBy('total_buscas', 'DESC');

        if ($hasFilters) {
            $query->whereRaw("tipo_busca IN ('cidade', 'bairro')");
        }

        // Com filtros, agrupamos em PHP por chaves canônicas e limitamos depois.
        if ($hasFilters) {
            $results = $query->get();
        } else {
            $results = $query
                ->limit($limit)
                ->get();
        }

        if (empty($results)) {
            return [];
        }

        if ($hasFilters) {
            $grouped = [];

            foreach ($results as $item) {
                $filtrosArray = self::extractRelevantSearchFilters($item->filtros_aplicados ?? null);

                // Exibe apenas históricos com categoria definida.
                if (empty($filtrosArray['tipo_imovel'])) {
                    continue;
                }

                $tipoBusca  = trim((string) ($item->tipo_busca ?? ''));
                $estado     = strtoupper(trim((string) ($item->estado ?? '')));
                $slugCidade = trim((string) ($item->slug_cidade ?? ''));
                $nomeCidade = trim((string) ($item->nome_cidade ?? ''));
                $slugBairro = trim((string) ($item->slug_bairro ?? ''));
                $nomeBairro = trim((string) ($item->nome_bairro ?? ''));
                $tipoImovel = trim((string) ($filtrosArray['tipo_imovel'] ?? ''));
                $quartos    = trim((string) ($filtrosArray['quartos'] ?? ''));

                $groupKey = implode('|', [
                    $tipoBusca,
                    $estado,
                    $slugCidade,
                    $slugBairro,
                    $tipoImovel,
                    $quartos,
                ]);

                if (!isset($grouped[$groupKey])) {
                    $grouped[$groupKey] = [
                        'tipo_busca'   => $tipoBusca,
                        'estado'       => $estado,
                        'slug_cidade'  => $slugCidade,
                        'nome_cidade'  => $nomeCidade,
                        'slug_bairro'  => $slugBairro,
                        'nome_bairro'  => $nomeBairro,
                        'tipo_imovel'  => $tipoImovel,
                        'quartos'      => $quartos,
                        'url_completa' => trim((string) ($item->url_completa ?? '')),
                        'total_buscas' => 0,
                    ];
                }

                $grouped[$groupKey]['total_buscas'] += (int) ($item->total_buscas ?? 0);

                // Preserva uma URL de referência caso ainda não exista no grupo.
                if ($grouped[$groupKey]['url_completa'] === '' && !empty($item->url_completa)) {
                    $grouped[$groupKey]['url_completa'] = trim((string) $item->url_completa);
                }
            }

            if (empty($grouped)) {
                return [];
            }

            $grouped = array_values($grouped);
            usort($grouped, function ($a, $b) {
                $buscasA = (int) ($a['total_buscas'] ?? 0);
                $buscasB = (int) ($b['total_buscas'] ?? 0);

                if ($buscasA === $buscasB) {
                    return 0;
                }

                return $buscasB <=> $buscasA;
            });

            $grouped = array_slice($grouped, 0, max(1, (int) $limit));

            $formatted = [];

            foreach ($grouped as $item) {
                $tipoBusca  = (string) ($item['tipo_busca'] ?? '');
                $nomeCidade = trim((string) ($item['nome_cidade'] ?? ''));
                $nomeBairro = trim((string) ($item['nome_bairro'] ?? ''));
                $estado     = trim((string) ($item['estado'] ?? ''));
                $tipoImovel = trim((string) ($item['tipo_imovel'] ?? ''));
                $quartos    = trim((string) ($item['quartos'] ?? ''));

                $descTipoImovel = getImovelCategoria($tipoImovel);

                $labelBase = '';
                if ($tipoBusca === 'bairro' && $nomeBairro !== '') {
                    $labelBase = $descTipoImovel . " no bairro {$nomeBairro}";
                } else {
                    $labelBase = $descTipoImovel . " em {$nomeCidade}";
                }

                if ($quartos !== '') {
                    $quartosNum = (int) $quartos;
                    if ($quartosNum > 0) {
                        $labelBase .= " com {$quartosNum} quarto" . ($quartosNum > 1 ? 's' : '');
                    }
                }

                $formatted[] = [
                    'type'      => $tipoBusca,
                    'estado'    => $estado,
                    'cidade'    => $nomeCidade,
                    'bairro'    => $nomeBairro,
                    'text'      => $tipoBusca === 'bairro' ? $nomeBairro : $nomeCidade,
                    'label'     => $tipoBusca === 'bairro'
                        ? 'Bairro, ' . $nomeCidade . ' - ' . $estado
                        : 'Cidade, ' . $nomeCidade . ' - ' . $estado,
                    'label_full' => trim($labelBase),
                    'url_completa' => self::buildCanonicalSearchHistoryUrl(
                        (string) ($item['url_completa'] ?? ''),
                        $tipoImovel,
                        $quartos
                    ),
                    'total_buscas' => (int) ($item['total_buscas'] ?? 0),
                ];
            }

            return $formatted;
        }

        $formatted = [];
        
        foreach ($results as $item) {

            $data = [
                'type'   => $item->tipo_busca,
                'estado' => $item->estado,
                'cidade' => $item->nome_cidade,
            ];
            

            switch ($item->tipo_busca) {
                case 'cidade':
                    $data['text']       = $item->nome_cidade;
                    $data['label']      = 'Cidade, '.$item->nome_cidade.' - '.$item->estado;
                    $data['label_full'] = $item->nome_cidade.' - '.$item->estado;
                break;

                case 'bairro':
                    $data['text']       = $item->nome_bairro;
                    $data['label']      = 'Bairro, '.$item->nome_cidade.' - '.$item->estado;
                    $data['label_full'] = $item->nome_bairro.', '.$item->nome_cidade.' - '.$item->estado;
                    $data['bairro']     = $item->nome_bairro;
                break;

                case 'rua':
                    $data['text']       = $item->nome_rua;
                    $data['label']      = $item->nome_cidade.' - '.$item->estado;
                    $data['label_full'] = $item->nome_rua.', '.(!empty($item->nome_bairro) ? $item->nome_bairro.', ':'') . $item->nome_cidade.' - '.$item->estado;
                    $data['rua']        = $item->nome_rua;

                    if (!empty($item->nome_bairro)) $data['bairro'] = $item->nome_bairro;
                break;
            }


            # ADD FILTERS INFO TO LABEL FULL IF APPLICABLE
            if( $hasFilters && ($item->tipo_busca == 'cidade' || $item->tipo_busca == 'bairro') ) {

                $filtrosArray = [];
                if (!empty($item->filtros_aplicados)) {
                    $filtrosArray = json_decode($item->filtros_aplicados, true);
                }

                # No bloco com filtros, oculta históricos que não possuem tipo de imóvel
                if (empty($filtrosArray['tipo_imovel'])) {
                    continue;
                }

                if ($item->tipo_busca == 'bairro' && !empty($item->nome_bairro)) {
                    $data['label_full'] = "Imóveis à venda no bairro {$item->nome_bairro} - {$item->nome_cidade}";
                } else {
                    $data['label_full'] = "Imóveis à venda em {$item->nome_cidade}";
                }


                if( !empty( $filtrosArray ) ) {

                    $descTipoImovel = getImovelCategoria($filtrosArray['tipo_imovel']);

                    $data['label_full'] = $item->tipo_busca == 'bairro' && !empty($item->nome_bairro)
                        ? $descTipoImovel." no bairro {$item->nome_bairro} - {$item->nome_cidade}"
                        : $descTipoImovel." em {$item->nome_cidade}";

                    if( isset( $filtrosArray['quartos'] ) ){
                        $data['label_full'] .= " com {$filtrosArray['quartos']} quarto" . ( $filtrosArray['quartos'] > 1 ? "s" : "" );
                    }

                    // if( isset( $filtrosArray['preco-min'] ) && isset( $filtrosArray['preco-max'] ) ) {
                    //     $data['label_full'] .= " com preços entre R$ " . moeda( $filtrosArray['preco-min'] ) . " e R$ " . moeda( $filtrosArray['preco-max'] );
                    // } elseif( isset( $filtrosArray['preco-min'] ) ) {
                    //     $data['label_full'] .= " com preços a partir de R$ " . moeda( $filtrosArray['preco-min'] );
                    // } elseif( isset( $filtrosArray['preco-max'] ) ) {
                    //     $data['label_full'] .= " com preços até R$ " . moeda( $filtrosArray['preco-max'] );
                    // }
                }

                $data['url_completa'] = $item->url_completa;
            }



            $formatted[] = $data;
        }

        return $formatted;
    }


    /**
    * @description Extract only relevant filters for search history grouping
    * @param string|null $filtrosJson JSON string from DB
    * @return array Relevant normalized filters
    */
    private static function extractRelevantSearchFilters($filtrosJson): array {
        $filtrosArray = [];

        if (!empty($filtrosJson)) {
            $decoded = json_decode((string) $filtrosJson, true);
            if (is_array($decoded)) {
                $filtrosArray = $decoded;
            }
        }

        $tipoImovel = trim((string) ($filtrosArray['tipo_imovel'] ?? ''));
        $quartos = trim((string) ($filtrosArray['quartos'] ?? ''));

        if ($quartos !== '' && !ctype_digit($quartos)) {
            $quartos = '';
        }

        return [
            'tipo_imovel' => $tipoImovel,
            'quartos' => $quartos,
        ];
    }


    /**
    * @description Build canonical URL keeping only relevant params
    * @param string $rawUrl Stored URL from history
    * @param string $tipoImovel Category filter
    * @param string $quartos Bedrooms filter
    * @return string Canonical URL without irrelevant params
    */
    private static function buildCanonicalSearchHistoryUrl(string $rawUrl, string $tipoImovel, string $quartos): string {
        $rawUrl = trim($rawUrl);

        $path = '';
        if ($rawUrl !== '') {
            $path = (string) parse_url($rawUrl, PHP_URL_PATH);

            if ($path === '' && strpos($rawUrl, '?') !== false) {
                $path = explode('?', $rawUrl, 2)[0] ?? '';
            }

            if ($path === '') {
                $path = $rawUrl;
            }
        }

        $params = [];
        if ($tipoImovel !== '') {
            $params['tipo_imovel'] = $tipoImovel;
        }

        if ($quartos !== '') {
            $params['quartos'] = $quartos;
        }

        $query = !empty($params) ? http_build_query($params) : '';

        if ($path === '') {
            return $query !== '' ? ('?' . $query) : '';
        }

        return $query !== '' ? ($path . '?' . $query) : $path;
    }





    



    /**
    * @description Save recent search to cookies
    * @param int $maxRecent Maximum number of recent searches to keep (default: 5)
    * @return void
    */
    public static function saveRecentSearch($maxRecent = 5) {
        
        // Só salva se houver filtro de localização
        if (empty($_GET['estado']) && empty($_GET['cidade']) && empty($_GET['bairro']) && empty($_GET['rua'])) {
            return;
        }

        // Valida filtros de localização obrigatórios
        if (empty($_GET['estado']) || empty($_GET['cidade']) ) {
            return;
        }

        // Determinar tipo de busca
        $tipoBusca = 'cidade';
        if (!empty($_GET['rua'])) {
            $tipoBusca = 'rua';
        } elseif (!empty($_GET['bairro'])) {
            $tipoBusca = 'bairro';
        }

        // Montar dados da busca atual
        $currentSearch = [
            'type'   => $tipoBusca,
            'estado' => !empty($_GET['estado']) ? strtoupper($_GET['estado']) : '',
            'cidade' => !empty($_GET['cidade']) ? clean_string($_GET['cidade']) : '',
        ];

        if (!empty($_GET['bairro'])) {
            $currentSearch['bairro'] = $_GET['bairro'];
        }

        if (!empty($_GET['rua'])) {
            $currentSearch['rua'] = $_GET['rua'];
        }

        // Adicionar timestamp
        $currentSearch['timestamp'] = time();

        // Recuperar buscas recentes existentes
        $recentSearches = self::getRecentSearches();

        // Remover busca duplicada (mesma localização)
        $recentSearches = array_filter($recentSearches, function($search) use ($currentSearch) {
            return !($search['type'] === $currentSearch['type'] &&
                     $search['estado'] === $currentSearch['estado'] &&
                     $search['cidade'] === $currentSearch['cidade'] &&
                     ($search['bairro'] ?? '') === ($currentSearch['bairro'] ?? '') &&
                     ($search['rua'] ?? '') === ($currentSearch['rua'] ?? ''));
        });

        // Adicionar nova busca no início do array
        array_unshift($recentSearches, $currentSearch);

        // Limitar número de buscas recentes
        $recentSearches = array_slice($recentSearches, 0, $maxRecent);

        // Salvar no cookie (válido por 30 dias)
        $cookieValue = json_encode($recentSearches, JSON_UNESCAPED_UNICODE);
        setcookie('recent_searches', $cookieValue, time() + (30 * 24 * 60 * 60), '/');
    }



    /**
    * @description Get recent searches from cookies
    * @return array Array of recent searches
    */
    public static function getRecentSearches() {
        if (!isset($_COOKIE['recent_searches'])) {
            return [];
        }

        $searches = json_decode($_COOKIE['recent_searches'], true);
        
        if (!is_array($searches)) {
            return [];
        }

        return $searches;
    }



    /**
    * @description Clear recent searches cookie
    * @return void
    */
    public static function clearRecentSearches() {
        setcookie('recent_searches', '', time() - 3600, '/');
    }

    


    /**
    * @description Save filter preferences (cidade, categoria, quartos) to cookies
    *              for personalized content recommendations in other parts of the site.
    *              Preserves existing cookie values when a filter is not present in the current search.
    * @return void
    */
    public static function saveFilterPreferences() {

        // Carregar preferências já salvas no cookie
        $prefs = [];
        if (isset($_COOKIE['filter_prefs'])) {
            $decoded = json_decode($_COOKIE['filter_prefs'], true);
            if (is_array($decoded)) {
                $prefs = $decoded;
            }
        }

        $hasAnyFilter = false;

        // Estado
        if (!empty($_GET['estado'])) {
            $prefs['estado'] = strtolower($_GET['estado']);
            $hasAnyFilter = true;
        }

        // Cidade
        if (!empty($_GET['cidade'])) {
            $prefs['cidade'] = clean_string($_GET['cidade']);
            $hasAnyFilter = true;
        }

        // Tipo imovel
        if (!empty($_GET['tipo_imovel'])) {
            $prefs['tipo_imovel'] = $_GET['tipo_imovel'];
            $hasAnyFilter = true;
        }

        // Quartos
        if (!empty($_GET['quartos'])) {
            $prefs['quartos'] = (int) $_GET['quartos'];
            $hasAnyFilter = true;
        }

        // Só salva se pelo menos um dos filtros estiver presente na busca atual
        if (!$hasAnyFilter) {
            return;
        }

        $cookieValue = json_encode($prefs, JSON_UNESCAPED_UNICODE);
        setcookie('filter_prefs', $cookieValue, time() + (30 * 24 * 60 * 60), '/'); // Válido por 30 dias
    }


    /**
    * @description Get filter preferences from cookies
    * @return array Associative array with cidade, tipo_imovel, quartos (empty array if no cookie)
    */
    public static function getFilterPreferences() {
        if (!isset($_COOKIE['filter_prefs'])) {
            return [];
        }

        $prefs = json_decode($_COOKIE['filter_prefs'], true);

        if (!is_array($prefs)) {
            return [];
        }

        return $prefs;
    }


    /**
    * @description Clear user preferences cookie
    * @return void
    */
    public static function clearUserPreferences() {
        setcookie('filter_prefs', '', time() - 3600, '/');
    }




    /**
    * @description Get Imoveis lançamentos
    * @return object
    */
    public static function getImoveisLancamentos(int $limit = 20) {

        global $tables, $_param;

        $lancamentoDias = (int) ($_param['imovel-lancamento-dias'] ?? 180);

        $qImoveis = [];

        // Subquery: para cada empreendimento, pega APENAS o imóvel mais barato
        // (ou o de menor ID em caso de empate no preço).
        // Isso evita mostrar 10 unidades do mesmo empreendimento.
        $subqueryImovelUnico = "
            i.id = (
                SELECT i2.id
                FROM {$tables['IMOVEIS']} i2
                WHERE i2.id_empreendimento = i.id_empreendimento
                  AND i2.status = 1
                ORDER BY i2.preco ASC, i2.id ASC
                LIMIT 1
            )
        ";

        $qImoveis = BaseModel::find(Imovel::getTable() . ' AS i')
        ->select('
        i.id, i.titulo, i.permalink, i.carac_metragem, i.carac_quartos, i.carac_banheiros, i.carac_garagens, i.preco, i.id_empreendimento, i.planta_tipo, i.imagem_capa, i.destaque, i.valor_abaixo_mercado,
        e.titulo AS empreendimento, e.categoria, e.bairro, e.cidade, e.estado, e.endereco, e.numero, e.data_lancamento, e.para_investidor, 
        COALESCE(cco.nome, c.nome_fantasia) AS construtora_nome
        ')
        ->join($tables['EMPREENDIMENTOS'] . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
        ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'LEFT')
        ->join($tables['CORRETORES_CONSTRUTORAS'] . ' AS cco', 'cco.id = e.id_construtora_corretor', 'LEFT')
        ->join($tables['ANUNCIANTE_CONTAS'] . ' AS ac', 'ac.id = cco.id_conta', 'LEFT')
        ->join($tables['PLANOS_ANUNCIOS'] . ' AS p', 'p.id = COALESCE(c.id_plano, ac.id_plano)', 'LEFT')
        ->where('i.status', 1)
        ->whereRaw($subqueryImovelUnico)
        ->whereRaw("e.data_lancamento IS NOT NULL AND e.data_lancamento <> '' AND DATEDIFF(CURDATE(), e.data_lancamento) <= {$lancamentoDias}")
        // ->orderBy('DATE(i.criado)', 'DESC') // FUTURO: ordenar por data de criação
        ->orderBy('p.ordem_visibilidade', 'DESC')
        ->limit($limit)
        ->get();

        return $qImoveis;
    }




    /**
    * @description Calculate pagination data for properties listing
    * @param object $query Query builder instance
    * @return array Array with HTML, total items, offset and metadata
    */
    public static function getPagination($query) {
        
        # VALIDATE AND SET PAGE NUMBER
        $page = max(1, (int)($_GET['page'] ?? 1));

        $ipp = self::getItemsPerPage();
        

        # GET TOTAL COUNT (clone query to preserve original)
        $queryCount = clone $query;
        $totalItems = $queryCount->count();
    
        # CALCULATE TOTAL PAGES
        $totalPages  = $totalItems > 0 ? ceil($totalItems / $ipp) : 1;
        
        # ENSURE PAGE IS WITHIN VALID RANGE
        if ($page > $totalPages) $page = $totalPages;

        # CALCULATE OFFSET
        $offset = ($page - 1) * $ipp;

        
        $hasNextPage = $page < $totalPages;
        $hasPrevPage = $page > 1;

        # BUILD PAGINATION INFO
        $paginationMetadata = [
            'current_page'   => $page,
            'per_page'       => $ipp,
            'total_items'    => $totalItems,
            'total_pages'    => $totalPages,
            'has_next_page'  => $hasNextPage,
            'has_prev_page'  => $hasPrevPage,
            'next_page'      => $hasNextPage ? $page + 1 : null,
            'prev_page'      => $hasPrevPage ? $page - 1 : null,
            'from'           => $totalItems > 0 ? $offset + 1 : 0,
            'to'             => $totalItems > 0 ? min($offset + $ipp, $totalItems) : 0,
        ];

        # GENERATE HTML PAGINATION
        $htmlPagination = $totalItems > 0 ? self::renderPagination($paginationMetadata) : '';

        return [
            'html'        => $htmlPagination,
            'total_items' => $totalItems,
            'offset'      => $offset,
        ];
    }



    /**
    * @description Generate pagination HTML for front-end
    * @param array $pagination Pagination data from getPaginated()
    * @param int $midRange Number of pages to show around current page
    * @return string HTML pagination
    */
    public static function renderPagination($pagination, $midRange = 4) {
        if ($pagination['total_pages'] <= 1) {
            return '';
        }

        $currentPage = $pagination['current_page'];
        $totalPages  = $pagination['total_pages'];

        # BUILD QUERY STRING WITHOUT PAGE
        $queryString = '';

        if (!empty($_GET)) {
            $params = $_GET;
            unset($params['page']);
            unset($params['estado']);
            unset($params['cidade']);
            unset($params['bairro']);
            unset($params['rua']);
            if (!empty($params)) {
                $queryString = '&' . http_build_query($params);
            }
        }

        $html = '<nav class="pagination" role="navigation" aria-label="pagination">';
        $html .= '<ul class="pagination-list">';

        # PREVIOUS BUTTON
        if ($pagination['has_prev_page']) {
            $html .= '<li><a href="?page=' . $pagination['prev_page'] . $queryString . '" class="pagination-previous" data-page="' . $pagination['prev_page'] . '"><i class="fa fa-chevron-left"></i> </a></li>';
        } else {
            $html .= '<li><a href="#" class="pagination-previous is-disabled"><i class="fa fa-chevron-left"></i> </a></li>';
        }

        # CALCULATE RANGE
        $startRange = max(1, $currentPage - floor($midRange / 2));
        $endRange   = min($totalPages, $currentPage + floor($midRange / 2));

        # ADJUST IF AT EDGES
        if ($startRange <= 1) {
            $endRange   = min($totalPages, $midRange);
            $startRange = 1;
        }
        if ($endRange >= $totalPages) {
            $startRange = max(1, $totalPages - $midRange + 1);
            $endRange   = $totalPages;
        }

        # FIRST PAGE
        if ($startRange > 1) {
            $html .= '<li><a href="?page=1' . $queryString . '" class="pagination-link" data-page="1">1</a></li>';

            if ($startRange > 2) {
                $html .= '<li><span class="pagination-ellipsis">&hellip;</span></li>';
            }
        }

        # PAGE NUMBERS
        for ($i = $startRange; $i <= $endRange; $i++) {
            if ($i == $currentPage) {
                $html .= '<li><a href="?page=' . $i . $queryString . '" class="pagination-link is-active" data-page="' . $i . '">' . $i . '</a></li>';
            } else {
                $html .= '<li><a href="?page=' . $i . $queryString . '" class="pagination-link" data-page="' . $i . '">' . $i . '</a></li>';
            }
        }

        # LAST PAGE
        if ($endRange < $totalPages) {
            if ($endRange < $totalPages - 1) {
                $html .= '<li><span class="pagination-ellipsis">&hellip;</span></li>';
            }
            $html .= '<li><a href="?page=' . $totalPages . $queryString . '" class="pagination-link" data-page="' . $totalPages . '">' . $totalPages . '</a></li>';
        }

        # NEXT BUTTON
        if ($pagination['has_next_page']) {
            $html .= '<li><a href="?page=' . $pagination['next_page'] . $queryString . '" class="pagination-next" data-page="' . $pagination['next_page'] . '"><i class="fa fa-chevron-right"></i></a></li>';
        } else {
            $html .= '<li><a href="#" class="pagination-next is-pointer-off"><i class="fa fa-chevron-right"></i></a></li>';
        }

        $html .= '</ul>';
        $html .= '</nav>';

        return $html;
    }


}
