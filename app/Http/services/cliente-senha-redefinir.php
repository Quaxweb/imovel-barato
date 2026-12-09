<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require __DIR__ . '/../../config.php';
require APP_MODELS . 'UsuarioPortal.php';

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
    $_SESSION['csrf_cliente_redefinir'] = bin2hex(random_bytes(32));
    $payload['csrf_token'] = $_SESSION['csrf_cliente_redefinir'];
    respondJson($statusCode, $payload);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondJson(405, ['status' => '0', 'message' => 'Método inválido.']);
}

$csrfToken   = trim((string) ($_POST['csrf_token'] ?? ''));
$csrfSession = (string) ($_SESSION['csrf_cliente_redefinir'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJsonWithNewCsrf(403, ['status' => '0', 'message' => 'Sessão inválida. Tente novamente.']);
}

$resetTokenPosted = trim((string) ($_POST['reset_token'] ?? ''));
$resetTokenSession = trim((string) ($_SESSION['csrf_cliente_reset_token'] ?? ''));
$resetToken = $resetTokenPosted !== '' ? $resetTokenPosted : $resetTokenSession;
$resetContext = $_SESSION['cliente_reset_context'] ?? [];
$novaSenha      = trim((string) ($_POST['senha'] ?? ''));
$confirmarSenha = trim((string) ($_POST['confirmar_senha'] ?? ''));

if ($resetToken === '') {
    respondJsonWithNewCsrf(422, ['status' => '0', 'message' => 'Token de redefinição inválido.']);
}

if ($novaSenha === '' || $confirmarSenha === '') {
    respondJsonWithNewCsrf(422, ['status' => '0', 'message' => 'Preencha e confirme a nova senha.']);
}

if (strlen($novaSenha) <= 8) {
    respondJsonWithNewCsrf(422, ['status' => '0', 'message' => 'A nova senha deve ter mais de 8 caracteres.']);
}

if (strlen($novaSenha) > 255) {
    respondJsonWithNewCsrf(422, ['status' => '0', 'message' => 'A nova senha é muito longa.']);
}

if ($novaSenha !== $confirmarSenha) {
    respondJsonWithNewCsrf(422, ['status' => '0', 'message' => 'As senhas não conferem.']);
}

if (!validate_password_reset_token($resetToken)) {
    respondJsonWithNewCsrf(422, ['status' => '0', 'message' => 'O link de redefinição é inválido ou expirou.']);
}

$parsed = parse_password_reset_token($resetToken);
if ($parsed === false) {
    respondJsonWithNewCsrf(422, ['status' => '0', 'message' => 'O link de redefinição é inválido ou expirou.']);
}

$payload = $parsed['payload'] ?? [];
$clienteId = (int) ($payload['id'] ?? 0);
$clienteEmail = strtolower(trim((string) ($payload['email'] ?? '')));

$cliente = UsuarioPortal::findUsuarioById($clienteId);
if (!$cliente || strtolower(trim((string) $cliente->email)) !== $clienteEmail) {
    respondJsonWithNewCsrf(422, ['status' => '0', 'message' => 'O link de redefinição é inválido ou expirou.']);
}

$novaSenhaHash = password_hash($novaSenha, PASSWORD_DEFAULT);
if ($novaSenhaHash === false) {
    respondJsonWithNewCsrf(500, ['status' => '0', 'message' => 'Não foi possível processar a nova senha.']);
}

if (!UsuarioPortal::updateProfile((int) $cliente->id, ['senha' => $novaSenhaHash])) {
    respondJsonWithNewCsrf(500, ['status' => '0', 'message' => 'Não foi possível atualizar a senha.']);
}

$idConstrutora = (int) $db->get_var("SELECT id_construtora FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_usuario = '" . (int) $cliente->id . "' AND id_construtora IS NOT NULL LIMIT 1");
if ($idConstrutora > 0 && function_exists('registrar_historico_construtora')) {
    registrar_historico_construtora($idConstrutora, 'senha_definida', 'Senha definida', 'O anunciante definiu a senha de acesso após receber o link por e-mail.', [
        'id_usuario' => (int) $cliente->id,
        'email' => (string) $cliente->email,
    ]);
} else {
    $idConta = (int) $db->get_var("SELECT id_conta FROM {$tables['ANUNCIANTE_CONTAS_USUARIOS']} WHERE id_usuario = '" . (int) $cliente->id . "' AND status = 1 LIMIT 1");
    if ($idConta > 0 && function_exists('registrar_historico_corretor')) {
        registrar_historico_corretor($idConta, 'senha_definida', 'Senha definida', 'O corretor definiu a senha de acesso após receber o link por e-mail.', [
            'id_usuario' => (int) $cliente->id,
            'email' => (string) $cliente->email,
        ]);
    }
}

unset($_SESSION['csrf_cliente_reset_token']);
unset($_SESSION['cliente_reset_context']);

respondJsonWithNewCsrf(200, [
    'status'   => '1',
    'message'  => 'Senha redefinida com sucesso! Você já pode entrar com a nova senha.',
    'redirect' => route('entrar'),
]);