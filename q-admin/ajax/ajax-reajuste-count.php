<?php

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['error' => true, 'message' => 'Método inválido.']);
    exit;
}

$indice = trim(strip_tags((string) ($_GET['indice'] ?? '')));

if (!in_array($indice, ['INCC', 'CUB', 'IPCA'], true)) {
    echo json_encode(['error' => true, 'message' => 'Índice inválido.']);
    exit;
}

$indice = $db->escape($indice);

$total = (int) $db->get_var("
    SELECT COUNT(*)
    FROM {$tables['IMOVEIS']} i
    INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
    WHERE i.status = 1
      AND i.preco > 0
      AND i.reajuste_mensal = '{$indice}'
");

echo json_encode([
    'error'  => false,
    'total'  => $total,
    'indice' => $indice,
]);
