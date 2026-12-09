<?php
/*
CPANEL (Cron Job) - executar 1x por dia:

curl -s -o /dev/null "https://diretonaplanta.com.br/app/Cron/desativar-anuncios-empreendimentos-entregues.php?token=1c8110eba9f4c31f6e94b978b83c4703da82ba0373312e3f04f477cf478b5f66"

*/

require_once __DIR__ . '/../config.php';

if (!function_exists('cron_empreendimentos_entregues_token')) {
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
$diasAposEntrega = 90; // Dias após a data de entrega do empreendimento para desativar anúncios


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

	$arquivoLog = $dirLog . DIRECTORY_SEPARATOR . 'cron-empreendimentos-entregues-' . date('Y-m-d') . '.log';
	$header = str_repeat('-', 72) . PHP_EOL;
	$header .= '[' . date('Y-m-d H:i:s') . '] Início da execução' . PHP_EOL;

	$linhas = empty($cronLogs) ? ['[' . date('Y-m-d H:i:s') . '] Sem mensagens de processamento.'] : $cronLogs;
	$conteudo = $header . implode(PHP_EOL, $linhas) . PHP_EOL . '[' . date('Y-m-d H:i:s') . '] Fim da execução' . PHP_EOL . PHP_EOL;

	@file_put_contents($arquivoLog, $conteudo, FILE_APPEND);
}

/**
 * Busca empreendimentos com estagio_obra = 3 (Entrega) e entregue_em há mais de 90 dias.
 * Agrupados por construtora.
 */
function buscarEmpreendimentosEntreguesElegiveis(): array {
	global $db, $tables, $diasAposEntrega;

	$dias = (int) $diasAposEntrega;

	$sql = "
		SELECT
			e.id,
			e.id_construtora,
			e.titulo,
			e.entregue_em,
			c.nome_fantasia,
			c.razao_social
		FROM {$tables['EMPREENDIMENTOS']} e
		INNER JOIN {$tables['CONSTRUTORAS']} c ON c.id = e.id_construtora
		WHERE e.estagio_obra = 3
		  AND e.entregue_em IS NOT NULL
		  AND e.entregue_em <= DATE_SUB(CURDATE(), INTERVAL {$dias} DAY)
		ORDER BY e.id_construtora ASC, e.entregue_em ASC, e.id ASC
	";

	return $db->get_results($sql) ?: [];
}

/**
 * Busca IDs dos imóveis ativos vinculados aos empreendimentos informados.
 */
function buscarImoveisAtivosDosEmpreendimentos(array $idsEmpreendimentos): array {
	global $db, $tables;

	if (empty($idsEmpreendimentos)) {
		return [];
	}

	$idsInt = array_map('intval', $idsEmpreendimentos);
	$idsInt = array_filter($idsInt, function ($id) { return $id > 0; });
	if (empty($idsInt)) {
		return [];
	}

	$inClause = implode(',', $idsInt);

	$sql = "
		SELECT i.id
		FROM {$tables['IMOVEIS']} i
		WHERE i.id_empreendimento IN ({$inClause})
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

/**
 * Desativa os imóveis vinculados aos empreendimentos informados.
 */
function desativarImoveisDosEmpreendimentos(array $idsEmpreendimentos): bool {
	global $db, $tables;

	if (empty($idsEmpreendimentos)) {
		return true;
	}

	$idsInt = array_map('intval', $idsEmpreendimentos);
	$idsInt = array_filter($idsInt, function ($id) { return $id > 0; });
	if (empty($idsInt)) {
		return true;
	}

	$inClause = implode(',', $idsInt);

	$sql = "
		UPDATE {$tables['IMOVEIS']}
		SET status = 0
		WHERE id_empreendimento IN ({$inClause})
		  AND status = 1
	";

	$update = $db->query($sql);
	return $update !== false;
}

function executarCronDesativacaoEmpreendimentosEntregues(string $agoraExecucao): array {
	$empreendimentosElegiveis = buscarEmpreendimentosEntreguesElegiveis();
	if (empty($empreendimentosElegiveis)) {
		cronOut('Nenhum empreendimento elegível para desativação (entregue há mais de 90 dias).');
		return [
			'total_construtoras_processadas' => 0,
			'total_empreendimentos_processados' => 0,
			'total_anuncios_desativados' => 0,
			'possui_processamento' => false,
		];
	}

	// Agrupa empreendimentos por construtora
	$porConstrutora = [];
	foreach ($empreendimentosElegiveis as $emp) {
		$idConstrutora = (int) ($emp->id_construtora ?? 0);
		if ($idConstrutora <= 0) {
			continue;
		}

		if (!isset($porConstrutora[$idConstrutora])) {
			$porConstrutora[$idConstrutora] = [
				'nome_fantasia'  => trim((string) ($emp->nome_fantasia ?? '')),
				'razao_social'   => trim((string) ($emp->razao_social ?? '')),
				'empreendimentos' => [],
			];
		}

		$porConstrutora[$idConstrutora]['empreendimentos'][] = $emp;
	}

	$totalConstrutorasProcessadas   = 0;
	$totalEmpreendimentosProcessados = 0;
	$totalAnunciosDesativados       = 0;

	foreach ($porConstrutora as $idConstrutora => $dadosConstrutora) {
		$idConstrutora  = (int) $idConstrutora;
		$nomeConstrutora = $dadosConstrutora['nome_fantasia'] ?: ($dadosConstrutora['razao_social'] ?: 'Construtora #' . $idConstrutora);
		$empreendimentos = $dadosConstrutora['empreendimentos'];

		// Coleta os IDs dos empreendimentos desta construtora
		$idsEmpreendimentos = [];
		$detalhesEmpreendimentos = [];
		foreach ($empreendimentos as $emp) {
			$idEmp = (int) ($emp->id ?? 0);
			if ($idEmp > 0) {
				$idsEmpreendimentos[] = $idEmp;
				$detalhesEmpreendimentos[] = [
					'id'          => $idEmp,
					'titulo'      => trim((string) ($emp->titulo ?? 'Sem título')),
					'entregue_em' => (string) ($emp->entregue_em ?? ''),
				];
			}
		}

		if (empty($idsEmpreendimentos)) {
			continue;
		}

		// Busca imóveis ativos desses empreendimentos
		$idsImoveisAtivos = buscarImoveisAtivosDosEmpreendimentos($idsEmpreendimentos);
		if (empty($idsImoveisAtivos)) {
			cronOut("{$nomeConstrutora} [{$idConstrutora}]: empreendimentos entregues há 90+ dias, mas sem anúncios ativos.");
			continue;
		}

		// Desativa os imóveis
		$desativou = desativarImoveisDosEmpreendimentos($idsEmpreendimentos);
		if (!$desativou) {
			cronOut("{$nomeConstrutora} [{$idConstrutora}]: erro ao desativar anúncios.");
			continue;
		}

		$totalDesativadosConstrutora = count($idsImoveisAtivos ?? []);
		$totalAnunciosDesativados   += $totalDesativadosConstrutora;
		$totalConstrutorasProcessadas++;
		$totalEmpreendimentosProcessados += count($idsEmpreendimentos ?? []);

		// Monta descrição para o histórico
		$nomesEmpreendimentos = [];
		foreach ($detalhesEmpreendimentos as $det) {
			$nomesEmpreendimentos[] = $det['titulo'] . ' (entregue em ' . $det['entregue_em'] . ')';
		}
		$descricao = 'Empreendimentos entregues há mais de 90 dias tiveram seus anúncios desativados: ' . implode('; ', $nomesEmpreendimentos) . '.';

		registrar_historico_financeiro_construtora(
			$idConstrutora,
			'anuncios_desativados_empreendimentos_entregues',
			'Anúncios desativados - empreendimentos entregues',
			$descricao,
			[
				'ids_empreendimentos'        => $idsEmpreendimentos,
				'detalhes_empreendimentos'    => $detalhesEmpreendimentos,
				'ids_imoveis_desativados'     => $idsImoveisAtivos,
				'total_imoveis_desativados'   => $totalDesativadosConstrutora,
				'total_empreendimentos'       => count($idsEmpreendimentos ?? []),
				'executado_em'                => $agoraExecucao,
			],
			null,
			null
		);

		cronOut("{$nomeConstrutora} [{$idConstrutora}]: {$totalDesativadosConstrutora} anúncios desativados em " . count($idsEmpreendimentos ?? []) . " empreendimento(s) entregue(s).");
	}

	cronOut("Finalizado. Construtoras processadas: {$totalConstrutorasProcessadas}. Empreendimentos processados: {$totalEmpreendimentosProcessados}. Anúncios desativados: {$totalAnunciosDesativados}.");

	return [
		'total_construtoras_processadas'   => $totalConstrutorasProcessadas,
		'total_empreendimentos_processados' => $totalEmpreendimentosProcessados,
		'total_anuncios_desativados'        => $totalAnunciosDesativados,
		'possui_processamento'              => true,
	];
}

$isCli = (PHP_SAPI === 'cli');

if (!$isCli) {
	$tokenRecebido = trim((string) ($_GET['token'] ?? ''));
	$tokenEsperado = cron_empreendimentos_entregues_token();

	if ($tokenRecebido === '' || !hash_equals($tokenEsperado, $tokenRecebido)) {
		cronOut('Acesso negado. Token inválido.');
		cronRespond(403, [
			'status'  => '0',
			'message' => 'Token inválido.',
			'lines'   => $cronLogs,
		]);
	}
}

$resultado = executarCronDesativacaoEmpreendimentosEntregues($agora);

if ($outputMode === 'json') {
	cronRespond(200, [
		'status'  => '1',
		'message' => 'Rotina executada com sucesso.',
		'stats'   => $resultado,
		'lines'   => $cronLogs,
	]);
}

if ($resultado['possui_processamento']) {
	cronPersistirLogArquivo();
}
