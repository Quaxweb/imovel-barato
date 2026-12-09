<?php

require_once __DIR__ . '/../config.php';
require_once APP . 'Mailers/Class/ConstrutoraMailer.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

function respondFinanceiroJson(int $statusCode, array $payload): void {
	http_response_code($statusCode);
	echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	respondFinanceiroJson(405, ['status' => '0', 'message' => 'Método inválido.']);
}

$acao = trim((string) ($_POST['acao'] ?? 'create'));
$idConstrutora = (int) ($_POST['id_construtora'] ?? 0);
$idFatura = (int) ($_POST['id_fatura'] ?? 0);

if ($idConstrutora <= 0) {
	respondFinanceiroJson(422, ['status' => '0', 'message' => 'Construtora inválida.']);
}

$qConstrutora = $db->get_row("SELECT c.id, c.razao_social, c.nome_fantasia, c.email, c.email_cobranca, c.email_propostas, c.id_plano, c.dia_vencimento, c.qtd_anuncios_destaques, c.qtd_anuncios_destaques_bonus, c.qtd_empreendimentos_adicionais, p.gratuito AS plano_gratuito, p.valor AS plano_valor, p.valor_promocional AS plano_valor_promocional, cfg.valor_destaque_anuncio, cfg.valor_empreendimento_adicional FROM {$tables['CONSTRUTORAS']} c LEFT JOIN {$tables['PLANOS_ANUNCIOS']} p ON p.id = c.id_plano LEFT JOIN {$tables['CONFIG']} cfg ON cfg.id = 1 WHERE c.id = '{$idConstrutora}' LIMIT 1");
if (!$qConstrutora) {
	respondFinanceiroJson(404, ['status' => '0', 'message' => 'Construtora não encontrada.']);
}

$idUsuarioAcao = (int) ($idUser ?? 0) ?: null;

function financeiroRecalcularResumo(int $idConstrutora): array {
	global $db, $tables;

	$resumo = [
		'total' 	=> 0,
		'pagas' 	=> 0,
		'a_vencer' 	=> 0,
		'vencidas' 	=> 0,
	];

	$qFaturasResumo = $db->get_results("SELECT id, status_pagamento, vencimento FROM {$tables['CONSTRUTORAS_FATURAS']} WHERE id_construtora  = '{$idConstrutora}'") ?: [];
	$hoje = date('Y-m-d');

	foreach ($qFaturasResumo as $faturaResumo) {
		$resumo['total']++;
		$statusPagamento = (int) ($faturaResumo->status_pagamento ?? 1);
		$vencimento = trim((string) ($faturaResumo->vencimento ?? ''));

		if ($statusPagamento === 2) {
			$resumo['pagas']++;
		} elseif ($vencimento !== '' && $vencimento < $hoje) {
			$resumo['vencidas']++;
		} else {
			$resumo['a_vencer']++;
		}
	}

	return $resumo;
}

function financeiroFormatarReferencia(int $mes, int $ano): string {
	$mes = max(1, min(12, $mes));
	$mesNome = get_mes(str_pad((string) $mes, 2, '0', STR_PAD_LEFT));
	return trim($mesNome . ' / ' . $ano);
}

function financeiroCriarVencimento(int $mes, int $ano, int $diaVencimento = 0): string {
	$mes = max(1, min(12, $mes));
	$ano = max(2000, $ano);
	$diaVencimento = max(1, min(31, $diaVencimento));
	$dataBase = DateTimeImmutable::createFromFormat('!Y-n-j', $ano . '-' . $mes . '-1');
	if (!$dataBase) {
		return date('Y-m-t');
	}

	$ultimoDiaMes = (int) $dataBase->modify('last day of this month')->format('j');
	$diaFinal = $diaVencimento > 0 ? min($diaVencimento, $ultimoDiaMes) : $ultimoDiaMes;

	return $dataBase->setDate($ano, $mes, $diaFinal)->format('Y-m-d');
}

function financeiroCalcularPeriodoExibicao(string $vencimento): array {
	$vencimento = trim($vencimento);
	if ($vencimento === '') {
		return ['-', '-'];
	}

	$dataInicio = DateTimeImmutable::createFromFormat('Y-m-d', $vencimento);
	if (!$dataInicio) {
		return ['-', '-'];
	}

	$dataFim = $dataInicio->modify('+1 month')->modify('-1 day');

	return [
		$dataInicio->format('d/m/Y'),
		$dataFim->format('d/m/Y'),
	];
}

function financeiroBuscarFatura(int $idFatura, int $idConstrutora): ?object {
	global $db, $tables;

	$qFatura = $db->get_row("SELECT * FROM {$tables['CONSTRUTORAS_FATURAS']} WHERE id = '{$idFatura}' AND id_construtora = '{$idConstrutora}' LIMIT 1");
	return $qFatura ?: null;
}

function financeiroMontarFilaAtualizada(object $fatura): string {
	return render_financeiro_fatura_row($fatura, (int) ($fatura->id_construtora ?? 0));
}

function financeiroExisteInadimplenciaBloqueante(int $idConstrutora): bool {
	global $db, $tables;

	$total = (int) $db->get_var("SELECT COUNT(*) FROM {$tables['CONSTRUTORAS_FATURAS']} WHERE id_construtora = '{$idConstrutora}' AND status_pagamento = 1 AND vencimento <= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
	return $total > 0;
}

function financeiroCalcularValorFaturaPadrao(object $qConstrutora): array {
	$valorPlano = 0.0;
	$valorPromocional = (float) ($qConstrutora->plano_valor_promocional ?? 0);
	if ($valorPromocional > 0) {
		$valorPlano = $valorPromocional;
	} else {
		$valorPlano = (float) ($qConstrutora->plano_valor ?? 0);
	}

	$qtdDestaques = max(0, (int) ($qConstrutora->qtd_anuncios_destaques ?? 0));
	$qtdBonus = max(0, (int) ($qConstrutora->qtd_anuncios_destaques_bonus ?? 0));
	$qtdDestaquesCobrados = max($qtdDestaques - $qtdBonus, 0);

	$valorDestaqueUnitario = (float) ($qConstrutora->valor_destaque_anuncio ?? 0);
	$valorTotalDestaques = $qtdDestaquesCobrados * $valorDestaqueUnitario;

	$qtdEmpreendimentosAdicionais = max(0, (int) ($qConstrutora->qtd_empreendimentos_adicionais ?? 0));
	$valorEmpreendimentoAdicionalUnitario = (float) ($qConstrutora->valor_empreendimento_adicional ?? 0);
	$valorTotalEmpreendimentosAdicionais = $qtdEmpreendimentosAdicionais * $valorEmpreendimentoAdicionalUnitario;

	return [
		'valor_plano' => $valorPlano,
		'qtd_destaques' => $qtdDestaques,
		'qtd_destaques_bonus' => $qtdBonus,
		'qtd_destaques_cobrados' => $qtdDestaquesCobrados,
		'valor_destaque_unitario' => $valorDestaqueUnitario,
		'valor_total_destaques' => $valorTotalDestaques,
		'qtd_empreendimentos_adicionais' => $qtdEmpreendimentosAdicionais,
		'valor_empreendimento_adicional_unitario' => $valorEmpreendimentoAdicionalUnitario,
		'valor_total_empreendimentos_adicionais' => $valorTotalEmpreendimentosAdicionais,
		'valor_total' => $valorPlano + $valorTotalDestaques + $valorTotalEmpreendimentosAdicionais,
	];
}

function financeiroCampoDadosCobrancaExiste(): bool {
	global $db, $tables;

	static $cache = null;
	if ($cache !== null) {
		return $cache;
	}

	$tabelaFaturas = (string) ($tables['CONSTRUTORAS_FATURAS'] ?? '');
	if ($tabelaFaturas === '') {
		$cache = false;
		return false;
	}

	$total = (int) $db->get_var("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . $db->escape($tabelaFaturas) . "' AND COLUMN_NAME = 'dados_cobranca'");
	$cache = $total > 0;
	return $cache;
}

function financeiroRestaurarAnunciosDaFatura(int $idConstrutora, int $idFatura, ?int $idUsuarioAcao = null): array {
	global $db, $tables;

	if (financeiroExisteInadimplenciaBloqueante($idConstrutora)) {
		return [
			'restored' => 0,
			'blocked' => true,
			'message' => 'Ainda existem faturas vencidas ha mais de 7 dias; os anuncios permanecem desativados.',
		];
	}

	$qEvento = $db->get_row("SELECT id, dados_extra FROM {$tables['CONSTRUTORAS_HISTORICO_FINANCEIRO']} WHERE id_construtora = '{$idConstrutora}' AND id_fatura = '{$idFatura}' AND evento = 'anuncios_desativados_inadimplencia' ORDER BY id DESC LIMIT 1");
	if (!$qEvento) {
		$qEvento = $db->get_row("SELECT id, dados_extra FROM {$tables['CONSTRUTORAS_HISTORICO_FINANCEIRO']} WHERE id_construtora = '{$idConstrutora}' AND evento = 'anuncios_desativados_inadimplencia' ORDER BY id DESC LIMIT 1");
	}
	if (!$qEvento) {
		return [
			'restored' => 0,
			'blocked'  => false,
			'message'  => '',
		];
	}

	$dadosExtra = json_decode((string) ($qEvento->dados_extra ?? ''), true);
	$idsOriginais = is_array($dadosExtra) ? ($dadosExtra['ids_imoveis_desativados'] ?? []) : [];
	if (!is_array($idsOriginais) || empty($idsOriginais)) {
		return [
			'restored' => 0,
			'blocked'  => false,
			'message'  => '',
		];
	}

	$idsImoveis = [];
	foreach ($idsOriginais as $idImovel) {
		$idImovel = (int) $idImovel;
		if ($idImovel > 0) {
			$idsImoveis[$idImovel] = $idImovel;
		}
	}
	$idsImoveis = array_values($idsImoveis);
	if (empty($idsImoveis)) {
		return [
			'restored' => 0,
			'blocked'  => false,
			'message'  => '',
		];
	}

	$idsSql = implode(',', $idsImoveis);
	$qImoveisRestauraveis = $db->get_results("SELECT i.id FROM {$tables['IMOVEIS']} i INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento WHERE e.id_construtora = '{$idConstrutora}' AND i.id IN ({$idsSql}) AND i.status = 0") ?: [];
	if (empty($qImoveisRestauraveis)) {
		return [
			'restored' => 0,
			'blocked'  => false,
			'message'  => '',
		];
	}

	$idsParaRestaurar = [];
	foreach ($qImoveisRestauraveis as $imovel) {
		$idsParaRestaurar[] = (int) $imovel->id;
	}

	if (empty($idsParaRestaurar)) {
		return [
			'restored' => 0,
			'blocked'  => false,
			'message'  => '',
		];
	}

	$idsParaRestaurarSql = implode(',', $idsParaRestaurar);
	$db->query("UPDATE {$tables['IMOVEIS']} i INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento SET i.status = 1 WHERE e.id_construtora = '{$idConstrutora}' AND i.id IN ({$idsParaRestaurarSql}) AND i.status = 0");

	registrar_historico_financeiro_construtora(
		$idConstrutora,
		'anuncios_restaurados_pagamento',
		'Anúncios restaurados por pagamento',
		'Os anúncios desativados por inadimplência foram restaurados após o pagamento da fatura.',
		[
			'id_fatura' => $idFatura,
			'ids_imoveis_restaurados' => $idsParaRestaurar,
			'total_restaurados' => count($idsParaRestaurar ?? []),
		],
		$idUsuarioAcao,
		$idFatura
	);

	return [
		'restored' => count($idsParaRestaurar ?? []),
		'blocked'  => false,
		'message'  => count($idsParaRestaurar ?? []) . ' anuncio(s) restaurado(s) automaticamente.',
	];
}

if ($acao === 'create') {
	if ((int) ($qConstrutora->plano_gratuito ?? 0) === 1) {
		respondFinanceiroJson(422, [
			'status' => '0',
			'message' => 'No plano gratuito não é possível gerar fatura.',
		]);
	}

	$mes = (int) ($_POST['mes'] ?? 0);
	$ano = (int) ($_POST['ano'] ?? 0);
	$linkPagamento = trim((string) ($_POST['link_pagamento'] ?? ''));
	$totaisFatura = financeiroCalcularValorFaturaPadrao($qConstrutora);
	$valor = (float) ($totaisFatura['valor_total'] ?? 0);

	if ($mes < 1 || $mes > 12) {
		respondFinanceiroJson(422, ['status' => '0', 'message' => 'Informe um mês válido.']);
	}

	if ($ano < 2000) {
		$ano = (int) date('Y');
	}

	if ($linkPagamento === '') {
		respondFinanceiroJson(422, ['status' => '0', 'message' => 'Informe o link de pagamento.']);
	}

	$diaVencimentoConstrutora = (int) ($qConstrutora->dia_vencimento ?? 0);
	$vencimento = financeiroCriarVencimento($mes, $ano, $diaVencimentoConstrutora);
	$existe = $db->get_var("SELECT COUNT(*) FROM {$tables['CONSTRUTORAS_FATURAS']} WHERE id_construtora = '{$idConstrutora}' AND mes = '{$mes}' AND ano = '{$ano}'");
	if ((int) $existe > 0) {
		respondFinanceiroJson(409, ['status' => '0', 'message' => 'Já existe uma fatura cadastrada para este mês e ano.']);
	}

	$dadosInsert = [
		'id_construtora' => $idConstrutora,
		'mes' => $mes,
		'ano' => $ano,
		'valor' => $valor,
		'vencimento' => $vencimento,
		'link_pagamento' => $linkPagamento,
		'status_pagamento' => 1,
		'criado_por' => $idUsuarioAcao,
		'atualizado_por' => $idUsuarioAcao,
	];

	if (financeiroCampoDadosCobrancaExiste()) {
		$dadosCobranca = [
			'valor_plano_base' => (float) ($totaisFatura['valor_plano'] ?? 0),
			'qtd_destaques' => (int) ($totaisFatura['qtd_destaques'] ?? 0),
			'qtd_destaques_bonus' => (int) ($totaisFatura['qtd_destaques_bonus'] ?? 0),
			'qtd_destaques_cobrados' => (int) ($totaisFatura['qtd_destaques_cobrados'] ?? 0),
			'valor_destaque_unitario' => (float) ($totaisFatura['valor_destaque_unitario'] ?? 0),
			'valor_total_destaques' => (float) ($totaisFatura['valor_total_destaques'] ?? 0),
			'qtd_empreendimentos_adicionais' => (int) ($totaisFatura['qtd_empreendimentos_adicionais'] ?? 0),
			'valor_empreendimento_adicional_unitario' => (float) ($totaisFatura['valor_empreendimento_adicional_unitario'] ?? 0),
			'valor_total_empreendimentos_adicionais' => (float) ($totaisFatura['valor_total_empreendimentos_adicionais'] ?? 0),
			'valor_total_fatura' => (float) ($totaisFatura['valor_total'] ?? 0),
			'gerado_em' => date('Y-m-d H:i:s'),
		];

		$dadosInsert['dados_cobranca'] = json_encode($dadosCobranca, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	}

	$insert = $db->insert($tables['CONSTRUTORAS_FATURAS'], $dadosInsert);
	if (!$insert) {
		respondFinanceiroJson(500, ['status' => '0', 'message' => 'Não foi possível criar a fatura.']);
	}

	$idFaturaCriada = (int) $db->lastInsertId();
	$fatura = financeiroBuscarFatura($idFaturaCriada, $idConstrutora);
	if (!$fatura) {
		$fatura = (object) array_merge(['id' => $idFaturaCriada], $dadosInsert);
	}

	$destinatario = trim((string) ($qConstrutora->email_cobranca ?? ''));
	if ($destinatario === '') {
		$destinatario = trim((string) ($qConstrutora->email ?? ''));
	}

	// Envio de e-mail fora da transação (I/O externo)
	$emailEnviado = false;
	if ($destinatario !== '') {
		[$periodoInicio, $periodoFim] = financeiroCalcularPeriodoExibicao((string) ($fatura->vencimento ?? ''));
		$empresa = trim((string) ($qConstrutora->razao_social ?? $qConstrutora->nome_fantasia ?? ''));
		$vencimentoFormatado = !empty($fatura->vencimento) ? data($fatura->vencimento, 'd/m/Y') : '-';
		$idTexto = (string) ((int) ($fatura->id ?? $idFaturaCriada));

		$emailEnviado = \App\Mailers\ConstrutoraMailer::sendMonthlyInvoicePaymentLink(
			$destinatario,
			$empresa,
			$vencimentoFormatado,
			$periodoInicio,
			$periodoFim,
			$idTexto,
			$linkPagamento
		);
	}

	// Transação para registrar dados pós-criação (UPDATE enviado_em + históricos)
	$db->query('START TRANSACTION');

	if ($emailEnviado) {
		$updateEnvio = $db->update($tables['CONSTRUTORAS_FATURAS'], [
			'enviado_em' => date('Y-m-d H:i:s'),
			'enviado_por' => $idUsuarioAcao,
			'atualizado_por' => $idUsuarioAcao,
		], ['id' => $idFaturaCriada, 'id_construtora' => $idConstrutora]);

		if ($updateEnvio === false) {
			$db->query('ROLLBACK');
			respondFinanceiroJson(500, ['status' => '0', 'message' => 'Fatura criada, mas não foi possível registrar o envio do e-mail.']);
		}

		registrar_historico_financeiro_construtora(
			$idConstrutora,
			'link_pagamento_enviado',
			'Link de pagamento enviado',
			'O link de pagamento da fatura foi enviado por e-mail após a criação para ' . $destinatario . '.',
			[
				'id_fatura' => $idFaturaCriada,
				'link_pagamento' => $linkPagamento,
				'email_destino' => $destinatario,
			],
			$idUsuarioAcao,
			$idFaturaCriada
		);
	}

	registrar_historico_financeiro_construtora(
		$idConstrutora,
		'fatura_criada',
		'Fatura criada',
		'A fatura foi cadastrada para a construtora.',
		[
			'id_fatura' => $idFaturaCriada,
			'mes' => $mes,
			'ano' => $ano,
			'valor' => $valor,
			'valor_plano' => (float) ($totaisFatura['valor_plano'] ?? 0),
			'qtd_destaques_cobrados' => (int) ($totaisFatura['qtd_destaques_cobrados'] ?? 0),
			'valor_total_destaques' => (float) ($totaisFatura['valor_total_destaques'] ?? 0),
			'valor_total_empreendimentos_adicionais' => (float) ($totaisFatura['valor_total_empreendimentos_adicionais'] ?? 0),
			'link_pagamento' => $linkPagamento,
			'vencimento' => $vencimento,
		],
		$idUsuarioAcao,
		$idFaturaCriada
	);

	$db->query('COMMIT');

	$mensagemRetorno = 'Fatura criada com sucesso.';
	if ($destinatario === '') {
		$mensagemRetorno .= ' A construtora não possui e-mail de cobrança ou cadastro para envio automático.';
	} elseif (!$emailEnviado) {
		$mensagemRetorno .= ' Não foi possível enviar o e-mail automático de pagamento.';
	}

	respondFinanceiroJson(200, [
		'status' => '1',
		'message' => $mensagemRetorno,
		'row_html' => render_financeiro_fatura_row($fatura, $idConstrutora),
		'row_id' => $idFaturaCriada,
		'resumo' => financeiroRecalcularResumo($idConstrutora),
	]);
}

if ($acao === 'mark_paid') {
	if ($idFatura <= 0) {
		respondFinanceiroJson(422, ['status' => '0', 'message' => 'Fatura inválida.']);
	}

	$fatura = financeiroBuscarFatura($idFatura, $idConstrutora);
	if (!$fatura) {
		respondFinanceiroJson(404, ['status' => '0', 'message' => 'Fatura não encontrada.']);
	}

	if ((int) ($fatura->status_pagamento ?? 1) === 2) {
		respondFinanceiroJson(422, ['status' => '0', 'message' => 'Esta fatura já foi marcada como paga.']);
	}

	$agora = date('Y-m-d H:i:s');

	// Transação: atualizar fatura + restaurar anúncios (crítico — não podem ficar inconsistentes)
	$db->query('START TRANSACTION');

	$update = $db->update($tables['CONSTRUTORAS_FATURAS'], [
		'status_pagamento' => 2,
		'pago_em' => $agora,
		'pago_por' => $idUsuarioAcao,
		'atualizado_por' => $idUsuarioAcao,
	], ['id' => $idFatura, 'id_construtora' => $idConstrutora]);

	if ($update === false) {
		$db->query('ROLLBACK');
		respondFinanceiroJson(500, ['status' => '0', 'message' => 'Não foi possível marcar a fatura como paga.']);
	}

	$restauracaoAnuncios = financeiroRestaurarAnunciosDaFatura($idConstrutora, $idFatura, $idUsuarioAcao);

	$db->query('COMMIT');

	$fatura = financeiroBuscarFatura($idFatura, $idConstrutora);

	$destinatario = trim((string) ($qConstrutora->email_cobranca ?? ''));
	if ($destinatario === '') {
		$destinatario = trim((string) ($qConstrutora->email ?? ''));
	}

	$emailPagamentoEnviado = false;
	if ($destinatario !== '' && !empty($fatura->link_pagamento)) {
		$vencimento = !empty($fatura->vencimento) ? data($fatura->vencimento, 'd/m/Y') : '-';
		$dataPagamento = !empty($fatura->pago_em) ? data($fatura->pago_em, 'd/m/Y') : data(date('Y-m-d'), 'd/m/Y');
		$valorPago = 'R$ ' . moeda($fatura->valor ?? 0);
		[$periodoInicio, $periodoFim] = financeiroCalcularPeriodoExibicao((string) ($fatura->vencimento ?? ''));

		$emailPagamentoEnviado = \App\Mailers\ConstrutoraMailer::sendMonthlyInvoicePaid(
			$destinatario,
			$vencimento,
			$dataPagamento,
			$valorPago,
			$periodoInicio,
			$periodoFim,
			(string) $idFatura,
			trim((string) ($fatura->link_pagamento ?? ''))
		);

		if ($emailPagamentoEnviado) {
			registrar_historico_financeiro_construtora(
				$idConstrutora,
				'pagamento_recebido_email_enviado',
				'Comprovante de pagamento enviado',
				'E-mail de confirmação de pagamento enviado para ' . $destinatario . '.',
				[
					'id_fatura' => $idFatura,
					'email_destino' => $destinatario,
					'link_pagamento' => trim((string) ($fatura->link_pagamento ?? '')),
				],
				$idUsuarioAcao,
				$idFatura
			);
		}
	}

	registrar_historico_financeiro_construtora(
		$idConstrutora,
		'fatura_paga',
		'Fatura paga',
		'A fatura foi marcada como paga no painel administrativo.',
		[
			'id_fatura' => $idFatura,
		],
		$idUsuarioAcao,
		$idFatura
	);

	$mensagemRetorno = 'Fatura marcada como paga.';
	if (!empty($restauracaoAnuncios['message'])) {
		$mensagemRetorno .= ' ' . $restauracaoAnuncios['message'];
	}
	if ($destinatario === '') {
		$mensagemRetorno .= ' A construtora não possui e-mail de cobrança ou cadastro para envio do comprovante.';
	} elseif (!empty($fatura->link_pagamento) && !$emailPagamentoEnviado) {
		$mensagemRetorno .= ' Não foi possível enviar o e-mail de confirmação de pagamento.';
	}

	respondFinanceiroJson(200, [
		'status' => '1',
		'message' => $mensagemRetorno,
		'row_html' => render_financeiro_fatura_row($fatura, $idConstrutora),
		'resumo' => financeiroRecalcularResumo($idConstrutora),
	]);
}

if ($acao === 'send_link') {
	if ($idFatura <= 0) {
		respondFinanceiroJson(422, ['status' => '0', 'message' => 'Fatura inválida.']);
	}

	$fatura = financeiroBuscarFatura($idFatura, $idConstrutora);
	if (!$fatura) {
		respondFinanceiroJson(404, ['status' => '0', 'message' => 'Fatura não encontrada.']);
	}

	$linkPagamento = trim((string) ($fatura->link_pagamento ?? ''));
	if ($linkPagamento === '') {
		respondFinanceiroJson(422, ['status' => '0', 'message' => 'Esta fatura não possui link de pagamento.']);
	}

	$destinatario = trim((string) ($qConstrutora->email_cobranca ?? ''));
	if ($destinatario === '') {
		$destinatario = trim((string) ($qConstrutora->email ?? ''));
	}

	if ($destinatario === '') {
		respondFinanceiroJson(422, ['status' => '0', 'message' => 'A construtora não possui e-mail para envio.']);
	}

	[$periodoInicio, $periodoFim] = financeiroCalcularPeriodoExibicao((string) ($fatura->vencimento ?? ''));
	$empresa = trim((string) ($qConstrutora->razao_social ?? $qConstrutora->nome_fantasia ?? ''));
	$vencimento = !empty($fatura->vencimento) ? data($fatura->vencimento, 'd/m/Y') : '-';

	$enviado = \App\Mailers\ConstrutoraMailer::sendMonthlyInvoicePaymentLink(
		$destinatario,
		$empresa,
		$vencimento,
		$periodoInicio,
		$periodoFim,
		(string) ((int) ($fatura->id ?? $idFatura)),
		$linkPagamento
	);

	if (!$enviado) {
		respondFinanceiroJson(500, ['status' => '0', 'message' => 'Não foi possível enviar o link de pagamento.']);
	}

	$agora = date('Y-m-d H:i:s');

	// Transação para registrar o envio do link
	$db->query('START TRANSACTION');

	$updateEnvio = $db->update($tables['CONSTRUTORAS_FATURAS'], [
		'enviado_em' => $agora,
		'enviado_por' => $idUsuarioAcao,
		'atualizado_por' => $idUsuarioAcao,
	], ['id' => $idFatura, 'id_construtora' => $idConstrutora]);

	if ($updateEnvio === false) {
		$db->query('ROLLBACK');
		respondFinanceiroJson(500, ['status' => '0', 'message' => 'Não foi possível registrar o envio do link.']);
	}

	registrar_historico_financeiro_construtora(
		$idConstrutora,
		'link_pagamento_enviado',
		'Link de pagamento enviado',
		'O link de pagamento da fatura foi enviado por e-mail para ' . $destinatario . '.',
		[
			'id_fatura' => $idFatura,
			'link_pagamento' => $linkPagamento,
			'email_destino' => $destinatario,
		],
		$idUsuarioAcao,
		$idFatura
	);

	$db->query('COMMIT');

	$fatura = financeiroBuscarFatura($idFatura, $idConstrutora);

	respondFinanceiroJson(200, [
		'status' => '1',
		'message' => 'Link de pagamento enviado com sucesso.',
		'row_html' => render_financeiro_fatura_row($fatura, $idConstrutora),
		'resumo' => financeiroRecalcularResumo($idConstrutora),
	]);
}

if ($acao === 'send_reminder') {
	if ($idFatura <= 0) {
		respondFinanceiroJson(422, ['status' => '0', 'message' => 'Fatura inválida.']);
	}

	$fatura = financeiroBuscarFatura($idFatura, $idConstrutora);
	if (!$fatura) {
		respondFinanceiroJson(404, ['status' => '0', 'message' => 'Fatura não encontrada.']);
	}

	$destinatario = trim((string) ($qConstrutora->email_cobranca ?? ''));
	if ($destinatario === '') {
		$destinatario = trim((string) ($qConstrutora->email ?? ''));
	}

	if ($destinatario === '') {
		respondFinanceiroJson(422, ['status' => '0', 'message' => 'A construtora não possui e-mail para envio.']);
	}

	$empresa = trim((string) ($qConstrutora->razao_social ?? $qConstrutora->nome_fantasia ?? ''));
	$vencimento = !empty($fatura->vencimento) ? data($fatura->vencimento, 'd/m/Y') : '-';
	$linkPagamento = trim((string) ($fatura->link_pagamento ?? ''));

	$enviado = \App\Mailers\ConstrutoraMailer::sendMonthlyInvoiceDueReminder(
		$destinatario,
		$empresa,
		$vencimento,
		(string) ((int) ($fatura->id ?? $idFatura)),
		$linkPagamento
	);

	if (!$enviado) {
		respondFinanceiroJson(500, ['status' => '0', 'message' => 'Não foi possível enviar o lembrete de vencimento.']);
	}

	$agora = date('Y-m-d H:i:s');

	// Transação para registrar o envio do lembrete
	$db->query('START TRANSACTION');

	$updateEnvio = $db->update($tables['CONSTRUTORAS_FATURAS'], [
		'lembrete_enviado_em' => $agora,
		'lembrete_enviado_por' => $idUsuarioAcao,
		'atualizado_por' => $idUsuarioAcao,
	], ['id' => $idFatura, 'id_construtora' => $idConstrutora]);

	if ($updateEnvio === false) {
		$db->query('ROLLBACK');
		respondFinanceiroJson(500, ['status' => '0', 'message' => 'Não foi possível registrar o envio do lembrete.']);
	}

	registrar_historico_financeiro_construtora(
		$idConstrutora,
		'lembrete_vencimento_enviado',
		'Lembrete de vencimento enviado',
		'Um e-mail de lembrete de vencimento foi enviado para ' . $destinatario . '.',
		[
			'id_fatura' => $idFatura,
			'vencimento' => (string) ($fatura->vencimento ?? ''),
			'email_destino' => $destinatario,
		],
		$idUsuarioAcao,
		$idFatura
	);

	$db->query('COMMIT');

	$fatura = financeiroBuscarFatura($idFatura, $idConstrutora);

	respondFinanceiroJson(200, [
		'status' => '1',
		'message' => 'Lembrete de vencimento enviado com sucesso.',
		'row_html' => render_financeiro_fatura_row($fatura, $idConstrutora),
		'resumo' => financeiroRecalcularResumo($idConstrutora),
	]);
}

if ($acao === 'delete') {
	if ($idFatura <= 0) {
		respondFinanceiroJson(422, ['status' => '0', 'message' => 'Fatura inválida.']);
	}

	$fatura = financeiroBuscarFatura($idFatura, $idConstrutora);
	if (!$fatura) {
		respondFinanceiroJson(404, ['status' => '0', 'message' => 'Fatura não encontrada.']);
	}

	$deleted = $db->query("DELETE FROM {$tables['CONSTRUTORAS_FATURAS']} WHERE id = '{$idFatura}' AND id_construtora = '{$idConstrutora}' LIMIT 1");
	if ($deleted === false) {
		respondFinanceiroJson(500, ['status' => '0', 'message' => 'Não foi possível excluir a fatura.']);
	}

	$dadosHistoricoExclusao = [
		'id_fatura_original' => $idFatura,
		'valor' => (float) ($fatura->valor ?? 0),
		'mes' => (int) ($fatura->mes ?? 0),
		'ano' => (int) ($fatura->ano ?? 0),
		'vencimento' => (string) ($fatura->vencimento ?? ''),
		'link_pagamento' => (string) ($fatura->link_pagamento ?? ''),
	];
	$dadosHistoricoJson = json_encode($dadosHistoricoExclusao, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	if ($dadosHistoricoJson === false) {
		$dadosHistoricoJson = null;
	}

	$eventoHistorico = $db->escape('fatura_excluida');
	$tituloHistorico = $db->escape('Fatura excluída');
	$descricaoHistorico = $db->escape('A fatura foi excluída no painel administrativo.');
	$idUsuarioHistorico = $idUsuarioAcao !== null ? "'" . (int) $idUsuarioAcao . "'" : 'NULL';
	$dadosHistoricoSql = $dadosHistoricoJson !== null ? "'" . $db->escape($dadosHistoricoJson) . "'" : 'NULL';

	$db->query("INSERT INTO {$tables['CONSTRUTORAS_HISTORICO_FINANCEIRO']} (id_construtora, id_fatura, id_usuario, evento, titulo, descricao, dados_extra) VALUES ('{$idConstrutora}', NULL, {$idUsuarioHistorico}, '{$eventoHistorico}', '{$tituloHistorico}', '{$descricaoHistorico}', {$dadosHistoricoSql})");

	respondFinanceiroJson(200, [
		'status' => '1',
		'message' => 'Fatura excluída com sucesso.',
		'row_id' => $idFatura,
		'resumo' => financeiroRecalcularResumo($idConstrutora),
	]);
}

respondFinanceiroJson(422, ['status' => '0', 'message' => 'Ação inválida.']);
