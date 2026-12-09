<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require __DIR__ . '/../../config.php';
require APP_CLASS . 'Class.loginUsuario.php';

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

$csrfToken   = trim((string) ($_POST['csrf_token'] ?? ''));
$csrfSession = (string) ($_SESSION['csrf_cliente_alerta'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida.']);
}

$clienteLogin = new LoginUsuario();

if (!$clienteLogin->usuarioLogado()) {
    respondJson(401, ['status' => '0', 'require_login' => '1', 'message' => 'É necessário fazer login.']);
}

$idUsuario = (int) ($_SESSION[$clienteLogin->prefixoChaves . 'id'] ?? 0);
$idAlerta  = (int) ($_POST['id_alerta'] ?? 0);

if ($idUsuario <= 0 || $idAlerta <= 0) {
    respondJson(422, ['status' => '0', 'message' => 'Dados inválidos.']);
}

$idAlertaValido = (int) $db->get_var("SELECT id FROM {$tables['USUARIOS_PORTAL_ALERTAS']} WHERE id = '{$idAlerta}' AND id_usuario = '{$idUsuario}' LIMIT 1");

if ($idAlertaValido <= 0) {
    respondJson(404, ['status' => '0', 'message' => 'Alerta não encontrado.']);
}

$db->query("DELETE FROM {$tables['USUARIOS_PORTAL_ALERTAS']} WHERE id = '{$idAlertaValido}' LIMIT 1");

respondJson(200, [
    'status'   => '1',
    'deleted'  => $idAlertaValido,
    'message'  => 'Alerta excluído com sucesso.'
]);

