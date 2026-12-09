<?php

namespace App\Controllers;

require_once APP_MODELS . 'Empreendimento.php';
require_once APP_MODELS . 'Construtora.php';

use App\Models\BaseModel;
use App\Models\Construtora;
use App\Models\Empreendimento;


class EmpreendimentosController {
    
    public static function index($viewFile) {
        global $tables;

        $nomeEmpreendimento = trim((string) ($_GET['nome_empreendimento'] ?? ''));
        $idConstrutoraFiltro = trim((string) ($_GET['id_construtora'] ?? ''));
        $cidadeFiltro = trim((string) ($_GET['cidade'] ?? ''));
        $condicaoImovelAtivo = "EXISTS (
            SELECT 1
            FROM {$tables['IMOVEIS']} AS i
            WHERE i.id_empreendimento = e.id
              AND i.status = 1
        )";

        $qConstrutoras = BaseModel::find(Construtora::getTable() . ' AS c')
            ->select("DISTINCT CONCAT('c:', c.id) AS filtro_id, c.id, c.nome_fantasia, c.permalink, 0 AS tipo_construtora")
            ->join(Empreendimento::getTable() . ' AS e', 'e.id_construtora = c.id', 'INNER')
            ->where('c.status', 1)
            ->where('e.status', 1)
            ->whereRaw($condicaoImovelAtivo)
            ->get();

        $qConstrutorasCorretor = BaseModel::find($tables['CORRETORES_CONSTRUTORAS'] . ' AS cco')
            ->select("DISTINCT CONCAT('cco:', cco.id) AS filtro_id, cco.id, cco.nome AS nome_fantasia, cco.permalink, 1 AS tipo_construtora")
            ->join(Empreendimento::getTable() . ' AS e', 'e.id_construtora_corretor = cco.id', 'INNER')
            ->join($tables['ANUNCIANTE_CONTAS'] . ' AS ac', 'ac.id = cco.id_conta', 'INNER')
            ->where('cco.status', 1)
            ->where('ac.status', 1)
            ->where('e.status', 1)
            ->whereRaw($condicaoImovelAtivo)
            ->get();

        $qConstrutoras = array_merge($qConstrutoras ?: [], $qConstrutorasCorretor ?: []);
        usort($qConstrutoras, static function ($primeira, $segunda) {
            $nomePrimeira = mb_strtolower(trim((string) ($primeira->nome_fantasia ?? '')));
            $nomeSegunda = mb_strtolower(trim((string) ($segunda->nome_fantasia ?? '')));

            return [$nomePrimeira, (int) ($primeira->tipo_construtora ?? 0), (int) ($primeira->id ?? 0)]
                <=> [$nomeSegunda, (int) ($segunda->tipo_construtora ?? 0), (int) ($segunda->id ?? 0)];
        });

        $qCidades = BaseModel::find(Empreendimento::getTable() . ' AS e')
            ->select('DISTINCT ci.id AS cidade_id, ci.nome AS cidade_nome')
            ->join($tables['CIDADES'] . ' AS ci', 'ci.id = e.cidade', 'INNER')
            ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'LEFT')
            ->join($tables['CORRETORES_CONSTRUTORAS'] . ' AS cco', 'cco.id = e.id_construtora_corretor', 'LEFT')
            ->join($tables['ANUNCIANTE_CONTAS'] . ' AS ac', 'ac.id = cco.id_conta', 'LEFT')
            ->where('e.status', 1)
            ->whereRaw("((c.id IS NOT NULL AND c.status = 1) OR (cco.id IS NOT NULL AND cco.status = 1 AND ac.status = 1))")
            ->whereRaw($condicaoImovelAtivo)
            ->whereRaw("ci.nome IS NOT NULL AND TRIM(ci.nome) <> ''")
            ->orderBy('ci.nome')
            ->get();

        $qEmpreendimentos = BaseModel::find(Empreendimento::getTable() . ' AS e')
            ->select('
                e.id,
                e.titulo,
                e.permalink,
                e.bairro,
                e.cidade,
                e.estado,
                e.id_construtora,
                e.id_construtora_corretor,
                CASE
                    WHEN e.id_construtora_corretor IS NOT NULL THEN cco.nome
                    ELSE c.nome_fantasia
                END AS construtora_nome,
                CASE
                    WHEN e.id_construtora_corretor IS NOT NULL THEN cco.permalink
                    ELSE c.permalink
                END AS construtora_permalink
            ')
            ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'LEFT')
            ->join($tables['CORRETORES_CONSTRUTORAS'] . ' AS cco', 'cco.id = e.id_construtora_corretor', 'LEFT')
            ->join($tables['ANUNCIANTE_CONTAS'] . ' AS ac', 'ac.id = cco.id_conta', 'LEFT')
            ->join($tables['PLANOS_ANUNCIOS'] . ' AS p', 'p.id = COALESCE(c.id_plano, ac.id_plano)', 'LEFT')
            ->where('e.status', 1)
            ->whereRaw("((c.id IS NOT NULL AND c.status = 1) OR (cco.id IS NOT NULL AND cco.status = 1 AND ac.status = 1))")
            ->whereRaw($condicaoImovelAtivo);

        if ($nomeEmpreendimento !== '') {
            $qEmpreendimentos->where('e.titulo', 'LIKE', '%' . $nomeEmpreendimento . '%');
        }

        if (preg_match('/^cco:(\d+)$/', $idConstrutoraFiltro, $matches)) {
            $qEmpreendimentos->where('e.id_construtora_corretor', (int) $matches[1]);
        } elseif (preg_match('/^(?:c:)?(\d+)$/', $idConstrutoraFiltro, $matches)) {
            $qEmpreendimentos->where('e.id_construtora', (int) $matches[1]);
        }

        if ($cidadeFiltro !== '') {
            if (preg_match('/^\d+$/', $cidadeFiltro)) {
                $qEmpreendimentos->where('e.cidade', (int) $cidadeFiltro);
            } else {
                $qEmpreendimentos->whereRaw('1 = 0');
            }
        }

        $qEmpreendimentos
            ->orderBy('p.ordem_visibilidade', 'DESC')
            ->orderBy('RAND()', '');

        $qEmpreendimentos = $qEmpreendimentos->get();

        return view($viewFile, [
            'qEmpreendimentos' => $qEmpreendimentos,
            'qConstrutoras'    => $qConstrutoras,
            'qCidades'         => $qCidades,
        ]);

    }
}