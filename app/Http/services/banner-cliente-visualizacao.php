<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require __DIR__ . '/../../config.php';
require_once APP_MODELS . 'BannerPublicidade.php';

use App\Models\BannerPublicidade;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function respondJson(int $statusCode, array $payload): void {
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondJson(405, ['status' => '0', 'message' => 'Método inválido.']);
}

$csrfToken = trim((string) ($_POST['csrf_token'] ?? ''));
$csrfSession = (string) ($_SESSION['csrf_banner_cliente'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida. Atualize a página e tente novamente.']);
}

$id = (int) ($_POST['id_banner'] ?? 0);

if ($id <= 0) {
    respondJson(422, ['status' => '0', 'message' => 'Banner inválido.']);
}

$posicoesPublicidadeSql = "'" . implode("','", array_map(function($posicao) {
    return BannerPublicidade::escape($posicao);
}, array_keys(BannerPublicidade::getPosicoes()))) . "'";
$hoje = BannerPublicidade::escape(date('Y-m-d'));

$banner = BannerPublicidade::getRow("SELECT id FROM " . BannerPublicidade::getTable() . " WHERE id = {$id} AND status = 1 AND posicao IN ({$posicoesPublicidadeSql}) AND (data IS NULL OR data = '0000-00-00' OR data <= '{$hoje}') AND (data_saida IS NULL OR data_saida = '0000-00-00' OR data_saida >= '{$hoje}') LIMIT 1");

if (!$banner) {
    respondJson(404, ['status' => '0', 'message' => 'Banner não encontrado.']);
}

if (!BannerPublicidade::registrarVisualizacao($id)) {
    respondJson(500, ['status' => '0', 'message' => 'Não foi possível registrar a visualização.']);
}

respondJson(200, [
    'status' => '1',
    'message' => 'Visualização registrada com sucesso.',
    'data' => [
        'id_banner' => $id,
    ],
]);