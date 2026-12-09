<?php

$__TABLE__ = 'CONSTRUTORAS';

$_header['titulo'] = 'Financeiro';
$_header['icon'] = 'money';

$FINANCEIRO_LIST_SOURCE = "(
	SELECT
		c.id,
		c.razao_social,
		c.nome_fantasia,
		c.cnpj,
		c.email,
		c.id_plano,
		p.titulo AS plano_nome,
		p.gratuito AS plano_gratuito,
		c.criado,
		c.status,
		'construtora' AS tipo_conta,
		CASE WHEN EXISTS (
			SELECT 1
			FROM {$tables['CONSTRUTORAS_CONTRATOS']} cc
			WHERE cc.id_construtora = c.id
				AND cc.assinado_em IS NOT NULL
				AND cc.assinado_em <> '0000-00-00 00:00:00'
			LIMIT 1
		) THEN 1 ELSE 0 END AS contrato_aceito,
		COALESCE((SELECT COUNT(f.id) FROM {$tables['CONSTRUTORAS_FATURAS']} f WHERE f.id_construtora = c.id), 0) AS total_faturas,
		COALESCE((SELECT COUNT(f.id) FROM {$tables['CONSTRUTORAS_FATURAS']} f WHERE f.id_construtora = c.id AND f.status_pagamento = 2), 0) AS faturas_pagas,
		COALESCE((SELECT COUNT(f.id) FROM {$tables['CONSTRUTORAS_FATURAS']} f WHERE f.id_construtora = c.id AND f.status_pagamento <> 2 AND f.vencimento < CURDATE()), 0) AS faturas_vencidas,
		COALESCE((SELECT COUNT(f.id) FROM {$tables['CONSTRUTORAS_FATURAS']} f WHERE f.id_construtora = c.id AND f.status_pagamento <> 2 AND (f.vencimento IS NULL OR f.vencimento = '' OR f.vencimento >= CURDATE())), 0) AS faturas_a_vencer,
		COALESCE((SELECT COUNT(f.id) FROM {$tables['CONSTRUTORAS_FATURAS']} f WHERE f.id_construtora = c.id AND f.status_pagamento <> 2 AND f.vencimento <= DATE_SUB(CURDATE(), INTERVAL 7 DAY)), 0) AS faturas_vencidas_mais_7
	FROM {$tables['CONSTRUTORAS']} c
	LEFT JOIN {$tables['PLANOS_ANUNCIOS']} p ON p.id = c.id_plano

	UNION ALL

	SELECT
		ac.id,
		COALESCE(NULLIF(ac.razao_social, ''), ac.nome) AS razao_social,
		ac.nome_fantasia AS nome_fantasia,
		ac.cnpj,
		(
			SELECT up.email
			FROM {$tables['ANUNCIANTE_CONTAS_USUARIOS']} acu
			INNER JOIN {$tables['USUARIOS_PORTAL']} up ON up.id = acu.id_usuario
			WHERE acu.id_conta = ac.id
				AND acu.status = 1
			ORDER BY acu.papel = 'titular' DESC, acu.id ASC
			LIMIT 1
		) AS email,
		ac.id_plano,
		p.titulo AS plano_nome,
		p.gratuito AS plano_gratuito,
		ac.criado,
		ac.status,
		'corretor' AS tipo_conta,
		CASE WHEN EXISTS (
			SELECT 1
			FROM {$tables['CONSTRUTORAS_CONTRATOS']} cc
			WHERE cc.id_conta = ac.id
				AND cc.tipo_contratante = 'corretor'
				AND cc.assinado_em IS NOT NULL
				AND cc.assinado_em <> '0000-00-00 00:00:00'
			LIMIT 1
		) THEN 1 ELSE 0 END AS contrato_aceito,
		0 AS total_faturas,
		0 AS faturas_pagas,
		0 AS faturas_vencidas,
		0 AS faturas_a_vencer,
		0 AS faturas_vencidas_mais_7
	FROM {$tables['ANUNCIANTE_CONTAS']} ac
	LEFT JOIN {$tables['PLANOS_ANUNCIOS']} p ON p.id = ac.id_plano
	WHERE ac.tipo_conta = 'corretor'
) AS financeiro";

if (!function_exists('get_financeiro_planos_options')) {
	function get_financeiro_planos_options($selected = '', $type = null): string {
		global $db, $tables;

		$selected = (string) $selected;
		$filtroTipoPlano = $type === 'corretor' ? " AND tipo_plano = 'corretor'" : '';
		$planos = $db->get_results("SELECT id, titulo, tipo_plano, valor, valor_promocional, permitir_destaques, permitir_empreendimento_adicional
			FROM {$tables['PLANOS_ANUNCIOS']}
			WHERE status = 1{$filtroTipoPlano}
			ORDER BY titulo ASC, id ASC") ?: [];

		$options = [];
		foreach ($planos as $plano) {
			$id = (string) ($plano->id ?? '');
			$tipo = (string) ($plano->tipo_plano ?? 'construtora');
			$rotulo = trim((string) ($plano->titulo ?? '')) . ($tipo === 'corretor' ? ' (Corretor)' : '');
			$valorPlano = (float) ($plano->valor_promocional ?? 0) > 0 ? (float) $plano->valor_promocional : (float) ($plano->valor ?? 0);
			$options[] = '<option value="' . e($id) . '" data-permite-destaques="' . ((int) ($plano->permitir_destaques ?? 0)) . '" data-permite-empreendimento-adicional="' . ((int) ($plano->permitir_empreendimento_adicional ?? 0)) . '" data-valor-plano="' . number_format($valorPlano, 2, '.', '') . '"' . ($id === $selected ? ' selected' : '') . '>' . e($rotulo) . '</option>';
		}

		return implode("\n", $options);
	}
}

if (!function_exists('get_financeiro_faturas_options')) {
	function get_financeiro_faturas_options($sel = null, $type = null) {
		$options = [
			'pagas' => 'Pagas',
			'a_vencer' => 'A vencer',
			'vencidas' => 'Vencidas',
			'gerar_fatura' => 'Gerar fatura',
		];

		if ($type === 'option') {
			$html = '';
			foreach ($options as $value => $label) {
				$selected = ((string) $sel === (string) $value) ? ' selected' : '';
				$html .= '<option value="' . e($value) . '"' . $selected . '>' . e($label) . '</option>';
			}
			return $html;
		}

		return $options;
	}
}

if (!function_exists('getQtdDestaquesAtivosConstrutora')) {
	function getQtdDestaquesAtivosConstrutora(?int $idConstrutora): int {
		global $db, $tables;

		$idConstrutora = (int) $idConstrutora;
		if ($idConstrutora <= 0) {
			return 0;
		}

		return (int) $db->get_var("SELECT COUNT(i.id)
			FROM {$tables['IMOVEIS']} i
			INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
			WHERE e.id_construtora = '{$idConstrutora}'
			  AND i.destaque = 1");
	}
}

if (!function_exists('planoPermiteDestaquesFinanceiro')) {
	function planoPermiteDestaquesFinanceiro(?int $idPlano): bool {
		global $db, $tables;

		$idPlano = (int) $idPlano;
		if ($idPlano <= 0) {
			return false;
		}

		$permiteDestaques = $db->get_var("SELECT permitir_destaques FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '{$idPlano}' LIMIT 1");
		return (int) $permiteDestaques > 0;
	}
}

if (!function_exists('financeiroCalcularTotaisCobrancaConstrutora')) {
	function financeiroCalcularTotaisCobrancaConstrutora(int $idPlano, int $qtdDestaques, int $qtdDestaquesBonus, int $qtdEmpreendimentosAdicionais): array {
		global $db, $tables;

		$idPlano = (int) $idPlano;
		$qtdDestaques = max(0, (int) $qtdDestaques);
		$qtdDestaquesBonus = max(0, (int) $qtdDestaquesBonus);
		$qtdEmpreendimentosAdicionais = max(0, (int) $qtdEmpreendimentosAdicionais);

		$qPlano = null;
		if ($idPlano > 0) {
			$qPlano = $db->get_row("SELECT id, titulo, valor, valor_promocional FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '{$idPlano}' LIMIT 1");
		}

		$qConfigPrecos = $db->get_row("SELECT valor_destaque_anuncio, valor_empreendimento_adicional FROM {$tables['CONFIG']} WHERE id = '1' LIMIT 1");

		$valorPlanoBase = 0.0;
		if ($qPlano) {
			$valorPromocional = (float) ($qPlano->valor_promocional ?? 0);
			$valorPlanoBase = $valorPromocional > 0 ? $valorPromocional : (float) ($qPlano->valor ?? 0);
		}

		$valorDestaqueUnitario = (float) ($qConfigPrecos->valor_destaque_anuncio ?? 0);
		$valorEmpreendimentoAdicionalUnitario = (float) ($qConfigPrecos->valor_empreendimento_adicional ?? 0);

		$qtdDestaquesCobrados = max($qtdDestaques - $qtdDestaquesBonus, 0);
		$valorTotalDestaques = $qtdDestaquesCobrados * $valorDestaqueUnitario;
		$valorTotalEmpreendimentosAdicionais = $qtdEmpreendimentosAdicionais * $valorEmpreendimentoAdicionalUnitario;
		$valorTotal = $valorPlanoBase + $valorTotalDestaques + $valorTotalEmpreendimentosAdicionais;

		return [
			'valor_plano_base' => $valorPlanoBase,
			'valor_destaque_unitario' => $valorDestaqueUnitario,
			'valor_empreendimento_adicional_unitario' => $valorEmpreendimentoAdicionalUnitario,
			'qtd_destaques_cobrados' => $qtdDestaquesCobrados,
			'valor_total_destaques' => $valorTotalDestaques,
			'valor_total_empreendimentos_adicionais' => $valorTotalEmpreendimentosAdicionais,
			'valor_total' => $valorTotal,
		];
	}
}

if (!function_exists('financeiroGerarContratoAutomaticoConstrutora')) {
	function financeiroGerarContratoAutomaticoConstrutora(int $idConstrutora): array {
		global $idUser, $nomeUser;

		return gerarContratoConstrutora((int) $idConstrutora, [
			'modo' => 'automatico',
			'descricao_historico' => 'Novo contrato gerado automaticamente após alterações no financeiro.',
			'registrar_historico_financeiro' => true,
			'usuario_nome' => trim((string) ($nomeUser ?? '')),
			'usuario_id' => (int) ($idUser ?? 0) ?: null,
		]);
	}
}

# CLEAN FILTER
if (!empty($_GET['limpar'])) {
	header('Location: ' . pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_BASENAME));
	exit;
}

# FOR LIST
$WHERE_LIST = '';

# FILTERS
if (empty($_GET['del']) && empty($_GET['id']) && !empty($_GET)) {
	$filters = [
		'razao_social' => ['field' => 'financeiro.razao_social', 'operator' => 'LIKE'],
		'nome_fantasia' => ['field' => 'financeiro.nome_fantasia', 'operator' => 'LIKE'],
		'id_plano' => ['field' => 'financeiro.id_plano', 'operator' => '='],
	];

	$WHERE_LIST = buildWhereClause($filters, $_GET);

	$faturasFiltro = trim((string) ($_GET['faturas'] ?? ''));
	if ($faturasFiltro === 'pagas') {
		$WHERE_LIST .= " AND financeiro.tipo_conta = 'construtora' AND financeiro.faturas_pagas > 0";
	} elseif ($faturasFiltro === 'a_vencer') {
		$WHERE_LIST .= " AND financeiro.tipo_conta = 'construtora' AND financeiro.faturas_a_vencer > 0";
	} elseif ($faturasFiltro === 'vencidas') {
		$WHERE_LIST .= " AND financeiro.tipo_conta = 'construtora' AND financeiro.faturas_vencidas > 0";
	} elseif ($faturasFiltro === 'gerar_fatura') {
		// Plano pago + contrato aceito + sem faturas cadastradas
		$WHERE_LIST .= " AND financeiro.tipo_conta = 'construtora' AND (financeiro.plano_gratuito IS NULL OR financeiro.plano_gratuito <> 1) AND financeiro.contrato_aceito = 1 AND financeiro.total_faturas = 0";
	}
}

$count = (int) $db->get_var("SELECT COUNT(*) FROM {$FINANCEIRO_LIST_SOURCE} WHERE 1=1 {$WHERE_LIST}");

# SET ID
$tipoFinanceiro = strtolower(trim((string) ($_REQUEST['tipo'] ?? $_REQUEST['tipo_conta'] ?? '')));
$isFinanceiroCorretor = $tipoFinanceiro === 'corretor';
$financeiroTipoInvalido = false;

if (!empty($_POST['id'])) {
	$id = $_POST['id'];
} else {
	$id = $_REQUEST['id'] ?? null;
}

$id = $db->sanitize($id);

if ($isFinanceiroCorretor && (int) $id > 0) {
	$contaCorretorFinanceiro = $db->get_row("SELECT ac.*, p.titulo AS plano_nome, p.valor, p.valor_promocional, p.qtd_empreendimentos_total, p.qtd_destaques_total, p.permitir_destaques, p.gratuito, p.periodo_gratuito
		FROM {$tables['ANUNCIANTE_CONTAS']} ac
		LEFT JOIN {$tables['PLANOS_ANUNCIOS']} p ON p.id = ac.id_plano
		WHERE ac.id = '" . (int) $id . "' AND ac.tipo_conta = 'corretor'
		LIMIT 1");
	if (!$contaCorretorFinanceiro) {
		$financeiroTipoInvalido = true;
	}
}

if ($_POST && isset($_POST['submit']) && !empty($id) && $isFinanceiroCorretor) {
	$idPlanoNovo = (int) ($_POST['id_plano'] ?? 0);
	$diaVencimentoNovo = (int) ($_POST['dia_vencimento'] ?? 0);
	$qPlanoNovo = $idPlanoNovo > 0
		? $db->get_row("SELECT id, tipo_plano FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '{$idPlanoNovo}' AND status = 1 LIMIT 1")
		: null;

	if (!$qPlanoNovo || (string) ($qPlanoNovo->tipo_plano ?? '') !== 'corretor') {
		$alertFail = true;
		$alertMessage = 'Selecione um plano de corretor ativo.';
	} elseif (!in_array($diaVencimentoNovo, [1, 5, 10, 15, 20, 25], true)) {
		$alertFail = true;
		$alertMessage = 'Selecione um dia de vencimento válido.';
	} else {
		$updateContaCorretor = $db->update($tables['ANUNCIANTE_CONTAS'], [
			'id_plano' => $idPlanoNovo,
			'dia_vencimento' => $diaVencimentoNovo,
		], ['id' => (int) $id]);
		$alertSuccess = $updateContaCorretor !== false;
		$alertFail = !$alertSuccess;
		$alertMessage = $alertSuccess
			? 'Dados financeiros do corretor atualizados com sucesso!'
			: 'Não foi possível atualizar os dados financeiros do corretor.';
	}
}

if (!$isFinanceiroCorretor && $_POST && isset($_POST['submit']) && !empty($id)) {
	$hasFinanceiroValidationError = false;
	$bonusFoiAjustado = false;
	$qtdDestaquesDesativados = 0;
	$idPlanoNovo = !empty($_POST['id_plano']) ? (int) $_POST['id_plano'] : 0;
	$qtdDestaquesNovo = isset($_POST['qtd_anuncios_destaques']) ? (int) $_POST['qtd_anuncios_destaques'] : 0;
	$qtdDestaquesBonusNovo = isset($_POST['qtd_anuncios_destaques_bonus']) ? (int) $_POST['qtd_anuncios_destaques_bonus'] : 0;
	$qtdEmpreendimentosAdicionaisNovo = isset($_POST['qtd_empreendimentos_adicionais']) ? (int) $_POST['qtd_empreendimentos_adicionais'] : 0;
	$diaVencimentoNovo = isset($_POST['dia_vencimento']) ? (int) $_POST['dia_vencimento'] : 0;

	if ($idPlanoNovo <= 0) {
		$hasFinanceiroValidationError = true;
		$alertFail = true;
		$alertMessage = 'Selecione um plano de anúncio válido.';
	}

	if ($qtdDestaquesNovo < 0) {
		$qtdDestaquesNovo = 0;
	}

	if ($qtdDestaquesBonusNovo < 0) {
		$qtdDestaquesBonusNovo = 0;
	}

	if ($qtdDestaquesBonusNovo > $qtdDestaquesNovo) {
		$qtdDestaquesBonusNovo = $qtdDestaquesNovo;
		$bonusFoiAjustado = true;
	}

	if ($qtdEmpreendimentosAdicionaisNovo < 0) {
		$qtdEmpreendimentosAdicionaisNovo = 0;
	}

	// Mantem o formulario com os valores efetivamente aplicados no backend apos o submit.
	$_POST['id_plano'] = $idPlanoNovo;
	$_POST['qtd_anuncios_destaques'] = $qtdDestaquesNovo;
	$_POST['qtd_anuncios_destaques_bonus'] = $qtdDestaquesBonusNovo;
	$_POST['qtd_empreendimentos_adicionais'] = $qtdEmpreendimentosAdicionaisNovo;
	$_POST['dia_vencimento'] = $diaVencimentoNovo;

	if (!in_array($diaVencimentoNovo, [1, 5, 10, 15, 20, 25], true)) {
		$hasFinanceiroValidationError = true;
		$alertFail = true;
		$alertMessage = 'Selecione um dia de vencimento válido.';
	}

	if (!$hasFinanceiroValidationError && !planoPermiteDestaquesFinanceiro($idPlanoNovo) && $qtdDestaquesNovo > 0) {
		$hasFinanceiroValidationError = true;
		$alertFail = true;
		$alertMessage = 'O plano selecionado não permite destaques.';
	}

	if (!$hasFinanceiroValidationError) {
		$qAntes = $db->get_row("SELECT id_plano, qtd_anuncios_destaques, qtd_anuncios_destaques_bonus, dia_vencimento FROM {$tables[$__TABLE__]} WHERE id = '{$id}' LIMIT 1");
		$qtdDestaquesAtivosAntesAjuste = getQtdDestaquesAtivosConstrutora((int) $id);
		$idUsuarioLog = (int) ($idUser ?? 0) ?: null;
		$deveGerarContratoAutomatico = false;

		// Inicia transação para garantir atomicidade das alterações financeiras
		$db->query('START TRANSACTION');

		$update = $db->update($tables[$__TABLE__], [
			'id_plano' => $idPlanoNovo,
			'qtd_anuncios_destaques' => $qtdDestaquesNovo,
			'qtd_anuncios_destaques_bonus' => $qtdDestaquesBonusNovo,
			'qtd_empreendimentos_adicionais' => $qtdEmpreendimentosAdicionaisNovo,
			'dia_vencimento' => $diaVencimentoNovo,
		], ['id' => (int) $id]);

		if ($update !== false) {
			if ($qtdDestaquesNovo < $qtdDestaquesAtivosAntesAjuste) {
				$qtdExcedente = $qtdDestaquesAtivosAntesAjuste - $qtdDestaquesNovo;

				$qIdsDestaquesExcedentes = $db->get_results("SELECT i.id
					FROM {$tables['IMOVEIS']} i
					INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
					WHERE e.id_construtora = '" . (int) $id . "'
					  AND i.destaque = 1
					ORDER BY i.id DESC
					LIMIT " . (int) $qtdExcedente);

				$idsParaDesativar = [];
				foreach ((array) $qIdsDestaquesExcedentes as $rowDestaque) {
					$idImovel = (int) ($rowDestaque->id ?? 0);
					if ($idImovel > 0) {
						$idsParaDesativar[] = $idImovel;
					}
				}

				if (!empty($idsParaDesativar)) {
					$resultadoDestaques = $db->query("UPDATE {$tables['IMOVEIS']} SET destaque = 0 WHERE id IN (" . implode(',', $idsParaDesativar) . ")");
					if ($resultadoDestaques === false) {
						$db->query('ROLLBACK');
						$alertFail = true;
						$alertMessage = 'Não foi possível atualizar os destaques dos imóveis.';
						$hasFinanceiroValidationError = true;
					} else {
						$qtdDestaquesDesativados = count($idsParaDesativar ?? []);
					}
				}
			}

			if (!$hasFinanceiroValidationError) {
				// Confirma a transação com os dados financeiros e destaques
				$db->query('COMMIT');

			$alertSuccess = true;
			$alertMessage = 'Dados financeiros atualizados com sucesso!';

			if ($qtdDestaquesDesativados > 0) {
				$alertMessage .= ' ' . $qtdDestaquesDesativados . ' destaque(s) ativo(s) foram desativados automaticamente.';

				registrar_historico_financeiro_construtora((int) $id, 'ajuste_automatico_destaques', 'Destaques desativados automaticamente', 'Destaques ativos excedentes foram desativados após redução do limite contratado.', [
					'qtd_destaques_antes' => (int) ($qAntes->qtd_anuncios_destaques ?? 0),
					'qtd_destaques_novo' => (int) $qtdDestaquesNovo,
					'qtd_destaques_ativos_antes' => (int) $qtdDestaquesAtivosAntesAjuste,
					'qtd_destaques_desativados' => (int) $qtdDestaquesDesativados,
				], $idUsuarioLog, null);
			}

			if ($bonusFoiAjustado) {
				$alertMessage .= ' O bônus de destaques foi ajustado para ' . $qtdDestaquesBonusNovo . '.';

				registrar_historico_financeiro_construtora((int) $id, 'ajuste_bonus_destaques', 'Bônus de destaques ajustado', 'O bônus de destaques foi limitado automaticamente para não exceder o total de destaques.', [
					'qtd_bonus_antes' => (int) ($qAntes->qtd_anuncios_destaques_bonus ?? 0),
					'qtd_destaques_novo' => (int) $qtdDestaquesNovo,
					'qtd_bonus_novo' => (int) $qtdDestaquesBonusNovo,
				], $idUsuarioLog, null);
			}

			$deveGerarContratoAutomatico = (
				(int) ($qAntes->id_plano ?? 0) !== (int) $idPlanoNovo ||
				(int) ($qAntes->qtd_anuncios_destaques ?? 0) !== (int) $qtdDestaquesNovo ||
				(int) ($qAntes->qtd_anuncios_destaques_bonus ?? 0) !== (int) $qtdDestaquesBonusNovo
			);

			// Geração de contrato fora da transação — se falhar, os dados financeiros já estão salvos corretamente
			if ($deveGerarContratoAutomatico) {
				$geracaoContrato = financeiroGerarContratoAutomaticoConstrutora((int) $id);
				if (!empty($geracaoContrato['status'])) {
					$alertMessage .= ' Novo contrato foi gerado automaticamente.';
				} else {
					$alertMessage .= ' Atenção: não foi possível gerar o novo contrato automaticamente.';
				}
			}

			$idPlanoAntes = (int) ($qAntes->id_plano ?? 0);
			if ($idPlanoAntes !== $idPlanoNovo) {
				$nomePlanoAnterior = $idPlanoAntes > 0 ? (string) $db->get_var("SELECT titulo FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '{$idPlanoAntes}' LIMIT 1") : 'Sem plano';
				$nomePlanoAtual = $idPlanoNovo > 0 ? (string) $db->get_var("SELECT titulo FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '{$idPlanoNovo}' LIMIT 1") : 'Sem plano';

				registrar_historico_construtora((int) $id, 'alteracao_plano', 'Alteração de plano', 'O plano de anúncio foi alterado no módulo financeiro.', [
					'plano_anterior' => $nomePlanoAnterior,
					'plano_novo' => $nomePlanoAtual,
				], $idUsuarioLog);

				registrar_historico_financeiro_construtora((int) $id, 'alteracao_plano', 'Alteração de plano', 'O plano de anúncio foi alterado no módulo financeiro.', [
					'plano_anterior' => $nomePlanoAnterior,
					'plano_novo' => $nomePlanoAtual,
				], $idUsuarioLog, null);
			}
		} // fim if (!$hasFinanceiroValidationError)
		} else {
			$db->query('ROLLBACK');
			$alertFail 		= true;
			$alertMessage 	= 'Não foi possível atualizar os dados financeiros.';
		}
	}
}

$q = null;
$qPlanoFinanceiro = null;
$qFaturas = [];
$qHistoricoFinanceiro = [];
$qtdDestaquesAtivos = 0;
$qConfigPrecosFinanceiro = (object) [
	'valor_destaque_anuncio' => 0,
	'valor_empreendimento_adicional' => 0,
];
$qtdDestaquesCobrados = 0;
$valorTotalDestaques = 0;
$valorTotalEmpreendimentosAdicionais = 0;
$contratoFoiGerado = false;
$contratoAceiteData = null;
$contratoAceiteTexto = 'Aguardando aceite';
$contratoFoiAceito = false;
$mostrarAlertaPrimeiraFatura = false;
$financeiroResumo = [
	'total' => 0,
	'pagas' => 0,
	'a_vencer' => 0,
	'vencidas' => 0,
];

if ($id && $isFinanceiroCorretor) {
	$q = $contaCorretorFinanceiro;

	if ($q) {
		$q->nome_fantasia = $q->nome;
		$q->razao_social = $q->razao_social ?: $q->nome;
		$q->email_cobranca = $q->email;
		$q->qtd_anuncios_destaques = (int) ($q->qtd_destaques_total ?? 0);
		$q->qtd_anuncios_destaques_bonus = (int) ($q->gratuito ?? 0) === 1 ? (int) ($q->qtd_destaques_total ?? 0) : 0;
		$q->qtd_empreendimentos_adicionais = 0;
		$qPlanoFinanceiro = !empty($q->id_plano)
			? $db->get_row("SELECT id, titulo, valor, valor_promocional, qtd_empreendimentos_total, permitir_destaques, gratuito, periodo_gratuito FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '" . (int) $q->id_plano . "' LIMIT 1")
			: null;
		$q->plano_nome = trim((string) ($qPlanoFinanceiro->titulo ?? $q->plano_nome ?? ''));
		$contratoFoiGerado = (int) $db->get_var("SELECT COUNT(id) FROM {$tables['CONSTRUTORAS_CONTRATOS']} WHERE id_conta = '" . (int) $q->id . "' AND tipo_contratante = 'corretor' LIMIT 1") > 0;
		$qContratoAceito = $db->get_row("SELECT assinado_em FROM {$tables['CONSTRUTORAS_CONTRATOS']} WHERE id_conta = '" . (int) $q->id . "' AND tipo_contratante = 'corretor' AND assinado_em IS NOT NULL AND assinado_em <> '0000-00-00 00:00:00' ORDER BY assinado_em DESC, id DESC LIMIT 1");
		$contratoAceiteData = trim((string) ($qContratoAceito->assinado_em ?? ''));
		$contratoFoiAceito = ($contratoAceiteData !== '');
		if ($contratoFoiAceito) {
			$contratoAceiteTexto = data($contratoAceiteData, DATETIME_FORMAT);
		}
	}
} elseif ($id && !$financeiroTipoInvalido) {
	$q = $db->get_row("SELECT * FROM {$tables[$__TABLE__]} WHERE id = '{$id}' LIMIT 1");

	if ($q) {
		$qtdDestaquesAtivos = getQtdDestaquesAtivosConstrutora((int) $q->id);
		$contratoFoiGerado = (int) $db->get_var("SELECT COUNT(id) FROM {$tables['CONSTRUTORAS_CONTRATOS']} WHERE id_construtora = '" . (int) $q->id . "' LIMIT 1") > 0;

		$qContratoAceito = $db->get_row("SELECT assinado_em FROM {$tables['CONSTRUTORAS_CONTRATOS']} WHERE id_construtora = '" . (int) $q->id . "' AND assinado_em IS NOT NULL AND assinado_em <> '0000-00-00 00:00:00' ORDER BY assinado_em DESC, id DESC LIMIT 1");

		$contratoAceiteData = trim((string) ($qContratoAceito->assinado_em ?? ''));
		$contratoFoiAceito = ($contratoAceiteData !== '');

		if ($contratoFoiAceito) {
			$contratoAceiteTexto = data($contratoAceiteData, DATETIME_FORMAT);
		}

		if (!empty($q->id_plano)) {
			$qPlanoFinanceiro = $db->get_row("SELECT id, titulo, valor, valor_promocional, qtd_empreendimentos, permitir_destaques, gratuito, periodo_gratuito, frase FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '" . (int) $q->id_plano . "' LIMIT 1");
		}

		$qFaturas = $db->get_results("SELECT * FROM {$tables['CONSTRUTORAS_FATURAS']} WHERE id_construtora = '" . (int) $q->id . "' ORDER BY ano DESC, mes DESC, id DESC") ?: [];

		$qHistoricoFinanceiro = $db->get_results("SELECT h.id, h.id_construtora, h.id_fatura, h.id_usuario, h.evento, h.titulo, h.descricao, h.dados_extra, h.criado, u.nome_completo AS usuario_nome, f.mes, f.ano, f.valor AS fatura_valor, f.vencimento AS fatura_vencimento FROM {$tables['CONSTRUTORAS_HISTORICO_FINANCEIRO']} h LEFT JOIN {$tables['USUARIOS']} u ON u.id = h.id_usuario LEFT JOIN {$tables['CONSTRUTORAS_FATURAS']} f ON f.id = h.id_fatura WHERE h.id_construtora = '" . (int) $q->id . "' ORDER BY h.criado DESC, h.id DESC") ?: [];

		$hoje = date('Y-m-d');
        
		foreach ($qFaturas as $fatura) {
			$financeiroResumo['total']++;

			$statusPagamento = (int) ($fatura->status_pagamento ?? 1);
			$vencimento = trim((string) ($fatura->vencimento ?? ''));

			if ($statusPagamento === 2) {
				$financeiroResumo['pagas']++;
			} elseif ($vencimento !== '' && $vencimento < $hoje) {
				$financeiroResumo['vencidas']++;
			} else {
				$financeiroResumo['a_vencer']++;
			}
		}

		$planoGratuito = (int) ($qPlanoFinanceiro->gratuito ?? 0) === 1;
		$mostrarAlertaPrimeiraFatura = (!$planoGratuito && $contratoFoiAceito && empty($qFaturas));
	}



    $financeiroId = (int) $q->id;
	$financeiroPlanoNome  = trim((string) ($qPlanoFinanceiro->titulo ?? $qPlanoFinanceiro->plano_nome ?? ''));
	$totaisCobranca = financeiroCalcularTotaisCobrancaConstrutora(
		(int) ($q->id_plano ?? 0),
		(int) ($q->qtd_anuncios_destaques ?? 0),
		(int) ($q->qtd_anuncios_destaques_bonus ?? 0),
		(int) ($q->qtd_empreendimentos_adicionais ?? 0)
	);

	$qConfigPrecosFinanceiro = (object) [
		'valor_destaque_anuncio' => (float) ($totaisCobranca['valor_destaque_unitario'] ?? 0),
		'valor_empreendimento_adicional' => (float) ($totaisCobranca['valor_empreendimento_adicional_unitario'] ?? 0),
	];
	$financeiroValorPlano = (float) ($totaisCobranca['valor_plano_base'] ?? 0);
	$qtdDestaquesCobrados = (int) ($totaisCobranca['qtd_destaques_cobrados'] ?? 0);
	$valorTotalDestaques = (float) ($totaisCobranca['valor_total_destaques'] ?? 0);
	$valorTotalEmpreendimentosAdicionais = (float) ($totaisCobranca['valor_total_empreendimentos_adicionais'] ?? 0);

    $mesAtual = (int) date('n');
    $anoAtual = (int) date('Y');
	$valorFaturaPadrao = (float) ($totaisCobranca['valor_total'] ?? 0);
    $referenciaPlano   = $financeiroPlanoNome !== '' ? $financeiroPlanoNome : 'Sem plano vinculado';

}
