<?php

namespace App\Models;

require_once APP_MODELS . 'BaseModel.php';

class AnuncianteConta extends BaseModel {

    public static function getTable(): string {
        global $tables;
        return $tables['ANUNCIANTE_CONTAS'];
    }

    public static function findActiveByUsuario(int $idUsuario): ?object {
        global $tables;

        if ($idUsuario <= 0) {
            return null;
        }

        return self::find(self::getTable() . ' AS ac')
            ->select([
                'ac.id',
                'ac.nome',
                'ac.razao_social',
                'ac.nome_fantasia',
                'ac.nome_responsavel',
                'ac.cargo',
                'ac.cnpj',
                'ac.creci',
                'ac.ie',
                'ac.telefone_comercial',
                'ac.celular',
                'ac.endereco',
                'ac.numero',
                'ac.complemento',
                'ac.bairro',
                'ac.cidade',
                'ac.uf',
                'ac.cep',
                'ac.logotipo',
                'ac.site',
                'ac.descricao',
                'ac.tipo_conta',
                'ac.id_plano',
                'ac.dia_vencimento',
                'ac.status',
                'p.titulo AS plano_nome',
                'p.tipo_plano',
                'p.qtd_construtoras',
                'p.qtd_empreendimentos_total',
                'p.qtd_destaques_total',
                'p.ordem_visibilidade',
                'p.gratuito',
                'p.valor',
                'p.valor_promocional',
            ])
            ->join($tables['ANUNCIANTE_CONTAS_USUARIOS'] . ' AS acu', 'acu.id_conta = ac.id', 'INNER')
            ->join($tables['PLANOS_ANUNCIOS'] . ' AS p', 'p.id = ac.id_plano', 'INNER')
            ->where('acu.id_usuario', $idUsuario)
            ->where('acu.status', 1)
            ->where('ac.status', 1)
            ->where('ac.tipo_conta', 'corretor')
            ->where('p.status', 1)
            ->where('p.tipo_plano', 'corretor')
            ->first();
    }

    public static function getConstrutoras(int $idConta): array {
        global $tables;

        if ($idConta <= 0) {
            return [];
        }

        return self::find($tables['ANUNCIANTE_CONTAS_CONSTRUTORAS'] . ' AS acc')
            ->select([
                'c.id',
                'c.razao_social',
                'c.nome_fantasia',
                'c.permalink',
                'c.status',
                'c.id_plano',
                'acc.status AS vinculo_status',
            ])
            ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = acc.id_construtora', 'INNER')
            ->where('acc.id_conta', $idConta)
            ->where('acc.status', 1)
            ->where('c.status', 1)
            ->orderBy('c.nome_fantasia', 'ASC')
            ->get() ?: [];
    }

    public static function hasConstrutora(int $idConta, int $idConstrutora): bool {
        global $tables;

        if ($idConta <= 0 || $idConstrutora <= 0) {
            return false;
        }

        $total = self::getVar(
            "SELECT COUNT(*)
             FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']}
             WHERE id_conta = {$idConta}
               AND id_construtora = {$idConstrutora}
               AND status = 1"
        );

        return (int) $total > 0;
    }

    public static function getUsage(int $idConta): array {
        global $tables;

        if ($idConta <= 0) {
            return [
                'construtoras' => 0,
                'empreendimentos' => 0,
                'destaques' => 0,
            ];
        }

        $idConta = (int) $idConta;
        $usage = self::getRow(
            "SELECT
                (
                    SELECT COUNT(*)
                    FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                    WHERE acc.id_conta = {$idConta}
                      AND acc.status = 1
                                ) + (
                                        SELECT COUNT(*)
                                        FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco
                                        WHERE cco.id_conta = {$idConta}
                                            AND cco.status = 1
                                ) AS construtoras,
                (
                    SELECT COUNT(*)
                    FROM {$tables['EMPREENDIMENTOS']} AS e
                                        WHERE EXISTS (
                                                SELECT 1
                                                FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                                                WHERE acc.id_conta = {$idConta}
                                                    AND acc.id_construtora = e.id_construtora
                                                    AND acc.status = 1
                                        )
                                        OR EXISTS (
                                                SELECT 1
                                                FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco
                                                WHERE cco.id = e.id_construtora_corretor
                                                    AND cco.id_conta = {$idConta}
                                                    AND cco.status = 1
                                        )
                ) AS empreendimentos,
                (
                    SELECT COUNT(*)
                    FROM {$tables['IMOVEIS']} AS i
                    INNER JOIN {$tables['EMPREENDIMENTOS']} AS e
                        ON e.id = i.id_empreendimento
                    INNER JOIN {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                        ON acc.id_construtora = e.id_construtora
                    WHERE acc.id_conta = {$idConta}
                      AND acc.status = 1
                      AND i.destaque = 1
                ) AS destaques"
        );

        return [
            'construtoras' => (int) ($usage->construtoras ?? 0),
            'empreendimentos' => (int) ($usage->empreendimentos ?? 0),
            'destaques' => (int) ($usage->destaques ?? 0),
        ];
    }

    public static function getQuotaSnapshot(int $idUsuario): ?array {
        $conta = self::findActiveByUsuario($idUsuario);
        if (!$conta) {
            return null;
        }

        $usage = self::getUsage((int) $conta->id);
        $limites = [
            'construtoras' => max(0, (int) ($conta->qtd_construtoras ?? 0)),
            'empreendimentos' => max(0, (int) ($conta->qtd_empreendimentos_total ?? 0)),
            'destaques' => max(0, (int) ($conta->qtd_destaques_total ?? 0)),
        ];

        return [
            'conta' => $conta,
            'uso' => $usage,
            'limites' => $limites,
            'restante' => [
                'construtoras' => max(0, $limites['construtoras'] - $usage['construtoras']),
                'empreendimentos' => max(0, $limites['empreendimentos'] - $usage['empreendimentos']),
                'destaques' => max(0, $limites['destaques'] - $usage['destaques']),
            ],
        ];
    }
}
