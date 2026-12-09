<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require __DIR__ . '/../../config.php';
require APP_CLASS . 'Class.loginUsuario.php';
require APP_CONTROLLERS . 'PerfilClienteController.php';

use App\Controllers\PerfilClienteController;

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

// Verificar autenticação
$clienteLogin = new LoginUsuario();
if (!$clienteLogin->usuarioLogado()) {
    respondJson(401, ['status' => '0', 'message' => 'Você não está autenticado.']);
}

// Valores da sessão (id do usuário portal)
$prefix     = $clienteLogin->prefixoChaves;
$idUsuario  = (int) ($_SESSION[$prefix . 'id'] ?? 0);
$emailAtual = trim((string) ($_SESSION[$prefix . 'email'] ?? ''));

if ($idUsuario <= 0) {
    respondJson(401, ['status' => '0', 'message' => 'Dados de sessão inválidos.']);
}

// Validar CSRF
$csrfToken   = trim((string) ($_POST['csrf_token'] ?? ''));
$csrfSession = (string) ($_SESSION['csrf_cliente_perfil'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida. Atualize a página e tente novamente.']);
}

// Delegar ao controller
$resultado = PerfilClienteController::updateProfile($idUsuario, $emailAtual, $_POST);

if ($resultado['status'] !== '1') {
    respondJson(422, $resultado);
}

// Atualizar sessão com dados confirmados salvos
$_SESSION[$prefix . 'nome']    = $resultado['data']['nome'];

respondJson(200, $resultado);
