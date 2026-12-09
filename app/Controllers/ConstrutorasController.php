<?php

namespace App\Controllers;

require_once APP_MODELS . 'Construtora.php';


use App\Models\BaseModel;
use App\Models\Construtora;


class ConstrutorasController {
    
    public static function index($viewFile) {
        global $tables;

        $qConstrutoras = Construtora::getPublicas(null, null, true);
        $nomeConstrutoraFiltro = trim((string) ($_GET['nome_construtora'] ?? ''));
        $cidadeFiltro = trim((string) ($_GET['cidade'] ?? ''));

        $idsConstrutorasCorretores = array_values(array_unique(array_filter(array_map(
            static function ($construtora) {
                return (int) ($construtora->tipo_construtora ?? 0) === 1
                    ? (int) ($construtora->id ?? 0)
                    : 0;
            },
            $qConstrutoras
        ))));

        $qCidadesCorretores = $idsConstrutorasCorretores
            ? BaseModel::find($tables['EMPREENDIMENTOS'] . ' AS e')
                ->select('DISTINCT e.id_construtora_corretor AS id_construtora, e.cidade AS cidade_id')
                ->whereIn('e.id_construtora_corretor', $idsConstrutorasCorretores)
                ->where('e.status', 1)
                ->whereRaw("e.cidade IS NOT NULL AND e.cidade <> ''")
                ->whereRaw("EXISTS (
                    SELECT 1
                    FROM {$tables['IMOVEIS']} AS i
                    WHERE i.id_empreendimento = e.id
                      AND i.status = 1
                )")
                ->get() ?: []
            : [];

        $cidadesPorConstrutora = [];
        $idsCidades = [];

        foreach ($qConstrutoras as $construtora) {
            if ((int) ($construtora->tipo_construtora ?? 0) === 0) {
                $idsCidades[] = (int) ($construtora->cidade ?? 0);
            }
        }

        foreach ($qCidadesCorretores as $cidadeConstrutora) {
            $idConstrutora = (int) ($cidadeConstrutora->id_construtora ?? 0);
            $idCidade = (int) ($cidadeConstrutora->cidade_id ?? 0);

            if ($idConstrutora > 0 && $idCidade > 0) {
                $cidadesPorConstrutora[$idConstrutora][] = (string) $idCidade;
                $idsCidades[] = $idCidade;
            }
        }

        $idsCidades = array_values(array_unique(array_filter($idsCidades)));
        $qCidades = $idsCidades
            ? BaseModel::find($tables['CIDADES'])
                ->select(['id', 'nome'])
                ->whereIn('id', $idsCidades)
                ->whereRaw("nome IS NOT NULL AND TRIM(nome) <> ''")
                ->orderBy('nome')
                ->get() ?: []
            : [];

        if ($nomeConstrutoraFiltro !== '' || $cidadeFiltro !== '') {
            $qConstrutoras = array_values(array_filter(
                $qConstrutoras,
                static function ($construtora) use ($nomeConstrutoraFiltro, $cidadeFiltro, $cidadesPorConstrutora) {
                    if ($nomeConstrutoraFiltro !== '') {
                        $nomeFantasia = (string) ($construtora->nome_fantasia ?? '');
                        $razaoSocial = (string) ($construtora->razao_social ?? '');

                        if (
                            mb_stripos($nomeFantasia, $nomeConstrutoraFiltro, 0, 'UTF-8') === false
                            && mb_stripos($razaoSocial, $nomeConstrutoraFiltro, 0, 'UTF-8') === false
                        ) {
                            return false;
                        }
                    }

                    if ($cidadeFiltro === '') {
                        return true;
                    }

                    if ((int) ($construtora->tipo_construtora ?? 0) === 1) {
                        $idConstrutora = (int) ($construtora->id ?? 0);
                        return in_array($cidadeFiltro, $cidadesPorConstrutora[$idConstrutora] ?? [], true);
                    }

                    return (string) ($construtora->cidade ?? '') === $cidadeFiltro;
                }
            ));
        }

        $totalConstrutoras = count($qConstrutoras);

        return view($viewFile, [
            'qConstrutoras' => $qConstrutoras,
            'totalConstrutoras' => $totalConstrutoras,
            'qCidades' => $qCidades,
            'nomeConstrutoraFiltro' => $nomeConstrutoraFiltro,
            'cidadeFiltro' => $cidadeFiltro,
        ]);

    }
}