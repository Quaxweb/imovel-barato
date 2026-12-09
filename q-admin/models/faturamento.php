<?php

$__TABLE__ = 'CONSTRUTORAS_FATURAS';

$_header['titulo'] = 'Relatório de Faturamento';
$_header['icon'] = 'line-chart';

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

$where = 'WHERE 1=1';
if ($anoFiltro !== null && $mesFiltro !== null) {
	$where .= " AND f.ano = '" . (int) $anoFiltro . "' AND f.mes = '" . (int) $mesFiltro . "'";
}

$qMesesReferencia = $db->get_results("SELECT DISTINCT f.ano, f.mes FROM {$tables['CONSTRUTORAS_FATURAS']} f ORDER BY f.ano DESC, f.mes DESC LIMIT 36") ?: [];

$qResumoMensal = $db->get_results("SELECT
		f.ano,
		f.mes,
		COUNT(*) AS total_faturas,
		SUM(COALESCE(f.valor, 0)) AS total_faturado,
		SUM(CASE WHEN (f.status_pagamento = 2 OR f.pago_em IS NOT NULL) THEN COALESCE(f.valor, 0) ELSE 0 END) AS total_pago,
		SUM(CASE WHEN (f.status_pagamento <> 2 AND (f.pago_em IS NULL OR f.pago_em = '0000-00-00 00:00:00') AND (f.vencimento IS NULL OR f.vencimento = '' OR f.vencimento >= CURDATE())) THEN COALESCE(f.valor, 0) ELSE 0 END) AS total_a_vencer,
		SUM(CASE WHEN (f.status_pagamento <> 2 AND (f.pago_em IS NULL OR f.pago_em = '0000-00-00 00:00:00') AND f.vencimento IS NOT NULL AND f.vencimento <> '' AND f.vencimento < CURDATE()) THEN COALESCE(f.valor, 0) ELSE 0 END) AS total_vencido
	FROM {$tables['CONSTRUTORAS_FATURAS']} f
	{$where}
	GROUP BY f.ano, f.mes
	ORDER BY f.ano DESC, f.mes DESC
	LIMIT 24") ?: [];

$faturamentoResumo = [
	'total_faturas' => 0,
	'total_faturado' => 0.0,
	'total_pago' => 0.0,
	'total_a_vencer' => 0.0,
	'total_vencido' => 0.0,
];

$chartLabels = [];
$chartTotalFaturado = [];
$chartTotalPago = [];
$chartTotalAVencer = [];
$chartTotalVencido = [];

$linhasGrafico = array_reverse((array) $qResumoMensal);

foreach ($linhasGrafico as $linhaGrafico) {
	$mesLinha = (int) ($linhaGrafico->mes ?? 0);
	$anoLinha = (int) ($linhaGrafico->ano ?? 0);
	$rotuloMes = get_mes(str_pad((string) $mesLinha, 2, '0', STR_PAD_LEFT));
	$chartLabels[] = trim($rotuloMes . '/' . $anoLinha);
	$chartTotalFaturado[] = (float) ($linhaGrafico->total_faturado ?? 0);
	$chartTotalPago[] = (float) ($linhaGrafico->total_pago ?? 0);
	$chartTotalAVencer[] = (float) ($linhaGrafico->total_a_vencer ?? 0);
	$chartTotalVencido[] = (float) ($linhaGrafico->total_vencido ?? 0);
}

foreach ((array) $qResumoMensal as $linhaResumo) {
	$faturamentoResumo['total_faturas'] += (int) ($linhaResumo->total_faturas ?? 0);
	$faturamentoResumo['total_faturado'] += (float) ($linhaResumo->total_faturado ?? 0);
	$faturamentoResumo['total_pago'] += (float) ($linhaResumo->total_pago ?? 0);
	$faturamentoResumo['total_a_vencer'] += (float) ($linhaResumo->total_a_vencer ?? 0);
	$faturamentoResumo['total_vencido'] += (float) ($linhaResumo->total_vencido ?? 0);
}

$dadosGraficoFaturamento = [
	'labels' => $chartLabels,
	'totalFaturado' => $chartTotalFaturado,
	'totalPago' => $chartTotalPago,
	'totalAVencer' => $chartTotalAVencer,
	'totalVencido' => $chartTotalVencido,
];
