<?php

/*
|--------------------------------------------------------------------------
| SET BASE MODEL
|--------------------------------------------------------------------------
*/

namespace App\Models;

require_once APP_MODELS . 'BaseModel.php';


class Construtora extends BaseModel {

    public static function getTable() {
        global $tables;
        return $tables['CONSTRUTORAS'];
    }

    public static function getPublicas(?string $permalink = null, ?int $limit = null, bool $somenteComImoveisAtivos = false): array {
        global $tables;

        $condicoesPublicas = [];
        if ($permalink !== null && trim($permalink) !== '') {
            $permalinkEscaped = self::escape(trim($permalink));
            $condicoesPublicas[] = "publicas.permalink = '{$permalinkEscaped}'";
        }

        if ($somenteComImoveisAtivos) {
            $condicoesPublicas[] = "(
                (
                    publicas.tipo_construtora = 0
                    AND EXISTS (
                        SELECT 1
                        FROM {$tables['EMPREENDIMENTOS']} AS e
                        INNER JOIN {$tables['IMOVEIS']} AS i
                            ON i.id_empreendimento = e.id
                           AND i.status = 1
                        WHERE e.id_construtora = publicas.id
                          AND e.status = 1
                    )
                )
                OR (
                    publicas.tipo_construtora = 1
                    AND EXISTS (
                        SELECT 1
                        FROM {$tables['EMPREENDIMENTOS']} AS e
                        INNER JOIN {$tables['IMOVEIS']} AS i
                            ON i.id_empreendimento = e.id
                           AND i.status = 1
                        WHERE e.id_construtora_corretor = publicas.id
                          AND e.status = 1
                    )
                )
            )";
        }

        $filtroPublicas = $condicoesPublicas ? 'WHERE ' . implode(' AND ', $condicoesPublicas) : '';
        $limiteSql = $limit !== null && $limit > 0 ? ' LIMIT ' . (int) $limit : '';

        $query = "
            SELECT publicas.*
            FROM (
                SELECT
                    c.id,
                    NULL AS id_corretor,
                    c.razao_social,
                    c.nome_fantasia,
                    NULL AS creci,
                    c.permalink,
                    c.logotipo,
                    c.endereco,
                    c.numero,
                    c.bairro,
                    c.cidade,
                    c.uf,
                    c.descricao,
                    c.id_plano,
                    c.criado,
                    c.nome_fantasia AS nome_anunciante,
                    p.titulo AS plano_titulo,
                    p.qtd_empreendimentos AS plano_qtd_empreendimentos,
                    p.ordem_visibilidade,
                    0 AS tipo_construtora,
                    RAND() AS ordem_aleatoria
                FROM {$tables['CONSTRUTORAS']} AS c
                LEFT JOIN {$tables['PLANOS_ANUNCIOS']} AS p ON p.id = c.id_plano
                WHERE c.status = 1
                  AND c.logotipo != ''

                UNION ALL

                SELECT
                    cco.id,
                    ac.id AS id_corretor,
                    cco.nome AS razao_social,
                    cco.nome AS nome_fantasia,
                    ac.creci,
                    cco.permalink,
                    cco.logotipo,
                    NULL AS endereco,
                    NULL AS numero,
                    NULL AS bairro,
                    NULL AS cidade,
                    NULL AS uf,
                    cco.descricao,
                    ac.id_plano,
                    cco.criado,
                    COALESCE(NULLIF(ac.nome_fantasia, ''), ac.nome) AS nome_anunciante,
                    p.titulo AS plano_titulo,
                    p.qtd_empreendimentos AS plano_qtd_empreendimentos,
                    p.ordem_visibilidade,
                    1 AS tipo_construtora,
                    RAND() AS ordem_aleatoria
                FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco
                INNER JOIN {$tables['ANUNCIANTE_CONTAS']} AS ac
                    ON ac.id = cco.id_conta
                   AND ac.status = 1
                LEFT JOIN {$tables['PLANOS_ANUNCIOS']} AS p ON p.id = ac.id_plano
                WHERE cco.status = 1
            ) AS publicas
            {$filtroPublicas}
            ORDER BY publicas.ordem_visibilidade DESC, publicas.ordem_aleatoria
            {$limiteSql}
        ";

        return self::getResults($query) ?: [];
    }

    public static function findPublicaByPermalink(string $permalink): ?object {
        $construtoras = self::getPublicas($permalink, 1);
        return $construtoras[0] ?? null;
    }

}