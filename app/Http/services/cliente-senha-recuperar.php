<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require __DIR__ . '/../../config.php';
require APP_MODELS . 'UsuarioPortal.php';
require APP . 'Mailers/Class/SenhaClienteMailer.php';

use App\Mailers\SenhaClienteMailer;
use App\Models\UsuarioPortal;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function respondJson(int $statusCode, array $payload): void {
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

function respondJsonWithNewCsrf(int $statusCode, array $payload): void {
    $_SESSION['csrf_cliente_recuperar'] = bin2hex(random_bytes(32));
    $payload['csrf_token'] = $_SESSION['csrf_cliente_recuperar'];
    respondJson($statusCode, $payload);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondJson(405, ['status' => '0', 'message' => 'Método inválido.']);
}

$csrfToken   = trim((string) ($_POST['csrf_token'] ?? ''));
$csrfSession = (string) ($_SESSION['csrf_cliente_recuperar'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJsonWithNewCsrf(403, ['status' => '0', 'message' => 'Sessão inválida. Tente novamente.']);
}

$email = strtolower(trim((string) ($_POST['email'] ?? '')));

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respondJsonWithNewCsrf(422, ['status' => '0', 'message' => 'Informe um e-mail válido.']);
}

if (strlen($email) > 190) {
    respondJsonWithNewCsrf(422, ['status' => '0', 'message' => 'E-mail inválido.']);
}

$cliente = UsuarioPortal::findByEmail($email);

if (!$cliente) {
    respondJsonWithNewCsrf(422, ['status' => '0', 'message' => 'E-mail não cadastrado.']);
}

if ((int) ($cliente->status ?? 0) === 1) {
    $token = build_password_reset_token((int) $cliente->id, (string) $cliente->email, 7200);

    if ($token !== '') {
        $resetUrl = route('redefinir-senha') . '?token=' . urlencode($token);
        $_SESSION['cliente_reset_context'] = [
            'cliente_id' => (int) $cliente->id,
            'email'      => (string) $cliente->email,
            'token_hash' => hash('sha256', $token),
            'expires_at' => time() + 7200,
        ];
        SenhaClienteMailer::sendResetPassword((string) $cliente->nome, (string) $cliente->email, $resetUrl);
    }
}

respondJsonWithNewCsrf(200, [
    'status'  => '1',
    'message' => 'Enviamos as instruções para seu e-mail. Verifique sua caixa de entrada e também a pasta de spam.',
]);