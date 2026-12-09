<?php

/*
|--------------------------------------------------------------------------
| SET BASE MODEL
|--------------------------------------------------------------------------
*/

namespace App\Models;

require_once APP_MODELS . 'BaseModel.php';
require_once APP_MODELS . 'AnuncianteConta.php';


class Imovel extends BaseModel {

    public static function getTable() {
        global $tables;
        return $tables['IMOVEIS'];
    }

    /**
     * Buscar imagens do empreendimento
     * @param int $id_empreendimento ID do empreendimento
     * @param int|null $limit Quantidade de imagens a retornar (null = todas)
     * @param string $categoria Categoria das imagens (geral, fachada, etc)
     * @return array|object|string|false Resultado da consulta
     */
    public static function getImagens($id_empreendimento, $limit = null, $categoria = null) {
        global $tables;

        if (empty($id_empreendimento)) return false;
        
        $query = self::find($tables['EMPREENDIMENTOS_IMG'])
            ->select('arquivo, legenda')
            ->where('ativo', 1)
            ->where('id_galeria', $id_empreendimento);
        
        if ($categoria) {
            $query->where('categoria', $categoria);
        }
        
        $query->orderBy('ordem', 'asc');
        
        // Se limit = 1, retorna apenas o campo 'arquivo' da primeira imagem
        if ($limit == 1) {
            $result = $query->first();
            return $result ? $result->arquivo : null;
        }
        
        // Se limit > 1, retorna array de objetos limitado
        if ($limit > 1) {
            $query->limit($limit);
        }
        
        // Retorna todas as imagens ou limitadas
        return $query->get();
    }


    /**
     * Pré-carrega imagens de múltiplos empreendimentos para evitar N+1.
     *
     * Suporta priorização da imagem de capa do imóvel quando informado no
     * terceiro parâmetro (lista de imóveis ou IDs de imóveis).
     *
     * Retorna no formato:
     * [
     *   id_empreendimento => [
     *     (object) ['id_galeria' => ..., 'arquivo' => ..., 'legenda' => ..., 'ordem' => ...],
     *   ],
    *   'imovel_{id_imovel}' => [
    *     (object) ['id_galeria' => ..., 'arquivo' => ..., 'legenda' => ..., 'ordem' => ...],
    *   ],
     * ]
     *
     * @param array $empreendimentosIds Lista de IDs dos empreendimentos
     * @param int $limitPorEmpreendimento Limite de imagens por empreendimento
     * @param array $imoveis Lista de imóveis (objetos/arrays com id_empreendimento e imagem_capa) ou IDs de imóveis
     * @return array
     */
    public static function preloadImagensPorEmpreendimentos($empreendimentosIds = [], $limitPorEmpreendimento = 5, $imoveis = []) {
        global $db, $tables;

        if (empty($empreendimentosIds) || $limitPorEmpreendimento < 1) {
            return [];
        }

        $empreendimentosIds = array_unique(array_map('intval', $empreendimentosIds));
        $empreendimentosIds = array_filter($empreendimentosIds);

        if (empty($empreendimentosIds)) {
            return [];
        }

        // Mapa: imóvel => dados para priorizar capa específica por card.
        $dadosPorImovel = [];

        // Fallback legado para usos apenas por empreendimento.
        $capaPorEmpreendimento = [];

        if (!empty($imoveis) && is_array($imoveis)) {
            $primeiroItem = reset($imoveis);
            $isListaDeIds = is_numeric($primeiroItem);

            if ($isListaDeIds) {
                $idsImoveis = array_values(array_filter(array_unique(array_map('intval', $imoveis))));

                if (!empty($idsImoveis)) {
                    $idsImoveisSql = implode(',', $idsImoveis);
                    $rowsCapas = $db->get_results("SELECT id, id_empreendimento, imagem_capa FROM {$tables['IMOVEIS']} WHERE id IN ({$idsImoveisSql})");

                    if (!empty($rowsCapas)) {
                        foreach ($rowsCapas as $row) {
                            $idImovel = (int) ($row->id ?? 0);
                            $idEmp = (int) ($row->id_empreendimento ?? 0);
                            $idCapa = (int) ($row->imagem_capa ?? 0);

                            if ($idImovel > 0 && $idEmp > 0) {
                                $dadosPorImovel[$idImovel] = [
                                    'id_empreendimento' => $idEmp,
                                    'imagem_capa' => $idCapa,
                                ];
                            }

                            if ($idEmp > 0 && $idCapa > 0 && !isset($capaPorEmpreendimento[$idEmp])) {
                                $capaPorEmpreendimento[$idEmp] = $idCapa;
                            }
                        }
                    }
                }
            } else {
                foreach ($imoveis as $imovel) {
                    $idImovel = 0;
                    $idEmp = 0;
                    $idCapa = 0;

                    if (is_object($imovel)) {
                        $idImovel = (int) ($imovel->id ?? 0);
                        $idEmp = (int) ($imovel->id_empreendimento ?? 0);
                        $idCapa = (int) ($imovel->imagem_capa ?? 0);
                    } elseif (is_array($imovel)) {
                        $idImovel = (int) ($imovel['id'] ?? 0);
                        $idEmp = (int) ($imovel['id_empreendimento'] ?? 0);
                        $idCapa = (int) ($imovel['imagem_capa'] ?? 0);
                    }

                    if ($idImovel > 0 && $idEmp > 0) {
                        $dadosPorImovel[$idImovel] = [
                            'id_empreendimento' => $idEmp,
                            'imagem_capa' => $idCapa,
                        ];
                    }

                    if ($idEmp > 0 && $idCapa > 0 && !isset($capaPorEmpreendimento[$idEmp])) {
                        $capaPorEmpreendimento[$idEmp] = $idCapa;
                    }
                }
            }
        }

        $capaIds = array_values(array_filter(array_unique(array_map('intval', $capaPorEmpreendimento))));

        $idsString = implode(',', $empreendimentosIds);
        $sqlImagens = "
            SELECT id, id_galeria, arquivo, legenda, ordem
            FROM {$tables['EMPREENDIMENTOS_IMG']}
            WHERE ativo = 1
            AND (
                id_galeria IN ({$idsString})
                " . (!empty($capaIds) ? 'OR id IN (' . implode(',', $capaIds) . ')' : '') . "
            )
            ORDER BY id_galeria ASC, ordem ASC
        ";

        $todasImagens = $db->get_results($sqlImagens);
        if (empty($todasImagens)) {
            return [];
        }

        $imagensPorEmpreendimento = [];
        $imagemPorId = [];

        foreach ($todasImagens as $img) {
            $imgId = (int) ($img->id ?? 0);
            $idGaleria = (int) $img->id_galeria;

            if ($imgId > 0) {
                $imagemPorId[$imgId] = $img;
            }

            if (!isset($imagensPorEmpreendimento[$idGaleria])) {
                $imagensPorEmpreendimento[$idGaleria] = [];
            }

            $imagensPorEmpreendimento[$idGaleria][] = $img;
        }

        $imagensCache = [];

        foreach ($empreendimentosIds as $idEmpreendimento) {
            $idEmpreendimento = (int) $idEmpreendimento;
            if ($idEmpreendimento <= 0) {
                continue;
            }

            $listaFinal = [];
            $idsUsados = [];

            $idCapaEmpreendimento = (int) ($capaPorEmpreendimento[$idEmpreendimento] ?? 0);
            if ($idCapaEmpreendimento > 0 && isset($imagemPorId[$idCapaEmpreendimento])) {
                $imgCapa = $imagemPorId[$idCapaEmpreendimento];

                if ((int) ($imgCapa->id_galeria ?? 0) === $idEmpreendimento) {
                    $listaFinal[] = $imgCapa;
                    $idsUsados[$idCapaEmpreendimento] = true;
                }
            }

            $listaEmpreendimento = $imagensPorEmpreendimento[$idEmpreendimento] ?? [];
            $temImagens = !empty($listaEmpreendimento);
            $qtdImagens = is_array($listaEmpreendimento) ? count($listaEmpreendimento) : 0;

            foreach ($listaEmpreendimento as $img) {
                $imgId = (int) ($img->id ?? 0);

                if ($imgId > 0 && isset($idsUsados[$imgId])) {
                    continue;
                }

                $listaFinal[] = $img;

                if ($imgId > 0) {
                    $idsUsados[$imgId] = true;
                }

                if (count($listaFinal ?? []) >= $limitPorEmpreendimento) {
                    break;
                }
            }

            if (!empty($listaFinal)) {
                $imagensCache[$idEmpreendimento] = $listaFinal;
            }
        }

        // Cria cache específico por imóvel para evitar compartilhar capa entre
        // cards de imóveis diferentes no mesmo empreendimento.
        if (!empty($dadosPorImovel)) {
            foreach ($dadosPorImovel as $idImovel => $dadosImovel) {
                $idImovel = (int) $idImovel;
                $idEmpreendimento = (int) ($dadosImovel['id_empreendimento'] ?? 0);
                $idCapaImovel = (int) ($dadosImovel['imagem_capa'] ?? 0);

                if ($idImovel <= 0 || $idEmpreendimento <= 0) {
                    continue;
                }

                $baseEmpreendimento = $imagensCache[$idEmpreendimento] ?? ($imagensPorEmpreendimento[$idEmpreendimento] ?? []);
                if (empty($baseEmpreendimento)) {
                    continue;
                }

                $listaImovel = [];
                $idsUsados = [];

                if ($idCapaImovel > 0 && isset($imagemPorId[$idCapaImovel])) {
                    $imgCapaImovel = $imagemPorId[$idCapaImovel];

                    if ((int) ($imgCapaImovel->id_galeria ?? 0) === $idEmpreendimento) {
                        $listaImovel[] = $imgCapaImovel;
                        $idsUsados[$idCapaImovel] = true;
                    }
                }

                foreach ($baseEmpreendimento as $img) {
                    $imgId = (int) ($img->id ?? 0);

                    if ($imgId > 0 && isset($idsUsados[$imgId])) {
                        continue;
                    }

                    $listaImovel[] = $img;

                    if ($imgId > 0) {
                        $idsUsados[$imgId] = true;
                    }

                    if (count($listaImovel ?? []) >= $limitPorEmpreendimento) {
                        break;
                    }
                }

                if (!empty($listaImovel)) {
                    $imagensCache['imovel_' . $idImovel] = $listaImovel;
                }
            }
        }

        return $imagensCache;
    }


    /**
     * Buscar vídeos do empreendimento
     * @param int $id_empreendimento ID do empreendimento
     * @return array|object|string|false Resultado da consulta
     */
    public static function getVideos($id_empreendimento) {
        global $tables;

        if (empty($id_empreendimento)) return false;

        return self::find($tables['EMPREENDIMENTOS_VIDEOS'])
            ->select('id, video')
            ->where('id_empreendimento', $id_empreendimento)
            ->orderBy('ordem', 'asc')
            ->get();
    }



    /**
     * Buscar primeira imagem do imóvel (apenas o caminho do arquivo)
     * @param int $id_imovel ID do imóvel
     * @param string $categoria Categoria da imagem
     * @return string|null Caminho do arquivo da imagem
     */
    public static function getPrimeiraImagem($id_imovel, $categoria = null) {
        return self::getImagens($id_imovel, 1, $categoria);
    }

    /**
     * Buscar características do imóvel
     * @param string|int $caracteristicas_string String com IDs separados por '-' ou ','
     * @return array|false Array de objetos com as características ou false se vazio
     */
    public static function getCaracteristicas($caracteristicas_string) {
        global $tables;
        
        // Se string vazia, retorna false
        if (empty($caracteristicas_string)) {
            return false;
        }
        
        // Detecta o delimitador (vírgula ou hífen)
        $delimiter = strpos($caracteristicas_string, ',') !== false ? ',' : '-';
        
        // Explode a string e remove valores vazios
        $arrayItens = array_filter(explode($delimiter, $caracteristicas_string));
        
        if (empty($arrayItens)) {
            return false;
        }
        
        // Busca as características
        return self::find($tables['IMOVEIS_CARACTERISTICAS'])
            ->select('id, titulo, imagem, tipo')
            ->whereIn('id', $arrayItens)
            ->where('status', 1)
            ->orderBy('tipo', 'asc')
            ->orderBy('ordem', 'asc')
            ->get();
    }



    /**
     * Buscar imagens do imóvel
     * @param int $id_imovel ID do imóvel
     * @param int|null $limit Quantidade de imagens a retornar (null = todas)
     * @param string $categoria Categoria das imagens (geral, fachada, etc)
     * @return array|object|string|false Resultado da consulta
     */
    public static function getPlantas($id_imovel) {
        global $tables;
        
        if (empty($id_imovel)) return false;
        
        $query = self::find($tables['IMOVEIS_PLANTAS'])
            ->select('titulo, imagem')
            ->where('status', 1)
            ->where('id_imovel', $id_imovel);
        
        $query->orderBy('ordem', 'asc');
        
        // Retorna todas as imagens ou limitadas
        return $query->get();
    }

    public static function getConstrutoraIdByUsuarioPortal(int $idUsuario): int {
        global $tables;

        $idUsuario = (int) $idUsuario;
        if ($idUsuario <= 0) {
            return 0;
        }

        return (int) self::getVar(
            "SELECT id_construtora FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_usuario = {$idUsuario} AND id_construtora IS NOT NULL LIMIT 1"
        );
    }

    public static function getAnuncianteDashboardResumo(int $idUsuario): array {
        global $tables;

        $contaCorretor = AnuncianteConta::findActiveByUsuario($idUsuario);
        $idConstrutora = self::getConstrutoraIdByUsuarioPortal($idUsuario);
        if (!$contaCorretor && $idConstrutora <= 0) {
            return [
                'total' => 0,
                'ativos' => 0,
                'desativos' => 0,
                'pendentes' => 0,
                'destaque' => 0,
            ];
        }

        $filtroAnunciante = $contaCorretor
            ? "(
                EXISTS (
                    SELECT 1
                    FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                    WHERE acc.id_conta = " . (int) $contaCorretor->id . "
                      AND acc.id_construtora = e.id_construtora
                      AND acc.status = 1
                )
                OR EXISTS (
                    SELECT 1
                    FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco
                    WHERE cco.id = e.id_construtora_corretor
                      AND cco.id_conta = " . (int) $contaCorretor->id . "
                      AND cco.status = 1
                )
            )"
            : "e.id_construtora = {$idConstrutora}";

        $resumo = self::getRow(" 
            SELECT
                COUNT(i.id) AS total,
                SUM(CASE WHEN i.status = 1 THEN 1 ELSE 0 END) AS ativos,
                SUM(CASE WHEN i.status = 2 THEN 1 ELSE 0 END) AS pendentes,
                SUM(CASE WHEN i.status = 0 THEN 1 ELSE 0 END) AS desativos,
                SUM(CASE WHEN i.destaque = 1 THEN 1 ELSE 0 END) AS destaque
            FROM {$tables['IMOVEIS']} AS i
            INNER JOIN {$tables['EMPREENDIMENTOS']} AS e ON e.id = i.id_empreendimento
            WHERE {$filtroAnunciante}
        ");

        return [
            'total'     => (int) ($resumo->total ?? 0),
            'ativos'    => (int) ($resumo->ativos ?? 0),
            'desativos' => (int) ($resumo->desativos ?? 0),
            'pendentes' => (int) ($resumo->pendentes ?? 0),
            'destaque'  => (int) ($resumo->destaque ?? 0),
        ];
    }

    public static function getAnuncianteDashboardLista(int $idUsuario, array $filters = []): array {
        global $tables;

        $contaCorretor = AnuncianteConta::findActiveByUsuario($idUsuario);
        $idConstrutora = self::getConstrutoraIdByUsuarioPortal($idUsuario);
        if (!$contaCorretor && $idConstrutora <= 0) {
            return [];
        }

        $search = trim(strip_tags((string) ($filters['search'] ?? '')));
        $quickFilter = trim((string) ($filters['quick_filter'] ?? 'ativos'));
        $sort = trim((string) ($filters['sort'] ?? 'default'));

        $where = $contaCorretor
            ? ["(
                EXISTS (
                    SELECT 1
                    FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                    WHERE acc.id_conta = " . (int) $contaCorretor->id . "
                      AND acc.id_construtora = e.id_construtora
                      AND acc.status = 1
                )
                OR EXISTS (
                    SELECT 1
                    FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco
                    WHERE cco.id = e.id_construtora_corretor
                      AND cco.id_conta = " . (int) $contaCorretor->id . "
                      AND cco.status = 1
                )
            )"]
            : ["e.id_construtora = {$idConstrutora}"];

        if ($search !== '') {
            $searchEscaped = self::escape($search);
            $searchLike = '%' . $searchEscaped . '%';
            $where[] = "(
                CAST(i.id AS CHAR) LIKE '{$searchLike}'
                OR i.referencia LIKE '{$searchLike}'
                OR cid.nome LIKE '{$searchLike}'
                OR e.bairro LIKE '{$searchLike}'
            )";
        }

        if ($quickFilter === 'ativos') {
            $where[] = 'i.status = 1';
        } elseif ($quickFilter === 'pendentes') {
            $where[] = 'i.status = 2';
        } elseif ($quickFilter === 'desativos') {
            $where[] = 'i.status = 0';
        } elseif ($quickFilter === 'destaque') {
            $where[] = 'i.destaque = 1';
        }

        $orderMap = [
            'default' => 'i.id DESC',
            'views_desc' => 'COALESCE(m.cards_exibidos_total, 0) DESC, i.id DESC',
            'views_asc' => 'COALESCE(m.cards_exibidos_total, 0) ASC, i.id DESC',
            'clicks_desc' => 'COALESCE(ec.card_cliques_total, 0) DESC, i.id DESC',
            'clicks_asc' => 'COALESCE(ec.card_cliques_total, 0) ASC, i.id DESC',
        ];

        $orderBy = $orderMap[$sort] ?? $orderMap['default'];
        $whereSql = implode(' AND ', $where);

        return self::getResults(" 
            SELECT
                i.id,
                i.titulo,
                i.permalink,
                i.preco,
                i.destaque,
                i.referencia,
                i.planta_tipo,
                i.carac_metragem,
                i.carac_quartos,
                i.carac_banheiros,
                i.carac_garagens,
                i.id_empreendimento,
                i.imagem_capa,
                COALESCE(ei.arquivo, '') AS imagem_capa_arquivo,
                i.status,
                i.campos_alterados,
                i.reajuste_mensal,
                i.criado,
                i.atualizado,
                COALESCE(m.cards_exibidos_total, 0) AS cards_exibidos_total,
                COALESCE(m.pagina_imovel_total, 0) AS pagina_imovel_total,
                COALESCE(m.cliques_total, 0) AS cliques_total,
                COALESCE(ec.card_cliques_total, 0) AS card_cliques_total,
                COALESCE(m.propostas_total, 0) AS propostas_total,
                COALESCE(m.perguntas_total, 0) AS perguntas_total,
                COALESCE(m.simulacoes_total, 0) AS simulacoes_total,
                COALESCE(m.leads_whatsapp_total, 0) AS leads_whatsapp_total,
                e.titulo AS empreendimento,
                e.categoria,
                e.endereco,
                e.numero,
                e.bairro,
                e.cidade,
                COALESCE(cid.nome, '') AS cidade_nome,
                e.estado,
                e.caracteristicas_imovel,
                e.texto_1,
                COALESCE(v.total_videos, 0) AS total_videos,
                c.nome_fantasia AS construtora_nome
            FROM {$tables['IMOVEIS']} AS i
            INNER JOIN {$tables['EMPREENDIMENTOS']} AS e ON e.id = i.id_empreendimento
            LEFT JOIN {$tables['CONSTRUTORAS']} AS c ON c.id = e.id_construtora
            LEFT JOIN {$tables['CIDADES']} AS cid ON cid.id = e.cidade
            LEFT JOIN {$tables['IMOVEIS_METRICAS']} AS m ON m.id_imovel = i.id
            LEFT JOIN (
                SELECT id_empreendimento, COUNT(*) AS total_videos
                FROM {$tables['EMPREENDIMENTOS_VIDEOS']}
                GROUP BY id_empreendimento
            ) AS v ON v.id_empreendimento = i.id_empreendimento
            LEFT JOIN (
                SELECT id_imovel, COUNT(*) AS card_cliques_total
                FROM {$tables['IMOVEIS_EVENTOS']}
                WHERE tipo_evento = 'clique'
                    AND origem = 'card-imovel'
                GROUP BY id_imovel
            ) AS ec ON ec.id_imovel = i.id
            LEFT JOIN {$tables['EMPREENDIMENTOS_IMG']} AS ei ON ei.id = i.imagem_capa
            WHERE {$whereSql}
            ORDER BY {$orderBy}
        ") ?: [];
    }

    /**
     * Registra uma pendência de imagem de imóvel para aprovação.
     *
     * @param array $dados Dados da pendência (id_imovel, tipo_imagem, acao, etc.)
     * @return int|null ID da pendência criada ou null em caso de erro
     */
    public static function registrarPendenciaImagem(array $dados): ?int
    {
        global $tables;

        if (empty($tables['IMOVEIS_IMAGENS_PENDENTES'])) {
            return null;
        }

        $idImovel = (int) ($dados['id_imovel'] ?? 0);
        if ($idImovel <= 0) {
            return null;
        }

        $tipoImagem = trim((string) ($dados['tipo_imagem'] ?? 'capa'));
        if (!in_array($tipoImagem, ['capa', 'planta'], true)) {
            $tipoImagem = 'capa';
        }

        $acao = trim((string) ($dados['acao'] ?? 'substituir'));
        if (!in_array($acao, ['adicionar', 'substituir', 'excluir'], true)) {
            $acao = 'substituir';
        }

        $arquivoAtual = trim((string) ($dados['arquivo_atual'] ?? ''));
        $arquivoNovo  = trim((string) ($dados['arquivo_novo'] ?? ''));

        $registro = [
            'id_imovel'             => $idImovel,
            'id_imovel_planta'      => !empty($dados['id_imovel_planta']) ? (int) $dados['id_imovel_planta'] : null,
            'tipo_imagem'           => $tipoImagem,
            'acao'                  => $acao,
            'arquivo_atual'         => $arquivoAtual !== '' ? $arquivoAtual : null,
            'arquivo_novo'          => $arquivoNovo !== '' ? $arquivoNovo : null,
            'legenda'               => isset($dados['legenda']) ? trim((string) $dados['legenda']) : null,
            'dados_extra'           => null,
            'status_aprovacao'      => isset($dados['status_aprovacao']) ? (int) $dados['status_aprovacao'] : 2,
            'motivo_rejeicao'       => isset($dados['motivo_rejeicao']) ? trim((string) $dados['motivo_rejeicao']) : null,
            'id_usuario_solicitante' => !empty($dados['id_usuario_solicitante']) ? (int) $dados['id_usuario_solicitante'] : null,
            'id_usuario_aprovador'  => !empty($dados['id_usuario_aprovador']) ? (int) $dados['id_usuario_aprovador'] : null,
            'aprovado_em'           => $dados['aprovado_em'] ?? null,
            'rejeitado_em'          => $dados['rejeitado_em'] ?? null,
        ];

        if (array_key_exists('dados_extra', $dados)) {
            $dadosExtra = $dados['dados_extra'];

            if (is_array($dadosExtra)) {
                $registro['dados_extra'] = json_encode($dadosExtra, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } elseif ($dadosExtra !== null && $dadosExtra !== '') {
                $registro['dados_extra'] = (string) $dadosExtra;
            }
        }

        $insert = self::insert($tables['IMOVEIS_IMAGENS_PENDENTES'], $registro);
        if ($insert === false) {
            return null;
        }

        return (int) self::lastInsertId();
    }
}