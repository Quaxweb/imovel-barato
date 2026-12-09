<?php

$__TABLE__ = 'IMOVEIS_EVENTOS';

$_header['titulo'] = 'Visualização de Anúncios';
$_header['icon']   = 'bar-chart';

// ----------------------------------------------------------------
// Mapeamento de métricas disponíveis
// ----------------------------------------------------------------
$metricasDisponiveis = [
    'pagina_imovel'     => 'Visualizações de Página',
    'card_exibido'      => 'Cards Exibidos',
    'envio_proposta'    => 'Propostas',
    'envio_pergunta'    => 'Perguntas',
    'envio_simulacao'   => 'Simulações',
    'envio_whatsapp'    => 'WhatsApp',
];

// Métrica selecionada (padrão: visualizações de página)
$metricaSelecionada = trim((string) ($_GET['metrica'] ?? 'pagina_imovel'));
if (!array_key_exists($metricaSelecionada, $metricasDisponiveis)) {
    $metricaSelecionada = 'pagina_imovel';
}

// ----------------------------------------------------------------
// Filtro de mês
// ----------------------------------------------------------------
$mesReferenciaFiltro = trim((string) ($_GET['mes_referencia'] ?? ''));
$anoFiltro = null;
$mesFiltro = null;

if ($mesReferenciaFiltro !== '') {
    if (preg_match('/^(\d{4})-(\d{2})$/', $mesReferenciaFiltro, $matchFiltro)) {
        $anoTmp = (int) $matchFiltro[1];
        $mesTmp = (int) $matchFiltro[2];

        if ($anoTmp >= 2000 && $mesTmp >= 1 && $mesTmp <= 12) {
            $anoFiltro = $anoTmp;
            $mesFiltro = $mesTmp;
        } else {
            $mesReferenciaFiltro = '';
        }
    } else {
        $mesReferenciaFiltro = '';
    }
}

// ----------------------------------------------------------------
// Meses disponíveis para o filtro
// ----------------------------------------------------------------
$qMesesReferencia = $db->get_results("
    SELECT DISTINCT
        YEAR(criado) AS ano,
        MONTH(criado) AS mes
    FROM {$tables['IMOVEIS_EVENTOS']}
    WHERE tipo_evento = '" . $db->escape($metricaSelecionada) . "'
    ORDER BY ano DESC, mes DESC
    LIMIT 36
") ?: [];

// ----------------------------------------------------------------
// Top 10 imóveis por métrica selecionada
// ----------------------------------------------------------------
$whereMes = '';
if ($anoFiltro !== null && $mesFiltro !== null) {
    $whereMes = " AND YEAR(ev.criado) = '" . (int) $anoFiltro . "' AND MONTH(ev.criado) = '" . (int) $mesFiltro . "'";
}

$qTopImoveis = $db->get_results("
    SELECT
        i.id,
        i.titulo,
        i.permalink,
        e.titulo AS empreendimento_titulo,
        c.nome_fantasia AS construtora_nome,
        COUNT(*) AS total
    FROM {$tables['IMOVEIS_EVENTOS']} ev
    INNER JOIN {$tables['IMOVEIS']} i ON i.id = ev.id_imovel
    LEFT JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
    LEFT JOIN {$tables['CONSTRUTORAS']} c ON c.id = e.id_construtora
    WHERE ev.tipo_evento = '" . $db->escape($metricaSelecionada) . "'
      {$whereMes}
    GROUP BY i.id, i.titulo, i.permalink, e.titulo, c.nome_fantasia
    ORDER BY total DESC
    LIMIT 10
") ?: [];

// ----------------------------------------------------------------
// Cards de resumo
// ----------------------------------------------------------------
$totalPeriodo = 0;
$imoveisComRegistros = count($qTopImoveis ?? []);
$top1Id = 0;
$top1Titulo = '';
$top1Total = 0;

foreach ($qTopImoveis as $idx => $imovel) {
    $totalPeriodo += (int) ($imovel->total ?? 0);
    if ($idx === 0) {
        $top1Id     = (int) ($imovel->id ?? 0);
        $top1Titulo = trim((string) ($imovel->titulo ?? ''));
        $top1Total  = (int) ($imovel->total ?? 0);
    }
}

$mediaPorImovel = $imoveisComRegistros > 0 ? round($totalPeriodo / $imoveisComRegistros, 1) : 0;

// Total de imóveis ativos com qualquer evento da métrica
$totalImoveisAtivos = (int) $db->get_var("
    SELECT COUNT(DISTINCT ev.id_imovel)
    FROM {$tables['IMOVEIS_EVENTOS']} ev
    INNER JOIN {$tables['IMOVEIS']} i ON i.id = ev.id_imovel AND i.status = 1
    WHERE ev.tipo_evento = '" . $db->escape($metricaSelecionada) . "'
      {$whereMes}
");

$resumo = [
    'total_periodo'       => $totalPeriodo,
    'media_por_imovel'    => $mediaPorImovel,
    'top1_id'             => $top1Id,
    'top1_titulo'         => $top1Titulo,
    'top1_total'          => $top1Total,
    'imoveis_ativos'      => $totalImoveisAtivos,
];

// ----------------------------------------------------------------
// Dados para o gráfico (barras horizontais)
// ----------------------------------------------------------------
$chartLabels = [];
$chartData   = [];
$chartLinks  = [];

foreach ($qTopImoveis as $imovel) {
    $idImovel = (int) ($imovel->id ?? 0);
    $titulo   = trim((string) ($imovel->titulo ?? 'Imóvel #' . $idImovel));
    $label    = '#' . $idImovel . ' - ' . $titulo;
    // Trunca labels muito longos
    if (mb_strlen($label) > 45) {
        $label = mb_substr($label, 0, 42) . '...';
    }
    $chartLabels[] = $label;
    $chartData[]   = (int) ($imovel->total ?? 0);
    $chartLinks[]  = HTTP_GESTOR . 'form/imoveis.php?id=' . $idImovel;
}

$dadosGrafico = [
    'labels'         => $chartLabels,
    'data'           => $chartData,
    'links'          => $chartLinks,
    'metricaLabel'   => $metricasDisponiveis[$metricaSelecionada],
];
