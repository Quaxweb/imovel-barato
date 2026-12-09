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
$idImagem = (int) ($_POST['image_id'] ?? 0);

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

$imagem = BaseModel::find($tables['EMPREENDIMENTOS_IMG'])
    ->select('id, id_galeria, arquivo')
    ->where('id', $idImagem)
    ->where('id_galeria', $idEmpreendimento)
    ->first();

if (!$imagem) {
    respondJson(404, ['status' => '0', 'message' => 'Imagem não encontrada.']);
}

$arquivo = trim((string) ($imagem->arquivo ?? ''));
if ($arquivo !== '') {
    $extensao = strtolower(pathinfo($arquivo, PATHINFO_EXTENSION));
    $prefixos = ['tb-', 'sm-', 'md-', 'lg-'];

    foreach ($prefixos as $prefixo) {
        $arquivoPrefixado = ROOT_UPLOADS_IMOVEIS . $prefixo . $arquivo;
        if (file_exists($arquivoPrefixado)) {
            @unlink($arquivoPrefixado);
        }

        if ($extensao !== 'webp') {
            $arquivoWebp = ROOT_UPLOADS_IMOVEIS . $prefixo . altera_ext_webp($arquivo);
            if (file_exists($arquivoWebp)) {
                @unlink($arquivoWebp);
            }
        }
    }
}

BaseModel::deleteWhere($tables['EMPREENDIMENTOS_IMG'], ['id' => $idImagem]);

$imagensRestantes = BaseModel::getResults("SELECT id FROM {$tables['EMPREENDIMENTOS_IMG']} WHERE id_galeria = '" . (int) $idEmpreendimento . "' ORDER BY ordem ASC, id ASC") ?: [];
foreach ($imagensRestantes as $ordem => $imgRestante) {
    BaseModel::updateWhere(
        $tables['EMPREENDIMENTOS_IMG'],
        ['ordem' => str_pad($ordem, 3, '0', STR_PAD_LEFT)],
        ['id' => (int) $imgRestante->id]
    );
}

respondJson(200, [
    'status'  => '1',
    'message' => 'Imagem excluída com sucesso.',
]);
