<?php

/*
CPANEL (Cron Job) - executar 1x por dia:

curl -s -o /dev/null "https://diretonaplanta.com.br/app/Cron/avaliar-imoveis-valor-abaixo-mercado.php?token=1c8110eba9f4c31f6e94b978b83c4703da82ba0373312e3f04f477cf478b5f66"

*/

require_once __DIR__ . '/../config.php';

const CRON_VALOR_ABAIXO_MERCADO_MIN_EMPREENDIMENTOS = 5;

$outputMode = strtolower(trim((string) ($_GET['mode'] ?? 'text')));
if ($outputMode !== 'json') {
	$outputMode = 'text';
}
$simulacao = filter_var($_GET['simular'] ?? false, FILTER_VALIDATE_BOOLEAN);

header($outputMode === 'json'
	? 'Content-Type: application/json; charset=UTF-8'
	: 'Content-Type: text/plain; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

$cronValorAbaixoMercadoLogs = [];

function cronValorAbaixoMercadoLog(string $message): void {
	global $outputMode, $cronValorAbaixoMercadoLogs;

	$line = '[' . date('Y-m-d H:i:s') . '] ' . $message;
	$cronValorAbaixoMercadoLogs[] = $line;
	if ($outputMode === 'text') {
		echo $line . PHP_EOL;
	}
}

function cronValorAbaixoMercadoPersistirLog(): bool {
	global $cronValorAbaixoMercadoLogs;

	$diretorio = rtrim((string) APP_LOGS, '/\\');
	if (!is_dir($diretorio) && !mkdir($diretorio, 0775, true) && !is_dir($diretorio)) {
		return false;
	}

	if (!is_writable($diretorio)) {
		return false;
	}

	$arquivo = $diretorio . DIRECTORY_SEPARATOR . 'cron-valor-abaixo-mercado-' . date('Y-m-d') . '.log';
	$conteudo = str_repeat('-', 72) . PHP_EOL
		. '[' . date('Y-m-d H:i:s') . '] Início da execução' . PHP_EOL
		. (empty($cronValorAbaixoMercadoLogs)
			? '[' . date('Y-m-d H:i:s') . '] Sem mensagens de processamento.'
			: implode(PHP_EOL, $cronValorAbaixoMercadoLogs))
		. PHP_EOL . '[' . date('Y-m-d H:i:s') . '] Fim da execução' . PHP_EOL . PHP_EOL;

	$gravado = file_put_contents($arquivo, $conteudo, FILE_APPEND | LOCK_EX);
	return $gravado !== false && $gravado === strlen($conteudo);
}

function cronValorAbaixoMercadoResponder(int $statusCode, array $payload, bool $persistirLog = true): void {
	$logPersistido = !$persistirLog || cronValorAbaixoMercadoPersistirLog();
	if (!$logPersistido) {
		error_log('Não foi possível persistir o log da rotina de valor abaixo do mercado.');
		$statusCode = 500;
		$payload['status'] = '0';
		$payload['message'] = 'A rotina terminou, mas não foi possível gravar o log no servidor. Verifique as permissões de app/Logs.';
		$payload['log_persistido'] = false;
	}

	http_response_code($statusCode);
	if ($GLOBALS['outputMode'] === 'json') {
		echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	}
	exit;
}

function cronValorAbaixoMercadoNormalizarTexto($valor): string {
	$texto = trim((string) $valor);
	$texto = preg_replace('/\s+/u', ' ', $texto);
	if ($texto === null) {
		return '';
	}

	return function_exists('mb_strtolower')
		? mb_strtolower($texto, 'UTF-8')
		: strtolower($texto);
}

function cronValorAbaixoMercadoNormalizarArea($valor): ?float {
	$texto = trim((string) $valor);
	if ($texto === '' || !preg_match('/^\d+(?:[,.]\d+)?$/', $texto)) {
		return null;
	}

	$area = (float) str_replace(',', '.', $texto);
	return $area > 0 && is_finite($area) ? $area : null;
}

function cronValorAbaixoMercadoNormalizarCategoria($valor, array $mapaCategorias): ?string {
	$ids = array_filter(array_map('trim', explode(',', (string) $valor)), 'strlen');
	if (empty($ids)) {
		return null;
	}

	$primeiraCategoria = reset($ids);
	if (!ctype_digit($primeiraCategoria) || !isset($mapaCategorias[(int) $primeiraCategoria])) {
		return null;
	}

	return $mapaCategorias[(int) $primeiraCategoria];
}

function cronValorAbaixoMercadoCarregarCategorias($conexao, string $tabela): array {
	$rows = $conexao->get_results("SELECT id, titulo FROM `{$tabela}`");
	if ($rows === false) {
		throw new RuntimeException('Não foi possível carregar as categorias de imóveis.');
	}

	$mapa = [];
	foreach ($rows ?: [] as $row) {
		$id = (int) ($row->id ?? 0);
		$titulo = cronValorAbaixoMercadoNormalizarTexto($row->titulo ?? '');
		if ($id > 0 && $titulo !== '') {
			$mapa[$id] = $titulo;
		}
	}

	return $mapa;
}

function cronValorAbaixoMercadoBuscarImoveis(
	$conexao,
	array $tables,
	array $mapaCategorias,
	bool $mesmoBanco,
	int $diasMaximosSemAtualizacao
): array {
	$sql = "
		SELECT
			i.id,
			i.permalink,
			i.id_empreendimento,
			i.titulo AS titulo_imovel,
			i.preco,
			i.carac_metragem,
			i.carac_quartos,
			i.carac_suites,
			e.latitude,
			e.longitude,
			e.titulo AS titulo_empreendimento,
			e.categoria,
			e.bairro,
			e.estado,
			c.nome AS cidade_nome,
			c.uf AS cidade_uf
		FROM `{$tables['IMOVEIS']}` i
		INNER JOIN `{$tables['EMPREENDIMENTOS']}` e ON e.id = i.id_empreendimento
		LEFT JOIN `{$tables['CIDADES']}` c ON c.id = e.cidade
		WHERE i.status = 1
		  AND e.status = 1
		  AND i.atualizado >= DATE_SUB(NOW(), INTERVAL {$diasMaximosSemAtualizacao} DAY)
	";

	$rows = $conexao->get_results($sql);
	if ($rows === false) {
		throw new RuntimeException('Não foi possível consultar os imóveis para avaliação.');
	}

	$imoveis = [];
	foreach ($rows ?: [] as $row) {
		$id = (int) ($row->id ?? 0);
		$idEmpreendimento = (int) ($row->id_empreendimento ?? 0);
		$preco = (float) ($row->preco ?? 0);
		$area = cronValorAbaixoMercadoNormalizarArea($row->carac_metragem ?? '');
		$quartos = trim((string) ($row->carac_quartos ?? ''));
		$suitesTexto = trim((string) ($row->carac_suites ?? ''));
		$suites = $suitesTexto === '' ? 0 : (ctype_digit($suitesTexto) ? (int) $suitesTexto : null);
		$categoria = cronValorAbaixoMercadoNormalizarCategoria($row->categoria ?? '', $mapaCategorias);
		$cidade = cronValorAbaixoMercadoNormalizarTexto($row->cidade_nome ?? '');
		$estado = cronValorAbaixoMercadoNormalizarTexto($row->estado ?: ($row->cidade_uf ?? ''));
		$bairro = cronValorAbaixoMercadoNormalizarTexto($row->bairro ?? '');
		$tituloEmpreendimento = cronValorAbaixoMercadoNormalizarTexto($row->titulo_empreendimento ?? '');
		$latitude = is_numeric($row->latitude ?? null) ? (float) $row->latitude : null;
		$longitude = is_numeric($row->longitude ?? null) ? (float) $row->longitude : null;

		if ($latitude !== null && (!is_finite($latitude) || $latitude < -90 || $latitude > 90)) {
			$latitude = null;
		}
		if ($longitude !== null && (!is_finite($longitude) || $longitude < -180 || $longitude > 180)) {
			$longitude = null;
		}
		if ($latitude === 0.0 && $longitude === 0.0) {
			$latitude = null;
			$longitude = null;
		}

		if (
			$id <= 0
			|| $idEmpreendimento <= 0
			|| $preco <= 0
			|| $area === null
			|| !ctype_digit($quartos)
			|| $suites === null
			|| $categoria === null
			|| $tituloEmpreendimento === ''
		) {
			continue;
		}

		$chaveEmpreendimento = $mesmoBanco
			? 'id:' . $idEmpreendimento
			: implode('|', [$estado, $cidade, $bairro, $tituloEmpreendimento]);

		$imoveis[] = [
			'id' => $id,
			'permalink' => trim((string) ($row->permalink ?? '')),
			'id_empreendimento' => $idEmpreendimento,
			'titulo_imovel' => trim((string) ($row->titulo_imovel ?? '')),
			'titulo_empreendimento' => trim((string) ($row->titulo_empreendimento ?? '')),
			'preco' => $preco,
			'area' => $area,
			'preco_m2' => $preco / $area,
			'quartos' => (int) $quartos,
			'suites' => $suites,
			'categoria' => $categoria,
			'estado' => $estado,
			'cidade' => $cidade,
			'bairro' => $bairro,
			'latitude' => $latitude,
			'longitude' => $longitude,
			'chave_empreendimento' => $chaveEmpreendimento,
		];
	}

	return $imoveis;
}

function cronValorAbaixoMercadoPesoSuites(int $diferenca): int {
	if ($diferenca === 0) {
		return 100;
	}
	if ($diferenca === 1) {
		return 80;
	}
	if ($diferenca === 2) {
		return 60;
	}

	return 40;
}

function cronValorAbaixoMercadoMedianaPonderada(array $comparaveis): ?float {
	if (empty($comparaveis)) {
		return null;
	}

	usort($comparaveis, function (array $a, array $b): int {
		return $a['preco_m2'] <=> $b['preco_m2'];
	});

	$pesoTotal = array_sum(array_column($comparaveis, 'peso'));
	if ($pesoTotal <= 0) {
		return null;
	}

	$pesoAcumulado = 0;
	foreach ($comparaveis as $indice => $comparavel) {
		$pesoAcumulado += (int) $comparavel['peso'];
		$dobroPesoAcumulado = $pesoAcumulado * 2;
		if ($dobroPesoAcumulado > $pesoTotal) {
			return (float) $comparavel['preco_m2'];
		}
		if ($dobroPesoAcumulado === $pesoTotal) {
			$proximaMediana = $comparaveis[$indice + 1]['preco_m2'] ?? $comparavel['preco_m2'];
			return ((float) $comparavel['preco_m2'] + (float) $proximaMediana) / 2;
		}
	}

	return (float) $comparaveis[count($comparaveis) - 1]['preco_m2'];
}

function cronValorAbaixoMercadoMontarReferencia(
	array $imovel,
	array $baseComparacao,
	bool $mesmoBanco,
	float $toleranciaArea,
	int $raioMetros
): ?array {
	if ($imovel['latitude'] === null || $imovel['longitude'] === null) {
		return null;
	}

	$precosM2 = [];
	$empreendimentosComparaveis = [];

	foreach ($baseComparacao as $comparavel) {
		if (
			$comparavel['categoria'] !== $imovel['categoria']
			|| $comparavel['quartos'] !== $imovel['quartos']
			|| abs($comparavel['area'] - $imovel['area']) > $imovel['area'] * $toleranciaArea
		) {
			continue;
		}

		$mesmoEmpreendimento = $mesmoBanco
			? $comparavel['id_empreendimento'] === $imovel['id_empreendimento']
			: $comparavel['chave_empreendimento'] === $imovel['chave_empreendimento'];
		if ($mesmoEmpreendimento) {
			continue;
		}

		if ($comparavel['latitude'] === null || $comparavel['longitude'] === null) {
			continue;
		}

		$distanciaMetros = calculateDistance(
			$imovel['latitude'],
			$imovel['longitude'],
			$comparavel['latitude'],
			$comparavel['longitude'],
			'm'
		);
		if ($distanciaMetros > $raioMetros) {
			continue;
		}

		$diferencaSuites = abs($comparavel['suites'] - $imovel['suites']);
		$precosM2[] = [
			'preco_m2' => $comparavel['preco_m2'],
			'peso' => cronValorAbaixoMercadoPesoSuites($diferencaSuites),
		];
		$empreendimentosComparaveis[$comparavel['chave_empreendimento']] = true;
	}

	if (count($empreendimentosComparaveis) < CRON_VALOR_ABAIXO_MERCADO_MIN_EMPREENDIMENTOS) {
		return null;
	}

	$mediana = cronValorAbaixoMercadoMedianaPonderada($precosM2);
	if ($mediana === null || $mediana <= 0) {
		return null;
	}

	return [
		'mediana_m2' => $mediana,
		'total_comparaveis' => count($precosM2),
		'total_empreendimentos' => count($empreendimentosComparaveis),
		'raio_metros' => $raioMetros,
	];
}

function cronValorAbaixoMercadoFormatarValor(float $valor): string {
	return number_format($valor, 2, ',', '.');
}

function cronValorAbaixoMercadoUrlImovel(int $id, string $permalink): string {
	$permalink = trim($permalink);
	if ($id <= 0 || $permalink === '') {
		return '';
	}

	return 'diretonaplanta.com.br/imovel/' . rawurlencode($permalink) . '/' . $id;
}

function cronValorAbaixoMercadoAtualizarFlags(
	$conexao,
	array $indicados,
	array $referencias,
	array $idsDesmarcar,
	string $tabela
): bool {
	if ($conexao->query('START TRANSACTION') === false) {
		return false;
	}

	if (!empty($idsDesmarcar)) {
		$ids = implode(',', array_map('intval', $idsDesmarcar));
		if ($conexao->query("UPDATE `{$tabela}` SET valor_abaixo_mercado = 0, percentual_abaixo_mercado = NULL, qtd_imoveis_comparados_abaixo_mercado = NULL, valor_abaixo_mercado_atualizado_em = NULL WHERE valor_abaixo_mercado = 1 AND id IN ({$ids})") === false) {
			$conexao->query('ROLLBACK');
			return false;
		}
	}

	foreach ($indicados as $id => $imovel) {
		$id = (int) $id;
		$referencia = $referencias[$id] ?? null;
		if ($id <= 0 || !is_array($referencia) || (int) ($referencia['total_comparaveis'] ?? 0) <= 0) {
			$conexao->query('ROLLBACK');
			return false;
		}

		$percentual = number_format(((float) $referencia['desconto']) * 100, 2, '.', '');
		$totalComparaveis = (int) $referencia['total_comparaveis'];
		$sql = "UPDATE `{$tabela}` SET valor_abaixo_mercado = 1, percentual_abaixo_mercado = {$percentual}, qtd_imoveis_comparados_abaixo_mercado = {$totalComparaveis}, valor_abaixo_mercado_atualizado_em = NOW() WHERE id = {$id}";
		if ($conexao->query($sql) === false) {
			$conexao->query('ROLLBACK');
			return false;
		}
	}

	if ($conexao->query('COMMIT') === false) {
		$conexao->query('ROLLBACK');
		return false;
	}

	return true;
}

$isCli = PHP_SAPI === 'cli';
if (!$isCli) {
	$tokenRecebido = trim((string) ($_GET['token'] ?? ''));
	$tokenEsperado = cron_valor_abaixo_mercado_token();
	if ($tokenRecebido === '' || !hash_equals($tokenEsperado, $tokenRecebido)) {
		cronValorAbaixoMercadoLog('Acesso negado. Token inválido.');
		cronValorAbaixoMercadoResponder(403, [
			'status' => '0',
			'message' => 'Token inválido.',
			'lines' => $cronValorAbaixoMercadoLogs,
		], !$simulacao);
	}
}

try {
	$variacaoMetragem = $qConfig->variacao_metragem_otimo_preco ?? null;
	if (!is_numeric($variacaoMetragem) || (float) $variacaoMetragem < 0 || (float) $variacaoMetragem > 100) {
		throw new RuntimeException('A variação de metragem precisa estar configurada entre 0 e 100% em adm_config.');
	}
	$toleranciaArea = (float) $variacaoMetragem / 100;

	$raioOtimoPrecoMetros = filter_var(
		$qConfig->raio_otimo_preco_metros ?? null,
		FILTER_VALIDATE_INT
	);
	if ($raioOtimoPrecoMetros === false || $raioOtimoPrecoMetros < 1) {
		throw new RuntimeException('O raio dos comparáveis precisa estar configurado em metros e ser maior que zero em adm_config.');
	}

	$percentualOtimoPreco = $qConfig->percentual_otimo_preco ?? null;
	if (
		!is_numeric($percentualOtimoPreco)
		|| (float) $percentualOtimoPreco < 0
		|| (float) $percentualOtimoPreco > 100
	) {
		throw new RuntimeException('O percentual para imóveis com ótimo preço precisa estar configurado entre 0 e 100 em adm_config.');
	}
	$descontoMinimo = (float) $percentualOtimoPreco / 100;
	$diasMaximosSemAtualizacao = 180;
	$mercadoDb = $db;
	$bancoAlvo = $db;
	$mesmoBanco = true;
	$nomeBaseAlvo = (string) $db->get_var('SELECT DATABASE()');

	if (LOCALHOST) {
		$mercadoDb = new ezSQL_mysqli(DB_USER, DB_PASS, 'direto-na-planta-online', DB_HOST);
		$bancoAlvo = $mercadoDb;
		$nomeBaseAlvo = 'direto-na-planta-online (teste local)';
	}

	if ((string) $bancoAlvo->get_var('SELECT DATABASE()') !== (LOCALHOST ? 'direto-na-planta-online' : $nomeBaseAlvo)) {
		throw new RuntimeException('A conexão com a base alvo da avaliação não pôde ser confirmada.');
	}

	if ((int) $bancoAlvo->get_var('SELECT 1') !== 1) {
		throw new RuntimeException('Não foi possível acessar a base alvo da avaliação.');
	}

	cronValorAbaixoMercadoLog('Base alvo da avaliação: ' . $nomeBaseAlvo . '.');
	cronValorAbaixoMercadoLog(
		'Percentual mínimo abaixo da mediana: '
		. number_format((float) $percentualOtimoPreco, 2, ',', '.') . '%.'
	);
	cronValorAbaixoMercadoLog(
		'Variação máxima de metragem: ±'
		. number_format((float) $variacaoMetragem, 2, ',', '.') . '%.'
	);
	cronValorAbaixoMercadoLog('Raio dos comparáveis: ' . $raioOtimoPrecoMetros . ' metros.');
	cronValorAbaixoMercadoLog(
		'Mínimo de empreendimentos comparáveis distintos: '
		. CRON_VALOR_ABAIXO_MERCADO_MIN_EMPREENDIMENTOS . '.'
	);
	cronValorAbaixoMercadoLog('Peso de suítes por diferença: 0=1,00; 1=0,80; 2=0,60; 3+=0,40.');
	cronValorAbaixoMercadoLog('Referência: mediana ponderada dos preços por m² dos imóveis comparáveis.');
	if ($simulacao) {
		cronValorAbaixoMercadoLog('Modo simulação: nenhum indicador será alterado.');
	}
	$mapaCategoriasMercado = cronValorAbaixoMercadoCarregarCategorias($mercadoDb, $tables['IMOVEIS_CATEGORIAS']);
	$mapaCategoriasAlvo = $mesmoBanco
		? $mapaCategoriasMercado
		: cronValorAbaixoMercadoCarregarCategorias($bancoAlvo, $tables['IMOVEIS_CATEGORIAS']);

	$baseComparacao = cronValorAbaixoMercadoBuscarImoveis(
		$mercadoDb,
		$tables,
		$mapaCategoriasMercado,
		$mesmoBanco,
		$diasMaximosSemAtualizacao
	);
	$imoveisAlvo = cronValorAbaixoMercadoBuscarImoveis(
		$bancoAlvo,
		$tables,
		$mapaCategoriasAlvo,
		$mesmoBanco,
		$diasMaximosSemAtualizacao
	);

	$flagsAtuaisRows = $bancoAlvo->get_results(
		"SELECT id, permalink, titulo, preco FROM `{$tables['IMOVEIS']}` WHERE valor_abaixo_mercado = 1"
	);
	if ($flagsAtuaisRows === false) {
		throw new RuntimeException('Não foi possível consultar os indicadores atuais.');
	}

	$flagsAtuais = [];
	$dadosImoveisAtuais = [];
	foreach ($flagsAtuaisRows ?: [] as $row) {
		$id = (int) ($row->id ?? 0);
		if ($id > 0) {
			$flagsAtuais[$id] = true;
			$dadosImoveisAtuais[$id] = [
				'permalink' => trim((string) ($row->permalink ?? '')),
				'titulo' => trim((string) ($row->titulo ?? '')),
				'preco' => (float) ($row->preco ?? 0),
			];
		}
	}

	$indicados = [];
	$referencias = [];
	$totalSemAmostra = 0;
	$baseComparacaoPorCaracteristicas = [];
	foreach ($baseComparacao as $comparavel) {
		$chaveCaracteristicas = $comparavel['categoria'] . '|' . $comparavel['quartos'];
		$baseComparacaoPorCaracteristicas[$chaveCaracteristicas][] = $comparavel;
	}

	foreach ($imoveisAlvo as $imovel) {
		$chaveCaracteristicas = $imovel['categoria'] . '|' . $imovel['quartos'];
		$comparaveis = $baseComparacaoPorCaracteristicas[$chaveCaracteristicas] ?? [];
		$referencia = cronValorAbaixoMercadoMontarReferencia(
			$imovel,
			$comparaveis,
			$mesmoBanco,
			$toleranciaArea,
			$raioOtimoPrecoMetros
		);

		if ($referencia === null) {
			$totalSemAmostra++;
			continue;
		}

		$desconto = 1 - ($imovel['preco_m2'] / $referencia['mediana_m2']);
		if ($desconto >= $descontoMinimo) {
			$indicados[$imovel['id']] = $imovel;
			$referencias[$imovel['id']] = $referencia + ['desconto' => $desconto];
		}
	}

	$idsMarcar = array_values(array_diff(array_keys($indicados), array_keys($flagsAtuais)));
	$idsDesmarcar = array_values(array_diff(array_keys($flagsAtuais), array_keys($indicados)));

	if (!$simulacao && !cronValorAbaixoMercadoAtualizarFlags($bancoAlvo, $indicados, $referencias, $idsDesmarcar, $tables['IMOVEIS'])) {
		throw new RuntimeException('Falha ao atualizar os indicadores. Nenhuma alteração foi confirmada.');
	}

	$linhasResumoModal = [];
	$itensResumoModal = [];
	cronValorAbaixoMercadoLog(
		'Imóveis válidos avaliados: ' . count($imoveisAlvo)
		. '; base comparativa: ' . count($baseComparacao)
		. '; imóveis indicados ao final: ' . count($indicados)
		. '; novos indicadores: ' . count($idsMarcar)
		. '; indicadores removidos: ' . count($idsDesmarcar)
		. '; sem amostra suficiente: ' . $totalSemAmostra . '.'
	);

	foreach ($idsMarcar as $id) {
		$imovel = $indicados[$id];
		$referencia = $referencias[$id];
		$descontoPercentual = $referencia['desconto'] * 100;
		$urlImovel = cronValorAbaixoMercadoUrlImovel((int) $id, (string) ($imovel['permalink'] ?? ''));
		cronValorAbaixoMercadoLog(
			'CHECK | '
			. ($urlImovel !== '' ? $urlImovel : 'URL indisponível (permalink não cadastrado)')
			. ' | preço/m² ' . cronValorAbaixoMercadoFormatarValor($imovel['preco_m2'])
			. ' | med. ' . cronValorAbaixoMercadoFormatarValor($referencia['mediana_m2'])
			. ' | -' . number_format($descontoPercentual, 1, ',', '.') . '%'
			. ' | ' . $referencia['total_comparaveis'] . ' imóveis de '
			. $referencia['total_empreendimentos'] . ' empreendimentos (raio '
			. $referencia['raio_metros'] . ' m).'
		);
		$tituloImovel = trim((string) ($imovel['titulo_imovel'] ?? ''));
		if ($tituloImovel === '') {
			$tituloImovel = 'Imóvel sem título';
		}
		$valorImovel = number_format((float) $imovel['preco'], 0, ',', '.');
		$totalComparaveis = (int) $referencia['total_comparaveis'];
		$totalEmpreendimentos = (int) $referencia['total_empreendimentos'];
		$percentualTexto = number_format($descontoPercentual, 1, ',', '.') . '%';
		$itensResumoModal[] = [
			'tipo' => 'adicionado',
			'id' => $id,
			'titulo' => $tituloImovel,
			'valor' => $valorImovel,
			'percentual' => $percentualTexto,
			'qtd_comparaveis' => $totalComparaveis,
			'qtd_empreendimentos' => $totalEmpreendimentos,
			'url' => $urlImovel !== '' ? 'https://' . $urlImovel : '',
		];
		if ($simulacao) {
			$linhaResumo = '#' . $id . ' · '
				. number_format($descontoPercentual, 1, ',', '.') . '% abaixo | '
				. $tituloImovel . ' · R$ ' . $valorImovel
				. ' | Comparação ' . $totalComparaveis . ' imóveis de '
				. $totalEmpreendimentos . ' empreendimentos'
				. ($urlImovel !== '' ? ' | ' . $urlImovel : '');
			$linhasResumoModal[] = $linhaResumo;
		} else {
			$linhasResumoModal[] = 'Incluído: #' . $id . ' · '
				. number_format($descontoPercentual, 1, ',', '.') . '% abaixo (raio de '
				. $referencia['raio_metros'] . ' m).';
		}
	}

	foreach ($idsDesmarcar as $id) {
		$imovelAtual = $dadosImoveisAtuais[$id] ?? [];
		$tituloImovelAtual = trim((string) ($imovelAtual['titulo'] ?? ''));
		if ($tituloImovelAtual === '') {
			$tituloImovelAtual = 'Imóvel sem título';
		}
		$precoImovelAtual = (float) ($imovelAtual['preco'] ?? 0);
		$urlImovel = cronValorAbaixoMercadoUrlImovel((int) $id, $imovelAtual['permalink'] ?? '');
		cronValorAbaixoMercadoLog(
			'REMOVIDO | '
			. ($urlImovel !== '' ? $urlImovel : 'URL indisponível (permalink não cadastrado)')
			. ' | deixou de atender aos critérios ou ficou sem amostra suficiente.'
		);
		if ($simulacao) {
			$linhaResumo = '#' . $id . ' · ' . $tituloImovelAtual;
			if ($precoImovelAtual > 0) {
				$linhaResumo .= ' · R$ ' . cronValorAbaixoMercadoFormatarValor($precoImovelAtual);
			}
			if ($urlImovel !== '') {
				$linhaResumo .= ' · ' . $urlImovel;
			}
			$linhasResumoModal[] = $linhaResumo;
		} else {
			$linhasResumoModal[] = 'Removido: #' . $id . '.';
		}
		$itensResumoModal[] = [
			'tipo' => 'removido',
			'id' => $id,
			'titulo' => $tituloImovelAtual,
			'valor' => $precoImovelAtual > 0 ? number_format($precoImovelAtual, 0, ',', '.') : '',
			'percentual' => '',
			'url' => $urlImovel !== '' ? 'https://' . $urlImovel : '',
		];
	}

	if (empty($idsMarcar) && empty($idsDesmarcar)) {
		cronValorAbaixoMercadoLog(
			$simulacao
				? 'Nenhum imóvel teria alteração de indicador.'
				: 'Nenhum indicador foi alterado nesta execução.'
		);
		$linhaSemAlteracoes = $simulacao
			? 'Nenhum imóvel teria alteração de indicador.'
			: 'Nenhum imóvel mudou de status nesta execução.';
		$linhasResumoModal[] = $linhaSemAlteracoes;
		$itensResumoModal[] = ['tipo' => 'info', 'texto' => $linhaSemAlteracoes];
	}

	$linhasResumoModalExibidas = $simulacao
		? $linhasResumoModal
		: array_slice($linhasResumoModal, 0, 10);
	$itensResumoModalExibidos = $simulacao
		? $itensResumoModal
		: array_slice($itensResumoModal, 0, 10);
	if (!$simulacao && count($linhasResumoModal) > 10) {
		$maisAlteracoes = count($linhasResumoModal) - 10;
		$linhasResumoModalExibidas[] = 'Mais ' . $maisAlteracoes . ' alterações registradas no log.';
		$itensResumoModalExibidos[] = [
			'tipo' => 'info',
			'texto' => 'Mais ' . $maisAlteracoes . ' alterações registradas no log.',
		];
	}

	cronValorAbaixoMercadoResponder(200, [
		'status' => '1',
		'message' => $simulacao
			? 'Simulação concluída. Nenhuma alteração foi aplicada.'
			: 'Rotina executada com sucesso.',
		'simulacao' => $simulacao,
		'stats' => [
			'total_imoveis_avaliados' => count($imoveisAlvo),
			'total_imoveis_indicados' => count($indicados),
			'total_imoveis_marcados' => count($idsMarcar),
			'total_imoveis_desmarcados' => count($idsDesmarcar),
			'total_sem_amostra' => $totalSemAmostra,
		],
		'display_lines' => $linhasResumoModalExibidas,
		'display_items' => $itensResumoModalExibidos,
		'lines' => $cronValorAbaixoMercadoLogs,
	], !$simulacao);
} catch (RuntimeException $error) {
	cronValorAbaixoMercadoLog('ERRO: ' . $error->getMessage());
	cronValorAbaixoMercadoResponder(500, [
		'status' => '0',
		'message' => $error->getMessage(),
		'lines' => $cronValorAbaixoMercadoLogs,
	], !$simulacao);
}
