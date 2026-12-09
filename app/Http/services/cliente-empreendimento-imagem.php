<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require __DIR__ . '/../../config.php';
require APP_CLASS . 'Class.loginUsuario.php';
require APP_CLASS . 'Class.anuncianteContext.php';
require APP_CLASS . 'Class.imagem.php';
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
if ($idEmpreendimento <= 0) {
    respondJson(422, ['status' => '0', 'message' => 'ID do empreendimento inválido.']);
}

$anuncianteContext = new AnuncianteContext($idUsuario);
if (!$anuncianteContext->podeAcessarEmpreendimento($idEmpreendimento)) {
    respondJson(403, ['status' => '0', 'message' => 'Você não possui permissão para gerenciar este empreendimento.']);
}

$empreendimento = BaseModel::find(Empreendimento::getTable())
    ->select('id, titulo, permalink, categoria, bairro, cidade, id_construtora, id_construtora_corretor')
    ->where('id', $idEmpreendimento)
    ->first();

if (!$empreendimento) {
    respondJson(404, ['status' => '0', 'message' => 'Empreendimento não encontrado.']);
}

if (empty($_FILES['imagens']['name'][0])) {
    respondJson(422, ['status' => '0', 'message' => 'Selecione ao menos uma imagem.']);
}

$imagensExistentes = (int) BaseModel::getVar("SELECT COUNT(*) FROM {$tables['EMPREENDIMENTOS_IMG']} WHERE id_galeria = '" . (int) $idEmpreendimento . "'");
$maxImagens = defined('MAX_IMGS_UPLOAD_USER') ? (int) MAX_IMGS_UPLOAD_USER : 30;
$arquivosEnviados = count($_FILES['imagens']['name']);
$limiteDisponivel = max(0, $maxImagens - $imagensExistentes);
$totalProcessar    = min($arquivosEnviados, $limiteDisponivel);
$arquivosProcessados = 0;
$imagensCriadas   = [];

// Chave única para tracking de progresso (polling do frontend)
$uploadKey = trim(preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($_POST['upload_key'] ?? '')));
$progressFile = ($uploadKey !== '' && strlen($uploadKey) >= 16)
    ? APP_LOGS . 'upload_progress_' . $uploadKey . '.json'
    : null;

if ($progressFile !== null) {
    file_put_contents($progressFile, json_encode([
        'processed' => 0,
        'total'     => $totalProcessar,
        'done'      => false,
    ], JSON_UNESCAPED_UNICODE), LOCK_EX);
}

if ($limiteDisponivel <= 0) {
    respondJson(422, ['status' => '0', 'message' => 'Limite máximo de imagens atingido.']);
}

$categoriaId = 0;
$categorias = preg_split('/[,-]+/', (string) ($empreendimento->categoria ?? ''), -1, PREG_SPLIT_NO_EMPTY);
if (!empty($categorias[0])) {
    $categoriaId = (int) $categorias[0];
}

$categoriaNome = $categoriaId > 0 ? (string) getImovelCategoria($categoriaId) : '';
$bairroNome    = trim((string) ($empreendimento->bairro ?? ''));
$cidadeNome    = trim((string) get_cidade_nome($empreendimento->cidade ?? ''));
$tituloNome    = trim((string) ($empreendimento->titulo ?? ''));
$construtoraNome = '';

if (!empty($empreendimento->id_construtora)) {
    $construtora = BaseModel::find($tables['CONSTRUTORAS'])
        ->select('nome_fantasia, razao_social')
        ->where('id', (int) $empreendimento->id_construtora)
        ->first();

    if ($construtora) {
        $construtoraNome = trim((string) ($construtora->nome_fantasia ?? ''));
        if ($construtoraNome === '') {
            $construtoraNome = trim((string) ($construtora->razao_social ?? ''));
        }
    }
} elseif (!empty($empreendimento->id_construtora_corretor)) {
    $construtoraCorretor = BaseModel::find($tables['CORRETORES_CONSTRUTORAS'])
        ->select('nome')
        ->where('id', (int) $empreendimento->id_construtora_corretor)
        ->where('status', 1)
        ->first();

    if ($construtoraCorretor) {
        $construtoraNome = trim((string) ($construtoraCorretor->nome ?? ''));
    }
}

$permalinkBase = implode('-', array_values(array_filter([
    clean_string($categoriaNome),
    clean_string($tituloNome),
    clean_string($bairroNome),
    clean_string($cidadeNome),
    'venda',
    clean_string($construtoraNome),
], static function ($value) {
    return $value !== '';
})));

if ($permalinkBase === '') {
    $permalinkBase = trim((string) ($empreendimento->permalink ?? ''));
}

if ($permalinkBase === '') {
    $permalinkBase = clean_string((string) ($empreendimento->titulo ?? 'empreendimento'));
}

// Libera o lock da sessão antes do processamento pesado de imagens.
// Assim o endpoint de progresso (que não usa sessão) não fica bloqueado.
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

for ($i = 0; $i < $arquivosEnviados && $arquivosProcessados < $limiteDisponivel; $i++) {
    if (($_FILES['imagens']['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        continue;
    }

    $tmpName  = (string) ($_FILES['imagens']['tmp_name'][$i] ?? '');
    $origName = (string) ($_FILES['imagens']['name'][$i] ?? '');

    if ($tmpName === '' || $origName === '') {
        continue;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($tmpName);
    $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    if (!in_array($mimeType, $allowedMimes, true)) {
        continue;
    }

    $extensao = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if ($extensao === 'jpeg') {
        $extensao = 'jpg';
    }

    // Converte PNG para JPG
    if ($extensao === 'png') {
        $extensao = 'jpg';
    }

    $fileSuffix  = bin2hex(random_bytes(3));
    $fileNewName = $permalinkBase . '-' . $idEmpreendimento . '-' . $fileSuffix;

    $wTbSM = 180;
    $hTbSM = 132;
    $wTb   = 415;
    $hTb   = 305;
    $wMd   = 670;
    $hMd   = 380;
    $tamanhoBase = 1200;

    list($width, $height) = getimagesize($tmpName);
    if ($height > $width) {
        $newWidth  = $tamanhoBase;
        $newHeight = ($tamanhoBase * $height) / $width;
    } else {
        $newHeight = ($height / $width) * $tamanhoBase;
        $newWidth  = $tamanhoBase;
    }

    $image = new Image($tmpName);
    $image->setPathToTempFiles(TEMP);
    $image->resize($newWidth, $newHeight, 'fit', 'c', 'c', 80, 'webp');
    $image->save(ROOT_UPLOADS_IMOVEIS . 'lg-' . $fileNewName, '', 'webp');

    if ($extensao !== 'webp') {
        $image->resize($newWidth, $newHeight, 'fit', 'c', 't', 80, $extensao);
        $image->save(ROOT_UPLOADS_IMOVEIS . 'lg-' . $fileNewName, '', $extensao);
    }

    $imgMed = new Image($tmpName);
    $imgMed->setPathToTempFiles(TEMP);
    $imgMed->resize($wMd, $hMd, 'crop', 'c', 'c', 80, 'webp');
    $imgMed->save(ROOT_UPLOADS_IMOVEIS . 'md-' . $fileNewName, '', 'webp');

    if ($extensao !== 'webp') {
        $imgMed->resize($wMd, $hMd, 'crop', 'c', 'c', 80, $extensao);
        $imgMed->save(ROOT_UPLOADS_IMOVEIS . 'md-' . $fileNewName, '', $extensao);
    }

    $imageTb = new Image($tmpName);
    $imageTb->setPathToTempFiles(TEMP);
    $imageTb->resize($wTb, $hTb, 'crop', 'c', 'c', 80, 'webp');
    $imageTb->save(ROOT_UPLOADS_IMOVEIS . 'tb-' . $fileNewName, '', 'webp');

    if ($extensao !== 'webp') {
        $imageTb->resize($wTb, $hTb, 'crop', 'c', 'c', 80, $extensao);
        $imageTb->save(ROOT_UPLOADS_IMOVEIS . 'tb-' . $fileNewName, '', $extensao);
    }

    $imgSm = new Image($tmpName);
    $imgSm->setPathToTempFiles(TEMP);
    $imgSm->resize($wTbSM, $hTbSM, 'crop', 'c', 'c', 80, 'webp');
    $imgSm->save(ROOT_UPLOADS_IMOVEIS . 'sm-' . $fileNewName, '', 'webp');

    if ($extensao !== 'webp') {
        $imgSm->resize($wTbSM, $hTbSM, 'crop', 'c', 'c', 80, $extensao);
        $imgSm->save(ROOT_UPLOADS_IMOVEIS . 'sm-' . $fileNewName, '', $extensao);
    }

    $fileNameFinal = $fileNewName . '.' . $extensao;
    $ordem = str_pad($imagensExistentes + $arquivosProcessados, 3, '0', STR_PAD_LEFT);

    BaseModel::insert($tables['EMPREENDIMENTOS_IMG'], [
        'id_galeria' => (int) $idEmpreendimento,
        'arquivo'    => $fileNameFinal,
        'legenda'    => '',
        'categoria'  => 'geral',
        'ativo'      => 1,
        'ordem'      => $ordem,
    ]);

    $idImagem = BaseModel::lastInsertId();
    $arquivosProcessados++;

    // Atualiza arquivo de progresso para polling do frontend
    if ($progressFile !== null) {
        file_put_contents($progressFile, json_encode([
            'processed' => $arquivosProcessados,
            'total'     => $totalProcessar,
            'done'      => false,
        ], JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    $imagensCriadas[] = [
        'id'      => (int) $idImagem,
        'arquivo' => $fileNameFinal,
        'ordem'   => $ordem,
        'dataUrl' => HTTP_UPLOADS_IMOVEIS . 'tb-' . $fileNameFinal,
    ];
}

if (empty($imagensCriadas)) {
    // Limpa arquivo de progresso em caso de falha
    if ($progressFile !== null) {
        @unlink($progressFile);
    }
    respondJson(422, ['status' => '0', 'message' => 'Nenhuma imagem válida foi enviada.']);
}

// Marca progresso como concluído
if ($progressFile !== null) {
    file_put_contents($progressFile, json_encode([
        'processed' => $arquivosProcessados,
        'total'     => $arquivosProcessados,
        'done'      => true,
    ], JSON_UNESCAPED_UNICODE), LOCK_EX);

    // Agenda remoção do arquivo via shutdown (após responder ao cliente)
    register_shutdown_function(function () use ($progressFile) {
        @unlink($progressFile);
    });
}

respondJson(200, [
    'status'  => '1',
    'message' => count($imagensCriadas ?? []) === 1 ? 'Imagem enviada com sucesso.' : 'Imagens enviadas com sucesso.',
    'images'  => $imagensCriadas,
]);
