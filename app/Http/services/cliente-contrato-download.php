<?php

header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require __DIR__ . '/../../config.php';
require_once APP_CLASS . 'Class.loginUsuario.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
	session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
	http_response_code(405);
	exit('Método inválido.');
}

$loginCliente = new \LoginUsuario();
if (!$loginCliente->usuarioLogado()) {
	http_response_code(403);
	exit('Acesso negado.');
}

$encodedId = trim((string) ($_GET['id'] ?? ''));
$token = trim((string) ($_GET['token'] ?? ''));

if ($encodedId === '' || $token === '') {
	http_response_code(403);
	exit('Link inválido.');
}

$padded = strtr($encodedId, '-_', '+/');
$padding = strlen($padded) % 4;
if ($padding > 0) {
	$padded .= str_repeat('=', 4 - $padding);
}

$decodedId = base64_decode($padded, true);
if ($decodedId === false || !ctype_digit($decodedId)) {
	http_response_code(403);
	exit('Link inválido.');
}

$idContrato = (int) $decodedId;
$qContrato = $db->get_row("SELECT cc.id, cc.id_construtora, cc.id_conta, cc.tipo_contratante, cc.criado, cc.arquivo_pdf, cc.titulo, cn.razao_social, cn.nome_fantasia, ac.nome_fantasia AS conta_nome FROM {$tables['CONSTRUTORAS_CONTRATOS']} AS cc LEFT JOIN {$tables['CONSTRUTORAS']} AS cn ON cn.id = cc.id_construtora LEFT JOIN {$tables['ANUNCIANTE_CONTAS']} AS ac ON ac.id = cc.id_conta WHERE cc.id = '{$idContrato}' LIMIT 1");
if (!$qContrato || empty($qContrato->arquivo_pdf)) {
	http_response_code(404);
	exit('Arquivo não encontrado.');
}

$expectedToken = buildContractAccessToken((int) $qContrato->id, (string) ($qContrato->criado ?? ''));
if ($expectedToken === '' || !hash_equals($expectedToken, $token)) {
	http_response_code(403);
	exit('Token inválido.');
}

$idUsuarioLogado = (int) $loginCliente->getId();
$idConstrutoraUsuario = (int) $db->get_var("SELECT id_construtora FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_usuario = '{$idUsuarioLogado}' AND id_construtora IS NOT NULL LIMIT 1");
$idContaUsuario = (int) $db->get_var("SELECT acu.id_conta FROM {$tables['ANUNCIANTE_CONTAS_USUARIOS']} AS acu INNER JOIN {$tables['ANUNCIANTE_CONTAS']} AS ac ON ac.id = acu.id_conta WHERE acu.id_usuario = '{$idUsuarioLogado}' AND acu.status = 1 AND ac.status = 1 AND ac.tipo_conta = 'corretor' LIMIT 1");

$acessoPermitido = (string) ($qContrato->tipo_contratante ?? '') === 'corretor'
	? $idContaUsuario > 0 && $idContaUsuario === (int) $qContrato->id_conta
	: $idConstrutoraUsuario > 0 && $idConstrutoraUsuario === (int) $qContrato->id_construtora;

if (!$acessoPermitido) {
	http_response_code(403);
	exit('Acesso negado.');
}

$arquivoFisico = resolveContractPdfPhysicalPath((string) $qContrato->arquivo_pdf);
if ($arquivoFisico === '' || !is_file($arquivoFisico)) {
	http_response_code(404);
	exit('Arquivo não encontrado.');
}

$nomeArquivo = buildContractPdfFileName((string) ($qContrato->nome_fantasia ?? $qContrato->razao_social ?? $qContrato->conta_nome ?? 'Contrato'), (int) $qContrato->id, (string) ($qContrato->criado ?? ''));

header('Content-Type: application/pdf');
header('Content-Length: ' . filesize($arquivoFisico));
header('Content-Disposition: attachment; filename="' . str_replace('"', '', $nomeArquivo) . '"');
header('Content-Transfer-Encoding: binary');

readfile($arquivoFisico);
exit;