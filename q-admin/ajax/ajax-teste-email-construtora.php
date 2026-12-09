<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	echo json_encode(['status' => '0', 'message' => 'Método inválido. Use POST.']);
	exit;
}

// --- Parâmetros ---
$idConstrutora = (int) ($_POST['id_construtora'] ?? 0);
$emailDestino  = trim((string) ($_POST['email'] ?? ''));

if ($idConstrutora <= 0) {
	echo json_encode(['status' => '0', 'message' => 'ID da construtora inválido.']);
	exit;
}

if ($emailDestino === '' || !filter_var($emailDestino, FILTER_VALIDATE_EMAIL)) {
	echo json_encode(['status' => '0', 'message' => 'E-mail de destino inválido.']);
	exit;
}

// --- Busca dados da construtora ---
global $db, $tables;

$construtora = $db->get_row(
	$db->prepare(
		"SELECT id, razao_social, nome_fantasia, email, email_cobranca, email_propostas
		 FROM {$tables['CONSTRUTORAS']}
		 WHERE id = %d",
		[$idConstrutora]
	)
);

if (!$construtora) {
	echo json_encode(['status' => '0', 'message' => 'Construtora não encontrada.']);
	exit;
}

$nomeConstrutora = !empty($construtora->nome_fantasia)
	? $construtora->nome_fantasia
	: ($construtora->razao_social ?: 'Construtora');

// --- Monta e envia o e-mail de teste ---
$assunto = '🔧 Teste de envio - ' . TITLE_SHORT;

$mensagem = '
	<h2 style="color:' . PRIMARY_COLOR . ';">Teste de Envio de E-mail</h2>
	<p>Este é um e-mail de teste enviado a partir do painel administrativo do <strong>' . TITLE_SHORT . '</strong>.</p>
	<hr>
	<h4>Informações do teste:</h4>
	<table style="border-collapse:collapse; width:100%; max-width:500px;">
		<tr>
			<td style="padding:6px 10px; border:1px solid #ddd; font-weight:bold;">Construtora</td>
			<td style="padding:6px 10px; border:1px solid #ddd;">' . e($nomeConstrutora) . ' (ID: ' . $idConstrutora . ')</td>
		</tr>
		<tr>
			<td style="padding:6px 10px; border:1px solid #ddd; font-weight:bold;">E-mail de envio</td>
			<td style="padding:6px 10px; border:1px solid #ddd;">' . e($emailDestino) . '</td>
		</tr>
		<tr>
			<td style="padding:6px 10px; border:1px solid #ddd; font-weight:bold;">Data/Hora</td>
			<td style="padding:6px 10px; border:1px solid #ddd;">' . date('d/m/Y H:i:s') . '</td>
		</tr>
		<tr>
			<td style="padding:6px 10px; border:1px solid #ddd; font-weight:bold;">Servidor SMTP</td>
			<td style="padding:6px 10px; border:1px solid #ddd;">' . e(HOST_EMAIL) . ':' . PORT_EMAIL . '</td>
		</tr>
	</table>
	<hr>
	<p>Se você recebeu este e-mail, o sistema de envio está funcionando corretamente.</p>
	<p style="color:#999; font-size:12px;">Enviado automaticamente pelo painel administrativo em ' . date('d/m/Y H:i:s') . '.</p>
';

// Tenta enviar com debug=true para capturar erros detalhados
$debugInfo = [];

ob_start();
$enviado = SendMailCliente($emailDestino, $assunto, $mensagem, true);
$debugOutput = ob_get_clean();

$debugInfo['sendmail_return'] = $enviado ? 'true' : 'false';
$debugInfo['phpmailer_debug'] = $debugOutput;

if ($enviado) {
	$message = 'E-mail de teste enviado com sucesso para <strong>' . e($emailDestino) . '</strong>!';

	// Extrai info relevante do debug do PHPMailer
	$smtpInfo = '';
	if (preg_match('/CLIENT -> SERVER:.*?EHLO/i', $debugOutput)) {
		$smtpInfo = 'Conexão SMTP estabelecida com sucesso.';
	}

	// Tenta extrair últimas linhas do debug (úteis pra confirmar envio)
	$linhasDebug = array_filter(explode("\n", $debugOutput));
	$ultimasLinhas = array_slice($linhasDebug, -5);

	echo json_encode([
		'status'  => '1',
		'message' => $message,
		'debug'   => $debugInfo,
		'detalhes' => [
			'servidor'    => HOST_EMAIL . ':' . PORT_EMAIL,
			'usuario'     => USER_EMAIL,
			'email_envio' => $emailDestino,
			'construtora' => $nomeConstrutora,
			'data'        => date('d/m/Y H:i:s'),
			'resumo_smtp' => $smtpInfo ?: 'E-mail aceito pelo servidor (sem detalhes adicionais).',
			'ultimas_linhas' => $ultimasLinhas,
		],
	], JSON_UNESCAPED_UNICODE);
	exit;
}

// Tenta extrair motivo do erro do debug do PHPMailer
$motivoErro = 'O servidor SMTP rejeitou a conexão ou ocorreu um erro interno.';
$detalhesErro = [];

if (preg_match('/SMTP Error: (.+)/i', $debugOutput, $matches)) {
	$motivoErro = trim($matches[1]);
	$detalhesErro[] = 'Erro SMTP: ' . $motivoErro;
}
if (preg_match('/SERVER -> CLIENT:.*?([45]\d\d .+)/i', $debugOutput, $matches)) {
	$detalhesErro[] = 'Resposta do servidor: ' . trim($matches[1]);
}
if (stripos($debugOutput, 'Connection refused') !== false) {
	$detalhesErro[] = 'Conexão recusada — verifique se o host e a porta estão corretos.';
}
if (stripos($debugOutput, 'authenticate') !== false) {
	$detalhesErro[] = 'Falha de autenticação — usuário ou senha inválidos.';
}
if (stripos($debugOutput, 'timed out') !== false) {
	$detalhesErro[] = 'Tempo limite excedido — o servidor SMTP não respondeu.';
}

$linhasDebug = array_filter(explode("\n", $debugOutput));
$ultimasLinhas = array_slice($linhasDebug, -10);

echo json_encode([
	'status'  => '0',
	'message' => 'Falha ao enviar o e-mail de teste.',
	'erro'    => $motivoErro,
	'detalhes_erro' => $detalhesErro,
	'debug'   => $debugInfo,
	'detalhes' => [
		'servidor'    => HOST_EMAIL . ':' . PORT_EMAIL,
		'usuario'     => USER_EMAIL,
		'email_envio' => $emailDestino,
		'construtora' => $nomeConstrutora,
		'data'        => date('d/m/Y H:i:s'),
		'ultimas_linhas' => $ultimasLinhas,
	],
], JSON_UNESCAPED_UNICODE);
exit;
