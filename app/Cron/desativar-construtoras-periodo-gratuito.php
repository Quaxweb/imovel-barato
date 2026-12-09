<?php
/*
CPANEL (Cron Job) - executar 1x por dia:

curl -s -o /dev/null "https://diretonaplanta.com.br/app/Cron/desativar-construtoras-periodo-gratuito.php?token=358616d883a27bdd42bc299a28e42217df059bdf0b39595f0c616f0c55cbfe7b"

*/

require_once __DIR__ . '/../config.php';

if (!function_exists('cron_periodo_gratuito_token')) {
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
$diasPeriodoGratuito = obterDiasPeriodoGratuito();

function obterDiasPeriodoGratuito(): int {
	global $db, $tables;

	$periodoEmMeses = $db->get_var("
		SELECT periodo_gratuito
		FROM {$tables['PLANOS_ANUNCIOS']}
		WHERE id = 1
		LIMIT 1
	");

	$periodoEmMeses = (int) $periodoEmMeses;

	return $periodoEmMeses > 0 ? $periodoEmMeses * 30 : 180;
}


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

	$arquivoLog = $dirLog . DIRECTORY_SEPARATOR . 'cron-periodo-gratuito-' . date('Y-m-d') . '.log';
	$header = str_repeat('-', 72) . PHP_EOL;
	$header .= '[' . date('Y-m-d H:i:s') . '] Início da execução' . PHP_EOL;

	$linhas = empty($cronLogs) ? ['[' . date('Y-m-d H:i:s') . '] Sem mensagens de processamento.'] : $cronLogs;
	$conteudo = $header . implode(PHP_EOL, $linhas) . PHP_EOL . '[' . date('Y-m-d H:i:s') . '] Fim da execução' . PHP_EOL . PHP_EOL;

	@file_put_contents($arquivoLog, $conteudo, FILE_APPEND);
}

/**
 * Busca construtoras ativas com plano gratuito que aceitaram o contrato após o período configurado
 * que ainda possuem empreendimentos ou anúncios ativos e não estão protegidas pelo campo
 * nao_desativar_apos_periodo_gratuito.
 */
function buscarConstrutorasPeriodoGratuitoExpirado(): array {
	global $db, $tables, $diasPeriodoGratuito;

	$dias = (int) $diasPeriodoGratuito;

	$sql = "
		SELECT
			c.id,
			c.nome_fantasia,
			c.razao_social,
			cc.assinado_em,
			p.titulo AS plano_titulo
		FROM {$tables['CONSTRUTORAS']} c
		INNER JOIN {$tables['PLANOS_ANUNCIOS']} p ON p.id = c.id_plano
		INNER JOIN {$tables['CONSTRUTORAS_CONTRATOS']} cc ON cc.id_construtora = c.id
			AND cc.assinado_em IS NOT NULL
			AND cc.assinado_em <> '0000-00-00 00:00:00'
		WHERE c.status = 1
		  AND p.gratuito = 1
		  AND p.periodo_gratuito > 0
		  AND c.nao_desativar_apos_periodo_gratuito = 0
		  AND cc.assinado_em <= DATE_SUB(NOW(), INTERVAL {$dias} DAY)
		  AND (
				EXISTS (
					SELECT 1
					FROM {$tables['EMPREENDIMENTOS']} e
					WHERE e.id_construtora = c.id
					  AND e.status = 1
				)
				OR EXISTS (
					SELECT 1
					FROM {$tables['IMOVEIS']} i
					INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
					WHERE e.id_construtora = c.id
					  AND i.status = 1
				)
		  )
		GROUP BY c.id
		ORDER BY c.id ASC
	";

	return $db->get_results($sql) ?: [];
}

/**
 * Busca os IDs dos imóveis ativos (status=1) vinculados a uma construtora.
 */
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

/**
 * Busca os IDs dos empreendimentos ativos vinculados a uma construtora.
 */
function buscarEmpreendimentosAtivosDaConstrutora(int $idConstrutora): array {
	global $db, $tables;

	$sql = "
		SELECT id
		FROM {$tables['EMPREENDIMENTOS']}
		WHERE id_construtora = '{$idConstrutora}'
		  AND status = 1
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
 * Desativa todos os empreendimentos (status=0) de uma construtora.
 */
function desativarEmpreendimentosDaConstrutora(array $idsEmpreendimentos): int {
	global $db, $tables;

	if (empty($idsEmpreendimentos)) {
		return 0;
	}

	$ids = implode(',', array_map('intval', $idsEmpreendimentos));
	$sql = "
		UPDATE {$tables['EMPREENDIMENTOS']}
		SET status = 0
		WHERE id IN ({$ids})
		  AND status = 1
	";

	$update = $db->query($sql);
	if ($update === false) {
		return 0;
	}

	return (int) $db->get_var("SELECT COUNT(id) FROM {$tables['EMPREENDIMENTOS']} WHERE id IN ({$ids}) AND status = 0");
}

/**
 * Desativa todos os imóveis/anúncios (status=0) vinculados a uma construtora.
 */
function desativarImoveisDaConstrutora(array $idsImoveis): int {
	global $db, $tables;

	if (empty($idsImoveis)) {
		return 0;
	}

	$ids = implode(',', array_map('intval', $idsImoveis));
	$sql = "
		UPDATE {$tables['IMOVEIS']}
		SET status = 0
		WHERE id IN ({$ids})
		  AND status = 1
	";

	$update = $db->query($sql);
	if ($update === false) {
		return 0;
	}

	return (int) $db->get_var("SELECT COUNT(id) FROM {$tables['IMOVEIS']} WHERE id IN ({$ids}) AND status = 0");
}

function executarCronDesativacaoPeriodoGratuito(string $agoraExecucao): array {
	global $diasPeriodoGratuito;

	$construtoras = buscarConstrutorasPeriodoGratuitoExpirado();

	if (empty($construtoras)) {
		cronOut('Nenhuma construtora com período gratuito expirado encontrada.');
		return [
			'total_construtoras_processadas' => 0,
			'total_empreendimentos_desativados' => 0,
			'total_anuncios_desativados' => 0,
			'possui_processamento' => false,
		];
	}

	cronOut('Construtoras elegíveis: ' . count($construtoras));

	$totalConstrutorasProcessadas = 0;
	$totalEmpreendimentosDesativados = 0;
	$totalAnunciosDesativados = 0;

	foreach ($construtoras as $construtora) {
		$idConstrutora   = (int) ($construtora->id ?? 0);
		$nomeConstrutora = trim((string) ($construtora->nome_fantasia ?? $construtora->razao_social ?? 'Construtora #' . $idConstrutora));
		$assinadoEm      = (string) ($construtora->assinado_em ?? '');
		$planoTitulo     = trim((string) ($construtora->plano_titulo ?? ''));

		if ($idConstrutora <= 0) {
			continue;
		}

		// Confirma que ainda há empreendimentos ou anúncios ativos antes de processar
		$idsImoveisAtivos = buscarImoveisAtivosDaConstrutora($idConstrutora);
		$idsEmpreendimentosAtivos = buscarEmpreendimentosAtivosDaConstrutora($idConstrutora);

		if (empty($idsImoveisAtivos) && empty($idsEmpreendimentosAtivos)) {
			continue;
		}

		// Desativa empreendimentos
		$qtdEmpreendimentosDesativados = desativarEmpreendimentosDaConstrutora($idsEmpreendimentosAtivos);

		// Desativa imóveis
		$qtdAnunciosDesativados = desativarImoveisDaConstrutora($idsImoveisAtivos);

		$totalConstrutorasProcessadas++;
		$totalEmpreendimentosDesativados += $qtdEmpreendimentosDesativados;
		$totalAnunciosDesativados += $qtdAnunciosDesativados;

		registrar_historico_construtora(
			$idConstrutora,
			'desativacao_periodo_gratuito',
			'Desativação por fim do período gratuito',
			'Construtora desativada automaticamente após ' . $diasPeriodoGratuito . ' dias do aceite do contrato (plano gratuito). O cadastro permanece ativo; empreendimentos e anúncios foram desativados.',
			[
				'plano' => $planoTitulo,
				'assinado_em' => $assinadoEm,
				'empreendimentos_desativados' => $qtdEmpreendimentosDesativados,
				'anuncios_desativados' => $qtdAnunciosDesativados,
				'ids_imoveis_desativados' => $idsImoveisAtivos,
				'executado_em' => $agoraExecucao,
			]
		);

		cronOut("{$nomeConstrutora} [#{$idConstrutora}]: {$qtdEmpreendimentosDesativados} empreendimento(s) e {$qtdAnunciosDesativados} anúncio(s) desativados. Contrato aceito em {$assinadoEm}. Plano: {$planoTitulo}.");
	}

	cronOut("Finalizado. Construtoras processadas: {$totalConstrutorasProcessadas}. Empreendimentos desativados: {$totalEmpreendimentosDesativados}. Anúncios desativados: {$totalAnunciosDesativados}.");

	return [
		'total_construtoras_processadas' => $totalConstrutorasProcessadas,
		'total_empreendimentos_desativados' => $totalEmpreendimentosDesativados,
		'total_anuncios_desativados' => $totalAnunciosDesativados,
		'possui_processamento' => true,
	];
}

$isCli = (PHP_SAPI === 'cli');

if (!$isCli) {
	$tokenRecebido = trim((string) ($_GET['token'] ?? ''));
	$tokenEsperado = cron_periodo_gratuito_token();

	if ($tokenRecebido === '' || !hash_equals($tokenEsperado, $tokenRecebido)) {
		cronOut('Acesso negado. Token inválido.');
		cronRespond(403, [
			'status' 	=> '0',
			'message' 	=> 'Token inválido.',
			'lines' 	=> $cronLogs,
		]);
	}
}

$resultado = executarCronDesativacaoPeriodoGratuito($agora);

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
