<?php

namespace App\Models;

require_once APP_MODELS . 'BaseModel.php';

class ConstrutoraLead extends BaseModel {

    public static function getOrigemFilterOptions(): array {
        return [
            'mensagem' => 'Mensagem',
            'duvida' => 'Dúvida',
            'financiamento' => 'Financiamento',
            'whatsapp' => 'WhatsApp',
            'pagina-construtora' => 'Página da Construtora',
        ];
    }

    public static function normalizeOrigemFilterKey(string $origem): string {
        $origemNormalizada = strtolower(trim($origem));

        if ($origemNormalizada === 'whatsapp') {
            return 'whatsapp';
        }

        if (
            $origemNormalizada === 'mensagem'
            || $origemNormalizada === 'form-interesse-imovel'
            || $origemNormalizada === 'mensagem-card'
            || $origemNormalizada === 'fale-conosco-card'
        ) {
            return 'mensagem';
        }

        if (strpos($origemNormalizada, 'financiamento') !== false) {
            return 'financiamento';
        }

        if (strpos($origemNormalizada, 'duvidas') !== false || strpos($origemNormalizada, 'duvida') !== false) {
            return 'duvida';
        }

        if (strpos($origemNormalizada, 'construtora') !== false) {
            return 'pagina-construtora';
        }

        return '';
    }

    public static function getOrigemFilterSql(string $filterKey): ?string {
        $filterKey = trim($filterKey);

        $map = [
            'mensagem' => "LOWER(TRIM(cl.origem)) IN ('mensagem', 'form-interesse-imovel')",
            'duvida' => "(LOWER(TRIM(cl.origem)) LIKE '%duvida%' OR LOWER(TRIM(cl.origem)) LIKE '%duvidas%')",
            'financiamento' => "LOWER(TRIM(cl.origem)) LIKE '%financiamento%'",
            'whatsapp' => "LOWER(TRIM(cl.origem)) = 'whatsapp'",
            'pagina-construtora' => "LOWER(TRIM(cl.origem)) LIKE '%construtora%'",
        ];

        return $map[$filterKey] ?? null;
    }

    public static function getTable() {
        global $tables;
        return $tables['CONSTRUTORAS_LEADS'];
    }

    public static function getByConstrutora(int $idConstrutora, int $limit = 100, array $filters = []): array {
        return self::getByScope($idConstrutora, 0, $limit, $filters);
    }

    public static function getByConta(int $idConta, int $limit = 100, array $filters = []): array {
        return self::getByScope(0, $idConta, $limit, $filters);
    }

    private static function getByScope(int $idConstrutora, int $idConta, int $limit = 100, array $filters = []): array {
        global $tables;

        $idConstrutora = (int) $idConstrutora;
        $idConta = (int) $idConta;
        $limit = max(1, min(200, (int) $limit));
        $referencia = trim((string) ($filters['referencia'] ?? ''));
        $finalidade = trim((string) ($filters['finalidade'] ?? ''));
        $dataDe = trim((string) ($filters['data_de'] ?? ''));
        $dataAte = trim((string) ($filters['data_ate'] ?? ''));

        if ($idConstrutora <= 0 && $idConta <= 0) {
            return [];
        }

        $leadsTable = self::getTable();
        $imoveisTable = $tables['IMOVEIS'];
        $empreendimentosTable = $tables['EMPREENDIMENTOS'];
        $anuncioCodigoSql = "COALESCE(NULLIF(cl.id_imovel, 0), NULLIF(i.id, 0))";
        $anuncioReferenciaSql = "CAST({$anuncioCodigoSql} AS CHAR)";
        $where = $idConta > 0
            ? ["(
                cl.id_conta = {$idConta}
                OR EXISTS (
                    SELECT 1
                    FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                    WHERE acc.id_conta = {$idConta}
                      AND acc.id_construtora = cl.id_construtora
                      AND acc.status = 1
                )
                OR EXISTS (
                    SELECT 1
                    FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco
                    WHERE cco.id = cl.id_construtora_corretor
                      AND cco.id_conta = {$idConta}
                )
            )"]
            : ["cl.id_construtora = {$idConstrutora}"];

        if ($referencia !== '') {
            $referenciaEscaped = self::escape($referencia);
            $where[] = "{$anuncioReferenciaSql} LIKE '%{$referenciaEscaped}%'";
        }

        if ($finalidade !== '') {
            $origemFilterSql = self::getOrigemFilterSql($finalidade);

            if ($origemFilterSql !== null) {
                $where[] = $origemFilterSql;
            }
        }

        if ($dataDe !== '') {
            $dataDeEscaped = self::escape($dataDe . ' 00:00:00');
            $where[] = "cl.criado >= '{$dataDeEscaped}'";
        }

        if ($dataAte !== '') {
            $dataAteObj = \DateTimeImmutable::createFromFormat('Y-m-d', $dataAte);

            if ($dataAteObj instanceof \DateTimeImmutable) {
                $dataAteEscaped = self::escape($dataAteObj->modify('+1 day')->format('Y-m-d') . ' 00:00:00');
                $where[] = "cl.criado < '{$dataAteEscaped}'";
            }
        }

        $whereSql = implode("\n                AND ", $where);

        $query = "
            SELECT
                CONCAT('construtora-lead-', cl.id) AS uid,
                cl.id,
                'construtora_lead' AS fonte,
                cl.titulo AS nome,
                cl.telefone,
                cl.email,
                cl.mensagem,
                cl.origem,
                cl.page_url,
                cl.criado,
                cl.id_construtora,
                cl.id_conta,
                cl.id_construtora_corretor,
                cl.id_imovel,
                COALESCE(NULLIF(cl.anuncio, ''), i.titulo) AS anuncio_titulo,
                i.permalink AS anuncio_permalink,
                {$anuncioReferenciaSql} AS anuncio_referencia,
                COALESCE(cl.preco, i.preco) AS anuncio_preco,
                e.bairro AS anuncio_bairro,
                e.cidade AS anuncio_cidade,
                e.estado AS anuncio_estado,
                e.titulo AS empreendimento_titulo,
                e.permalink AS empreendimento_permalink
            FROM {$leadsTable} AS cl
            LEFT JOIN {$imoveisTable} AS i ON i.id = cl.id_imovel
            LEFT JOIN {$empreendimentosTable} AS e ON e.id = i.id_empreendimento
            WHERE {$whereSql}
            ORDER BY cl.criado DESC, cl.id DESC
            LIMIT {$limit}
        ";

        return self::getResults($query) ?: [];
    }

    public static function getOrigemLabel(string $origem): string {
        $origemNormalizada = strtolower(trim($origem));

        if ($origemNormalizada === 'mensagem-card' || $origemNormalizada === 'fale-conosco-card') {
            return 'Mensagem Card';
        }

        $filterKey = self::normalizeOrigemFilterKey($origemNormalizada);
        $options = self::getOrigemFilterOptions();

        if ($filterKey !== '' && isset($options[$filterKey])) {
            return $options[$filterKey];
        }

        $label = str_replace(['-', '_'], ' ', $origemNormalizada);
        $label = trim($label);

        return $label !== '' ? mb_convert_case($label, MB_CASE_TITLE, 'UTF-8') : 'Lead';
    }

    public static function getOrigemIcon(string $origem): string {
        $origemNormalizada = strtolower(trim($origem));

        if (strpos($origemNormalizada, 'financiamento') !== false) {
            return 'calculator';
        }

        if (strpos($origemNormalizada, 'duvidas') !== false || strpos($origemNormalizada, 'duvida') !== false) {
            return 'question-circle-o';
        }

        if (strpos($origemNormalizada, 'whatsapp') !== false) {
            return 'whatsapp';
        }

        if (strpos($origemNormalizada, 'construtora') !== false) {
            return 'building-o';
        }

        return 'envelope-o';
    }

    public static function getOrigemTone(string $origem): string {
        $origemNormalizada = strtolower(trim($origem));

        if (strpos($origemNormalizada, 'financiamento') !== false) {
            return 'is-financiamento';
        }

        if (strpos($origemNormalizada, 'duvidas') !== false || strpos($origemNormalizada, 'duvida') !== false) {
            return 'is-duvida';
        }

        if (strpos($origemNormalizada, 'whatsapp') !== false) {
            return 'is-whatsapp';
        }

        if (strpos($origemNormalizada, 'construtora') !== false) {
            return 'is-construtora';
        }

        return 'is-interesse';
    }
}