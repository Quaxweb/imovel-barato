<?php

require_once APP . 'Mailers/Class/ConstrutoraMailer.php';

$__TABLE__ = 'CONSTRUTORAS';

$_header['titulo'] = 'Contratos';
$_header['icon'] = 'file-text-o';

if (!function_exists('get_contratos_sim_nao_options')) {
	function get_contratos_sim_nao_options($sel = null, $type = null) {
		$options = [
			'1' => 'Sim',
			'0' => 'Não',
		];

		if ($type === 'option') {
			$html = '';
			foreach ($options as $value => $label) {
				$selected = ((string) $sel === (string) $value) ? ' selected' : '';
				$html .= '<option value="' . e((string) $value) . '"' . $selected . '>' . e($label) . '</option>';
			}

			return $html;
		}

		return $options;
	}
}

if (!function_exists('buildConstrutoraContractAcceptanceUrl')) {
	function buildConstrutoraContractAcceptanceUrl(int $idContrato, string $criado): string {
		$encodedId = rtrim(strtr(base64_encode((string) $idContrato), '+/', '-_'), '=');
		$token = hash_hmac('sha256', $encodedId . '|' . $criado, HASH);

		return HTTP . '/aceitar-contrato?id=' . rawurlencode($encodedId) . '&token=' . rawurlencode($token);
	}
}

if (!function_exists('sendConstrutoraContractAcceptanceLinkEmail')) {
	function sendConstrutoraContractAcceptanceLinkEmail(int $idContrato) {
		global $db, $tables;

		$idContrato = (int) $idContrato;
		if ($idContrato <= 0) {
			return false;
		}

		$qContrato = $db->get_row("SELECT 
			cc.id,
			cc.id_construtora,
			cc.id_conta,
			cc.tipo_contratante,
			cc.criado,
			cc.email AS contrato_email,
			cc.valor_mensal,
			cc.empreendimentos_cadastrados,
			cc.destaques_contratados,
			cc.qtd_anuncios_destaques_bonus,
			cc.qtd_empreendimentos_adicionais,
			cc.valor_plano_base,
			cc.valor_total_destaques,
			cc.valor_total_empreendimentos_adicionais,
			cc.valor_total_mensal,
			cc.data_vencimento,
			cn.razao_social AS construtora_razao_social,
			cn.nome_fantasia AS construtora_nome_fantasia,
			cn.email AS construtora_email,
			cn.email_cobranca AS construtora_email_cobranca,
			cn.dia_vencimento,
			ac.dia_vencimento AS conta_dia_vencimento,
			COALESCE(ac.id_plano, cn.id_plano) AS id_plano,
			cn.qtd_anuncios_destaques AS construtora_qtd_anuncios_destaques,
			cn.qtd_anuncios_destaques_bonus AS construtora_qtd_anuncios_destaques_bonus,
			cn.qtd_empreendimentos_adicionais AS construtora_qtd_empreendimentos_adicionais,
			up.nome AS portal_nome,
			up.email AS portal_email,
			upc.nome AS conta_portal_nome,
			upc.email AS conta_portal_email
		FROM {$tables['CONSTRUTORAS_CONTRATOS']} cc
		LEFT JOIN {$tables['CONSTRUTORAS']} cn ON cn.id = cc.id_construtora
		LEFT JOIN {$tables['USUARIOS_ANUNCIANTE_PERFIL']} uap ON uap.id_construtora = cn.id
		LEFT JOIN {$tables['USUARIOS_PORTAL']} up ON up.id = uap.id_usuario
		LEFT JOIN {$tables['ANUNCIANTE_CONTAS']} ac ON ac.id = cc.id_conta
		LEFT JOIN {$tables['ANUNCIANTE_CONTAS_USUARIOS']} acu ON acu.id_conta = ac.id AND acu.status = 1
		LEFT JOIN {$tables['USUARIOS_PORTAL']} upc ON upc.id = acu.id_usuario
		WHERE cc.id = '{$idContrato}'
		LIMIT 1");

		if (!$qContrato) {
			return false;
		}

		// Prioridade: email_cobranca > portal_email > construtora_email (fallback atual)
		$emailCobranca = trim((string) ($qContrato->construtora_email_cobranca ?? ''));
		$destinatario  = $emailCobranca !== ''
			? $emailCobranca
			: trim((string) ($qContrato->conta_portal_email ?? $qContrato->portal_email ?? $qContrato->contrato_email ?? $qContrato->construtora_email ?? ''));

		if ($destinatario === '') {
			return false;
		}

		$nomeDestinatario = trim((string) ($qContrato->conta_portal_nome ?? $qContrato->portal_nome ?? $qContrato->construtora_nome_fantasia ?? $qContrato->construtora_razao_social ?? ''));
		if ($nomeDestinatario === '') {
			$nomeDestinatario = 'Cliente';
		}

		$valorMensal = trim((string) ($qContrato->valor_mensal ?? ''));
		$qPlano = null;
		if (!empty($qContrato->id_plano)) {
			$qPlano = $db->get_row("SELECT titulo, valor, valor_promocional, qtd_empreendimentos, permitir_destaques, gratuito, periodo_gratuito FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '" . (int) $qContrato->id_plano . "' LIMIT 1");
		}

		if ($valorMensal === '' && $qPlano) {
			$valorPromocional = (float) ($qPlano->valor_promocional ?? 0);
			$valorBase = $valorPromocional > 0 ? $valorPromocional : (float) ($qPlano->valor ?? 0);
			$valorMensal = number_format($valorBase, 2, ',', '.');
		}

		$empreendimentos = trim((string) ($qContrato->empreendimentos_cadastrados ?? ''));
		if ($empreendimentos === '' && !empty($qPlano->qtd_empreendimentos)) {
			$empreendimentos = (string) (int) $qPlano->qtd_empreendimentos;
		}

		$destaques = trim((string) ($qContrato->destaques_contratados ?? ''));
		if ($destaques === '') {
			$destaques = '0';
		}

		$destaquesBonificados = max(0, (int) ($qContrato->qtd_anuncios_destaques_bonus ?? 0));
		if ($destaquesBonificados <= 0) {
			$destaquesBonificados = max(0, (int) ($qContrato->construtora_qtd_anuncios_destaques_bonus ?? 0));
		}

		$empreendimentosAdicionais = max(0, (int) ($qContrato->qtd_empreendimentos_adicionais ?? 0));
		if ($empreendimentosAdicionais <= 0) {
			$empreendimentosAdicionais = max(0, (int) ($qContrato->construtora_qtd_empreendimentos_adicionais ?? 0));
		}

		$qtdDestaquesContrato = max(0, (int) $destaques);
		if ($qtdDestaquesContrato <= 0) {
			$qtdDestaquesContrato = max(0, (int) ($qContrato->construtora_qtd_anuncios_destaques ?? 0));
			$destaques = (string) $qtdDestaquesContrato;
		}

		$valorPlanoBase = (float) ($qContrato->valor_plano_base ?? 0);
		$valorTotalDestaques = (float) ($qContrato->valor_total_destaques ?? 0);
		$valorTotalEmpreendimentosAdicionais = (float) ($qContrato->valor_total_empreendimentos_adicionais ?? 0);
		$valorTotalMensal = (float) ($qContrato->valor_total_mensal ?? 0);
		$totaisCalculados = null;

		if (!empty($qContrato->id_plano)) {
			$totaisCalculados = contratosCalcularTotaisCobranca(
				(int) $qContrato->id_plano,
				$qtdDestaquesContrato,
				$destaquesBonificados,
				$empreendimentosAdicionais
			);
		}

		if ($valorPlanoBase <= 0 && is_array($totaisCalculados)) {
			$valorPlanoBase = (float) ($totaisCalculados['valor_plano_base'] ?? 0);
		}

		if ($valorTotalDestaques <= 0 && is_array($totaisCalculados)) {
			$valorTotalDestaques = (float) ($totaisCalculados['valor_total_destaques'] ?? 0);
		}

		if ($valorTotalEmpreendimentosAdicionais <= 0 && is_array($totaisCalculados)) {
			$valorTotalEmpreendimentosAdicionais = (float) ($totaisCalculados['valor_total_empreendimentos_adicionais'] ?? 0);
		}

		if ($valorTotalMensal <= 0) {
			if (is_array($totaisCalculados)) {
				$valorTotalMensal = (float) ($totaisCalculados['valor_total'] ?? 0);
			}

			if ($valorTotalMensal <= 0) {
				$valorTotalMensal = $valorPlanoBase + $valorTotalDestaques + $valorTotalEmpreendimentosAdicionais;
			}
		}

		if ($valorTotalMensal <= 0) {
			$valorTotalMensal = (float) str_replace(',', '.', str_replace('.', '', (string) $valorMensal));
		}

		$aceiteUrl = buildConstrutoraContractAcceptanceUrl((int) $qContrato->id, (string) ($qContrato->criado ?? ''));
		$numeroContrato = '#' . (int) $qContrato->id;

		$dadosPlanoBase = [
			'plano_contratado' => (string) ($qPlano->titulo ?? ''),
			'valor_mensal' => number_format($valorTotalMensal, 2, ',', '.'),
			'valor_mensal_texto' => 'R$ ' . number_format($valorTotalMensal, 2, ',', '.'),
			'empreendimentos_cadastrados' => (string) ($empreendimentos !== '' ? $empreendimentos : '0'),
			'destaques_contratados' => (string) ($destaques !== '' ? $destaques : '0'),
			'destaques_bonificados' => (string) $destaquesBonificados,
			'empreendimentos_adicionais' => (string) $empreendimentosAdicionais,
			'valor_plano' => number_format($valorPlanoBase, 2, ',', '.'),
			'valor_total_destaques' => number_format($valorTotalDestaques, 2, ',', '.'),
			'valor_total_empreendimentos_adicionais' => number_format($valorTotalEmpreendimentosAdicionais, 2, ',', '.'),
		];

		$dadosPlano = buildContractPlanPresentation($dadosPlanoBase, $qPlano);
		$dadosPlano = array_merge($dadosPlanoBase, $dadosPlano);

		$enviado = \App\Mailers\ConstrutoraMailer::sendContractAcceptanceLink(
			$nomeDestinatario,
			$destinatario,
			$numeroContrato,
			$dadosPlano,
			$aceiteUrl,
			(string) ((int) ($qContrato->conta_dia_vencimento ?? $qContrato->dia_vencimento ?? 0) > 0 ? (int) ($qContrato->conta_dia_vencimento ?? $qContrato->dia_vencimento) : '-'),
			(string) (!empty($qContrato->data_vencimento) ? $qContrato->data_vencimento : '-')
		);

		return $enviado ? $destinatario : false;
	}
}

if (!function_exists('contratosCalcularTotaisCobranca')) {
	function contratosCalcularTotaisCobranca(?int $idPlano, int $qtdDestaques, int $qtdDestaquesBonus, int $qtdEmpreendimentosAdicionais): array {
		global $db, $tables;

		$idPlano = (int) $idPlano;
		$qtdDestaques = max(0, (int) $qtdDestaques);
		$qtdDestaquesBonus = max(0, (int) $qtdDestaquesBonus);
		$qtdEmpreendimentosAdicionais = max(0, (int) $qtdEmpreendimentosAdicionais);

		$qPlano = null;
		if ($idPlano > 0) {
			$qPlano = $db->get_row("SELECT id, titulo, valor, valor_promocional, gratuito FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '" . (int) $idPlano . "' LIMIT 1");
		}

		$qConfigPrecos = $db->get_row("SELECT valor_destaque_anuncio, valor_empreendimento_adicional FROM {$tables['CONFIG']} WHERE id = 1 LIMIT 1");

		$valorPlanoBase = 0.0;
		$planoGratuito = $qPlano && (int) ($qPlano->gratuito ?? 0) === 1;
		if ($qPlano) {
			$valorPromocional = (float) ($qPlano->valor_promocional ?? 0);
			$valorPlanoBase = $valorPromocional > 0 ? $valorPromocional : (float) ($qPlano->valor ?? 0);
			if ($planoGratuito) {
				$valorPlanoBase = 0.0;
			}
		}

		$valorDestaqueUnitario = (float) ($qConfigPrecos->valor_destaque_anuncio ?? 0);
		$valorEmpreendimentoAdicionalUnitario = (float) ($qConfigPrecos->valor_empreendimento_adicional ?? 0);
		$qtdDestaquesCobrados = $planoGratuito ? 0 : max($qtdDestaques - $qtdDestaquesBonus, 0);
		$valorTotalDestaques = $qtdDestaquesCobrados * $valorDestaqueUnitario;
		$valorTotalEmpreendimentosAdicionais = $qtdEmpreendimentosAdicionais * $valorEmpreendimentoAdicionalUnitario;
		$valorTotal = $valorPlanoBase + $valorTotalDestaques + $valorTotalEmpreendimentosAdicionais;

		return [
			'plano' => $qPlano,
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

# CLEAN FILTER
if (!empty($_GET['limpar'])) {
	header('Location: ' . pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_BASENAME));
	exit;
}

# FOR LIST
$WHERE_LIST = '';
$contratantesSql = "(
	SELECT
		c.id,
		c.nome_fantasia,
		c.razao_social,
		c.id_plano,
		c.criado,
		p.titulo AS plano_titulo,
		'construtora' AS tipo_contratante
	FROM {$tables['CONSTRUTORAS']} c
	LEFT JOIN {$tables['PLANOS_ANUNCIOS']} p ON p.id = c.id_plano
	UNION ALL
	SELECT
		ac.id,
		ac.nome_fantasia AS nome_fantasia,
		COALESCE(NULLIF(ac.razao_social, ''), ac.nome) AS razao_social,
		ac.id_plano,
		ac.criado,
		p.titulo AS plano_titulo,
		'corretor' AS tipo_contratante
	FROM {$tables['ANUNCIANTE_CONTAS']} ac
	LEFT JOIN {$tables['PLANOS_ANUNCIOS']} p ON p.id = ac.id_plano
	WHERE ac.tipo_conta = 'corretor'
) AS ct";
$contratoRelacionamentoSql = "(
	(cc.id_construtora = ct.id AND ct.tipo_contratante = 'construtora')
	OR (cc.id_conta = ct.id AND ct.tipo_contratante = 'corretor' AND cc.tipo_contratante = 'corretor')
)";

# FILTERS
if (empty($_GET['del']) && empty($_GET['id']) && !empty($_GET)) {
	$filters = [
		'razao_social'  => ['field' => 'ct.razao_social', 'operator' => 'LIKE'],
		'nome_fantasia' => ['field' => 'ct.nome_fantasia', 'operator' => 'LIKE'],
	];

	$WHERE_LIST = buildWhereClause($filters, $_GET);

	$contratoGerado = trim((string) ($_GET['contrato_gerado'] ?? ''));
	if ($contratoGerado === '1') {
		$WHERE_LIST .= " AND EXISTS (SELECT 1 FROM {$tables['CONSTRUTORAS_CONTRATOS']} cc WHERE {$contratoRelacionamentoSql})";
	} elseif ($contratoGerado === '0') {
		$WHERE_LIST .= " AND NOT EXISTS (SELECT 1 FROM {$tables['CONSTRUTORAS_CONTRATOS']} cc WHERE {$contratoRelacionamentoSql})";
	}

	$contratoAprovado = trim((string) ($_GET['contrato_aprovado'] ?? ''));
	if ($contratoAprovado === '1') {
		$WHERE_LIST .= " AND 1 = COALESCE((
			SELECT IF(IFNULL(cc.aprovado, 0) = 1, 1, 0)
			FROM {$tables['CONSTRUTORAS_CONTRATOS']} cc
			WHERE {$contratoRelacionamentoSql}
			ORDER BY cc.id DESC
			LIMIT 1
		), 0)";
	} elseif ($contratoAprovado === '0') {
		$WHERE_LIST .= " AND 0 = COALESCE((
			SELECT IF(IFNULL(cc.aprovado, 0) = 1, 1, 0)
			FROM {$tables['CONSTRUTORAS_CONTRATOS']} cc
			WHERE {$contratoRelacionamentoSql}
			ORDER BY cc.id DESC
			LIMIT 1
		), 0)";
	}

	$contratoAceite = trim((string) ($_GET['contrato_aceite'] ?? ''));
	if ($contratoAceite === '1') {
		$WHERE_LIST .= " AND 1 = COALESCE((
			SELECT CASE
				WHEN ((cc.assinado = 1) OR (cc.assinado_em IS NOT NULL AND cc.assinado_em <> '0000-00-00 00:00:00')) THEN 1
				ELSE 0
			END
			FROM {$tables['CONSTRUTORAS_CONTRATOS']} cc
			WHERE {$contratoRelacionamentoSql}
			  AND IFNULL(cc.aprovado, 0) = 1
			ORDER BY cc.id DESC
			LIMIT 1
		), 0)";
	} elseif ($contratoAceite === '0') {
		$WHERE_LIST .= " AND 0 = COALESCE((
			SELECT CASE
				WHEN ((cc.assinado = 1) OR (cc.assinado_em IS NOT NULL AND cc.assinado_em <> '0000-00-00 00:00:00')) THEN 1
				ELSE 0
			END
			FROM {$tables['CONSTRUTORAS_CONTRATOS']} cc
			WHERE {$contratoRelacionamentoSql}
			  AND IFNULL(cc.aprovado, 0) = 1
			ORDER BY cc.id DESC
			LIMIT 1
		), 0)";
	}
}

$count = (int) $db->get_var("SELECT COUNT(*) FROM {$contratantesSql} WHERE 1=1 {$WHERE_LIST}");

$id = 0;
if (!empty($_POST['id'])) {
	$id = (int) $_POST['id'];
} elseif (!empty($_REQUEST['id'])) {
	$id = (int) $_REQUEST['id'];
}

$tipoContratante = strtolower(trim((string) ($_REQUEST['tipo'] ?? $_POST['tipo_contratante'] ?? 'construtora')));
$tipoContratante = $tipoContratante === 'corretor' ? 'corretor' : 'construtora';
$idContaContext = (int) ($_REQUEST['id_conta'] ?? $_POST['id_conta'] ?? 0);

if ($tipoContratante === 'corretor' && $idContaContext > 0) {
	$id = $idContaContext;
}

$isFormScreen = (strpos(str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '')), '/form/') !== false);

$q = null;
$qContratosGerados = [];
$qHistorico = [];
$qPlanoFinanceiro = null;
$qtdDestaquesAtivos = 0;

$financeiroId = 0;
$financeiroPlanoNome = '';
$financeiroValorPlano = 0;
$valorFaturaPadrao = 0;
$referenciaPlano = 'Sem plano vinculado';

if ($isFormScreen && $id > 0 && $tipoContratante === 'corretor') {
	$q = $db->get_row("SELECT
		ac.*,
		ac.id AS id_conta,
		up.nome AS titular_nome,
		up.email AS titular_email,
		p.titulo AS plano_nome,
		p.valor,
		p.valor_promocional,
		p.qtd_empreendimentos_total,
		p.qtd_destaques_total,
		p.gratuito
	FROM {$tables['ANUNCIANTE_CONTAS']} AS ac
	INNER JOIN {$tables['PLANOS_ANUNCIOS']} AS p ON p.id = ac.id_plano
	LEFT JOIN {$tables['ANUNCIANTE_CONTAS_USUARIOS']} AS acu ON acu.id_conta = ac.id AND acu.status = 1
	LEFT JOIN {$tables['USUARIOS_PORTAL']} AS up ON up.id = acu.id_usuario
	WHERE ac.id = '{$id}' AND ac.tipo_conta = 'corretor'
	LIMIT 1");

	if (!$q) {
		header('Location: ' . HTTP_GESTOR . 'list/anunciante-contas.php');
		exit;
	}

	$q->email = (string) ($q->titular_email ?? '');
	$q->nome_fantasia = (string) ($q->nome ?? '');
	$q->razao_social = (string) ($q->razao_social ?: $q->nome);
	$q->nome_responsavel = (string) ($q->nome_responsavel ?: $q->nome);
	$q->qtd_anuncios_destaques = (int) ($q->qtd_destaques_total ?? 0);
	$q->qtd_anuncios_destaques_bonus = (int) ($q->gratuito ?? 0) === 1
		? (int) ($q->qtd_destaques_total ?? 0)
		: 0;
	$q->qtd_empreendimentos_adicionais = 0;

	if ($_REQUEST && isset($_REQUEST['approve_contrato'])) {
		$idContrato = (int) ($_REQUEST['id_contrato'] ?? 0);
		$qContratoAprovar = $idContrato > 0
			? $db->get_row("SELECT id, titulo, aprovado FROM {$tables['CONSTRUTORAS_CONTRATOS']} WHERE id = '{$idContrato}' AND id_conta = '{$id}' AND tipo_contratante = 'corretor' LIMIT 1")
			: null;

		if (!$qContratoAprovar) {
			$alertFail = true;
			$alertMessage = 'Contrato não encontrado.';
		} elseif ((int) $qContratoAprovar->aprovado === 1) {
			$alertFail = true;
			$alertMessage = 'Este contrato já foi aprovado.';
		} else {
			$updated = $db->update($tables['CONSTRUTORAS_CONTRATOS'], [
				'aprovado' => 1,
				'aprovado_em' => date('Y-m-d H:i:s'),
				'aprovacao_ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
				'aprovacao_usuario' => trim((string) ($nomeUser ?? '')),
				'aprovacao_id_usuario' => (int) ($idUser ?? 0) ?: null,
			], ['id' => $idContrato]);

			if ($updated !== false) {
				registrar_historico_corretor((int) $id, 'contrato_aprovado', 'Contrato aprovado', 'O contrato foi aprovado manualmente pelo administrador.', [
					'id_contrato' => $idContrato,
					'titulo_contrato' => (string) ($qContratoAprovar->titulo ?? ''),
				], (int) ($idUser ?? 0) ?: null);

				$linkAceiteEnviado = sendConstrutoraContractAcceptanceLinkEmail($idContrato);

				if ($linkAceiteEnviado) {
					registrar_historico_corretor((int) $id, 'envio_link_aceite_contrato', 'Link de aceite enviado', 'O link de aceite do contrato foi enviado automaticamente após a aprovação para ' . e($linkAceiteEnviado) . '.', [
						'id_contrato' => $idContrato,
						'titulo_contrato' => (string) ($qContratoAprovar->titulo ?? ''),
					], (int) ($idUser ?? 0) ?: null);
				}

				header('Location: ' . HTTP_GESTOR . 'form/contratos.php?tipo=corretor&id_conta=' . $id . '&tab=1&approve_ok=1&send_link=' . ($linkAceiteEnviado ? 'ok' : 'fail'));
				exit;
			}

			$alertFail = true;
			$alertMessage = 'Não foi possível aprovar o contrato.';
		}
	}

	if ($_REQUEST && isset($_REQUEST['delete_contrato'])) {
		$idContrato = (int) ($_REQUEST['id_contrato'] ?? 0);
		$qContratoExcluir = $idContrato > 0
			? $db->get_row("SELECT id, titulo, arquivo_pdf, assinado FROM {$tables['CONSTRUTORAS_CONTRATOS']} WHERE id = '{$idContrato}' AND id_conta = '{$id}' AND tipo_contratante = 'corretor' LIMIT 1")
			: null;

		if (!$qContratoExcluir) {
			$alertFail = true;
			$alertMessage = 'Contrato não encontrado.';
		} elseif ((int) ($qContratoExcluir->assinado ?? 0) === 1 && ($categoriaUser ?? '') !== 'master') {
			$alertFail = true;
			$alertMessage = 'A exclusão deste contrato aceito é permitida somente para o usuário master.';
		} else {
			if (!empty($qContratoExcluir->arquivo_pdf)) {
				$arquivoPdfFisico = resolveContractPdfPhysicalPath(trim((string) $qContratoExcluir->arquivo_pdf));
				if ($arquivoPdfFisico !== '' && is_file($arquivoPdfFisico)) {
					@unlink($arquivoPdfFisico);
				}
			}

			$db->query("DELETE FROM {$tables['CONSTRUTORAS_CONTRATOS']} WHERE id = '{$idContrato}' AND id_conta = '{$id}' AND tipo_contratante = 'corretor'");
			registrar_historico_corretor((int) $id, 'contrato_excluido', 'Contrato excluído', 'Um contrato do corretor foi removido pelo administrador.', [
				'id_contrato' => $idContrato,
				'titulo_contrato' => (string) ($qContratoExcluir->titulo ?? ''),
				'arquivo_pdf' => (string) ($qContratoExcluir->arquivo_pdf ?? ''),
			], (int) ($idUser ?? 0) ?: null);
			header('Location: ' . HTTP_GESTOR . 'form/contratos.php?tipo=corretor&id_conta=' . $id . '&tab=1&del_contrato=ok');
			exit;
		}
	}

	if (!empty($_GET['send_contract_link']) && !empty($_GET['id_contrato'])) {
		$idContratoEnvio = (int) $_GET['id_contrato'];
		$emailEnviado = sendConstrutoraContractAcceptanceLinkEmail($idContratoEnvio);
		if ($emailEnviado) {
			registrar_historico_corretor((int) $id, 'envio_link_aceite_contrato', 'Link de aceite enviado', 'O link seguro do contrato foi enviado por e-mail para ' . e($emailEnviado) . '.', [
				'id_contrato' => $idContratoEnvio,
			], (int) ($idUser ?? 0) ?: null);
		}
		$alertSuccess = (bool) $emailEnviado;
		$alertFail = !$alertSuccess;
		$alertMessage = $alertSuccess ? 'Link de aceite enviado com sucesso!' : 'Não foi possível enviar o link de aceite.';
	}

	$qPlanoFinanceiro = $db->get_row("SELECT id, titulo, valor, valor_promocional, qtd_empreendimentos_total AS qtd_empreendimentos, qtd_destaques_total AS qtd_anuncios_destaques, gratuito, periodo_gratuito, frase FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '" . (int) $q->id_plano . "' LIMIT 1");
	$qContratosGerados = $db->get_results("SELECT id, titulo, nome_responsavel, assinado, assinado_em, assinatura_ip, arquivo_pdf, cadastro_ip, cadastro_usuario, cadastro_id_usuario, aprovado, aprovado_em, aprovacao_usuario, aprovacao_ip, aprovacao_id_usuario, criado FROM {$tables['CONSTRUTORAS_CONTRATOS']} WHERE id_conta = '{$id}' AND tipo_contratante = 'corretor' ORDER BY criado DESC, id DESC") ?: [];
	$qHistorico = $db->get_results("SELECT h.id, h.id_conta, h.id_usuario, h.evento, h.titulo, h.descricao, h.dados_extra, h.criado, u.nome_completo AS usuario_nome FROM {$tables['CONSTRUTORAS_HISTORICO']} h LEFT JOIN {$tables['USUARIOS']} u ON u.id = h.id_usuario WHERE h.id_conta = '{$id}' ORDER BY h.criado DESC, h.id DESC") ?: [];
	$financeiroId = $id;
	$financeiroPlanoNome = trim((string) ($qPlanoFinanceiro->titulo ?? ''));
	$financeiroValorPlano = (float) ($qPlanoFinanceiro->valor_promocional ?? $qPlanoFinanceiro->valor ?? 0);
	$valorFaturaPadrao = $financeiroValorPlano;
	$referenciaPlano = $financeiroPlanoNome !== '' ? $financeiroPlanoNome : 'Sem plano vinculado';
	$contratoResumoCobranca = contratosCalcularTotaisCobranca((int) $q->id_plano, (int) ($q->qtd_anuncios_destaques ?? 0), 0, 0);
	$contratoQtdDestaquesCobrados = (int) ($contratoResumoCobranca['qtd_destaques_cobrados'] ?? 0);
	$contratoValorPlanoBase = (float) ($contratoResumoCobranca['valor_plano_base'] ?? 0);
	$contratoValorTotalDestaques = (float) ($contratoResumoCobranca['valor_total_destaques'] ?? 0);
	$contratoValorTotalEmpreendimentosAdicionais = 0;
	$contratoValorTotal = (float) ($contratoResumoCobranca['valor_total'] ?? 0);
} elseif ($isFormScreen && $id > 0) {
	if ($_REQUEST && isset($_REQUEST['approve_contrato'])) {
		$idContrato = (int) ($_REQUEST['id_contrato'] ?? 0);
		if ($idContrato <= 0) {
			$alertFail = true;
			$alertMessage = 'Contrato inválido para aprovação.';
		} else {
			$qContratoAprovar = $db->get_row("SELECT id, titulo, aprovado FROM {$tables['CONSTRUTORAS_CONTRATOS']} WHERE id = '{$idContrato}' AND id_construtora = '{$id}' LIMIT 1");
			if (!$qContratoAprovar) {
				$alertFail = true;
				$alertMessage = 'Contrato não encontrado.';
			} elseif ((int) ($qContratoAprovar->aprovado ?? 0) === 1) {
				$alertFail = true;
				$alertMessage = 'Este contrato já foi aprovado.';
			} else {
				$aprovacaoIp = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
				$aprovacaoUsuario = trim((string) ($nomeUser ?? ''));
				$aprovacaoIdUsuario = (int) ($idUser ?? 0) ?: null;

				$updated = $db->update($tables['CONSTRUTORAS_CONTRATOS'], [
					'aprovado' 		=> 1,
					'aprovado_em' 	=> date('Y-m-d H:i:s'),
					'aprovacao_ip' 	=> $aprovacaoIp,
					'aprovacao_usuario' => $aprovacaoUsuario,
					'aprovacao_id_usuario' => $aprovacaoIdUsuario,
				], ['id' => $idContrato]);

				if ($updated !== false) {
					registrar_historico_construtora((int) $id, 'contrato_aprovado', 'Contrato aprovado', 'O contrato foi aprovado manualmente pelo administrador.', [
						'id_contrato' 		=> $idContrato,
						'titulo_contrato' 	=> (string) ($qContratoAprovar->titulo ?? ''),
					], (int) ($idUser ?? 0) ?: null);

					$linkAceiteEnviado = sendConstrutoraContractAcceptanceLinkEmail($idContrato);

					if ($linkAceiteEnviado) {
						registrar_historico_construtora((int) $id, 'envio_link_aceite_contrato', 'Link de aceite enviado', 'O link de aceite do contrato foi enviado automaticamente após a aprovação para ' . e($linkAceiteEnviado) . '.', [
							'id_contrato' 		=> $idContrato,
							'titulo_contrato' 	=> (string) ($qContratoAprovar->titulo ?? ''),
						], (int) ($idUser ?? 0) ?: null);
					}

					header('Location: ' . HTTP_GESTOR . 'form/' . SELF_PAG . '?id=' . $id . '&tab=1&approve_ok=1&send_link=' . ($linkAceiteEnviado ? 'ok' : 'fail'));
					exit;
				}

				$alertFail 	  = true;
				$alertMessage = 'Não foi possível aprovar o contrato.';
			}
		}
	}

	if ($_REQUEST && isset($_REQUEST['delete_contrato'])) {
		$idContrato = (int) ($_REQUEST['id_contrato'] ?? 0);

		if ($idContrato <= 0) {
			$alertFail 	  = true;
			$alertMessage = 'Contrato inválido para exclusão.';
		} else {
			$qContratoExcluir = $db->get_row("SELECT id, titulo, arquivo_pdf, assinado FROM {$tables['CONSTRUTORAS_CONTRATOS']} WHERE id = '{$idContrato}' AND id_construtora = '{$id}' LIMIT 1");

			if ((int) ($qContratoExcluir->assinado ?? 0) === 1 && ($categoriaUser ?? '') !== 'master') {
				$alertFail = true;
				$alertMessage = 'A exclusão deste contrato aceito é permitida somente para o usuário master.';
			} else {
				if (!empty($qContratoExcluir->arquivo_pdf)) {
					$arquivoPdfFisico = resolveContractPdfPhysicalPath(trim((string) $qContratoExcluir->arquivo_pdf));
					if ($arquivoPdfFisico !== '' && is_file($arquivoPdfFisico)) {
						@unlink($arquivoPdfFisico);
					}
				}

				$deleted = $db->query("DELETE FROM {$tables['CONSTRUTORAS_CONTRATOS']} WHERE id = '{$idContrato}' AND id_construtora = '{$id}'");

				if ($deleted !== false) {
					registrar_historico_construtora((int) $id, 'contrato_excluido', 'Contrato excluído', 'Um contrato da construtora foi removido pelo administrador.', [
						'id_contrato' => $idContrato,
						'titulo_contrato' => (string) ($qContratoExcluir->titulo ?? ''),
						'arquivo_pdf' => (string) ($qContratoExcluir->arquivo_pdf ?? ''),
					], (int) ($idUser ?? 0) ?: null);

					header('Location: ' . HTTP_GESTOR . 'form/' . SELF_PAG . '?id=' . $id . '&tab=1&del_contrato=ok');
					exit;
				}

				$alertFail 	  = true;
				$alertMessage = 'Não foi possível excluir o contrato selecionado.';
			}
		}
	}

	if (!empty($_GET['send_contract_link']) && !empty($_GET['id_contrato'])) {
		$idContratoEnvio = (int) $_GET['id_contrato'];
		$emailEnviado = sendConstrutoraContractAcceptanceLinkEmail($idContratoEnvio);
		if ($emailEnviado) {
			registrar_historico_construtora((int) $id, 'envio_link_aceite_contrato', 'Link de aceite enviado', 'O link seguro do contrato foi enviado por e-mail para ' . e($emailEnviado) . '.', [
				'id_contrato' 		=> $idContratoEnvio,
			], (int) ($idUser ?? 0) ?: null);
			$alertSuccess = true;
			$alertMessage = 'Link de aceite enviado com sucesso!';
		} else {
			$alertFail = true;
			$alertMessage = 'Não foi possível enviar o link de aceite.';
		}
	}

	$q = $db->get_row("SELECT * FROM {$tables[$__TABLE__]} WHERE id = '{$id}' LIMIT 1");

	if ($q) {
		$qtdDestaquesAtivos = (int) ($db->get_var("SELECT COUNT(i.id)
			FROM {$tables['IMOVEIS']} i
			INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
			WHERE e.id_construtora = '{$id}'
			  AND i.destaque = 1") ?? 0);

		if (!empty($q->id_plano)) {
			$qPlanoFinanceiro = $db->get_row("SELECT id, titulo, valor, valor_promocional, qtd_empreendimentos, permitir_destaques, gratuito, periodo_gratuito, frase FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '" . (int) $q->id_plano . "' LIMIT 1");
		}

		$qHistorico = $db->get_results("SELECT h.id, h.id_construtora, h.id_usuario, h.evento, h.titulo, h.descricao, h.dados_extra, h.criado, u.nome_completo AS usuario_nome FROM {$tables['CONSTRUTORAS_HISTORICO']} h LEFT JOIN {$tables['USUARIOS']} u ON u.id = h.id_usuario WHERE h.id_construtora = '{$id}' ORDER BY h.criado DESC, h.id DESC") ?: [];

		$qContratosGerados = $db->get_results("SELECT 
			cc.id,
			cc.titulo,
			cc.nome_responsavel,
			cc.assinado,
			cc.assinado_em,
			cc.assinatura_ip,
			cc.arquivo_pdf,
			cc.cadastro_ip,
			cc.cadastro_usuario,
			cc.cadastro_id_usuario,
			cc.aprovado,
			cc.aprovado_em,
			cc.aprovacao_usuario,
			cc.aprovacao_ip,
			cc.aprovacao_id_usuario,
			cc.criado
		FROM {$tables['CONSTRUTORAS_CONTRATOS']} cc
		WHERE cc.id_construtora = '{$id}'
		ORDER BY cc.criado DESC, cc.id DESC") ?: [];

		

		$financeiroId = (int) $q->id;
		$financeiroPlanoNome = trim((string) ($qPlanoFinanceiro->titulo ?? ''));
		if (!empty($qPlanoFinanceiro)) {
			$valorPromocional = (float) ($qPlanoFinanceiro->valor_promocional ?? 0);
			$financeiroValorPlano = $valorPromocional > 0 ? $valorPromocional : (float) ($qPlanoFinanceiro->valor ?? 0);
		}
		$valorFaturaPadrao = $financeiroValorPlano > 0 ? $financeiroValorPlano : 0;
		$referenciaPlano = $financeiroPlanoNome !== '' ? $financeiroPlanoNome : 'Sem plano vinculado';

		$contratoResumoCobranca = contratosCalcularTotaisCobranca(
			(int) ($q->id_plano ?? 0),
			(int) ($q->qtd_anuncios_destaques ?? 0),
			(int) ($q->qtd_anuncios_destaques_bonus ?? 0),
			(int) ($q->qtd_empreendimentos_adicionais ?? 0)
		);

		$contratoQtdDestaquesCobrados = (int) ($contratoResumoCobranca['qtd_destaques_cobrados'] ?? 0);
		$contratoValorPlanoBase = (float) ($contratoResumoCobranca['valor_plano_base'] ?? 0);
		$contratoValorTotalDestaques = (float) ($contratoResumoCobranca['valor_total_destaques'] ?? 0);
		$contratoValorTotalEmpreendimentosAdicionais = (float) ($contratoResumoCobranca['valor_total_empreendimentos_adicionais'] ?? 0);
		$contratoValorTotal = (float) ($contratoResumoCobranca['valor_total'] ?? 0);
	}
}

if (!empty($_GET['del_contrato']) && $_GET['del_contrato'] === 'ok') {
	$alertSuccess = true;
	$alertMessage = 'Contrato excluído com sucesso!';
}

if (!empty($_GET['approve_ok']) && $_GET['approve_ok'] === '1') {
	$alertSuccess = true;
	if (($_GET['send_link'] ?? '') === 'ok') {
		$alertMessage = 'Contrato aprovado e link de aceite enviado com sucesso!';
	} elseif (($_GET['send_link'] ?? '') === 'fail') {
		$alertMessage = 'Contrato aprovado, mas não foi possível enviar o link de aceite.';
	} else {
		$alertMessage = 'Contrato aprovado com sucesso!';
	}
}
