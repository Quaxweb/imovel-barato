<?php

namespace App\Controllers;

require_once APP_MODELS . 'Imovel.php';
require_once APP_MODELS . 'Banner.php';
require_once APP_MODELS . 'BannerPublicidade.php';
require_once APP_MODELS . 'Construtora.php';
require_once APP_MODELS . 'Blog.php';

use App\Models\BaseModel;
use App\Models\Banner;
use App\Models\BannerPublicidade;
use App\Models\Imovel;
use App\Models\Construtora;
use App\Models\Blog;


class IndexController {
    
    public static function index($viewFile) {

        global $tables, $MOBILE;

        // true envia os quick-links para o mapa; false mantém a listagem de imóveis.
        $quickLinksParaMapa = true;

        $qBanners = [];
        $qBlog    = [];
        $qConstrutoras = [];


        # GET BANNERS

        $qBanners = BaseModel::find(Banner::getTable())
        ->where('status', 1)
        ->orderBy('ordem', 'asc')
        ->get();


        # PUBLICIDADES

        $qPublicidades = BannerPublicidade::getPublicidadesAgrupadas();


        $cidadesComMaisImoveis = BaseModel::find(Imovel::getTable() . ' AS i')
            ->select('e.estado, e.busca_cidade AS cidade_slug, ci.nome AS cidade_nome, COUNT(i.id) AS total_imoveis')
            ->join($tables['EMPREENDIMENTOS'] . ' AS e', 'e.id = i.id_empreendimento', 'INNER')
            ->join($tables['CIDADES'] . ' AS ci', 'ci.id = e.cidade', 'LEFT')
            ->where('i.status', 1)
            ->whereRaw("e.busca_cidade IS NOT NULL AND TRIM(e.busca_cidade) <> ''")
            ->whereRaw("e.estado IS NOT NULL AND TRIM(e.estado) <> ''")
            ->groupBy(['e.estado', 'e.busca_cidade', 'ci.nome'])
            ->orderBy('total_imoveis', 'desc')
            ->orderBy('ci.nome', 'asc')
            ->limit(7)
            ->get() ?: [];

        $qQuickLinksCidades = [];
        foreach ($cidadesComMaisImoveis as $cidade) {
            $cidadeSlug = trim((string) ($cidade->cidade_slug ?? ''));
            $estado = strtolower(trim((string) ($cidade->estado ?? '')));

            if ($cidadeSlug === '' || $estado === '') {
                continue;
            }

            $qQuickLinksCidades[] = [
                'nome' => trim((string) ($cidade->cidade_nome ?? '')) ?: ucwords(str_replace('-', ' ', $cidadeSlug)),
                'url'  => $quickLinksParaMapa
                    ? route('busque-no-mapa', ['estado' => $estado, 'cidade' => $cidadeSlug])
                    : route('imoveis', ['estado' => $estado, 'cidade' => $cidadeSlug]),
            ];
        }



        # COLUNAS COMUNS PARA SELECTS DE IMÓVEIS

        $selectImoveis = '
        i.id, i.titulo, i.permalink, i.carac_metragem, i.carac_quartos, i.carac_banheiros, i.carac_garagens, i.preco, i.id_empreendimento, i.destaque, i.valor_abaixo_mercado, i.planta_tipo, i.imagem_capa,
        COALESCE(m.pagina_imovel_total, 0) AS pagina_imovel_total,
        e.titulo AS empreendimento, e.categoria, e.bairro, e.cidade, e.estado, e.endereco, e.numero, e.data_lancamento, e.para_investidor,
        COALESCE(cco.nome, c.nome_fantasia) AS construtora_nome
        ';


        # FUNÇÃO GENÉRICA: busca imóveis por plano com cotas e cascata de sobras
        # $planosCotas = [idPlano => percentual, ...] ordenado por prioridade (maior primeiro)
        # $extraWhereRaw = condição SQL adicional (ex.: filtro de categorias)
        # $umPorConstrutoraPlanos = planos onde só 1 imóvel aleatório por construtora

        $fetchImoveisPorPlanoCascata = function(int $limite, array $planosCotas, string $extraWhereRaw = '', array $umPorConstrutoraPlanos = []) use ($tables, $selectImoveis) {

            // Calcula limites base por plano e ajusta arredondamento no primeiro
            $limitesBase = [];
            $somaLimites = 0;

            foreach ($planosCotas as $idPlano => $percentual) {
                $limitesBase[$idPlano] = (int) floor($limite * $percentual);
                $somaLimites += $limitesBase[$idPlano];
            }

            $restante = $limite - $somaLimites;
            if ($restante > 0) {
                $primeiroPlan = array_key_first($limitesBase);
                $limitesBase[$primeiroPlan] += $restante;
            }

            // Busca com cascata de sobras
            $resultado = [];
            $idsUsados = [];
            $sobraAnterior = 0;

            foreach ($limitesBase as $idPlano => $limiteBase) {
                $limiteAtual = $limiteBase + $sobraAnterior;

                if ($limiteAtual <= 0) {
                    $sobraAnterior = 0;
                    continue;
                }

                // Monta subquery base (reaproveitada nos dois casos)
                $queryBase = BaseModel::find(Imovel::getTable() . ' AS i')
                    ->select($selectImoveis)
                    ->join($tables['EMPREENDIMENTOS'] . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
                    ->join($tables['IMOVEIS_METRICAS'] . ' AS m', 'm.id_imovel = i.id', 'LEFT')
                    ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'LEFT')
                    ->join($tables['CORRETORES_CONSTRUTORAS'] . ' AS cco', 'cco.id = e.id_construtora_corretor', 'LEFT')
                    ->join($tables['ANUNCIANTE_CONTAS'] . ' AS ac', 'ac.id = cco.id_conta', 'LEFT')
                    ->join($tables['PLANOS_ANUNCIOS'] . ' AS p', 'p.id = COALESCE(c.id_plano, ac.id_plano)', 'LEFT')
                    ->where('i.status', 1)
                    ->whereRaw('COALESCE(c.id_plano, ac.id_plano) = ' . (int) $idPlano);

                if ($extraWhereRaw) {
                    $queryBase->whereRaw($extraWhereRaw);
                }

                if (!empty($idsUsados)) {
                    $queryBase->whereRaw('i.id NOT IN (' . implode(',', $idsUsados) . ')');
                }

                if (in_array($idPlano, $umPorConstrutoraPlanos)) {
                    // 1 imóvel aleatório por construtora: primeiro sorteia as construtoras,
                    // depois pega 1 imóvel aleatório de cada uma
                    $qConstrutoras = BaseModel::find($tables['CONSTRUTORAS'] . ' AS c')
                        ->select('c.id')
                        ->join($tables['EMPREENDIMENTOS'] . ' AS e', 'e.id_construtora = c.id', 'INNER')
                        ->join(Imovel::getTable() . ' AS i', 'i.id_empreendimento = e.id', 'INNER')
                        ->where('i.status', 1)
                        ->where('c.id_plano', $idPlano)
                        ->orderBy('RAND()')
                        ->limit($limiteAtual);

                    if (!empty($idsUsados)) {
                        $qConstrutoras->whereRaw('i.id NOT IN (' . implode(',', $idsUsados) . ')');
                    }

                    $qConstrutoras = $qConstrutoras->get();

                    $encontrados = [];
                    if ($qConstrutoras) {
                        foreach ($qConstrutoras as $construtora) {
                            $imovel = BaseModel::find(Imovel::getTable() . ' AS i')
                                ->select($selectImoveis)
                                ->join($tables['EMPREENDIMENTOS'] . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
                                ->join($tables['IMOVEIS_METRICAS'] . ' AS m', 'm.id_imovel = i.id', 'LEFT')
                                ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'LEFT')
                                ->join($tables['CORRETORES_CONSTRUTORAS'] . ' AS cco', 'cco.id = e.id_construtora_corretor', 'LEFT')
                                ->join($tables['ANUNCIANTE_CONTAS'] . ' AS ac', 'ac.id = cco.id_conta', 'LEFT')
                                ->join($tables['PLANOS_ANUNCIOS'] . ' AS p', 'p.id = COALESCE(c.id_plano, ac.id_plano)', 'LEFT')
                                ->where('i.status', 1)
                                ->where('e.id_construtora', (int) $construtora->id)
                                ->orderBy('RAND()')
                                ->limit(1)
                                ->get();

                            if ($imovel && count($imovel) > 0) {
                                $encontrados[] = $imovel[0];
                            }
                        }
                    }
                } else {
                    $queryBase
                        ->orderBy('RAND()')
                        ->limit($limiteAtual);

                    $encontrados = $queryBase->get() ?: [];
                }

                $resultado      = array_merge($resultado, $encontrados);
                $idsUsados      = array_merge($idsUsados, array_map(function($item) { return (int) $item->id; }, $encontrados));
                $sobraAnterior  = max(0, $limiteAtual - count($encontrados ?? []));
            }

            return $resultado;
        };


        # GET IMÓVEIS - OPORTUNIDADES EM DESTAQUE
        # Prioriza destaques por visibilidade do plano e depois por visualizações dos últimos 30 dias.

        $qImoveis = BaseModel::find(Imovel::getTable() . ' AS i')
            ->select($selectImoveis . ', COALESCE(eventos_30_dias.pagina_imovel_30_dias, 0) AS pagina_imovel_30_dias')
            ->join($tables['EMPREENDIMENTOS'] . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
            ->join($tables['IMOVEIS_METRICAS'] . ' AS m', 'm.id_imovel = i.id', 'LEFT')
            ->join(
                '(SELECT id_imovel, COUNT(*) AS pagina_imovel_30_dias
                  FROM ' . $tables['IMOVEIS_EVENTOS'] . "
                  WHERE tipo_evento = 'pagina_imovel'
                    AND criado >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                  GROUP BY id_imovel) AS eventos_30_dias",
                'eventos_30_dias.id_imovel = i.id',
                'LEFT'
            )
            ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'LEFT')
            ->join($tables['CORRETORES_CONSTRUTORAS'] . ' AS cco', 'cco.id = e.id_construtora_corretor', 'LEFT')
            ->join($tables['ANUNCIANTE_CONTAS'] . ' AS ac', 'ac.id = cco.id_conta', 'LEFT')
            ->join($tables['PLANOS_ANUNCIOS'] . ' AS p', 'p.id = COALESCE(c.id_plano, ac.id_plano)', 'LEFT')
            ->where('i.status', 1)
            ->orderBy('i.destaque', 'desc')
            ->orderBy('CASE WHEN i.destaque = 1 THEN p.ordem_visibilidade END', 'desc')
            ->orderBy('COALESCE(eventos_30_dias.pagina_imovel_30_dias, 0)', 'desc')
            ->orderBy('p.ordem_visibilidade', 'desc')
            ->orderBy('RAND()')
            ->limit(40)
            ->get();


        




        # GET IMÓVEIS APARTAMENTOS COM PRIORIDADE POR PLANO 5 > 4 > 3 > 2 | NOT 1
        # CATEGORIAS 13, 14, 16, 20
        # Se existir cookie de preferências (filter_prefs), filtra por estado/cidade/quartos

        $filtroCategoriasApartamento = '(e.categoria IN (13,14,16,20) OR FIND_IN_SET(13, e.categoria) > 0 OR FIND_IN_SET(14, e.categoria) > 0 OR FIND_IN_SET(16, e.categoria) > 0 OR FIND_IN_SET(20, e.categoria) > 0)';

        // Aplica filtros do cookie de preferências (estado, cidade, quartos)
        // Esses filtros são usados APENAS na primeira passagem (cascata por plano).
        // O fallback abaixo ignora esses filtros para garantir que sempre haja resultados.
        $filterPrefs = [];
        $filtroExtraApartamento = '';
        if (isset($_COOKIE['filter_prefs'])) {
            $decoded = json_decode($_COOKIE['filter_prefs'], true);
            if (is_array($decoded)) {
                $filterPrefs = $decoded;
            }
        }

        if (!empty($filterPrefs['estado'])) {
            $filtroExtraApartamento .= " AND e.estado = '" . BaseModel::escape(strtolower($filterPrefs['estado'])) . "'";
        }
        if (!empty($filterPrefs['cidade'])) {
            $filtroExtraApartamento .= " AND e.busca_cidade = '" . BaseModel::escape($filterPrefs['cidade']) . "'";
        }
        if (!empty($filterPrefs['quartos'])) {
            $quartosValor = (int) $filterPrefs['quartos'];
            if ($quartosValor >= 4) {
                $filtroExtraApartamento .= ' AND i.carac_quartos >= ' . $quartosValor;
            } else {
                $filtroExtraApartamento .= ' AND i.carac_quartos = ' . $quartosValor;
            }
        }

        // Primeira passagem: cascata por plano COM filtros de preferência

        // $qImoveisApartamentos = $fetchImoveisPorPlanoCascata(40, [
        //     5 => 0.50, // Expansao
        //     4 => 0.30, // Performance
        //     3 => 0.20, // Visibilidade
        // ], $filtroCategoriasApartamento . $filtroExtraApartamento);


        $qImoveisApartamentos = $fetchImoveisPorPlanoCascata(40, [
            4 => 0.50, // Performance
            3 => 0.30, // Visibilidade
            2 => 0.20, // Presenca
        ], $filtroCategoriasApartamento . $filtroExtraApartamento, [2]);

        // Fallback 1: se não atingiu 20, completa na mesma cidade/estado
        // (remove apenas o filtro de quartos para garantir variedade)
        $totalAtual = count($qImoveisApartamentos ?? []);

        if ($totalAtual < 40) {
            $idsExistentes = array_map(function($item) { return (int) $item->id; }, $qImoveisApartamentos ?: []);
            $restante = 40 - $totalAtual;

            // Monta filtro de localização para o fallback (sem quartos)
            $filtroFallback = $filtroCategoriasApartamento;
            if (!empty($filterPrefs['estado'])) {
                $filtroFallback .= " AND e.estado = '" . BaseModel::escape(strtolower($filterPrefs['estado'])) . "'";
            }
            if (!empty($filterPrefs['cidade'])) {
                $filtroFallback .= " AND e.busca_cidade = '" . BaseModel::escape($filterPrefs['cidade']) . "'";
            }

            $fallbackQuery = BaseModel::find(Imovel::getTable() . ' AS i')
                ->select($selectImoveis)
                ->join($tables['EMPREENDIMENTOS'] . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
                ->join($tables['IMOVEIS_METRICAS'] . ' AS m', 'm.id_imovel = i.id', 'LEFT')
                ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'LEFT')
                ->join($tables['CORRETORES_CONSTRUTORAS'] . ' AS cco', 'cco.id = e.id_construtora_corretor', 'LEFT')
                ->join($tables['ANUNCIANTE_CONTAS'] . ' AS ac', 'ac.id = cco.id_conta', 'LEFT')
                ->join($tables['PLANOS_ANUNCIOS'] . ' AS p', 'p.id = COALESCE(c.id_plano, ac.id_plano)', 'LEFT')
                ->where('i.status', 1)
                ->orderBy('p.ordem_visibilidade', 'DESC')
                ->orderBy('RAND()')
                ->limit($restante);

            if (!empty($idsExistentes)) {
                $fallbackQuery->whereRaw('i.id NOT IN (' . implode(',', $idsExistentes) . ')');
            }
            // Fallback mantém categoria + cidade/estado, mas SEM filtro de quartos
            $fallbackQuery->whereRaw($filtroFallback);

            $sobras = $fallbackQuery->get() ?: [];
            $qImoveisApartamentos = array_merge($qImoveisApartamentos ?: [], $sobras);
        }


        // Monta o link "Ver todos": estado/cidade viram path segments (route), tipo_imovel/quartos viram query string
        $routeParams = [];

        if (!empty($filterPrefs['estado'])) {
            $routeParams['estado'] = strtolower($filterPrefs['estado']);
        }
        if (!empty($filterPrefs['cidade'])) {
            $routeParams['cidade'] = $filterPrefs['cidade'];
        }

        $queryParams = ['tipo_imovel' => '14-13-16-20'];
        if (!empty($filterPrefs['quartos'])) {
            $queryParams['quartos'] = $filterPrefs['quartos'];
        }

        $linkSectionApartamentos = route('imoveis', $routeParams) . '?' . http_build_query($queryParams);





        # PRELOAD IMAGES EMP IN RESULTS - BEST PERFORMANCE (LIMIT 5 IMAGES EMP)
        # Inclui ambas as listas: oportunidades + apartamentos

        $empreendimentosIds = array_unique(array_merge(
            array_column($qImoveis ?: [], 'id_empreendimento'),
            array_column($qImoveisApartamentos ?: [], 'id_empreendimento')
        ));
        $todosImoveis   = array_merge($qImoveis ?: [], $qImoveisApartamentos ?: []);
        $imagesEmpCache = Imovel::preloadImagensPorEmpreendimentos($empreendimentosIds, 5, $todosImoveis);


        # GET CONSTRUTORAS

        $qConstrutoras = Construtora::getPublicas(null, null, true);


        # GET BLOG

        $qBlog = BaseModel::find(Blog::getTable())
        ->select('id, titulo, resumo, permalink, data, categorias')
        ->where('status', 1)
        ->where('data', '<=', date('Y-m-d'))
        ->orderBy('data', 'desc')
        ->limit( $MOBILE ? 1 : 3 )
        ->get();


        return view($viewFile, [
            'qBanners'      => $qBanners, 
            'qPublicidades' => $qPublicidades,
            'qQuickLinksCidades' => $qQuickLinksCidades,
            'qImoveis'      => $qImoveis, 
            'qImoveisApartamentos'      => $qImoveisApartamentos,
            'linkSectionApartamentos'   => $linkSectionApartamentos,
            'imagesEmpCache'=> $imagesEmpCache,
            'qConstrutoras' => $qConstrutoras, 
            'qBlog'         => $qBlog, 
        ]);
    }
}