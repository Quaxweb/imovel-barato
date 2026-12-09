<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require __DIR__ . '/../../config.php';
require APP_CLASS . 'Class.loginUsuario.php';
require APP_CLASS . 'Class.anuncianteContext.php';
require_once APP_MODELS . 'BaseModel.php';
require APP_MODELS . 'Empreendimento.php';
require APP_MODELS . 'Imovel.php';

use App\Models\BaseModel;
use App\Models\Empreendimento;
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

$prefix    = $clienteLogin->prefixoChaves;
$idUsuario = (int) ($_SESSION[$prefix . 'id'] ?? 0);

if ($idUsuario <= 0) {
    respondJson(401, ['status' => '0', 'message' => 'Dados de sessão inválidos.']);
}

$csrfToken   = trim((string) ($_POST['csrf_token'] ?? ''));
$csrfSession = (string) ($_SESSION['csrf_anuncio'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida. Atualize a página e tente novamente.']);
}

$idAnuncio = (int) ($_POST['id_anuncio'] ?? 0);
if ($idAnuncio <= 0) {
    respondJson(422, ['status' => '0', 'message' => 'ID do anúncio inválido.']);
}

$anuncianteContext = new AnuncianteContext($idUsuario);
$idConstrutora = $anuncianteContext->getConstrutoraDoAnuncio($idAnuncio);

if ($idConstrutora <= 0) {
    respondJson(403, ['status' => '0', 'message' => 'Você não possui permissão para gerenciar anúncios.']);
}

$anuncio = BaseModel::find(Imovel::getTable() . ' AS i')
    ->select([
        'i.id',
        'i.status',
        'e.id_construtora',
    ])
    ->join(Empreendimento::getTable() . ' AS e', 'e.id = i.id_empreendimento', 'INNER')
    ->where('i.id', $idAnuncio)
    ->where('e.id_construtora', $idConstrutora)
    ->first();

if (!$anuncio) {
    respondJson(404, ['status' => '0', 'message' => 'Anúncio não encontrado ou sem permissão.']);
}

$novoStatus = ((int) ($anuncio->status ?? 0) === 1) ? 0 : 1;

$updated = BaseModel::updateWhere($tables['IMOVEIS'], ['status' => $novoStatus], ['id' => $idAnuncio]);

if (!$updated) {
    respondJson(500, [
        'status'  => '0',
        'message' => 'Não foi possível alterar o status do anúncio no momento.',
    ]);
}

respondJson(200, [
    'status'  => '1',
    'message' => $novoStatus === 1 ? 'Anúncio ativado com sucesso!' : 'Anúncio desativado com sucesso!',
    'status_atual' => $novoStatus,
]);