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
$csrfSession = (string) ($_SESSION['csrf_cliente_contato'] ?? '');
$action      = trim((string) ($_POST['action'] ?? 'delete'));

$avaliacaoNota = trim((string) ($_POST['avaliacao_nota'] ?? ''));
$avaliacaoComentario = trim((string) ($_POST['avaliacao_comentario'] ?? ''));

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida.']);
}

$clienteLogin = new LoginUsuario();
if (!$clienteLogin->usuarioLogado()) {
    respondJson(401, ['status' => '0', 'require_login' => '1', 'message' => 'É necessário fazer login.']);
}

$idUsuario = (int) ($_SESSION[$clienteLogin->prefixoChaves . 'id'] ?? 0);
$idContato = (int) ($_POST['id_contato'] ?? 0);

if ($idUsuario <= 0 || $idContato <= 0) {
    respondJson(422, ['status' => '0', 'message' => 'Dados inválidos.']);
}

$idContatoValido = (int) $db->get_var("SELECT id FROM {$tables['USUARIOS_PORTAL_CONTATADOS']} WHERE id = '{$idContato}' AND id_usuario = '{$idUsuario}' LIMIT 1");
if ($idContatoValido <= 0) {
    respondJson(404, ['status' => '0', 'message' => 'Contato não encontrado.']);
}

if ($action === 'resolved') {
    $allowedNotas = ['ruim', 'bom', 'otimo'];
    $notaFinal = in_array(mb_strtolower($avaliacaoNota), $allowedNotas, true)
        ? mb_strtolower($avaliacaoNota)
        : '';

    $setParts = ["respondido = 1"];

    if ($notaFinal !== '') {
        $notaDb = $db->sanitize($notaFinal);
        $comentarioDb = $db->sanitize($avaliacaoComentario);

        $setParts[] = "avaliacao_nota = '{$notaDb}'";
        $setParts[] = "avaliacao_comentario = '{$comentarioDb}'";
        $setParts[] = "avaliacao_data = NOW()";
    }

    $setSql = implode(', ', $setParts);
    $db->query("UPDATE {$tables['USUARIOS_PORTAL_CONTATADOS']} SET {$setSql} WHERE id = '{$idContatoValido}' LIMIT 1");
    $message = 'Contato marcado como respondido.';
} else {
    $db->query("DELETE FROM {$tables['USUARIOS_PORTAL_CONTATADOS']} WHERE id = '{$idContatoValido}' LIMIT 1");
    $message = 'Contato removido da lista.';
}

respondJson(200, [
    'status'    => '1',
    'deleted'   => $idContatoValido,
    'action'    => $action,
    'message'   => $message,
]);
