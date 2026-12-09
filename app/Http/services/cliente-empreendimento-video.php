<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require __DIR__ . '/../../config.php';
require APP_CLASS . 'Class.loginUsuario.php';
require APP_CLASS . 'Class.anuncianteContext.php';
require_once APP_MODELS . 'BaseModel.php';

use App\Models\BaseModel;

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

// -------------------------------------------------------------------------
// AUTENTICAÇÃO
// -------------------------------------------------------------------------
$clienteLogin = new LoginUsuario();
if (!$clienteLogin->usuarioLogado()) {
    respondJson(401, ['status' => '0', 'message' => 'Você não está autenticado.']);
}

$prefix    = $clienteLogin->prefixoChaves;
$idUsuario = (int) ($_SESSION[$prefix . 'id'] ?? 0);

if ($idUsuario <= 0) {
    respondJson(401, ['status' => '0', 'message' => 'Sessão inválida.']);
}

// -------------------------------------------------------------------------
// CSRF
// -------------------------------------------------------------------------
$csrfToken = trim($_POST['csrf_token'] ?? '');
if (empty($csrfToken) || !hash_equals($_SESSION['csrf_empreendimento'] ?? '', $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Token de segurança inválido. Recarregue a página.']);
}

// -------------------------------------------------------------------------
// CONSTRUTORA DO USUÁRIO
// -------------------------------------------------------------------------
global $db, $tables;

$action            = trim($_POST['action'] ?? '');
$idEmpreendimento  = (int) ($_POST['id_empreendimento'] ?? 0);

if ($idEmpreendimento <= 0) {
    respondJson(400, ['status' => '0', 'message' => 'ID do empreendimento inválido.']);
}

$anuncianteContext = new AnuncianteContext($idUsuario);
if (!$anuncianteContext->podeAcessarEmpreendimento($idEmpreendimento)) {
    respondJson(403, ['status' => '0', 'message' => 'Você não possui permissão para gerenciar este empreendimento.']);
}

// Verificar se o empreendimento existe após validar a permissão do usuário.
$empCheck = BaseModel::find($tables['EMPREENDIMENTOS'])
    ->where('id', $idEmpreendimento)
    ->first();

if (!$empCheck) {
    respondJson(403, ['status' => '0', 'message' => 'Empreendimento não encontrado.']);
}


// =========================================================================
// SALVAR VÍDEO
// =========================================================================
if ($action === 'salvar') {
    $videoUrl = trim($_POST['video_url'] ?? '');

    if (empty($videoUrl)) {
        respondJson(400, ['status' => '0', 'message' => 'URL do vídeo é obrigatória.']);
    }

    $videoInfo = parseVideoUrl($videoUrl);

    if (!$videoInfo || empty($videoInfo['codigo'])) {
        respondJson(400, ['status' => '0', 'message' => 'URL inválida. Use links do YouTube ou Vimeo.']);
    }

    $inserted = BaseModel::insert($tables['EMPREENDIMENTOS_VIDEOS'], [
        'id_empreendimento' => $idEmpreendimento,
        'video'             => $videoInfo['codigo'],
        'status'            => 1,
    ]);

    if ($inserted) {
        $videoId = BaseModel::lastInsertId();

        respondJson(200, [
            'status'  => '1',
            'message' => 'Vídeo adicionado com sucesso.',
            'video'   => [
                'id'       => (int) $videoId,
                'video'    => $videoInfo['codigo'],
                'servidor' => $videoInfo['servidor'],
            ],
        ]);
    }

    respondJson(500, ['status' => '0', 'message' => 'Erro ao salvar vídeo.']);
}


// =========================================================================
// DELETAR VÍDEO
// =========================================================================
if ($action === 'deletar') {
    $videoId = (int) ($_POST['video_id'] ?? 0);

    if ($videoId <= 0) {
        respondJson(400, ['status' => '0', 'message' => 'ID do vídeo inválido.']);
    }

    // Verificar se o vídeo pertence ao empreendimento
    $videoCheck = BaseModel::find($tables['EMPREENDIMENTOS_VIDEOS'])
        ->where('id', $videoId)
        ->where('id_empreendimento', $idEmpreendimento)
        ->first();

    if (!$videoCheck) {
        respondJson(404, ['status' => '0', 'message' => 'Vídeo não encontrado.']);
    }

    BaseModel::deleteWhere($tables['EMPREENDIMENTOS_VIDEOS'], ['id' => $videoId]);

    respondJson(200, ['status' => '1', 'message' => 'Vídeo removido com sucesso.']);
}


respondJson(400, ['status' => '0', 'message' => 'Ação inválida.']);


// =========================================================================
// HELPERS
// =========================================================================

/**
 * Extrai código e servidor de URLs YouTube/Vimeo.
 */
function parseVideoUrl(string $url): ?array
{
    $url = trim($url);
    if (empty($url)) {
        return null;
    }

    $parsed = parse_url($url);
    $host   = strtolower($parsed['host'] ?? '');

    // YouTube: youtube.com/watch?v=CODE  ||  youtu.be/CODE
    if (in_array($host, ['www.youtube.com', 'youtube.com', 'm.youtube.com'], true)) {
        parse_str($parsed['query'] ?? '', $qs);
        $code = $qs['v'] ?? '';
        if ($code !== '' && preg_match('/^[\w-]{6,20}$/', $code)) {
            return ['servidor' => 'youtube', 'codigo' => $code];
        }
        return null;
    }

    if ($host === 'youtu.be') {
        $code = ltrim($parsed['path'] ?? '', '/');
        if ($code !== '' && preg_match('/^[\w-]{6,20}$/', $code)) {
            return ['servidor' => 'youtube', 'codigo' => $code];
        }
        return null;
    }

    // Vimeo: vimeo.com/CODE
    if (in_array($host, ['www.vimeo.com', 'vimeo.com'], true)) {
        $code = ltrim($parsed['path'] ?? '', '/');
        if ($code !== '' && preg_match('/^\d{5,20}$/', $code)) {
            return ['servidor' => 'vimeo', 'codigo' => $code];
        }
        return null;
    }

    return null;
}
