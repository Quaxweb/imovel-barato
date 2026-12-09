<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	echo json_encode(['error' => true, 'message' => 'Método inválido.']);
	exit;
}

$tipoContratante = strtolower(trim((string) ($_POST['tipo_contratante'] ?? 'construtora')));
$tipoContratante = $tipoContratante === 'corretor' ? 'corretor' : 'construtora';
$idConstrutora = (int) ($_POST['id_construtora'] ?? 0);
$idConta = (int) ($_POST['id_conta'] ?? 0);

if (($tipoContratante === 'construtora' && $idConstrutora <= 0) || ($tipoContratante === 'corretor' && $idConta <= 0)) {
	echo json_encode(['error' => true, 'message' => $tipoContratante === 'corretor' ? 'Conta Corretor inválida.' : 'Construtora inválida.']);
	exit;
}

// Transação para garantir atomicidade na geração do contrato standalone
$db->query('START TRANSACTION');

$resultadoGeracao = gerarContratoConstrutora($idConstrutora, [
	'modo' => 'manual',
	'tipo_contratante' => $tipoContratante,
	'id_conta' => $idConta,
	'descricao_historico' => 'Novo contrato gerado a partir do modelo ativo.',
	'usuario_nome' => trim((string) ($userClass->getAutor() ?? '')),
	'usuario_id' => (int) ($idUser ?? 0) ?: null,
]);

if (empty($resultadoGeracao['status'])) {
	$db->query('ROLLBACK');
	echo json_encode([
		'error' => true,
		'message' => (string) ($resultadoGeracao['message'] ?? 'Não foi possível gerar o contrato.'),
	]);
	exit;
}

$db->query('COMMIT');

echo json_encode([
	'error' => false,
	'message' => (string) ($resultadoGeracao['message'] ?? 'Contrato gerado com sucesso!'),
	'id' => (int) ($resultadoGeracao['id_contrato'] ?? 0),
	'redirect' => $tipoContratante === 'corretor'
		? HTTP_GESTOR . 'form/contratos.php?tipo=corretor&id_conta=' . $idConta . '&tab=1'
		: HTTP_GESTOR . 'form/construtoras.php?id=' . $idConstrutora . '&tab=6'
]);
