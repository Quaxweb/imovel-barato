<?php

namespace App\Controllers;

require_once APP_MODELS . 'Construtora.php';
require_once APP_MODELS . 'Imovel.php';
require_once APP_MODELS . 'Empreendimento.php';

use App\Models\BaseModel;
use App\Models\Construtora;
use App\Models\Empreendimento;
use App\Models\Imovel;


class ConstrutoraController {
    
    public static function index($viewFile) {
        global $tables;
        
        $PERMALINK_CONSTRUTORA      = trim((string) ($_GET["permalink"] ?? ''));
        $PERMALINK_EMPREENDIMENTO   = trim((string) ($_GET["perma_emp"] ?? ''));
        $isEmpreendimentosView      = basename((string) $viewFile) === 'construtora-empreendimentos.php';

        if( !empty($PERMALINK_CONSTRUTORA) ) {

            # GET CONSTRUTORA DATA
            $qConstrutora = Construtora::findPublicaByPermalink($PERMALINK_CONSTRUTORA);

            if(!$qConstrutora) {
                header("HTTP/1.1 404 Not Found");
                header("Status: 404 Not Found");
                require VIEWS . '404.php';
                exit;
            }

            $qImoveis        = [];
            $imagesEmpCache  = [];
            $qEmpreendimentos= [];
            $qEmpreendimento = null;
            $backUrl         = route('construtora-empreendimentos', ['permalink' => $qConstrutora->permalink]);
            $campoConstrutora = (int) ($qConstrutora->tipo_construtora ?? 0) === 1
                ? 'e.id_construtora_corretor'
                : 'e.id_construtora';

            if ($isEmpreendimentosView) {

                # GET EMPREENDIMENTOS CONSTRUTORA

                $qEmpreendimentos = BaseModel::find(Empreendimento::getTable() . ' AS e')
                ->select('
                    e.id,
                    e.titulo,
                    e.permalink,
                    e.bairro,
                    e.cidade,
                    e.estado,
                    e.id_construtora
                ')
                ->where($campoConstrutora, $qConstrutora->id)
                ->where('e.status', 1)
                ->orderBy('e.id', 'DESC')
                ->get();

            } else {

                if (!empty($PERMALINK_EMPREENDIMENTO)) {
                    $qEmpreendimento = BaseModel::find(Empreendimento::getTable() . ' AS e')
                    ->select('e.id, e.titulo, e.permalink, e.bairro, e.cidade, e.estado, e.id_construtora, e.categoria')
                    ->where('e.permalink', $PERMALINK_EMPREENDIMENTO)
                    ->where($campoConstrutora, $qConstrutora->id)
                    ->first();

                    if (!$qEmpreendimento) {
                        header("HTTP/1.1 404 Not Found");
                        header("Status: 404 Not Found");
                        require VIEWS . '404.php';
                        exit;
                    }
                }

                # GET IMOVEIS CONSTRUTORA
                # ordenar imoveis por destaque primeiro, visualização 30 dias, data de criação por último

                $queryImoveis = BaseModel::find(Imovel::getTable() . ' AS i')
                ->select('
                    i.id,
                    i.destaque,
                    i.valor_abaixo_mercado,
                    i.id_empreendimento,
                    i.imagem_capa,
                    i.titulo,
                    i.permalink,
                    i.preco,
                    i.carac_metragem,
                    i.carac_quartos,
                    i.carac_suites,
                    i.carac_banheiros,
                    i.carac_garagens,
                    i.planta_tipo,
                    e.categoria,
                    e.bairro,
                    e.cidade,
                    e.estado,
                    e.endereco,
                    e.numero,
                    e.titulo AS empreendimento,
                    e.data_lancamento,
                    e.para_investidor, 
                    COALESCE(cco.nome, c.nome_fantasia) AS construtora_nome
                ')
                ->join($tables['EMPREENDIMENTOS'] . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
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
                ->where($campoConstrutora, $qConstrutora->id)
                ->where('e.status', 1)
                ->where('i.status', 1)
                    ->orderBy('i.destaque', 'DESC')
                    ->orderBy('COALESCE(eventos_30_dias.pagina_imovel_30_dias, 0)', 'DESC')
                    ->orderBy('i.criado', 'DESC');

                    if ($qEmpreendimento) {
                        $queryImoveis->where('i.id_empreendimento', $qEmpreendimento->id);
                    }

                    $qImoveis = $queryImoveis->get();

                    if (!empty($qImoveis)) {
                        $empreendimentosIds = array_unique(array_column($qImoveis, 'id_empreendimento'));
                        $imagesEmpCache = Imovel::preloadImagensPorEmpreendimentos($empreendimentosIds, 5, $qImoveis);
                    }
            }

            # CALCULAR FAIXA DE PREÇO
            $faixaPreco = '';
            if (!empty($qImoveis)) {
                $precos = array_column($qImoveis, 'preco');
                $precos = array_filter($precos, function($preco) {
                    return $preco > 0;
                });
                
                if (!empty($precos)) {
                    $menorPreco = min($precos);
                    $maiorPreco = max($precos);
                    $faixaPreco = 'R$ ' . moeda($menorPreco) . ' - R$ ' . moeda($maiorPreco);
                }
            }

        } else {
            header("HTTP/1.1 404 Not Found");
            header("Status: 404 Not Found");
            require VIEWS . '404.php';
            exit;
        }


        return view($viewFile, [
            'qConstrutora'      => $qConstrutora,
            'qImoveis'          => $qImoveis,
            'qEmpreendimentos'  => $qEmpreendimentos,
            'qEmpreendimento'   => $qEmpreendimento,
            'imagesEmpCache'    => $imagesEmpCache,
            'backUrl'           => $backUrl,
            'faixaPreco'        => $faixaPreco,
        ]);

    }
}