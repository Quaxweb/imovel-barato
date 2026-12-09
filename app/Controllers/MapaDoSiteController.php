<?php

namespace App\Controllers;

require_once APP_MODELS . 'Imovel.php';

use App\Models\BaseModel;
use App\Models\Imovel;

class MapaDoSiteController {
    
    public static function index($viewFile) {

        $mapaDoSite = self::buildMapaDoSiteData();

        return view($viewFile, [
            'mapaDoSite' => $mapaDoSite,
        ]);

    }

    private static function buildMapaDoSiteData() {
        return [
            [
                'titulo'  => 'Imóveis na planta',
                'cidades' => self::buildMapaDoSiteCidades(),
            ],
        ];
    }

    private static function buildMapaDoSiteCidades() {
        global $tables;

        $categoriasMap = self::getCategoriasMap();

        $query = BaseModel::find(Imovel::getTable() . ' AS i')
            ->select('
                e.estado,
                e.cidade,
                e.bairro,
                e.busca_cidade,
                e.busca_bairro,
                e.categoria
            ')
            ->join($tables['EMPREENDIMENTOS'] . ' AS e', 'e.id = i.id_empreendimento', 'LEFT')
            ->where('i.status', 1);

        $rows = $query->get() ?: [];
        $cidades = [];

        foreach ($rows as $row) {
            $estado = strtoupper(trim((string) ($row->estado ?? '')));
            $cidadeSlug = trim((string) ($row->busca_cidade ?? ''));
            $cidadeNome = !empty($row->cidade) ? get_cidade_nome($row->cidade) : ucwords(str_replace('-', ' ', $cidadeSlug));
            $bairroSlug = !empty($row->bairro) ? clean_string($row->bairro) : '';
            $categoriaIds = preg_split('/[,-]+/', (string) ($row->categoria ?? ''), -1, PREG_SPLIT_NO_EMPTY);

            if ($cidadeSlug === '') {
                continue;
            }

            $cidadeId = $estado . '|' . $cidadeSlug;

            if (!isset($cidades[$cidadeId])) {
                $cidades[$cidadeId] = [
                    'estado'      => $estado,
                    'cidade'      => $cidadeNome,
                    'cidade_slug' => $cidadeSlug,
                    'label'       => !empty($estado) ? $cidadeNome . ' - ' . $estado : $cidadeNome,
                    'url'         => self::buildMapaDoSiteUrl($estado, $cidadeSlug),
                    'bairros'     => [],
                ];
            }

            if (empty($bairroSlug)) {
                $bairroSlug = '__cidade__';
            }

            if (!isset($cidades[$cidadeId]['bairros'][$bairroSlug])) {
                $bairroNome = !empty($row->bairro) ? $row->bairro : $cidadeNome;

                $cidades[$cidadeId]['bairros'][$bairroSlug] = [
                    'label'      => $bairroNome,
                    'url'        => self::buildMapaDoSiteUrl($estado, $cidadeSlug, $bairroSlug !== '__cidade__' ? $bairroSlug : null),
                    'categorias' => [],
                ];
            }

            foreach ($categoriaIds as $categoriaId) {
                $categoriaId = (int) $categoriaId;

                if ($categoriaId <= 0) {
                    continue;
                }

                $categoriaTitulo = $categoriasMap[$categoriaId] ?? '';

                if (empty($categoriaTitulo)) {
                    continue;
                }

                $cidades[$cidadeId]['bairros'][$bairroSlug]['categorias'][$categoriaId] = [
                    'label' => $categoriaTitulo,
                    'url'   => self::buildMapaDoSiteUrl($estado, $cidadeSlug, $bairroSlug !== '__cidade__' ? $bairroSlug : null, $categoriaId),
                ];
            }
        }

        $cidades = array_values($cidades);

        usort($cidades, function ($a, $b) {
            return strcasecmp($a['label'], $b['label']);
        });

        foreach ($cidades as &$cidade) {
            $cidade['bairros'] = array_values($cidade['bairros']);

            usort($cidade['bairros'], function ($a, $b) {
                return strcasecmp($a['label'], $b['label']);
            });

            foreach ($cidade['bairros'] as &$bairro) {
                $bairro['categorias'] = array_values($bairro['categorias']);

                usort($bairro['categorias'], function ($a, $b) {
                    return strcasecmp($a['label'], $b['label']);
                });
            }
            unset($bairro);
        }
        unset($cidade);

        return $cidades;
    }

    private static function getCategoriasMap() {
        global $tables;

        $rows = BaseModel::find($tables['IMOVEIS_CATEGORIAS'])
            ->select('id, titulo')
            ->orderBy('titulo', 'asc')
            ->get() ?: [];

        $map = [];

        foreach ($rows as $row) {
            $map[(int) $row->id] = (string) $row->titulo;
        }

        return $map;
    }

    private static function buildMapaDoSiteUrl($estado, $cidadeSlug, $bairroSlug = null, $tipoImovel = null) {
        $baseUrl = route('imoveis');

        $path = rtrim($baseUrl, '/');
        $path .= '/' . strtolower((string) $estado);
        $path .= '/' . $cidadeSlug;

        if (!empty($bairroSlug)) {
            $path .= '/' . $bairroSlug;
        }

        $query = [];
        if (!empty($tipoImovel)) {
            $query['tipo_imovel'] = $tipoImovel;
        }

        if (!empty($query)) {
            $path .= '?' . http_build_query($query);
        }

        return $path;

    }
}