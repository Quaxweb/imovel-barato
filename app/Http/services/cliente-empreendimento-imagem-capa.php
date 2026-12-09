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

use App\Models\BaseModel;
use App\Models\Empreendimento;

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

global $tables;

$csrfToken   = trim((string) ($_POST['csrf_token'] ?? ''));
$csrfSession = (string) ($_SESSION['csrf_empreendimento'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida. Atualize a página e tente novamente.']);
}

$idEmpreendimento = (int) ($_POST['id_empreendimento'] ?? 0);
$idImagem         = (int) ($_POST['image_id'] ?? 0);

if ($idEmpreendimento <= 0 || $idImagem <= 0) {
    respondJson(422, ['status' => '0', 'message' => 'Dados da imagem inválidos.']);
}

$anuncianteContext = new AnuncianteContext($idUsuario);
if (!$anuncianteContext->podeAcessarEmpreendimento($idEmpreendimento)) {
    respondJson(403, ['status' => '0', 'message' => 'Você não possui permissão para gerenciar este empreendimento.']);
}

$empreendimento = BaseModel::find(Empreendimento::getTable())
    ->select('id')
    ->where('id', $idEmpreendimento)
    ->first();

if (!$empreendimento) {
    respondJson(404, ['status' => '0', 'message' => 'Empreendimento não encontrado.']);
}

$imagens = BaseModel::getResults("SELECT id FROM {$tables['EMPREENDIMENTOS_IMG']} WHERE id_galeria = '" . (int) $idEmpreendimento . "' AND categoria = 'geral' AND ativo = 1 ORDER BY ordem ASC, id ASC") ?: [];

$indiceCapa = null;
foreach ($imagens as $indice => $imagem) {
    if ((int) ($imagem->id ?? 0) === $idImagem) {
        $indiceCapa = $indice;
        break;
    }
}

if ($indiceCapa === null) {
    respondJson(404, ['status' => '0', 'message' => 'Imagem não encontrada.']);
}

if ($indiceCapa > 0) {
    $imagemCapa = array_splice($imagens, $indiceCapa, 1)[0];
    array_unshift($imagens, $imagemCapa);
}

BaseModel::updateWhere(
    $tables['EMPREENDIMENTOS_IMG'],
    ['capa' => 0],
    ['id_galeria' => (int) $idEmpreendimento, 'categoria' => 'geral']
);

foreach ($imagens as $ordem => $imagem) {
    BaseModel::updateWhere(
        $tables['EMPREENDIMENTOS_IMG'],
        [
            'ordem' => str_pad($ordem, 3, '0', STR_PAD_LEFT),
            'capa'  => $ordem === 0 ? 1 : 0,
        ],
        ['id' => (int) $imagem->id]
    );
}

respondJson(200, [
    'status'  => '1',
    'message' => 'Imagem definida como capa.',
    'image_id' => $idImagem,
]);
