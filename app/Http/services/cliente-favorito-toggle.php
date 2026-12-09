<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require __DIR__ . '/../../config.php';
require APP_CLASS . 'Class.loginUsuario.php';
require_once APP . 'Helpers/template_helpers.php';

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
$csrfSession = (string) ($_SESSION['csrf_cliente_favorito'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida.']);
}

$clienteLogin = new LoginUsuario();

if (!$clienteLogin->usuarioLogado()) {
    respondJson(401, ['status' => '0', 'require_login' => '1', 'message' => 'É necessário fazer login.']);
}

$idUsuario = (int) ($_SESSION[$clienteLogin->prefixoChaves . 'id'] ?? 0);
$idImovel = (int) ($_POST['id_imovel'] ?? 0);

if ($idUsuario <= 0 || $idImovel <= 0) {
    respondJson(422, ['status' => '0', 'message' => 'Dados inválidos.']);
}

$idImovelValido = (int) $db->get_var("SELECT id FROM {$tables['IMOVEIS']} WHERE id = '{$idImovel}' LIMIT 1");
if ($idImovelValido <= 0) {
    respondJson(404, ['status' => '0', 'message' => 'Imóvel não encontrado.']);
}

$exists = (int) $db->get_var("SELECT id FROM {$tables['USUARIOS_PORTAL_FAVORITOS']} WHERE id_usuario = '{$idUsuario}' AND id_imovel = '{$idImovel}' LIMIT 1");

if ($exists > 0) {
    $db->query("DELETE FROM {$tables['USUARIOS_PORTAL_FAVORITOS']} WHERE id = '{$exists}' LIMIT 1");

    $totalFavoritos = get_cliente_favoritos_total($idUsuario);

    respondJson(200, [
        'status'    => '1',
        'favorited' => 0,
        'total_favoritos' => $totalFavoritos,
        'message'   => 'Imóvel removido dos favoritos.'
    ]);
}

$db->hide_errors();
$insertOk = $db->query("INSERT INTO {$tables['USUARIOS_PORTAL_FAVORITOS']} (id_usuario, id_imovel) VALUES ('{$idUsuario}', '{$idImovel}')");
$db->show_errors();

if ($insertOk === false) {
    respondJson(500, [
        'status'    => '0',
        'favorited' => 0,
        'message'   => 'Não foi possível adicionar aos favoritos agora.'
    ]);
}

respondJson(200, [
    'status'    => '1',
    'favorited' => 1,
    'total_favoritos' => get_cliente_favoritos_total($idUsuario),
    'message'   => 'Imóvel adicionado aos favoritos.'
]);

