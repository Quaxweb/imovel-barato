<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode([
        'success' => false,
        'error' => 'Método não permitido',
    ]);
    exit;
}

$idConta = (int) ($_GET['id_conta'] ?? 0);
if ($idConta <= 0) {
    echo json_encode([
        'success' => false,
        'error' => 'ID do corretor não fornecido',
    ]);
    exit;
}

$qConstrutoras = $db->get_results("
    SELECT id, nome
    FROM {$tables['CORRETORES_CONSTRUTORAS']}
    WHERE id_conta = '{$idConta}'
      AND status = 1
    ORDER BY nome ASC, id ASC
") ?: [];

$construtoras = [];
foreach ($qConstrutoras as $construtora) {
    $construtoras[] = [
        'id' => (int) $construtora->id,
        'nome' => (string) $construtora->nome,
    ];
}

echo json_encode([
    'success' => true,
    'data' => $construtoras,
]);
