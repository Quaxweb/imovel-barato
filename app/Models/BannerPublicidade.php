<?php

/*
|--------------------------------------------------------------------------
| SET BASE MODEL
|--------------------------------------------------------------------------
*/

namespace App\Models;

require_once APP_MODELS . 'BaseModel.php';


class BannerPublicidade extends BaseModel {

    const POSICAO_HOME_HORIZONTAL_TOPO  = 'banner_horizontal_home_topo';
    const POSICAO_HOME_DUPLO            = 'banner_duplo_home';
    const POSICAO_HOME_HORIZONTAL_BASE  = 'home_horizontal_home_base';
    const POSICAO_FINANCIAMENTO_HORIZONTAL = 'banner_horizontal_financiamento';
    const POSICAO_IMOVEIS_HORIZONTAL    = 'banner_horizontal_imoveis';

    /** @var bool|null Cache por request: indica se o schema de métricas mensais está disponível. */
    private static $metricasSchemaOk = null;

    public static function getTable() {
        global $tables;
        return $tables['BANNERS_PUBLICIDADE'];
    }

    public static function getPosicoes() {
        return [
            self::POSICAO_HOME_HORIZONTAL_TOPO => 'Banner Horizontal Home Topo',
            self::POSICAO_HOME_DUPLO => 'Banner Duplo Home',
            self::POSICAO_HOME_HORIZONTAL_BASE => 'Banner Horizontal Home Base',
            self::POSICAO_FINANCIAMENTO_HORIZONTAL => 'Banner Horizontal Financiamento',
            self::POSICAO_IMOVEIS_HORIZONTAL => 'Banner Horizontal Imóveis',
        ];
    }

    public static function getPosicoesLabels() {
        return self::getPosicoes();
    }

    public static function isPosicaoPublicidade($posicao) {
        return in_array($posicao, array_keys(self::getPosicoes()), true);
    }

    public static function sanitizePosicao($posicao) {
        $posicao = (string) $posicao;

        return array_key_exists($posicao, self::getPosicoes()) ? $posicao : self::POSICAO_HOME_HORIZONTAL_TOPO;
    }

    public static function getDimensoesPosicao($posicao) {
        $posicao = self::sanitizePosicao($posicao);

        $dimensoesHorizontais = [
            'desktop' => ['width' => 1280, 'height' => 170],
            'mobile'  => ['width' => 508, 'height' => 350],
        ];

        $dimensoesPublicidadeImoveis = [
            'desktop' => ['width' => 807, 'height' => 170],
            'mobile'  => ['width' => 508, 'height' => 350],
        ];

        $dimensoes = [
            self::POSICAO_HOME_HORIZONTAL_TOPO => $dimensoesHorizontais,
            self::POSICAO_HOME_HORIZONTAL_BASE => $dimensoesHorizontais,
            self::POSICAO_FINANCIAMENTO_HORIZONTAL => $dimensoesHorizontais,
            self::POSICAO_IMOVEIS_HORIZONTAL => $dimensoesPublicidadeImoveis,
            self::POSICAO_HOME_DUPLO => [
                'desktop' => ['width' => 632, 'height' => 170],
                'mobile'  => ['width' => 508, 'height' => 220],
            ],
        ];

        return $dimensoes[$posicao];
    }

    public static function getPublicidadesAgrupadas($posicoes = null) {
        $posicoes = $posicoes ?: array_keys(self::getPosicoes());
        $resultado = array_fill_keys($posicoes, []);

        $hoje = date('Y-m-d');

        $banners = self::find(self::getTable())
            ->where('status', 1)
            ->whereIn('posicao', $posicoes)
            ->whereRaw("(data IS NULL OR data = '0000-00-00' OR data <= '" . self::escape($hoje) . "')")
            ->whereRaw("(data_saida IS NULL OR data_saida = '0000-00-00' OR data_saida >= '" . self::escape($hoje) . "')")
            ->orderBy('posicao', 'asc')
            ->orderBy('ordem', 'asc')
            ->get() ?: [];

        foreach ($banners as $banner) {
            if (isset($resultado[$banner->posicao])) {
                $resultado[$banner->posicao][] = $banner;
            }
        }

        foreach ($resultado as $posicao => $bannersPosicao) {
            $resultado[$posicao] = self::selecionarPublicidadesPosicao($bannersPosicao, $posicao);
        }

        return $resultado;
    }

    public static function getPublicidadesImoveis(array $filtrosBusca = []) {
        $hoje = date('Y-m-d');

        $banners = self::find(self::getTable())
            ->where('status', 1)
            ->where('posicao', self::POSICAO_IMOVEIS_HORIZONTAL)
            ->whereRaw("(data IS NULL OR data = '0000-00-00' OR data <= '" . self::escape($hoje) . "')")
            ->whereRaw("(data_saida IS NULL OR data_saida = '0000-00-00' OR data_saida >= '" . self::escape($hoje) . "')")
            ->get() ?: [];

        $filtrosNormalizados = self::normalizarFiltrosBuscaImoveis($filtrosBusca);
        $elegiveisPorEspecificidade = [];

        foreach ($banners as $banner) {
            if (empty($banner->imagem)) {
                continue;
            }

            if (!self::publicidadeImoveisCombinaComBusca($banner, $filtrosNormalizados)) {
                continue;
            }

            $especificidade = self::getEspecificidadePublicidadeImoveis($banner);
            $elegiveisPorEspecificidade[$especificidade][] = $banner;
        }

        krsort($elegiveisPorEspecificidade, SORT_NUMERIC);
        $elegiveis = [];

        foreach ($elegiveisPorEspecificidade as $bannersComEspecificidade) {
            if (count($bannersComEspecificidade) > 1) {
                shuffle($bannersComEspecificidade);
            }

            foreach ($bannersComEspecificidade as $banner) {
                $elegiveis[] = $banner;
            }
        }

        return $elegiveis;
    }

    public static function getCidadesPublicidadeImoveis() {
        global $tables;

        return self::getResults("
            SELECT DISTINCT
                e.busca_cidade AS valor,
                COALESCE(c.nome, e.cidade) AS nome,
                UPPER(e.estado) AS estado
            FROM {$tables['EMPREENDIMENTOS']} e
            LEFT JOIN {$tables['CIDADES']} c ON c.id = e.cidade
            WHERE e.busca_cidade IS NOT NULL
                AND e.busca_cidade <> ''
                AND e.status = 1
            ORDER BY nome ASC
        ") ?: [];
    }

    public static function getBairrosPublicidadeImoveis() {
        global $tables;

        return self::getResults("
            SELECT DISTINCT
                e.busca_cidade AS cidade,
                LOWER(e.estado) AS estado,
                e.bairro AS nome
            FROM {$tables['EMPREENDIMENTOS']} e
            WHERE e.busca_cidade IS NOT NULL
                AND e.busca_cidade <> ''
                AND e.bairro IS NOT NULL
                AND e.bairro <> ''
                AND e.status = 1
            ORDER BY e.bairro ASC
        ") ?: [];
    }

    public static function registrarVisualizacao($id) {
        self::registrarMetricaDiaria($id, 'visualizacoes');
        return self::incrementarMetrica($id, 'visualizacoes');
    }

    public static function registrarClique($id) {
        self::registrarMetricaDiaria($id, 'cliques');
        return self::incrementarMetrica($id, 'cliques');
    }

    public static function normalizeLink($link) {
        $link = trim((string) $link);

        if ($link === '' || preg_match('/^javascript:/i', $link)) {
            return HTTP;
        }

        if (preg_match('/^https?:\/\//i', $link)) {
            return $link;
        }

        if (strpos($link, '/') === 0) {
            return HTTP . $link;
        }

        return HTTP . '/' . ltrim($link, '/');
    }

    public static function calcularCtr($visualizacoes, $cliques) {
        $visualizacoes = (int) $visualizacoes;
        $cliques = (int) $cliques;

        if ($visualizacoes <= 0 || $cliques <= 0) {
            return 0;
        }

        return round(($cliques / $visualizacoes) * 100, 2);
    }

    private static function incrementarMetrica($id, $campo) {
        $id = (int) $id;
        $camposPermitidos = ['visualizacoes', 'cliques'];

        if ($id <= 0 || !in_array($campo, $camposPermitidos, true)) {
            return false;
        }

        return self::query("UPDATE " . self::getTable() . " SET {$campo} = COALESCE({$campo}, 0) + 1 WHERE id = {$id} LIMIT 1");
    }

    private static function selecionarPublicidadesPosicao(array $banners, $posicao) {
        $banners = array_values(array_filter($banners, function($banner) {
            return !empty($banner->imagem);
        }));

        if (empty($banners)) {
            return [];
        }

        if ($posicao === self::POSICAO_HOME_DUPLO) {
            if (count($banners ?? []) > 2) {
                shuffle($banners);
            }

            return array_slice($banners, 0, 2);
        }

        if (count($banners ?? []) > 1) {
            shuffle($banners);
        }

        return array_slice($banners, 0, 1);
    }

    private static function normalizarFiltrosBuscaImoveis(array $filtrosBusca) {
        return [
            'cidade'  => clean_string((string) ($filtrosBusca['cidade'] ?? '')),
            'bairro'  => clean_string((string) ($filtrosBusca['bairro'] ?? '')),
            'quartos' => (int) ($filtrosBusca['quartos'] ?? 0),
        ];
    }

    private static function getEspecificidadePublicidadeImoveis($banner) {
        $total = 0;

        if (trim((string) ($banner->filtro_cidade ?? '')) !== '') $total++;
        if (trim((string) ($banner->filtro_bairro ?? '')) !== '') $total++;
        if ((int) ($banner->filtro_quartos ?? 0) > 0) $total++;

        return $total;
    }

    private static function publicidadeImoveisCombinaComBusca($banner, array $filtrosBusca) {
        $cidadeBanner = clean_string((string) ($banner->filtro_cidade ?? ''));
        $bairroBanner = clean_string((string) ($banner->filtro_bairro ?? ''));
        $quartosBanner = (int) ($banner->filtro_quartos ?? 0);

        if ($cidadeBanner !== '' && $cidadeBanner !== $filtrosBusca['cidade']) {
            return false;
        }

        if ($bairroBanner !== '' && $bairroBanner !== $filtrosBusca['bairro']) {
            return false;
        }

        if ($quartosBanner > 0 && $quartosBanner !== $filtrosBusca['quartos']) {
            return false;
        }

        return true;
    }


    /*
    |--------------------------------------------------------------------------
    | MÉTRICAS DE DESEMPENHO (relatório por período)
    |--------------------------------------------------------------------------
    |
    | O painel continua exibindo o total acumulado de visualizações e cliques.
    | Em paralelo, registramos as métricas com granularidade DIÁRIA: a cada
    | visualização/clique incrementamos o contador do dia atual. Com isso o
    | relatório consegue somar qualquer intervalo de datas (ex.: 18/05 a 18/06,
    | acompanhando o período real de veiculação) e também agrupar por mês no
    | histórico. O total acumulado (vitalício) permanece nos campos do banner.
    |
    */

    public static function getTabelaMetricas() {
        global $tables;
        return $tables['BANNERS_PUBLICIDADE_METRICAS'] ?? (PREFIX . 'banners_publicidade_metricas');
    }

    public static function getMesesNomes() {
        return [
            1 => 'Janeiro',   2 => 'Fevereiro', 3 => 'Março',     4 => 'Abril',
            5 => 'Maio',      6 => 'Junho',     7 => 'Julho',     8 => 'Agosto',
            9 => 'Setembro', 10 => 'Outubro',  11 => 'Novembro', 12 => 'Dezembro',
        ];
    }

    public static function formatarAnoMesExtenso($anoMes) {
        $partes = explode('-', (string) $anoMes);

        if (count($partes) !== 2) {
            return (string) $anoMes;
        }

        $ano = (int) $partes[0];
        $mes = (int) $partes[1];
        $nomes = self::getMesesNomes();

        return ($nomes[$mes] ?? $mes) . ' de ' . $ano;
    }

    /**
     * Normaliza uma data (aceita Y-m-d ou d/m/Y) para o formato Y-m-d.
     * Retorna string vazia quando a data é inválida ou ausente.
     */
    public static function normalizarData($data) {
        $data = trim((string) $data);

        if ($data === '' || strpos($data, '0000-00-00') === 0) {
            return '';
        }

        $d = \DateTime::createFromFormat('Y-m-d', $data);
        if ($d && $d->format('Y-m-d') === $data) {
            return $data;
        }

        $d = \DateTime::createFromFormat('d/m/Y', $data);
        if ($d) {
            return $d->format('Y-m-d');
        }

        $ts = strtotime($data);
        return $ts ? date('Y-m-d', $ts) : '';
    }

    /**
     * Verifica (uma vez por request) se a tabela de métricas diárias já existe,
     * evitando que o rastreamento quebre antes da migração ter rodado.
     */
    public static function metricasSchemaDisponivel() {
        if (self::$metricasSchemaOk !== null) {
            return self::$metricasSchemaOk;
        }

        $tabelaMetricas = self::escape(self::getTabelaMetricas());
        $temColunaDia = (int) self::getVar("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$tabelaMetricas}' AND COLUMN_NAME = 'dia'");

        self::$metricasSchemaOk = ($temColunaDia > 0);

        return self::$metricasSchemaOk;
    }

    /**
     * Cria a tabela de métricas diárias, caso ainda não exista. Idempotente.
     * Caso encontre o schema antigo (mensal) e vazio, migra para o diário.
     */
    public static function ensureMetricasSchema() {
        $tabelaMetricas  = self::getTabelaMetricas();
        $tabelaMetricasEsc = self::escape($tabelaMetricas);

        $temTabela = (int) self::getVar("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$tabelaMetricasEsc}'");

        if ($temTabela > 0) {
            $temColunaDia    = (int) self::getVar("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$tabelaMetricasEsc}' AND COLUMN_NAME = 'dia'");
            $temColunaAntiga = (int) self::getVar("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$tabelaMetricasEsc}' AND COLUMN_NAME = 'ano_mes'");

            // Schema mensal anterior (sem dados úteis): remove para recriar como diário.
            if ($temColunaDia === 0 && $temColunaAntiga > 0) {
                self::query("DROP TABLE {$tabelaMetricas}");
            }
        }

        self::query("CREATE TABLE IF NOT EXISTS {$tabelaMetricas} (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            id_banner INT UNSIGNED NOT NULL,
            dia DATE NOT NULL,
            visualizacoes INT UNSIGNED NOT NULL DEFAULT 0,
            cliques INT UNSIGNED NOT NULL DEFAULT 0,
            criado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            atualizado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uk_banner_dia (id_banner, dia),
            KEY idx_banner_dia (id_banner, dia)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        // Remove colunas de controle do modelo mensal anterior (não são mais usadas).
        self::dropColunaPrincipalSeExistir('mes_referencia');
        self::dropColunaPrincipalSeExistir('visualizacoes_mes_base');
        self::dropColunaPrincipalSeExistir('cliques_mes_base');

        self::$metricasSchemaOk = true;

        return true;
    }

    private static function dropColunaPrincipalSeExistir($coluna) {
        $tabelaPrincipal = self::getTable();
        $existe = (int) self::getVar("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . self::escape($tabelaPrincipal) . "' AND COLUMN_NAME = '" . self::escape($coluna) . "'");

        if ($existe > 0) {
            self::query("ALTER TABLE {$tabelaPrincipal} DROP COLUMN {$coluna}");
        }
    }

    /**
     * Incrementa o contador diário (visualizações ou cliques) do dia atual.
     * Tolerante a falhas: nunca interrompe o rastreamento no site público.
     */
    private static function registrarMetricaDiaria($id, $campo) {
        $id = (int) $id;
        $campos = ['visualizacoes', 'cliques'];

        if ($id <= 0 || !in_array($campo, $campos, true) || !self::metricasSchemaDisponivel()) {
            return;
        }

        $tabela = self::getTabelaMetricas();
        $hoje   = self::escape(date('Y-m-d'));
        $outro  = ($campo === 'visualizacoes') ? 'cliques' : 'visualizacoes';

        self::query("INSERT INTO {$tabela} (id_banner, dia, {$campo}, {$outro}) VALUES ({$id}, '{$hoje}', 1, 0)
            ON DUPLICATE KEY UPDATE {$campo} = {$campo} + 1");
    }

    /**
     * Soma as métricas diárias dentro de um intervalo de datas (inclusive).
     */
    public static function getMetricasPeriodo($id, $dataInicio, $dataFim) {
        $id = (int) $id;
        $inicio = self::normalizarData($dataInicio);
        $fim    = self::normalizarData($dataFim);

        if ($id <= 0 || $inicio === '' || $fim === '' || !self::metricasSchemaDisponivel()) {
            return ['visualizacoes' => 0, 'cliques' => 0, 'ctr' => 0];
        }

        $tabela = self::getTabelaMetricas();
        $row = self::getRow("SELECT COALESCE(SUM(visualizacoes), 0) AS v, COALESCE(SUM(cliques), 0) AS c FROM {$tabela} WHERE id_banner = {$id} AND dia BETWEEN '" . self::escape($inicio) . "' AND '" . self::escape($fim) . "'");

        $v = (int) ($row->v ?? 0);
        $c = (int) ($row->c ?? 0);

        return ['visualizacoes' => $v, 'cliques' => $c, 'ctr' => self::calcularCtr($v, $c)];
    }

    /**
     * Histórico agregado por mês-calendário (derivado das métricas diárias).
     */
    public static function getHistoricoMensal($id) {
        $id = (int) $id;

        if ($id <= 0 || !self::metricasSchemaDisponivel()) {
            return [];
        }

        $tabela = self::getTabelaMetricas();
        return self::getResults("SELECT DATE_FORMAT(dia, '%Y-%m') AS ano_mes, SUM(visualizacoes) AS visualizacoes, SUM(cliques) AS cliques, MAX(dia) AS ultimo_dia
            FROM {$tabela}
            WHERE id_banner = {$id}
            GROUP BY DATE_FORMAT(dia, '%Y-%m')
            ORDER BY ano_mes DESC") ?: [];
    }

    /**
     * Monta os dados do relatório de desempenho do banner para um período
     * informado (data início/fim). Sem período, usa o intervalo de veiculação
     * do banner (data de entrada → data de saída ou hoje).
     */
    public static function getDadosRelatorioPeriodo($id, $dataInicio = null, $dataFim = null) {
        $id = (int) $id;

        if ($id <= 0) {
            return null;
        }

        self::ensureMetricasSchema();

        $tabelaPrincipal = self::getTable();
        $banner = self::getRow("SELECT * FROM {$tabelaPrincipal} WHERE id = {$id} LIMIT 1");

        if (!$banner) {
            return null;
        }

        $hoje = date('Y-m-d');

        // Período padrão = janela de veiculação do banner.
        $inicioPadrao = self::normalizarData($banner->data ?? '') ?: $hoje;
        $fimPadrao    = self::normalizarData($banner->data_saida ?? '') ?: $hoje;
        if ($fimPadrao < $inicioPadrao) {
            $fimPadrao = $hoje >= $inicioPadrao ? $hoje : $inicioPadrao;
        }

        $inicio = self::normalizarData($dataInicio) ?: $inicioPadrao;
        $fim    = self::normalizarData($dataFim) ?: $fimPadrao;

        if ($fim < $inicio) {
            $troca  = $inicio;
            $inicio = $fim;
            $fim    = $troca;
        }

        $periodo   = self::getMetricasPeriodo($id, $inicio, $fim);
        $historico = self::getHistoricoMensal($id);

        $visTotal = (int) $banner->visualizacoes;
        $cliTotal = (int) $banner->cliques;

        return [
            'banner' => $banner,
            'periodo' => [
                'inicio'        => $inicio,
                'fim'           => $fim,
                'visualizacoes' => $periodo['visualizacoes'],
                'cliques'       => $periodo['cliques'],
                'ctr'           => $periodo['ctr'],
            ],
            'total' => [
                'visualizacoes' => $visTotal,
                'cliques'       => $cliTotal,
                'ctr'           => self::calcularCtr($visTotal, $cliTotal),
            ],
            'historico'     => $historico,
            'dimensoes'     => self::getDimensoesPosicao($banner->posicao),
            'posicao_label' => self::getPosicoes()[self::sanitizePosicao($banner->posicao)] ?? $banner->posicao,
        ];
    }

}