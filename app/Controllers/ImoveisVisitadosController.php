<?php

namespace App\Controllers;

require_once APP_MODELS . 'BaseModel.php';
require_once APP_MODELS . 'Imovel.php';
require_once APP_MODELS . 'Empreendimento.php';
require_once APP_MODELS . 'Construtora.php';
require_once APP_MODELS . 'ImovelVisitado.php';

use App\Models\BaseModel;
use App\Models\Imovel;
use App\Models\Empreendimento;
use App\Models\Construtora;
use App\Models\ImovelVisitado;

class ImoveisVisitadosController {

    private static function getAuthenticatedLogin(): ?\LoginUsuario {
        if (!class_exists('LoginUsuario', false)) {
            require_once APP_CLASS . 'Class.loginUsuario.php';
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $login = new \LoginUsuario();

        if (!$login->usuarioLogado()) {
            return null;
        }

        return $login;
    }

    private static function buildVisitedSelect(): string {
        return '
            i.id,
            i.titulo,
            i.permalink,
            i.preco,
            i.carac_metragem,
            i.carac_quartos,
            i.carac_banheiros,
            i.carac_garagens,
            i.id_empreendimento,
            i.imagem_capa,
            i.planta_tipo,
            i.valor_abaixo_mercado,
            
            e.data_lancamento,
            e.para_investidor,
            e.titulo AS empreendimento,
            e.categoria,
            e.bairro,
            e.cidade,
            e.estado,
            e.endereco,
            e.numero
            ,c.nome_fantasia AS construtora_nome
            ,c.permalink AS construtora_permalink
        ';
    }

    private static function sortRowsByIds(array $rows, array $ids): array {
        $positionMap = array_flip($ids);

        usort($rows, function ($a, $b) use ($positionMap) {
            $posA = $positionMap[(int) ($a->id ?? 0)] ?? PHP_INT_MAX;
            $posB = $positionMap[(int) ($b->id ?? 0)] ?? PHP_INT_MAX;

            if ($posA === $posB) {
                return 0;
            }

            return $posA <=> $posB;
        });

        return $rows;
    }

    private static function getPageData(): array {
        $login = self::getAuthenticatedLogin();

        if ($login instanceof \LoginUsuario) {
            $idUsuario = (int) ($login->getId() ?? 0);

            return [
                'qImoveis' => ImovelVisitado::getRecentByUser($idUsuario, 30) ?: [],
            ];
        }

        $ids = getClienteImoveisVisitadosIds(30);
        if (empty($ids)) {
            return [
                'qImoveis' => [],
            ];
        }

        $rows = BaseModel::find(Imovel::getTable() . ' AS i')
            ->select(self::buildVisitedSelect())
            ->join(Empreendimento::getTable() . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
            ->join(Construtora::getTable() . ' AS c', 'c.id = e.id_construtora', 'LEFT')
            ->whereIn('i.id', $ids)
            ->where('i.status', 1)
            ->get() ?: [];

        return [
            'qImoveis' => self::sortRowsByIds($rows, $ids),
        ];
    }

    public static function index($viewFile) {
        $overview = self::getPageData();

        return view($viewFile, $overview);
    }
}