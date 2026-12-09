<?php

namespace App\Controllers;

require_once APP_MODELS . 'AnuncianteConta.php';
require_once APP_MODELS . 'Empreendimento.php';
require_once APP_MODELS . 'Imovel.php';

use App\Models\AnuncianteConta;
use App\Models\BaseModel;
use App\Models\Empreendimento;
use App\Models\Imovel;

class CorretorController {

    public static function index($viewFile) {
        $viewName = basename((string) $viewFile);

        if (in_array($viewName, ['corretor-empreendimentos.php', 'corretor-emp-anuncios.php'], true)) {
            return self::indexEmpreendimentos($viewFile, $viewName);
        }

        return self::indexPerfil($viewFile);
    }

    private static function indexPerfil($viewFile) {
        $permalink = trim((string) ($_GET['permalink'] ?? ''));
        $idRaw = trim((string) ($_GET['id'] ?? ''));

        if ($permalink === '' || !ctype_digit($idRaw) || (int) $idRaw <= 0) {
            self::notFound();
        }

        $qCorretor = self::findCorretorByIdentifier((int) $idRaw, $permalink);
        if (!$qCorretor) {
            self::notFound();
        }

        $idCorretor = (int) $qCorretor->id;
        $qEmpreendimentos = self::getEmpreendimentos($idCorretor);
        $qImoveis = self::getImoveis($idCorretor);
        $imagesEmpCache = self::getImagesCache($qImoveis);

        return view($viewFile, [
            'qCorretor'        => $qCorretor,
            'qEmpreendimentos' => $qEmpreendimentos,
            'qImoveis'         => $qImoveis,
            'imagesEmpCache'   => $imagesEmpCache,
            'faixaPreco'       => self::getFaixaPreco($qImoveis),
            'permalinkCorretor'=> clean_string($qCorretor->nome),
        ]);
    }

    private static function indexEmpreendimentos($viewFile, $viewName) {
        $permalink = trim((string) ($_GET['permalink'] ?? ''));
        $idRaw = trim((string) ($_GET['id'] ?? ''));
        if ($permalink === '' || !ctype_digit($idRaw) || (int) $idRaw <= 0) {
            self::notFound();
        }

        $qCorretor = self::findCorretorByIdentifier((int) $idRaw, $permalink);
        if (!$qCorretor) {
            self::notFound();
        }

        $idCorretor = (int) $qCorretor->id;
        $qEmpreendimentos = [];
        $qEmpreendimento = null;
        $qImoveis = [];
        $imagesEmpCache = [];

        if ($viewName === 'corretor-empreendimentos.php') {
            $qEmpreendimentos = self::getEmpreendimentos($idCorretor);
        } else {
            $permalinkEmpreendimento = trim((string) ($_GET['perma_emp'] ?? ''));
            if ($permalinkEmpreendimento === '') {
                self::notFound();
            }

            $qEmpreendimento = self::findEmpreendimento($idCorretor, $permalinkEmpreendimento);
            if (!$qEmpreendimento) {
                self::notFound();
            }

            $qImoveis = self::getImoveis($idCorretor, (int) $qEmpreendimento->id);
            $imagesEmpCache = self::getImagesCache($qImoveis);
        }

        return view($viewFile, [
            'qCorretor'         => $qCorretor,
            'qEmpreendimentos'  => $qEmpreendimentos,
            'qEmpreendimento'   => $qEmpreendimento,
            'qImoveis'          => $qImoveis,
            'imagesEmpCache'    => $imagesEmpCache,
            'faixaPreco'        => self::getFaixaPreco($qImoveis),
            'permalinkCorretor' => clean_string($qCorretor->nome),
        ]);
    }

    private static function findCorretorByIdentifier($idIdentificador, $permalink) {
        global $tables;

        $qCorretor = self::queryCorretor()
            ->where('ac.id', $idIdentificador)
            ->first();

        if ($qCorretor && clean_string($qCorretor->nome) === $permalink) {
            return $qCorretor;
        }

        $qCorretor = BaseModel::find($tables['CORRETORES_CONSTRUTORAS'] . ' AS cco')
            ->select(self::camposCorretor())
            ->join(AnuncianteConta::getTable() . ' AS ac', 'ac.id = cco.id_conta', 'INNER')
            ->where('cco.id', $idIdentificador)
            ->where('cco.status', 1)
            ->where('ac.status', 1)
            ->where('ac.tipo_conta', 'corretor')
            ->first();

        return $qCorretor && clean_string($qCorretor->nome) === $permalink ? $qCorretor : null;
    }

    private static function queryCorretor() {
        return BaseModel::find(AnuncianteConta::getTable() . ' AS ac')
            ->select(self::camposCorretor())
            ->where('ac.status', 1)
            ->where('ac.tipo_conta', 'corretor');
    }

    private static function camposCorretor() {
        return 'ac.id, COALESCE(NULLIF(ac.nome_fantasia, \'\'), ac.nome) AS nome, ac.logotipo, ac.descricao, ac.criado, ac.creci, ac.cidade, ac.uf, ac.tipo_conta';
    }

    private static function getEmpreendimentos($idCorretor) {
        global $tables;

        return BaseModel::find(Empreendimento::getTable() . ' AS e')
            ->select('
                e.id,
                e.titulo,
                e.permalink,
                e.bairro,
                e.cidade,
                e.estado,
                e.id_construtora,
                e.id_construtora_corretor,
                COALESCE(NULLIF(cco.nome, \'\'), c.nome_fantasia) AS construtora_nome
            ')
            ->join($tables['CORRETORES_CONSTRUTORAS'] . ' AS cco', 'cco.id = e.id_construtora_corretor', 'LEFT')
            ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'LEFT')
            ->where('e.status', 1)
            ->whereRaw(self::empreendimentosDoCorretorSql($idCorretor))
            ->orderBy('e.id', 'DESC')
            ->get() ?: [];
    }

    private static function findEmpreendimento($idCorretor, $permalink) {
        return BaseModel::find(Empreendimento::getTable() . ' AS e')
            ->select('e.id, e.titulo, e.permalink, e.bairro, e.cidade, e.estado, e.id_construtora, e.id_construtora_corretor, e.categoria')
            ->where('e.permalink', $permalink)
            ->where('e.status', 1)
            ->whereRaw(self::empreendimentosDoCorretorSql($idCorretor))
            ->first();
    }

    private static function empreendimentosDoCorretorSql($idCorretor) {
        global $tables;

        $idCorretor = (int) $idCorretor;

        return "(
            EXISTS (
                SELECT 1
                FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                INNER JOIN {$tables['CONSTRUTORAS']} AS conta_c
                    ON conta_c.id = acc.id_construtora
                   AND conta_c.status = 1
                WHERE acc.id_conta = {$idCorretor}
                  AND acc.id_construtora = e.id_construtora
                  AND acc.status = 1
            )
            OR EXISTS (
                SELECT 1
                FROM {$tables['CORRETORES_CONSTRUTORAS']} AS conta_cco
                WHERE conta_cco.id = e.id_construtora_corretor
                  AND conta_cco.id_conta = {$idCorretor}
                  AND conta_cco.status = 1
            )
        )";
    }

    private static function getImoveis($idCorretor, $idEmpreendimento = null) {
        global $tables;

        $query = BaseModel::find(Imovel::getTable() . ' AS i')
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
            ->join($tables['EMPREENDIMENTOS'] . ' AS e', 'e.id = i.id_empreendimento', 'INNER')
            ->join(
                '(SELECT id_imovel, COUNT(*) AS pagina_imovel_30_dias
                  FROM ' . $tables['IMOVEIS_EVENTOS'] . "
                  WHERE tipo_evento = 'pagina_imovel'
                    AND criado >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                  GROUP BY id_imovel) AS eventos_30_dias",
                'eventos_30_dias.id_imovel = i.id',
                'LEFT'
            )
            ->join($tables['CORRETORES_CONSTRUTORAS'] . ' AS cco', 'cco.id = e.id_construtora_corretor', 'LEFT')
            ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'LEFT')
            ->where('e.status', 1)
            ->where('i.status', 1)
            ->whereRaw(self::empreendimentosDoCorretorSql($idCorretor))
            ->orderBy('i.destaque', 'DESC')
            ->orderBy('COALESCE(eventos_30_dias.pagina_imovel_30_dias, 0)', 'DESC')
            ->orderBy('i.criado', 'DESC');

        if ($idEmpreendimento !== null) {
            $query->where('i.id_empreendimento', (int) $idEmpreendimento);
        }

        return $query->get() ?: [];
    }

    private static function getImagesCache($qImoveis) {
        if (empty($qImoveis)) {
            return [];
        }

        $empreendimentosIds = array_unique(array_column($qImoveis, 'id_empreendimento'));
        return Imovel::preloadImagensPorEmpreendimentos($empreendimentosIds, 5, $qImoveis);
    }

    private static function getFaixaPreco($qImoveis) {
        if (empty($qImoveis)) {
            return '';
        }

        $precos = array_filter(array_column($qImoveis, 'preco'), static function ($preco) {
            return (float) $preco > 0;
        });

        if (empty($precos)) {
            return '';
        }

        return 'R$ ' . moeda(min($precos)) . ' - R$ ' . moeda(max($precos));
    }

    private static function notFound() {
        header('HTTP/1.1 404 Not Found');
        header('Status: 404 Not Found');
        require VIEWS . '404.php';
        exit;
    }
}
