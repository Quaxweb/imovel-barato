<?php
/*
CPANEL (Cron Job) - executar 1x por dia:

curl -s -o /dev/null "https://diretonaplanta.com.br/app/Cron/desativar-anuncios-inadimplencia.php?token=c1e925be50d09f5f13e5e61a1b7829e279e0e151483eb563c61ed80c9f28eff1"

*/

require_once __DIR__ . '/../config.php';

if (!function_exists('cron_inadimplencia_token')) {
	header('Content-Type: text/plain; charset=UTF-8');
	header('X-Content-Type-Options: nosniff');
	echo "[ERRO] Helper de token do cron não encontrado." . PHP_EOL;
	exit;
}

$outputMode = strtolower(trim((string) ($_GET['mode'] ?? 'text')));
if ($outputMode !== 'json') {
	$outputMode = 'text';
}

if ($outputMode === 'json') {
	header('Content-Type: application/json; charset=UTF-8');
} else {
	header('Content-Type: text/plain; charset=UTF-8');
}
header('X-Content-Type-Options: nosniff');

$agora = date('Y-m-d H:i:s');
$cronLogs = [];
$cronLogPersistido = false;



// ═══════════════════════════════════════════
// PARÂMETROS DE CONTROLE
// ═══════════════════════════════════════════
$diasAtrasoInadimplencia = 7; // Dias de atraso da fatura para considerar inadimplente


function cronOut(string $message): void {
	global $outputMode, $cronLogs;
	$line = '[' . date('Y-m-d H:i:s') . '] ' . $message;
	$cronLogs[] = $line;

	if ($outputMode === 'text') {
		echo $line . PHP_EOL;
	}
}

function cronRespond(int $statusCode, array $payload): void {
	global $outputMode;
	cronPersistirLogArquivo();

	if ($outputMode === 'json') {
		http_response_code($statusCode);
		echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	}

	exit;
}

function cronPersistirLogArquivo(): void {
	global $cronLogs, $cronLogPersistido;

	if ($cronLogPersistido) {
		return;
	}

	$cronLogPersistido = true;

	$dirLog = defined('APP_LOGS') ? rtrim((string) APP_LOGS, '/\\') : '';
	if ($dirLog === '') {
		return;
	}

	if (!is_dir($dirLog)) {
		@mkdir($dirLog, 0775, true);
	}

	if (!is_dir($dirLog) || !is_writable($dirLog)) {
		return;
	}

	$arquivoLog = $dirLog . DIRECTORY_SEPARATOR . 'cron-inadimplencia-' . date('Y-m-d') . '.log';
	$header = str_repeat('-', 72) . PHP_EOL;
	$header .= '[' . date('Y-m-d H:i:s') . '] Início da execução' . PHP_EOL;

	$linhas = empty($cronLogs) ? ['[' . date('Y-m-d H:i:s') . '] Sem mensagens de processamento.'] : $cronLogs;
	$conteudo = $header . implode(PHP_EOL, $linhas) . PHP_EOL . '[' . date('Y-m-d H:i:s') . '] Fim da execução' . PHP_EOL . PHP_EOL;

	@file_put_contents($arquivoLog, $conteudo, FILE_APPEND);
}

function buscarFaturasInadimplentesElegiveis(): array {
	global $db, $tables, $diasAtrasoInadimplencia;

	$dias = (int) $diasAtrasoInadimplencia;

	$sql = "
		SELECT
			f.id,
			f.id_construtora,
			f.vencimento,
			c.nome_fantasia,
			c.razao_social
		FROM {$tables['CONSTRUTORAS_FATURAS']} f
		INNER JOIN {$tables['CONSTRUTORAS']} c ON c.id = f.id_construtora
		INNER JOIN {$tables['PLANOS_ANUNCIOS']} p ON p.id = c.id_plano
		WHERE c.status = 1
		  AND IFNULL(p.gratuito, 0) = 0
		  AND f.status_pagamento = 1
		  AND f.vencimento <= DATE_SUB(CURDATE(), INTERVAL {$dias} DAY)
		ORDER BY f.id_construtora ASC, f.vencimento ASC, f.id ASC
	";

	return $db->get_results($sql) ?: [];
}

function buscarImoveisAtivosDaConstrutora(int $idConstrutora): array {
	global $db, $tables;

	$sql = "
		SELECT i.id
		FROM {$tables['IMOVEIS']} i
		INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
		WHERE e.id_construtora = '{$idConstrutora}'
		  AND i.status = 1
	";

	$rows = $db->get_results($sql) ?: [];
	$ids = [];
	foreach ($rows as $row) {
		$id = (int) ($row->id ?? 0);
		if ($id > 0) {
			$ids[] = $id;
		}
	}

	return $ids;
}

function desativarImoveisDaConstrutora(int $idConstrutora): bool {
	global $db, $tables;

	$sql = "
		UPDATE {$tables['IMOVEIS']} i
		INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
		SET i.status = 0
		WHERE e.id_construtora = '{$idConstrutora}'
		  AND i.status = 1
	";

	$update = $db->query($sql);
	return $update !== false;
}

function executarCronDesativacaoInadimplencia(string $agoraExecucao): array {
	$faturasElegiveis = buscarFaturasInadimplentesElegiveis();
	if (empty($faturasElegiveis)) {
		cronOut('Nenhuma construtora elegível para desativação por inadimplência.');
		return [
			'total_construtoras_processadas' => 0,
			'total_anuncios_desativados' => 0,
			'possui_processamento' => false,
		];
	}

	$porConstrutora = [];
	foreach ($faturasElegiveis as $fatura) {
		$idConstrutora = (int) ($fatura->id_construtora ?? 0);
		if ($idConstrutora <= 0) {
			continue;
		}

		if (!isset($porConstrutora[$idConstrutora])) {
			$porConstrutora[$idConstrutora] = $fatura;
		}
	}

	$totalConstrutorasProcessadas = 0;
	$totalAnunciosDesativados = 0;

	foreach ($porConstrutora as $idConstrutora => $faturaBase) {
		$idConstrutora   = (int) $idConstrutora;
		$idFatura        = (int) ($faturaBase->id ?? 0);
		$vencimento      = (string) ($faturaBase->vencimento ?? '');
		$nomeConstrutora = trim((string) ($faturaBase->nome_fantasia ?? $faturaBase->razao_social ?? 'Construtora #' . $idConstrutora));

		if ($idFatura <= 0) {
			continue;
		}

		$idsImoveisAtivos = buscarImoveisAtivosDaConstrutora($idConstrutora);
		if (empty($idsImoveisAtivos)) {
			cronOut("{$nomeConstrutora} [{$idConstrutora}]: sem anúncios ativos para desativar.");
			continue;
		}

		$desativou = desativarImoveisDaConstrutora($idConstrutora);
		if (!$desativou) {
			cronOut("{$nomeConstrutora} [{$idConstrutora}]: erro ao desativar anúncios.");
			continue;
		}

		$totalDesativadosConstrutora = count($idsImoveisAtivos ?? []);
		$totalAnunciosDesativados += $totalDesativadosConstrutora;
		$totalConstrutorasProcessadas++;

		registrar_historico_financeiro_construtora(
			$idConstrutora,
			'anuncios_desativados_inadimplencia',
			'Anúncios desativados por inadimplência',
			'Anúncios desativados automaticamente após 7 dias de atraso da fatura.',
			[
				'id_fatura' => $idFatura,
				'vencimento_fatura' => $vencimento,
				'ids_imoveis_desativados' => $idsImoveisAtivos,
				'total_imoveis_desativados' => $totalDesativadosConstrutora,
				'executado_em' => $agoraExecucao,
			],
			null,
			$idFatura
		);

		cronOut("{$nomeConstrutora} [{$idConstrutora}]: {$totalDesativadosConstrutora} anúncios desativados. Fatura base #{$idFatura}.");
	}

	cronOut("Finalizado. Construtoras processadas: {$totalConstrutorasProcessadas}. Anúncios desativados: {$totalAnunciosDesativados}.");

	return [
		'total_construtoras_processadas' => $totalConstrutorasProcessadas,
		'total_anuncios_desativados' => $totalAnunciosDesativados,
		'possui_processamento' => true,
	];
}

$isCli = (PHP_SAPI === 'cli');

if (!$isCli) {
	$tokenRecebido = trim((string) ($_GET['token'] ?? ''));
	$tokenEsperado = cron_inadimplencia_token();

	if ($tokenRecebido === '' || !hash_equals($tokenEsperado, $tokenRecebido)) {
		cronOut('Acesso negado. Token inválido.');
		cronRespond(403, [
			'status' 	=> '0',
			'message' 	=> 'Token inválido.',
			'lines' 	=> $cronLogs,
		]);
	}
}

$resultado = executarCronDesativacaoInadimplencia($agora);

if ($outputMode === 'json') {
	cronRespond(200, [
		'status' 	=> '1',
		'message' 	=> 'Rotina executada com sucesso.',
		'stats' 	=> $resultado,
		'lines' 	=> $cronLogs,
	]);
}

if ($resultado['possui_processamento']) {
	cronPersistirLogArquivo();
}
