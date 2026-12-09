<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require __DIR__ . '/../../config.php';
require APP_CLASS . 'Class.loginUsuario.php';
require_once APP_MODELS . 'BaseModel.php';
require APP_MODELS . 'Imovel.php';

use App\Models\Imovel;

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

$clienteLogin = new LoginUsuario();
if (!$clienteLogin->usuarioLogado()) {
    respondJson(401, ['status' => '0', 'message' => 'Você não está autenticado.']);
}

$prefix = $clienteLogin->prefixoChaves;
$idUsuario = (int) ($_SESSION[$prefix . 'id'] ?? 0);

if ($idUsuario <= 0) {
    respondJson(401, ['status' => '0', 'message' => 'Dados de sessão inválidos.']);
}

$csrfToken   = trim((string) ($_POST['csrf_token'] ?? ''));
$csrfSession = (string) ($_SESSION['csrf_anuncio'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida. Atualize a página e tente novamente.']);
}

$search = trim(strip_tags((string) ($_POST['search'] ?? '')));
$quickFilter = trim((string) ($_POST['quick_filter'] ?? ''));
$sort  = trim((string) ($_POST['sort'] ?? 'default'));

$qAnuncios = Imovel::getAnuncianteDashboardLista($idUsuario, [
    'search' => $search,
    'quick_filter' => $quickFilter,
    'sort' => $sort,
]);

$anunciosSummary = Imovel::getAnuncianteDashboardResumo($idUsuario);
$showCreateButton = (int) ($anunciosSummary['total'] ?? 0) <= 0;
$emptyMessage = $showCreateButton
    ? 'Você ainda não possui anúncios cadastrados.'
    : 'Nenhum anúncio encontrado com os filtros informados.';
$csrfAnuncio = $csrfSession;

ob_start();
require VIEWS . 'dashboard/includes/meus-anuncios-list.php';
$html = ob_get_clean();

respondJson(200, [
    'status' => '1',
    'html' => $html,
    'total_filtrados' => count($qAnuncios ?? []),
    'summary' => $anunciosSummary,
]);