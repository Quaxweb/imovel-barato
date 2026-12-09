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
$csrfSession = (string) ($_SESSION['csrf_cliente_login'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida. Atualize a página e tente novamente.']);
}

$email   = trim((string) ($_POST['dp_email'] ?? ''));
$senha   = trim((string) ($_POST['dp_senha'] ?? ''));
$lembrar = true;

if (empty($email) || empty($senha)) {
    respondJson(422, ['status' => '0', 'message' => 'E-mail e senha são obrigatórios.']);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respondJson(422, ['status' => '0', 'message' => 'E-mail inválido.']);
}

if (strlen($email) > 190 || strlen($senha) > 255) {
    respondJson(422, ['status' => '0', 'message' => 'Dados de login inválidos.']);
}

$clienteLogin = new LoginUsuario();

if (!$clienteLogin->logaUsuario($email, $senha, $lembrar)) {
    respondJson(401, ['status' => '0', 'message' => 'Usuário ou senha inválidos.']);
}

$_SESSION['csrf_cliente_login'] = bin2hex(random_bytes(32));

respondJson(200, [
    'status'   => '1',
    'message'  => 'Bem-vindo(a)! Redirecionando...',
    'redirect' => route('dashboard-index')
]);