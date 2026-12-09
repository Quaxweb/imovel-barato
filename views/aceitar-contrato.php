<?php
$q = $q ?? (object) [];
$qConstrutora = $qConstrutora ?? (object) [];
$qPlano = $qPlano ?? (object) [];

$nomeContratante = trim((string) ($q->razao_social ?? ''));
if ($nomeContratante === '') {
	$nomeContratante = trim((string) ($q->construtora_razao_social ?? ($qConstrutora->razao_social ?? '')));
}

$nomeFantasia = trim((string) ($q->nome_fantasia ?? ($qConstrutora->nome_fantasia ?? '')));
if ($nomeFantasia !== '') {
	$nomeFantasia = function_exists('mb_strtoupper') ? mb_strtoupper($nomeFantasia, 'UTF-8') : strtoupper($nomeFantasia);
}

$responsavel= trim((string) ($q->nome_responsavel ?? ($qConstrutora->nome_responsavel ?? '')));
$cargo 		= trim((string) ($q->cargo ?? ($qConstrutora->cargo ?? '')));
$cnpj 		= trim((string) ($q->cnpj ?? ($qConstrutora->cnpj ?? '')));
$cidade 	= trim((string) ($q->cidade ?? ($q->cidade_nome ?? ($qConstrutora->cidade_nome ?? ''))));
$uf 		= trim((string) ($q->uf ?? ($qConstrutora->uf ?? '')));
$endereco 	= trim((string) ($q->endereco ?? ($qConstrutora->endereco ?? '')));
$numero 	= trim((string) ($q->numero ?? ($qConstrutora->numero ?? '')));
$complemento= trim((string) ($q->complemento ?? ($qConstrutora->complemento ?? '')));
$bairro 	= trim((string) ($q->bairro ?? ($qConstrutora->bairro ?? '')));
$cep 		= trim((string) ($q->cep ?? ($qConstrutora->cep ?? '')));
$email 		= trim((string) ($q->email ?? ($qConstrutora->email ?? '')));
$telefone 	= trim((string) ($q->telefone_comercial ?? ($qConstrutora->telefone_comercial ?? '')));
$celular 	= trim((string) ($q->celular ?? ($qConstrutora->celular ?? '')));
$planoContratado = trim((string) ($q->plano_contratado ?? ''));
$valorMensal	 = trim((string) ($q->valor_mensal ?? ''));
$empreendimentos = trim((string) ($q->empreendimentos_cadastrados ?? ''));
$destaques 		 = trim((string) ($q->destaques_contratados ?? ''));
$dataVencimento  = trim((string) ($q->data_vencimento ?? ''));

$localizacao 		= trim($cidade . ($uf !== '' ? ' - ' . $uf : ''));
$enderecoCompleto 	= trim($endereco . ($numero !== '' ? ', ' . $numero : '') . ($complemento !== '' ? ' - ' . $complemento : ''));
$bairroCep 			= trim($bairro . ($cep !== '' ? ' - CEP ' . $cep : ''));

$planoDisplay = buildContractPlanPresentation([
	'plano_contratado' 			  => $planoContratado,
	'valor_mensal' 				  => $valorMensal,
	'empreendimentos_cadastrados' => $empreendimentos,
	'destaques_contratados' 	  => $destaques,
], $qPlano);

$planoContratado 	= (string) ($planoDisplay['plano_contratado'] ?? $planoContratado);
$condicaoComercial 	= (string) ($planoDisplay['condicao_comercial'] ?? '');
$valorMensal 		= (string) ($planoDisplay['valor_mensal'] ?? $valorMensal);
$empreendimentos 	= (string) ($planoDisplay['empreendimentos_cadastrados'] ?? $empreendimentos);
$destaques 			= (string) ($planoDisplay['destaques_contratados'] ?? $destaques);

$destaquesBonificados = max(0, (int) ($q->qtd_anuncios_destaques_bonus ?? 0));
$empreendimentosAdicionais = max(0, (int) ($q->qtd_empreendimentos_adicionais ?? 0));

$valorPlanoBase = (float) ($q->valor_plano_base ?? 0);
if ($valorPlanoBase <= 0 && !empty($qPlano)) {
	$valorPromocional 	= (float) ($qPlano->valor_promocional ?? 0);
	$valorPlanoBase 	= $valorPromocional > 0 ? $valorPromocional : (float) ($qPlano->valor ?? 0);
}

$valorTotalDestaques = (float) ($q->valor_total_destaques ?? 0);
$valorTotalEmpreendimentosAdicionais = (float) ($q->valor_total_empreendimentos_adicionais ?? 0);

$destaquesTexto = (string) ($destaques !== '' ? $destaques : '0');
if ($destaquesBonificados > 0) {
	$destaquesTexto .= ' ( ' . $destaquesBonificados . ' bonificadas )';
}

$tituloPagina 	= $tituloPagina ?? 'Aceitar Contrato';
$logoUrl 		= $logoUrl ?? (IMG . 'logo-direto-na-planta-full.svg');
$emissao 		= $emissao ?? data(date('Y-m-d H:i:s'), 'd/m/Y');
$horaEmissao 	= $horaEmissao ?? data(date('Y-m-d H:i:s'), 'H:i');
$assinaturaConfirmada = !empty($assinaturaConfirmada);
$contratoAssinado = !empty($q->assinado);
$ipUsuario 		  = trim((string) ($ipUsuario ?? ''));
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<title><?= e($tituloPagina); ?></title>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="icon" type="image/x-icon" href="<?= e(IMG . 'favicon/favicon.ico'); ?>">
	<link rel="icon" type="image/png" sizes="32x32" href="<?= e(IMG . 'favicon/favicon-32x32.png'); ?>">
	<link rel="apple-touch-icon" sizes="180x180" href="<?= e(IMG . 'favicon/apple-icon-180x180.png'); ?>">

	<link rel="stylesheet" href="assets/css/bulma-0.9.3-light.min.css" type="text/css" />
	<style>
		:root {
			color-scheme: light;
			--red: #ff2c50;
			--text: #222;
			--muted: #70757f;
			--line: #e8dfdb;
			--soft: #f7f7f7;
			--soft-right: #fff5f7;
		}
		* {
			box-sizing: border-box;
		}
		html, body {
			margin: 0;
			padding: 0;
			color: var(--text);
			font-family: Arial, Helvetica, sans-serif;
		}
		body {
			padding: 40px 18px;
		}
        p{
            margin: 0;
        }
		.print-shell {
			max-width: 1120px;
			margin: 0 auto;
		}
		.print-topbar {
			display: flex;
			justify-content: space-between;
			align-items: flex-start;
			gap: 24px;
			padding: 4px 0 18px;
			border-bottom: 1px solid var(--line);
		}
		.print-topbar-actions {
			display: flex;
			align-items: center;
			gap: 10px;
			flex-wrap: wrap;
			justify-content: flex-end;
		}
		.action-btn {
			display: inline-flex;
			align-items: center;
			gap: 8px;
			padding: 10px 14px;
			border-radius: 999px;
			font-size: 13px;
			font-weight: 700;
			text-decoration: none;
			border: 1px solid transparent;
			transition: transform .15s ease, box-shadow .15s ease, opacity .15s ease;
		}
		.action-btn:hover {
			transform: translateY(-1px);
		}
		.action-btn.primary {
			background: var(--red);
			color: #fff;
			box-shadow: 0 8px 18px rgba(255, 44, 80, .18);
		}
		.action-btn.primary:hover {
			opacity: .92;
		}
		.print-logo {
			display: flex;
			align-items: center;
			gap: 12px;
		}
		.print-logo img {
			height: 80px;
			width: auto;
			display: block;
		}
		.print-emissao {
			font-size: 13px;
			color: var(--muted);
			text-align: right;
			line-height: 1.5;
		}
		.cover {
			padding-top: 22px;
		}
		.cover-grid {
			width: 100%;
			table-layout: fixed;
			margin-bottom: 22px;
		}
		.cover-grid td {
			vertical-align: top;
		}
		.cover-card {
			min-height: 320px;
			padding: 16px 16px 14px;
			border: 1px solid var(--line);
			background: #fff;
			border-radius: 10px;
			box-shadow: 0 1px 0 rgba(0, 0, 0, .02);
		}
		.cover-card.is-left {
			border-left: 5px solid #b8bfc8;
			background: var(--soft);
		}
		.cover-card.is-right {
			border-left: 5px solid var(--red);
			background: var(--soft-right);
		}
		.card-title {
			margin: 0 0 14px;
			font-size: 13px;
			letter-spacing: .02em;
			text-transform: uppercase;
			color: var(--muted);
		}
		.big-name {
			margin: 0 0 4px;
			font-size: 18px;
			line-height: 1.2;
			font-weight: 700;
            text-transform: uppercase;
		}
		.subline {
			margin: 0;
			font-size: 13px;
			line-height: 1.55;
			color: var(--muted);
		}
		.section-label {
			display: block;
			margin: 14px 0 4px;
			font-size: 12px;
			font-weight: 700;
			color: var(--muted);
		}
		.section-value {
			font-size: 13px;
			font-weight: 700;
			line-height: 1.4;
		}
		.row-inline {
			display: grid;
			grid-template-columns: 1fr 1fr;
			gap: 12px 22px;
			margin-top: 14px;
		}
		.row-inline .section-label {
			margin-top: 0;
		}
		.plan-band,
		.plan-card {
			display: grid;
			grid-template-columns: 1.6fr 1fr;
			gap: 18px;
			padding: 16px 18px;
			margin-bottom: 16px;
			border: 1px solid #e2d2d6;
			background: #fff;
			border-radius: 10px;
			box-shadow: 0 1px 0 rgba(255, 44, 80, .04);
		}
		.plan-band-title {
			margin: 0 0 6px;
			font-size: 12px;
			text-transform: uppercase;
			letter-spacing: .02em;
			color: #6f6a67;
		}
		.plan-band-value {
			font-size: 14px;
			font-weight: 700;
			line-height: 1.4;
		}
		.plan-band-item {
			margin-top: 4px;
			font-size: 13px;
			font-weight: 700;
			line-height: 1.6;
			color: var(--muted);
		}
		.plan-price-title {
			margin: 0;
			font-size: 12px;
			letter-spacing: .02em;
			color: #6f6a67;
			text-align: right;
		}
		.plan-price-value {
			margin: 0;
			font-size: 18px;
			font-weight: 700;
			line-height: 1.4;
			text-align: right;
			color: var(--red);
		}
		.payment-box {
			border: 1px solid #f0d6dc;
			background: #fff7f8;
			padding: 14px 16px;
			margin-bottom: 20px;
			border-radius: 10px;
		}
		.payment-box h3 {
			margin: 0 0 10px;
			font-size: 13px;
			letter-spacing: .02em;
			text-transform: uppercase;
			color: var(--red);
		}
		.payment-box p {
			margin: 0;
			font-size: 12px;
			line-height: 1.5;
		}


		.signature-box {
			position: fixed;
			right: 15px;
			bottom: 18px;
			width: 380px;
			border: 1px solid #ccc;
			border-radius: 20px;
			background: linear-gradient(180deg, #ffffff 0%, #f7fbff 100%);
			padding: 24px;
			margin: 0;
			box-shadow: 0 14px 32px rgba(0,0,0, .3);
			z-index: 20;
		}
		.signature-head {
			display: flex;
			align-items: center;
			gap: 12px;
			margin-bottom: 10px;
		}
		.signature-icon {
			width: 42px;
			height: 42px;
			border-radius: 14px;
			background: #f0d6dc;
			color: var(--red);
			display: inline-flex;
			align-items: center;
			justify-content: center;
			flex: 0 0 42px;
		}
		.signature-icon svg {
			width: 20px;
			height: 20px;
			display: block;
		}
		.signature-title {
			min-width: 0;
		}
		.signature-box h3 {
			margin: 0;
			font-size: 15px;
			font-weight: 700;
			letter-spacing: .02em;
			text-transform: uppercase;
			color: var(--red);
		}
		.signature-box .signature-subtitle {
			margin-top: 2px;
			font-size: 11px;
			line-height: 1.35;
			color: var(--muted);
		}
		.signature-box p {
			margin: 0 0 5px;
			font-size: 12px;
			line-height: 1.45;
		}
		.signature-box .status {
			display: inline-block;
			margin: 2px 0 8px;
			padding: 5px 9px;
			border-radius: 999px;
			font-size: 12px;
			font-weight: 700;
		}
		.signature-box .status.is-success {
			background: #e7f7ec;
			color: #1f7a3b;
            border: 1px solid #85c097;
		}
		.signature-ip {
			margin-top: 8px;
			font-size: 11px;
			color: var(--muted);
		}
		.signature-actions {
			display: flex;
			gap: 10px;
			flex-direction: column;
			align-items: stretch;
			margin-top: 12px;
		}
		.signature-submit {
			border: 0;
			background: var(--red);
			color: #fff;
			padding: 22px 16px;
			border-radius: 999px;
			font-weight: 700;
			font-size: 14px;
			cursor: pointer;
			width: 100%;
			position: relative;
			isolation: isolate;
			animation: pulse-accept 1.8s ease-in-out infinite;
			box-shadow: 0 0 0 0 rgba(255, 44, 80, .45);
			transition: opacity .15s ease, box-shadow .15s ease;
		}
		.signature-submit:hover {
			opacity: .9;
			color: #FFF;
		}
		.signature-submit:focus-visible {
			outline: 3px solid rgba(255, 44, 80, .25);
			outline-offset: 3px;
		}
		.signature-submit:hover,
		.signature-submit:focus-visible {
			animation-play-state: paused;
		}
		@keyframes pulse-accept {
			0% {
				box-shadow: 0 0 0 0 rgba(255, 44, 80, .42);
			}
			70% {
				box-shadow: 0 0 0 14px rgba(255, 44, 80, 0);
			}
			100% {
				box-shadow: 0 0 0 0 rgba(255, 44, 80, 0);
			}
		}
		.signature-note {
			font-size: 10px;
			color: var(--muted);
			max-width: none;
		}


		.page-break {
			height: 0;
			margin: 0;
			padding: 0;
		}
		.footer-note {
			padding-top: 12px;
			border-top: 1px solid var(--line);
			text-align: center;
			font-size: 11px;
			color: #8d817d;
		}


		.contract-content {
			font-size: 15px;
			line-height: 1.7;
			margin-top: 70px;
			padding-top: 40px;
			padding-bottom: 300px;
			border-top: 1px solid var(--line);
		}

        .contract-content h1,
		.contract-content h2{
            font-size: 18px;
        }

		.contract-content h1,
		.contract-content h2,
		.contract-content h3,
		.contract-content h4 {
			line-height: 1.25;
		}
		.contract-content table {
			width: 100%;
			border-collapse: collapse;
		}
		.contract-content table td,
		.contract-content table th {
			border: 1px solid #ddd;
			padding: 8px;
			vertical-align: top;
		}

        
		@media print {
			body {
				padding: 0;
			}
			.print-logo img {
				height: 52px;
			}
			.big-name {
				font-size: 14px;
				line-height: 1.2;
			}
			.print-topbar-actions .action-btn.primary {
				display: none !important;
			}
			.print-shell {
				max-width: none;
			}
			.print-header {
				margin-bottom: 16px;
			}
			.page-break {
				page-break-after: always;
				break-after: page;
				display: block;
				height: 0;
				margin: 0;
				padding: 0;
			}
            .contract-content h1,
            .contract-content h2{
                font-size: 13px;
            }

            .contract-content {
                margin-top: 0px;
                padding-top: 20px;
				padding-bottom: 220px;
				font-size: 12px;
            }
			.signature-box {
				left: 12px;
				right: 12px;
				bottom: 12px;
				width: auto;
				padding: 12px 14px;
				border-radius: 16px;
			}
			.signature-actions {
				flex-direction: column;
				align-items: stretch;
			}
			.signature-submit {
				width: 100%;
			}
			.signature-note {
				max-width: none;
			}
		}

		@media (max-width: 720px) {
			body {
				padding-bottom: 220px;
			}
		}

		@media (prefers-reduced-motion: reduce) {
			.signature-submit {
				animation: none;
			}
		}

		@media (max-width: 900px) {
			.plan-band,
			.row-inline {
				grid-template-columns: 1fr;
			}
			.plan-price-title,
			.plan-price-value {
				text-align: left;
			}
		}

        ::-webkit-scrollbar{ width: 5px; }
        ::-webkit-scrollbar-track{ background: #e7e6e0; border-radius: 10px; }
        ::-webkit-scrollbar-thumb{ background: #c1bfba; border-radius: 10px; }
	</style>
</head>
<body>
	<div class="print-shell">
		<?php if (!empty($q->id)) : ?>
			<header class="print-topbar">
				<div class="print-logo">
					<img src="<?= e($logoUrl); ?>" alt="Direto na Planta">
				</div>
				<div class="print-emissao">
					<div><strong>Emissão:</strong> <?= e($emissao); ?></div>
				</div>
			</header>

			<section class="cover">
				<table class="cover-grid" cellpadding="0" cellspacing="0">
					<tr>
						<td width="50%" style="padding-right: 9px;">
							<div class="cover-card is-left">
								<p class="card-title"><strong>Contratante</strong></p>
								<h2 class="big-name"><?= e($nomeContratante); ?></h2>

								<p class="subline"><?= e($cnpj !== '' ? $cnpj : ''); ?></p>

								<span class="section-label">Responsável</span>
								<div class="section-value"><?= e($responsavel !== '' ? $responsavel : '-'); ?></div>
								<p class="subline"><?= e($cargo !== '' ? $cargo : ''); ?></p>

								<span class="section-label">Localização</span>
								<div class="section-value"><?= e($localizacao !== '' ? $localizacao : '-'); ?></div>
								<p class="subline"><?= e($enderecoCompleto !== '' ? $enderecoCompleto : '-'); ?></p>
								<p class="subline"><?= e($bairroCep !== '' ? $bairroCep : ''); ?></p>

								<span class="section-label">Contato</span>
								<div class="row-inline">
									<div>
										<span class="section-label">E-mail</span>
										<div class="section-value" style="font-size:14px; font-weight:700; word-break: break-word;"><?= e($email !== '' ? $email : '-'); ?></div>
									</div>
									<div>
										<span class="section-label">Telefone</span>
										<div class="section-value" style="font-size:14px; font-weight:700;"><?= e($telefone !== '' ? $telefone : '-'); ?></div>
									</div>
								</div>
								<?php if ($celular !== '') : ?>
									<span class="section-label">Celular</span>
									<div class="section-value" style="font-size:14px;"><?= e($celular); ?></div>
								<?php endif; ?>
							</div>
						</td>
						<td width="50%" style="padding-left: 9px;">
							<div class="cover-card is-right">
								<p class="card-title"><strong>Contratada</strong></p>
								<h2 class="big-name">QUAX LTDA.</h2>
								<p class="subline">CNPJ 13.314.895/0001-80</p>

								<div class="row-inline">
									<div>
										<span class="section-label">Sede</span>
										<div class="section-value">Itajaí / SC</div>
									</div>
									<div>
										<span class="section-label">Telefone</span>
										<div class="section-value" style="font-size:13px;">(47) 3349-6639</div>
									</div>
								</div>

								<span class="section-label">Endereço</span>
								<div class="section-value" style="font-size:13px; line-height:1.45;">Av. Sete de Setembro, 1439 - Sala 107</div>
								<div class="subline" style="font-size:13px; line-height:1.45;">Fazenda - CEP 88310-205</div>

								<span class="section-label">Website</span>
								<div class="section-value" style="font-size:13px; word-break: break-word;">www.diretonaplanta.com.br</div>
							</div>
						</td>
					</tr>
				</table>

				<div class="plan-band">
					<div>
						<p class="plan-band-title">Plano contratado</p>
						<div class="plan-band-value"><?= e($planoContratado !== '' ? $planoContratado : '-'); ?></div>
							<?php if ($condicaoComercial !== '') : ?>
								<div class="plan-band-value" style="margin-top: 4px; font-size: 13px; font-weight: 700; color: var(--red);"><?= e($condicaoComercial); ?></div>
							<?php endif; ?>
							<div class="plan-band-item">Valor do plano: R$ <?= moeda($valorPlanoBase, 2); ?></div>
							<div class="plan-band-item">Empreendimentos cadastrados: <?= e($empreendimentos !== '' ? $empreendimentos : '0'); ?></div>
							<?php if ($empreendimentosAdicionais > 0) : ?>
								<div class="plan-band-item">Empreendimentos adicionais: <?= (int) $empreendimentosAdicionais; ?> - R$ <?= moeda($valorTotalEmpreendimentosAdicionais, 2); ?></div>
							<?php endif; ?>
							<div class="plan-band-item">Plantas destaques contratadas: <?= e($destaquesTexto); ?> - R$ <?= moeda($valorTotalDestaques, 2); ?></div>
					</div>
					<div>
						<p class="plan-price-title">VALOR TOTAL MENSAL</p>
							<p class="plan-price-value"><?= $planoDisplay['is_promocional'] ? e($valorMensal) : 'R$ ' . e($valorMensal !== '' ? $valorMensal : '0,00'); ?></p>
						<p class="plan-price-title" style="margin-top: 4px;"><?php if (!$planoDisplay['is_promocional']) : ?>Vencimento da primeira parcela: <?= e($dataVencimento !== '' ? $dataVencimento : '-'); ?><?php endif; ?></p>
					</div>
				</div>

<?php if (!$planoDisplay['is_promocional']) : ?>
			<div class="payment-box">
				<h3>Informações de pagamento</h3>
				<p>Vencimento da primeira parcela: <?= e($dataVencimento !== '' ? $dataVencimento : '-'); ?></p>
			</div>
			<?php endif; ?>

				<div class="footer-note">
					Documento gerado em <?= e($emissao); ?> às <?= e($horaEmissao); ?>.
				</div>

			</section>

			<div class="signature-box">
				<div class="signature-head">
					<div class="signature-icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path d="M7 4h7l5 5v11a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
							<path d="M14 4v5h5" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
							<path d="M9 14l2 2 4-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
						</svg>
					</div>
					<div class="signature-title">
						<h3>Aceitar Contrato</h3>
						<div class="signature-subtitle">Confirme a leitura e aceite o documento com segurança.</div>
					</div>
				</div>
				<?php if ($assinaturaConfirmada || $contratoAssinado) : ?>
					<p>O contrato já foi aceito e está registrado no sistema.</p>
					<br>
					<div class="status is-success">Aceito<?= !empty($q->assinado_em) ? ' em ' . e(data($q->assinado_em)) : ''; ?></div>
					<p class="signature-ip"><strong>Aceite Por:</strong> <?= e($responsavel !== '' ? $responsavel : '-'); ?></p>
					
					<?php if (!empty($q->assinatura_ip)) : ?>
						<p class="signature-ip"><strong>IP de aceite:</strong> <?= e($q->assinatura_ip); ?></p>
					<?php endif; ?>

				<?php else : ?>
					<p>Ao aceitar, você confirma que leu e concorda com os termos apresentados neste contrato.</p>
					<br>
					<p class="signature-ip"><strong>Aceite Por:</strong> <?= e($responsavel !== '' ? $responsavel : '-'); ?></p>
					
					<?php if ($ipUsuario !== '') : ?>
						<p class="signature-ip"><strong>Seu IP:</strong> <?= e($ipUsuario); ?></p>
					<?php endif; ?>

					<form id="contract-accept-form" method="post" action="<?= e(HTTP . '/aceitar-contrato?id=' . rawurlencode((string) $idAssinatura) . '&token=' . rawurlencode((string) $tokenAssinatura)); ?>">
						<input type="hidden" name="acao" value="aceitar">
						<div class="signature-actions">
							<button type="submit" class="button signature-submit">ACEITAR CONTRATO</button>
							<div class="signature-note">O aceite é vinculado ao link seguro do contrato e registrado com data, hora e IP de acesso.</div>
						</div>
					</form>
				<?php endif; ?>
			</div>

			<div class="contract-content">
				<?= $q->conteudo; ?>

				<br>
				<hr>
				<br>

				<?php if (!$assinaturaConfirmada || !$contratoAssinado) : ?>

				<form id="contract-accept-form" method="post" action="<?= e(HTTP . '/aceitar-contrato?id=' . rawurlencode((string) $idAssinatura) . '&token=' . rawurlencode((string) $tokenAssinatura)); ?>">
					<input type="hidden" name="acao" value="aceitar">
					<div class="signature-actions">
						<button type="submit" class="button signature-submit">ACEITAR CONTRATO</button>
					</div>
				</form>

				<?php endif; ?>
			</div>

			


		<?php else : ?>
			<div class="contract-content">
				<p>Contrato não encontrado.</p>
			</div>
		<?php endif; ?>
	</div>

	<script>
	document.addEventListener('DOMContentLoaded', function () {
		var buttons = document.querySelectorAll('.signature-submit');
		if (!buttons.length) {
			return;
		}

		buttons.forEach(function (button) {
			button.addEventListener('click', function () {
				buttons.forEach(function (item) {
					item.classList.add('is-loading');
				});
			}, { passive: true });
		});
	});
	</script>
</body>
</html>