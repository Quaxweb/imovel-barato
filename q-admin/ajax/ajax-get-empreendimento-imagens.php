<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
	echo json_encode(['success' => false, 'data' => []]);
	exit;
}

$idEmpreendimento = (int) ($_REQUEST['id_empreendimento'] ?? 0);
if ($idEmpreendimento <= 0) {
	echo json_encode(['success' => true, 'data' => []]);
	exit;
}

$qImagens = $db->get_results("
	SELECT id, arquivo, legenda
	FROM {$tables['EMPREENDIMENTOS_IMG']}
	WHERE id_galeria = '{$idEmpreendimento}'
	  AND ativo = 1
	ORDER BY ordem ASC, id ASC
") ?: [];

echo json_encode([
	'success' => true,
	'data' => $qImagens,
]);
