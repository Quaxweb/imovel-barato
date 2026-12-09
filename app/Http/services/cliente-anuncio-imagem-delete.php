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
require APP_MODELS . 'Imovel.php';
require APP_MODELS . 'Empreendimento.php';

use App\Models\BaseModel;
use App\Models\Imovel;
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
$csrfSession = (string) ($_SESSION['csrf_anuncio'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida. Atualize a página e tente novamente.']);
}

$idAnuncio = (int) ($_POST['id_anuncio'] ?? 0);
$idImagem = (int) ($_POST['image_id'] ?? 0);
$idEmpreendimentoPost = (int) ($_POST['id_empreendimento'] ?? 0);

if ($idAnuncio <= 0 || $idImagem <= 0) {
    respondJson(422, ['status' => '0', 'message' => 'Dados da imagem inválidos.']);
}

$anuncianteContext = new AnuncianteContext($idUsuario);
$idConstrutora = $anuncianteContext->getConstrutoraDoAnuncio($idAnuncio);
if ($idConstrutora <= 0) {
    respondJson(403, ['status' => '0', 'message' => 'Você não possui permissão para gerenciar este anúncio.']);
}

$anuncio = BaseModel::find(Imovel::getTable() . ' AS i')
    ->select('i.id, i.status')
    ->join(Empreendimento::getTable() . ' AS e', 'e.id = i.id_empreendimento', 'INNER')
    ->where('i.id', $idAnuncio)
    ->where('e.id_construtora', $idConstrutora)
    ->first();

if (!$anuncio) {
    respondJson(404, ['status' => '0', 'message' => 'Anúncio não encontrado ou sem permissão.']);
}

$empreendimentoId = (int) BaseModel::getVar("SELECT id_empreendimento FROM {$tables['IMOVEIS']} WHERE id = " . (int) $idAnuncio . " LIMIT 1");
if ($idEmpreendimentoPost > 0 && $empreendimentoId > 0 && $idEmpreendimentoPost !== $empreendimentoId) {
    respondJson(422, ['status' => '0', 'message' => 'O empreendimento selecionado não corresponde ao anúncio. Atualize a página e tente novamente.']);
}

$imagem = BaseModel::find($tables['IMOVEIS_PLANTAS'])
    ->select('id, id_imovel, imagem')
    ->where('id', $idImagem)
    ->where('id_imovel', $idAnuncio)
    ->first();

if (!$imagem) {
    respondJson(404, ['status' => '0', 'message' => 'Imagem não encontrada.']);
}

$arquivo = trim((string) ($imagem->imagem ?? ''));
if ($arquivo !== '') {
    $extensao = strtolower(pathinfo($arquivo, PATHINFO_EXTENSION));
    $prefixos = ['tb-', 'lg-'];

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

BaseModel::deleteWhere($tables['IMOVEIS_PLANTAS'], ['id' => $idImagem]);

$imagensRestantes = BaseModel::getResults("SELECT id FROM {$tables['IMOVEIS_PLANTAS']} WHERE id_imovel = '" . (int) $idAnuncio . "' ORDER BY ordem ASC, id ASC") ?: [];
foreach ($imagensRestantes as $ordem => $imgRestante) {
    BaseModel::updateWhere(
        $tables['IMOVEIS_PLANTAS'],
        ['ordem' => str_pad($ordem, 3, '0', STR_PAD_LEFT)],
        ['id' => (int) $imgRestante->id]
    );
}

respondJson(200, [
    'status'  => '1',
    'message' => 'Imagem excluída com sucesso.',
]);
