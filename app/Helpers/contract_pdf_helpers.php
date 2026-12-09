<?php

if (!function_exists('buildContractPdfFileName')) {
	function buildContractPdfFileName(string $nomeFantasia, int $idContrato, string $dataGeracao = ''): string {
		$nomeFantasia = trim($nomeFantasia);
		$dataGeracao = trim($dataGeracao);

		if ($nomeFantasia === '') {
			$nomeFantasia = 'Construtora';
		}

		$nomeFantasia = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nomeFantasia);
		$nomeFantasia = preg_replace('/[^A-Za-z0-9\s\-]/', '', (string) $nomeFantasia);
		$nomeFantasia = preg_replace('/\s+/', ' ', trim((string) $nomeFantasia));
		$nomeFantasia = preg_replace('/\-+/', '-', $nomeFantasia);

		if ($nomeFantasia === '') {
			$nomeFantasia = 'Construtora';
		}

		$sufixoData = '';
		if ($dataGeracao !== '') {
			$dataNormalizada = date('d-m-Y', strtotime($dataGeracao));
			if ($dataNormalizada !== false) {
				$sufixoData = ' - ' . $dataNormalizada;
			}
		}

		return 'Contrato Direto na Planta - ' . $nomeFantasia . ' - ' . $idContrato . $sufixoData . '.pdf';
	}
}

if (!function_exists('buildContractAccessToken')) {
	function buildContractAccessToken(int $idContrato, string $criado): string {
		$idContrato = (int) $idContrato;
		$criado = trim($criado);

		if ($idContrato <= 0 || $criado === '') {
			return '';
		}

		$encodedId = rtrim(strtr(base64_encode((string) $idContrato), '+/', '-_'), '=');

		return hash_hmac('sha256', $encodedId . '|' . $criado, HASH);
	}
}

if (!function_exists('buildConstrutoraContractDownloadUrl')) {
	function buildConstrutoraContractDownloadUrl(int $idContrato, string $criado): string {
		$idContrato = (int) $idContrato;
		$criado = trim($criado);

		if ($idContrato <= 0 || $criado === '') {
			return '';
		}

		$encodedId = rtrim(strtr(base64_encode((string) $idContrato), '+/', '-_'), '=');
		$token = buildContractAccessToken($idContrato, $criado);

		if ($token === '') {
			return '';
		}

		return SERVICES . 'cliente-contrato-download.php?id=' . rawurlencode($encodedId) . '&token=' . rawurlencode($token);
	}
}

if (!function_exists('resolveContractPdfPhysicalPath')) {
	function resolveContractPdfPhysicalPath(string $arquivoPdf): string {
		$arquivoPdf = trim($arquivoPdf);
		if ($arquivoPdf === '') {
			return '';
		}

		$candidatos = [];

		if (strpos($arquivoPdf, '://') !== false) {
			$arquivoPdfPath = (string) parse_url($arquivoPdf, PHP_URL_PATH);
			if ($arquivoPdfPath !== '') {
				$candidatos[] = ROOT . str_replace(DIR_BASE, '', $arquivoPdfPath);
			}
		}

		$candidatos[] = ROOT_UPLOADS_CONTRACTS . ltrim($arquivoPdf, '/\\');
		$candidatos[] = ROOT . ltrim($arquivoPdf, '/\\');

		foreach ($candidatos as $candidato) {
			if ($candidato !== '' && is_file($candidato)) {
				return $candidato;
			}
		}

		return '';
	}
}

if (!function_exists('buildContractPlanPresentation')) {
	function buildContractPlanPresentation(array $dadosContrato, $qPlano = null): array {
		$planoContratado = trim((string) ($dadosContrato['plano_contratado'] ?? ''));
		$valorMensal = trim((string) ($dadosContrato['valor_mensal'] ?? ''));
		$empreendimentos = trim((string) ($dadosContrato['empreendimentos_cadastrados'] ?? ''));
		$destaques = trim((string) ($dadosContrato['destaques_contratados'] ?? ''));
		$condicaoComercial = '';
		$isPromocional = false;
		$periodoGratuito = '';

		if (is_object($qPlano)) {
			if ($planoContratado === '' && !empty($qPlano->titulo)) {
				$planoContratado = trim((string) $qPlano->titulo);
			}

			$isPromocional = (int) ($qPlano->gratuito ?? 0) === 1;
			$periodoGratuito = (int) ($qPlano->periodo_gratuito ?? 0) > 0
				? (string) (int) $qPlano->periodo_gratuito
				: '';
		} elseif (is_array($qPlano)) {
			if ($planoContratado === '' && !empty($qPlano['titulo'])) {
				$planoContratado = trim((string) $qPlano['titulo']);
			}

			$isPromocional = (int) ($qPlano['gratuito'] ?? 0) === 1;
			$periodoGratuito = (int) ($qPlano['periodo_gratuito'] ?? 0) > 0
				? (string) (int) $qPlano['periodo_gratuito']
				: '';
		}

		if ($isPromocional) {
			$condicaoComercial = 'Condição Comercial: Promocional';
			if ($periodoGratuito !== '') {
				$condicaoComercial .= ' - ' . $periodoGratuito . ((int) $periodoGratuito === 1 ? ' Mês' : ' Meses');
			}
			$valorMensal = 'Bonificado durante o período promocional';
		}

		$planoContratadoTexto = $planoContratado;
		if ($planoContratadoTexto === '') {
			$planoContratadoTexto = '-';
		}
		if ($condicaoComercial !== '') {
			$planoContratadoTexto .= ' ( ' . $condicaoComercial . ' )';
		}

		if ($empreendimentos === '') {
			$empreendimentos = '0';
		}

		if ($destaques === '' || $destaques === '-') {
			$destaques = '0';
		}

		if ($planoContratado === '') {
			$planoContratado = '-';
		}

		if ($valorMensal === '') {
			$valorMensal = '0,00';
		}

		$valorMensalTexto = $valorMensal;
		if ($isPromocional) {
			$valorMensalTexto = $valorMensal;
		} else {
			$valorMensalTexto = 'R$ ' . $valorMensal;
		}

		return [
			'plano_contratado' => $planoContratado,
			'plano_contratado_texto' => $planoContratadoTexto,
			'condicao_comercial' => $condicaoComercial,
			'valor_mensal' => $valorMensal,
			'valor_mensal_texto' => $valorMensalTexto,
			'empreendimentos_cadastrados' => $empreendimentos,
			'destaques_contratados' => $destaques,
			'is_promocional' => $isPromocional,
			'periodo_gratuito' => $periodoGratuito,
		];
	}
}

if (!function_exists('buildContractAcceptancePageHtml')) {
	function buildContractAcceptancePageHtml(array $dadosAceite): string {
		$logoUrl = (string) ($dadosAceite['logo_url'] ?? (IMG . 'logo-direto-na-planta-full.svg'));
		$nomeResponsavel = trim((string) ($dadosAceite['nome_responsavel'] ?? ''));
		if ($nomeResponsavel === '') {
			$nomeResponsavel = '-';
		}

		$nomeFantasia = trim((string) ($dadosAceite['nome_fantasia'] ?? ''));
		if ($nomeFantasia !== '') {
			$nomeFantasia = function_exists('mb_strtoupper') ? mb_strtoupper($nomeFantasia, 'UTF-8') : strtoupper($nomeFantasia);
		}

		$assinadoEm = trim((string) ($dadosAceite['assinado_em'] ?? ''));
		$ipAceite = trim((string) ($dadosAceite['ip_aceite'] ?? ''));
		$cadastroUsuario = trim((string) ($dadosAceite['cadastro_usuario'] ?? ''));
		if ($cadastroUsuario === '') {
			$cadastroUsuario = '-';
		}
		$cadastroIp = trim((string) ($dadosAceite['cadastro_ip'] ?? ''));
		if ($cadastroIp === '') {
			$cadastroIp = '-';
		}
		$dataCriacao = trim((string) ($dadosAceite['data_criacao'] ?? ''));
		$nomeConstrutora = trim((string) ($dadosAceite['nome_construtora'] ?? ''));
		if ($nomeConstrutora === '') {
			$nomeConstrutora = $nomeFantasia !== '' ? $nomeFantasia : '-';
		}

		$dataCriacaoFormatada = $dataCriacao !== '' ? data($dataCriacao, 'd/m/Y H:i') : '-';
		$assinadoEmFormatado = $assinadoEm !== '' ? data($assinadoEm, 'd/m/Y H:i') : '-';

		$aprovacaoUsuario = trim((string) ($dadosAceite['aprovacao_usuario'] ?? ''));
		$aprovacaoIp      = trim((string) ($dadosAceite['aprovacao_ip']      ?? ''));
		$aprovadoEm       = trim((string) ($dadosAceite['aprovado_em']        ?? ''));
		$aprovadoEmFormatado = $aprovadoEm !== '' ? data($aprovadoEm, 'd/m/Y H:i') : '';

		$historicoEventos = [
			[
				'titulo' 	=> 'Cadastro do contrato',
				'subtitulo' => 'Realizado por <strong>' . e($cadastroUsuario) . '</strong>',
				'data' 		=> $dataCriacaoFormatada . ' • IP: ' . $cadastroIp,
			],
		];

		if ($aprovadoEmFormatado !== '') {
			$historicoEventos[] = [
				'titulo'    => 'Aprovação Gerencial',
				'subtitulo' => 'Aprovado por <strong>' . e($aprovacaoUsuario !== '' ? $aprovacaoUsuario : '-') . '</strong>',
				'data'      => $aprovadoEmFormatado . ($aprovacaoIp !== '' ? ' • IP: ' . e($aprovacaoIp) : ''),
				'cor'       => '#ff2c50',
			];
		}

		$historicoEventos[] = [
			'titulo' 	=> 'Aceite eletrônico',
			'subtitulo' => 'Aceito por <strong>' . e($nomeResponsavel) . '</strong>',
			'data' 		=> $assinadoEmFormatado . ' • IP: ' . e($ipAceite !== '' ? $ipAceite : '-'),
		];

		$historicoHtml = '';
		foreach ($historicoEventos as $evento) {
			$corEvento = isset($evento['cor']) ? (string) $evento['cor'] : '#ff2c50';
			$historicoHtml .= '
				<tr>
					<td width="24" valign="top" style="padding-top: 6px; padding-right: 10px;">
						<div style="width: 10px; height: 10px; background-color: ' . $corEvento . '; border-radius: 50%; margin-top: 4px; margin-left: 4px;"></div>
					</td>
					<td valign="top" style="padding-bottom: 16px;">
						<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
							<tr>
								<td style="font-size: 12px; font-weight: bold; color: ' . $corEvento . '; text-transform: uppercase; letter-spacing: .04em; padding: 0 0 6px 0; line-height: 1.7;">' . e((string) $evento['titulo']) . '</td>
							</tr>
							<tr>
								<td style="font-size: 11px; color: #555; padding: 0 0 6px 0; line-height: 1.8;">' . (string) $evento['subtitulo'] . '</td>
							</tr>
							<tr>
								<td style="font-size: 10px; color: #9a9a9a; line-height: 1.65;">' . e((string) $evento['data']) . '</td>
							</tr>
						</table>
					</td>
				</tr>';
		}

		return '
<pagebreak />
<table width="100%" cellpadding="0" cellspacing="0" style="font-family: Arial, Helvetica, sans-serif; color: #222; border-top: 4px solid #ff2c50; margin-top: 6px; padding-top: 22px;">
	<tr>
		<td align="center" style="padding-bottom: 64px;">
			<img src="' . e($logoUrl) . '" alt="Direto na Planta" style="height: 44px; width: auto; display: block; margin: 0 auto 30px;">
			<div style="font-size: 12px; letter-spacing: .22em; text-transform: uppercase; color: #6d6d6d; margin-bottom: 8px;">Registro de aceite digital</div>
		</td>
	</tr>
	<tr>
		<td style="padding: 12px 0 14px;">
			<table width="100%" cellpadding="0" cellspacing="0" style="border-left: 4px solid #ff2c50; padding-left: 38px; margin-left: 0;">
				<tr>
					<td style="font-size: 11px; text-transform: uppercase; font-weight: bold; color: #ff2c50; padding-bottom: 6px; padding-left: 16px; letter-spacing: .02em;">Documento aceito por</td>
				</tr>
				<tr>
					<td style="font-size: 16px; line-height: 1.25; font-weight: bold; text-transform: uppercase; letter-spacing: .02em; padding-left: 16px;">' . e($nomeResponsavel) . '</td>
				</tr>
				' . ($nomeConstrutora !== '' ? '<tr><td style="font-size: 11px; color: #777; padding-top: 10px; padding-left: 16px;">' . e($nomeConstrutora) . '</td></tr>' : '') . '
			</table>
		</td>
	</tr>
	<tr>
		<td style="padding: 28px 0 10px; font-size: 14px; font-weight: bold; text-transform: uppercase; letter-spacing: .02em;">Histórico de eventos</td>
	</tr>
	<tr>
		<td style="padding-top: 6px;">
			<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: separate; border-spacing: 0 24px; margin-left: 0;">
				' . $historicoHtml . '
			</table>
		</td>
	</tr>
	<tr>
		<td style="padding-top: 28px; border-top: 1px solid #ece7e4; text-align: center; font-size: 10px; color: #9b9b9b;">Documento auditável gerado pelo sistema Direto na Planta.</td>
	</tr>
</table>';
	}
}

if (!function_exists('buildContractPdfHtml')) {
	function buildContractPdfHtml(array $dadosContrato, string $conteudoContrato, string $logoUrl, string $emissao, string $horaEmissao, string $paginaFinalHtml = ''): string {
		$nomeContratante = trim((string) ($dadosContrato['razao_social'] ?? ''));
		$nomeFantasia = trim((string) ($dadosContrato['nome_fantasia'] ?? ''));
		if ($nomeFantasia !== '') {
			$nomeFantasia = function_exists('mb_strtoupper') ? mb_strtoupper($nomeFantasia, 'UTF-8') : strtoupper($nomeFantasia);
		}

		$responsavel = trim((string) ($dadosContrato['nome_responsavel'] ?? ''));
		$cargo = trim((string) ($dadosContrato['cargo'] ?? ''));
		$cnpj = trim((string) ($dadosContrato['cnpj'] ?? ''));
		$cidade = trim((string) ($dadosContrato['cidade'] ?? ''));
		$uf = trim((string) ($dadosContrato['uf'] ?? ''));
		$endereco = trim((string) ($dadosContrato['endereco'] ?? ''));
		$numero = trim((string) ($dadosContrato['numero'] ?? ''));
		$complemento = trim((string) ($dadosContrato['complemento'] ?? ''));
		$bairro = trim((string) ($dadosContrato['bairro'] ?? ''));
		$cep = trim((string) ($dadosContrato['cep'] ?? ''));
		$email = trim((string) ($dadosContrato['email'] ?? ''));
		$telefone = trim((string) ($dadosContrato['telefone_comercial'] ?? ''));
		$celular = trim((string) ($dadosContrato['celular'] ?? ''));
		$planoContratado = trim((string) ($dadosContrato['plano_contratado'] ?? ''));
		$condicaoComercial = trim((string) ($dadosContrato['condicao_comercial'] ?? ''));
		$valorMensal = trim((string) ($dadosContrato['valor_mensal'] ?? ''));
		$empreendimentos = trim((string) ($dadosContrato['empreendimentos_cadastrados'] ?? ''));
		$destaques = trim((string) ($dadosContrato['destaques_contratados'] ?? ''));
		$destaquesBonificados = max(0, (int) ($dadosContrato['destaques_bonificados'] ?? ($dadosContrato['qtd_anuncios_destaques_bonus'] ?? 0)));
		$empreendimentosAdicionais = max(0, (int) ($dadosContrato['empreendimentos_adicionais'] ?? ($dadosContrato['qtd_empreendimentos_adicionais'] ?? 0)));
		$valorPlanoBaseRaw = $dadosContrato['valor_plano_base'] ?? 0;
		$valorTotalDestaquesRaw = $dadosContrato['valor_total_destaques'] ?? 0;
		$valorTotalEmpreendimentosAdicionaisRaw = $dadosContrato['valor_total_empreendimentos_adicionais'] ?? 0;
		$dataVencimento = trim((string) ($dadosContrato['data_vencimento'] ?? ''));
		$isPromocional = (bool) ($dadosContrato['is_promocional'] ?? false);

		$toFloat = static function ($value): float {
			if (is_numeric($value)) {
				return (float) $value;
			}

			$texto = trim((string) $value);
			if ($texto === '') {
				return 0.0;
			}

			$texto = str_replace('.', '', $texto);
			$texto = str_replace(',', '.', $texto);

			return is_numeric($texto) ? (float) $texto : 0.0;
		};

		$formatCurrency = static function ($value) use ($toFloat): string {
			return number_format($toFloat($value), 2, ',', '.');
		};

		$valorPlanoBase = $formatCurrency($valorPlanoBaseRaw);
		$valorTotalDestaques = $formatCurrency($valorTotalDestaquesRaw);
		$valorTotalEmpreendimentosAdicionais = $formatCurrency($valorTotalEmpreendimentosAdicionaisRaw);

		$destaquesTexto = e($destaques !== '' ? $destaques : '0');
		if ($destaquesBonificados > 0) {
			$destaquesTexto .= ' ( ' . e((string) $destaquesBonificados) . ' bonificadas )';
		}

		$localizacao = trim($cidade . ($uf !== '' ? ' - ' . $uf : ''));
		$enderecoCompleto = trim($endereco . ($numero !== '' ? ', ' . $numero : '') . ($complemento !== '' ? ' - ' . $complemento : ''));
		$bairroCep = trim($bairro . ($cep !== '' ? ' - CEP ' . $cep : ''));

		$html = '<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<style>
body { font-family: Arial, Helvetica, sans-serif; color: #222; margin: 0; padding: 0; font-size: 11px; }
p { margin: 0; padding: 0; }
table { border-collapse: collapse; }
.content { font-size: 12px; line-height: 1.6; }
.content table { width: 100%; border-collapse: collapse; }
.content table td, .content table th { border: 1px solid #ddd; padding: 8px; vertical-align: top; }
</style>
</head>
<body>
<table width="100%" cellpadding="0" cellspacing="0" style="border-bottom: 2px solid #e8dfdb; margin-bottom: 14px;">
	<tr>
		<td width="65%" style="padding-bottom: 10px; vertical-align: middle;"><img src="' . e($logoUrl) . '" alt="Direto na Planta" style="height: 46px; width: auto; display: block;"></td>
		<td width="35%" style="padding-bottom: 10px; vertical-align: middle; text-align: right; font-size: 10px; color: #70757f; line-height: 1.5;"><strong style="color: #222;">Emissão:</strong> ' . e($emissao) . ' às ' . e($horaEmissao) . '</td>
	</tr>
</table>

<table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 20px; table-layout: fixed;">
	<tr>
		<td width="49%" valign="top" style="border: 1px solid #c8cdd6; border-left: 4px solid #b8bfc8; background-color: #f7f7f7; padding: 14px 14px 14px 12px; vertical-align: top;">
			<table width="100%" cellpadding="0" cellspacing="0">
				<tr><td style="font-size: 10px; color: #70757f; text-transform: uppercase; font-weight: bold; letter-spacing: .04em; padding-bottom: 10px;">Contratante</td></tr>
				<tr><td style="font-size: 13px; font-weight: bold; text-transform: uppercase; padding-bottom: 3px;">' . e($nomeContratante) . '</td></tr>
				' . ($cnpj !== '' ? '<tr><td style="font-size: 10px; color: #70757f; padding-bottom: 14px;">CNPJ: ' . e($cnpj) . '</td></tr>' : '<tr><td style="padding-bottom: 14px;"></td></tr>') . '
				<tr><td style="font-size: 10px; font-weight: bold; color: #70757f; text-transform: uppercase; padding-bottom: 4px; padding-top: 2px;">Responsável</td></tr>
				<tr><td style="font-size: 11px; font-weight: bold; padding-bottom: 3px;">' . e($responsavel !== '' ? $responsavel : '-') . '</td></tr>
				<tr><td style="font-size: 10px; color: #70757f; padding-bottom: 14px;">' . e($cargo) . '</td></tr>
				<tr><td style="font-size: 10px; font-weight: bold; color: #70757f; text-transform: uppercase; padding-bottom: 4px; padding-top: 2px;">Localização</td></tr>
				<tr><td style="font-size: 11px; font-weight: bold; padding-bottom: 3px;">' . e($localizacao !== '' ? $localizacao : '-') . '</td></tr>
				' . ($enderecoCompleto !== '' ? '<tr><td style="font-size: 10px; color: #70757f; padding-bottom: 2px;">' . e($enderecoCompleto) . '</td></tr>' : '') . '
				' . ($bairroCep !== '' ? '<tr><td style="font-size: 10px; color: #70757f; padding-bottom: 14px;">' . e($bairroCep) . '</td></tr>' : '<tr><td style="padding-bottom: 14px;"></td></tr>') . '
				<tr><td style="font-size: 10px; font-weight: bold; color: #70757f; text-transform: uppercase; padding-bottom: 4px; padding-top: 2px;">Contato</td></tr>
				<tr><td style="font-size: 10px; font-weight: bold; word-break: break-word; padding-bottom: 3px;">E-mail: ' . e($email !== '' ? $email : '-') . '</td></tr>
				<tr><td style="font-size: 11px; font-weight: bold; padding-bottom: 3px;">Telefone: ' . e($telefone !== '' ? $telefone : '-') . '</td></tr>
				' . ($celular !== '' ? '<tr><td style="font-size: 11px; font-weight: bold;">Celular: ' . e($celular) . '</td></tr>' : '') . '
			</table>
		</td>
		<td width="2%"></td>
		<td width="49%" valign="top" style="border: 1px solid #f0c8d0; border-left: 4px solid #ff2c50; background-color: #fff5f7; padding: 14px 14px 14px 12px; vertical-align: top;">
			<table width="100%" cellpadding="0" cellspacing="0">
				<tr><td style="font-size: 10px; color: #70757f; text-transform: uppercase; font-weight: bold; letter-spacing: .04em; padding-bottom: 10px;">Contratada</td></tr>
				<tr><td style="font-size: 12px; font-weight: bold; text-transform: uppercase; padding-bottom: 3px;">QUAX LTDA.</td></tr>
				<tr><td style="font-size: 10px; color: #70757f; padding-bottom: 14px;">CNPJ 13.314.895/0001-80</td></tr>
				<tr><td style="font-size: 10px; font-weight: bold; color: #70757f; text-transform: uppercase; padding-bottom: 4px;">Sede</td></tr>
				<tr><td style="font-size: 11px; font-weight: bold; padding-bottom: 14px;">Itajaí / SC</td></tr>
				<tr><td style="font-size: 10px; font-weight: bold; color: #70757f; text-transform: uppercase; padding-bottom: 4px;">Telefone</td></tr>
				<tr><td style="font-size: 11px; font-weight: bold; padding-bottom: 14px;">(47) 3349-6639</td></tr>
				<tr><td style="font-size: 10px; font-weight: bold; color: #70757f; text-transform: uppercase; padding-bottom: 4px;">Endereço</td></tr>
				<tr><td style="font-size: 11px; font-weight: bold; padding-bottom: 3px;">Av. Sete de Setembro, 1439 - Sala 107</td></tr>
				<tr><td style="font-size: 10px; color: #70757f; padding-bottom: 14px;">Fazenda - CEP 88310-205</td></tr>
				<tr><td style="font-size: 10px; font-weight: bold; color: #70757f; text-transform: uppercase; padding-bottom: 4px;">Website</td></tr>
				<tr><td style="font-size: 11px; font-weight: bold;">www.diretonaplanta.com.br</td></tr>
			</table>
		</td>
	</tr>
</table>

<table width="100%" cellpadding="0" cellspacing="0" style="border: 1px solid #e2d2d6; border-collapse: collapse; margin-bottom: 20px; table-layout: fixed;">
	<tr>
		<td width="66%" valign="top" style="padding: 14px; border-right: 1px solid #e2d2d6;">
			<table width="100%" cellpadding="0" cellspacing="0">
				<tr><td style="font-size: 10px; color: #6f6a67; text-transform: uppercase; letter-spacing: .04em; padding-bottom: 8px;">Plano contratado</td></tr>
				<tr><td style="font-size: 12px; font-weight: bold; padding-bottom: 10px;">' . e($planoContratado !== '' ? $planoContratado : '-') . '</td></tr>
				' . ($condicaoComercial !== '' ? '<tr><td style="font-size: 10px; color: #ff2c50; font-weight: bold; padding-bottom: 6px;">' . e($condicaoComercial) . '</td></tr>' : '') . '
				<tr><td style="font-size: 10px; color: #70757f; line-height: 1.7;">Plano base: <strong>R$ ' . e($valorPlanoBase) . '</strong></td></tr>
				<tr><td style="font-size: 10px; color: #70757f; line-height: 1.7;">Empreendimentos cadastrados: <strong>' . e($empreendimentos !== '' ? $empreendimentos : '0') . '</strong></td></tr>
				' . ($empreendimentosAdicionais > 0 ? '<tr><td style="font-size: 10px; color: #70757f; line-height: 1.7;">Empreendimentos adicionais: <strong>' . e((string) $empreendimentosAdicionais) . '</strong> - <strong>R$ ' . e($valorTotalEmpreendimentosAdicionais) . '</strong></td></tr>' : '') . '
				<tr><td style="font-size: 10px; color: #70757f; line-height: 1.7;">Plantas destaques contratadas: <strong>' . $destaquesTexto . '</strong> - <strong>R$ ' . e($valorTotalDestaques) . '</strong></td></tr>
			</table>
		</td>
		<td width="34%" valign="top" style="padding: 14px; text-align: right;">
			<table width="100%" cellpadding="0" cellspacing="0">
				<tr><td style="font-size: 10px; color: #6f6a67; text-transform: uppercase; letter-spacing: .04em; padding-bottom: 6px; text-align: right;">Valor total mensal</td></tr>
				<tr><td style="font-size: ' . ($condicaoComercial !== '' ? '15px' : '18px') . '; color: #ff2c50; font-weight: bold; padding-bottom: 8px; text-align: right;">' . ($condicaoComercial !== '' ? e($valorMensal) : 'R$ ' . e($valorMensal !== '' ? $valorMensal : '0,00')) . '</td></tr>
				' . (!$isPromocional ? '<tr><td style="font-size: 10px; color: #6f6a67; text-align: right;">Vencimento: ' . e($dataVencimento !== '' ? $dataVencimento : '-') . '</td></tr>' : '') . '
			</table>
		</td>
	</tr>
</table>
' . (!$isPromocional ? '
<table width="100%" cellpadding="0" cellspacing="0" style="border: 1px solid #f0d6dc; border-collapse: collapse; background-color: #fff7f8; margin-bottom: 20px;">
	<tr><td style="padding: 14px 14px; border: 1px solid #f0d6dc;"><table width="100%" cellpadding="0" cellspacing="0"><tr><td style="font-size: 11px; color: #ff2c50; font-weight: bold; text-transform: uppercase; padding-bottom: 8px;">Informações de pagamento</td></tr><tr><td style="font-size: 10px;">Vencimento da primeira parcela: <strong>' . e($dataVencimento !== '' ? $dataVencimento : '-') . '</strong></td></tr></table></td></tr>
</table>' : '') . '

<table width="100%" cellpadding="0" cellspacing="0" style="border-top: 1px solid #e8dfdb; margin-bottom: 16px;">
	<tr><td style="padding-top: 8px; font-size: 10px; color: #8d817d; text-align: center;">Documento gerado em ' . e($emissao) . ' às ' . e($horaEmissao) . '.</td></tr>
</table>

<pagebreak />

<div class="content">' . $conteudoContrato . '</div>';

		if (trim($paginaFinalHtml) !== '') {
			$html .= $paginaFinalHtml;
		}

		$html .= '</body></html>';

		return $html;
	}
}

if (!function_exists('saveContractPdfFile')) {
	function saveContractPdfFile(array $dadosContrato, string $conteudoContrato, string $arquivoFisico, string $logoUrl, string $emissao, string $horaEmissao, string $paginaFinalHtml = ''): bool {
		require_once __DIR__ . '/../../vendor/autoload.php';

		if (!is_dir(TEMP . 'mpdf')) {
			@mkdir(TEMP . 'mpdf', 0777, true);
		}

		$mpdf = new \Mpdf\Mpdf([
			'mode' => 'utf-8',
			'format' => [216, 297],
			'orientation' => 'P',
			'tempDir' => TEMP . 'mpdf',
			'margin_left' => 13,
			'margin_right' => 13,
			'margin_top' => 12,
			'margin_bottom' => 12,
			'default_font' => 'Arial',
		]);

		$html = buildContractPdfHtml($dadosContrato, $conteudoContrato, $logoUrl, $emissao, $horaEmissao, $paginaFinalHtml);
		$mpdf->SetDisplayMode('fullpage');
		$mpdf->WriteHTML($html);
		$mpdf->Output($arquivoFisico, 'F');

		return is_file($arquivoFisico) && filesize($arquivoFisico) > 0;
	}
}