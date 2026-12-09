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
$csrfSession = (string) ($_SESSION['csrf_empreendimento'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida. Atualize a página e tente novamente.']);
}

$idPlanta = (int) ($_POST['id_planta'] ?? 0);
$idEmpreendimento = (int) ($_POST['id_empreendimento'] ?? 0);

if ($idPlanta <= 0 || $idEmpreendimento <= 0) {
    respondJson(422, ['status' => '0', 'message' => 'Dados da planta inválidos.']);
}

$anuncianteContext = new AnuncianteContext($idUsuario);
if (!$anuncianteContext->podeAcessarEmpreendimento($idEmpreendimento)) {
    respondJson(403, ['status' => '0', 'message' => 'Você não possui permissão para gerenciar plantas.']);
}

$empreendimento = BaseModel::find(Empreendimento::getTable())
    ->where('id', $idEmpreendimento)
    ->first();

if (!$empreendimento) {
    respondJson(403, ['status' => '0', 'message' => 'Empreendimento não encontrado.']);
}

$planta = BaseModel::find(Imovel::getTable() . ' AS i')
    ->select('i.id, i.permalink')
    ->join(Empreendimento::getTable() . ' AS e', 'e.id = i.id_empreendimento', 'INNER')
    ->where('i.id', $idPlanta)
    ->where('i.id_empreendimento', $idEmpreendimento)
    ->first();

if (!$planta) {
    respondJson(404, ['status' => '0', 'message' => 'Planta não encontrada ou sem permissão.']);
}

// Remove imagens associadas à planta/anúncio
$imagens = BaseModel::getResults("SELECT id, imagem FROM {$tables['IMOVEIS_PLANTAS']} WHERE id_imovel = '" . (int) $idPlanta . "'");
$aPrefix = ['tb-', 'sm-', 'md-', 'lg-'];

if (!empty($imagens)) {
    foreach ($imagens as $img) {
        $arquivo = trim((string) ($img->imagem ?? ''));
        if ($arquivo === '') {
            continue;
        }

        $ext = strtolower(pathinfo($arquivo, PATHINFO_EXTENSION));
        foreach ($aPrefix as $prefixo) {
            $arquivoPrefixado = ROOT_UPLOADS_IMOVEIS . $prefixo . $arquivo;
            if (file_exists($arquivoPrefixado)) {
                @unlink($arquivoPrefixado);
            }

            if ($ext !== 'webp') {
                $arquivoWebp = ROOT_UPLOADS_IMOVEIS . $prefixo . altera_ext_webp($arquivo);
                if (file_exists($arquivoWebp)) {
                    @unlink($arquivoWebp);
                }
            }
        }
    }
}

BaseModel::deleteWhere($tables['IMOVEIS_PLANTAS'], ['id_imovel' => $idPlanta]);
BaseModel::deleteWhere($tables['IMOVEIS_METRICAS'], ['id_imovel' => $idPlanta]);
BaseModel::deleteWhere($tables['IMOVEIS'], ['id' => $idPlanta]);

$redirect = route('dashboard-meus-empreendimentos-cadastro', ['action' => 'editar', 'id_emp' => $idEmpreendimento]) . '?tab=plantas';

respondJson(200, [
    'status'   => '1',
    'message'  => 'Planta excluída com sucesso!',
    'redirect' => $redirect,
]);
