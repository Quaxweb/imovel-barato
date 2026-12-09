<?php

namespace App\Controllers;

require_once APP_MODELS . 'Imovel.php';
require_once APP_MODELS . 'BannerPublicidade.php';

use App\Models\BaseModel;
use App\Models\Imovel;
use App\Models\BannerPublicidade;



class DescobrirController {
    
    public static function index($viewFile) {
        
        global $tables;

        # COLUNAS COMUNS PARA SELECTS DE IMÓVEIS

        $selectImoveis = '
        i.id, i.titulo, i.permalink, i.carac_metragem, i.carac_quartos, i.carac_banheiros, i.carac_garagens, i.preco, i.id_empreendimento, i.destaque, i.valor_abaixo_mercado, i.imagem_capa,
        e.titulo AS empreendimento, e.categoria, e.bairro, e.cidade, e.estado, e.endereco, e.numero, e.data_lancamento, e.para_investidor,
        c.nome_fantasia AS construtora_nome
        ';


        # GET IMÓVEIS EM DESTAQUE - BUSCA TRADICIONAL, SEM CASCATA

        $qImoveis = BaseModel::find(Imovel::getTable() . ' AS i')
            ->select($selectImoveis)
            ->join($tables['EMPREENDIMENTOS'] . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
            ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'LEFT')
            ->where('i.status', 1)
            ->where('i.destaque', 1)
            ->orderBy('i.id', 'DESC')
            ->limit(20)
            ->get();



        # PRELOAD IMAGES EMP IN RESULTS - BEST PERFORMANCE (LIMIT 5 IMAGES EMP)

        $empreendimentosIds = array_unique(array_column($qImoveis, 'id_empreendimento'));
        $imagesEmpCache = Imovel::preloadImagensPorEmpreendimentos($empreendimentosIds, 5, $qImoveis);


        return view($viewFile, [
            'qImoveis'      => $qImoveis, 
            // 'qImoveisApartamentos' => $qImoveisApartamentos,
            'imagesEmpCache'=> $imagesEmpCache,
        ]);

    }
}