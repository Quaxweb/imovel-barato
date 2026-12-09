<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require __DIR__ . '/../../config.php';
require APP_CLASS . 'Class.loginUsuario.php';
require_once APP_MODELS . 'BaseModel.php';
require APP_MODELS . 'ImovelMetrica.php';
require APP_MODELS . 'ImovelEvento.php';
require APP_MODELS . 'ImovelVisitado.php';

use App\Models\ImovelEvento;
use App\Models\ImovelMetrica;
use App\Models\ImovelVisitado;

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
$csrfSession = (string) ($_SESSION['csrf_imovel_evento'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida. Atualize a página e tente novamente.']);
}

$idImovel   = (int) ($_POST['id_imovel'] ?? 0);
$tipoEvento = trim(strip_tags((string) ($_POST['tipo_evento'] ?? '')));
$origem     = trim(strip_tags((string) ($_POST['origem'] ?? '')));
$dadosExtra = $_POST['dados_extra'] ?? null;

if ($idImovel <= 0) {
    respondJson(422, ['status' => '0', 'message' => 'Imóvel inválido.']);
}

$eventMap = [
    'card_exibido'      => 'cards_exibidos_total',
    'pagina_imovel'     => 'pagina_imovel_total',
    'exibicao'          => 'pagina_imovel_total',
    'clique'            => 'cliques_total',
    'envio_proposta'    => 'propostas_total',
    'envio_pergunta'    => 'perguntas_total',
    'envio_simulacao'   => 'simulacoes_total',
    'envio_whatsapp'    => 'leads_whatsapp_total',
];

if (!array_key_exists($tipoEvento, $eventMap)) {
    respondJson(422, ['status' => '0', 'message' => 'Tipo de evento inválido.']);
}

$clienteLogin = new LoginUsuario();
$idUsuario = null;

if ($clienteLogin->usuarioLogado()) {
    $prefix = $clienteLogin->prefixoChaves;
    $idSessaoUsuario = (int) ($_SESSION[$prefix . 'id'] ?? 0);
    if ($idSessaoUsuario > 0) {
        $idUsuario = $idSessaoUsuario;
    }
}

if (is_array($dadosExtra)) {
    $dadosExtra = json_encode($dadosExtra);
}

$eventoId = ImovelEvento::logEvent($idImovel, $tipoEvento, [
    'id_usuario'    => $idUsuario,
    'origem'        => $origem !== '' ? $origem : null,
    'sessao_id'     => session_id() ?: null,
    // 'ip'            => $_SERVER['REMOTE_ADDR'] ?? null,
    'dados_extra'   => $dadosExtra,
]);

if ($eventoId <= 0) {
    respondJson(500, ['status' => '0', 'message' => 'Não foi possível registrar o evento.']);
}

if ($tipoEvento === 'pagina_imovel') {
    if ($idUsuario > 0) {
        ImovelVisitado::syncGuestCookieToUser($idUsuario);
    }

    if (!ImovelVisitado::registerVisit($idImovel, $idUsuario ?? 0)) {
        respondJson(500, ['status' => '0', 'message' => 'Evento registrado, mas não foi possível atualizar os imóveis visitados.']);
    }
}

if (!ImovelMetrica::incrementField($idImovel, $eventMap[$tipoEvento], 1)) {
    respondJson(500, ['status' => '0', 'message' => 'Evento registrado, mas não foi possível atualizar as métricas.']);
}

respondJson(200, [
    'status' => '1',
    'message' => 'Evento registrado com sucesso.',
    'data' => [
        'id_evento' => $eventoId,
        'id_imovel' => $idImovel,
        'tipo_evento' => $tipoEvento,
    ],
]);
