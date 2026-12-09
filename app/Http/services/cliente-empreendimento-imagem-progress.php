<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require __DIR__ . '/../../config.php';

// Sem sessão — apenas leitura de arquivo por chave.
// Isso evita o bloqueio de sessão (session lock) que ocorreria
// se o script de upload estivesse com a sessão travada durante o processamento.

function respondJson(int $statusCode, array $payload): void {
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    respondJson(405, ['processed' => 0, 'total' => 0, 'done' => false]);
}

$uploadKey = trim((string) ($_GET['key'] ?? ''));
if ($uploadKey === '' || strlen($uploadKey) < 10) {
    respondJson(200, ['processed' => 0, 'total' => 0, 'done' => false]);
}

// Sanitiza o nome do arquivo (apenas caracteres seguros)
$uploadKey = preg_replace('/[^a-zA-Z0-9_-]/', '', $uploadKey);
if ($uploadKey === '') {
    respondJson(200, ['processed' => 0, 'total' => 0, 'done' => false]);
}

$progressFile = APP_LOGS . 'upload_progress_' . $uploadKey . '.json';

// Limpa cache de stat para garantir leitura fresca (evita dados stale)
clearstatcache(true, $progressFile);

if (!file_exists($progressFile)) {
    respondJson(200, ['processed' => 0, 'total' => 0, 'done' => false]);
}

$raw = file_get_contents($progressFile);
if ($raw === false) {
    respondJson(200, ['processed' => 0, 'total' => 0, 'done' => false]);
}

$data = @json_decode($raw, true);

if (!is_array($data)) {
    respondJson(200, ['processed' => 0, 'total' => 0, 'done' => false]);
}

$processed = max(0, (int) ($data['processed'] ?? 0));
$total     = max(1, (int) ($data['total'] ?? 0));
$done      = !empty($data['done']);

respondJson(200, [
    'processed' => $processed,
    'total'     => $total,
    'done'      => $done,
]);
