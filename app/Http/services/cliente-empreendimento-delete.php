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
    respondJson(403, ['status' => '0', 'message' => 'Você não possui permissão para gerenciar empreendimentos.']);
}

global $tables;

$empreendimento = BaseModel::find(Empreendimento::getTable() . ' AS e')
    ->select('e.id, e.titulo, e.permalink')
    ->where('e.id', $idEmpreendimento)
    ->first();

if (!$empreendimento) {
    respondJson(404, ['status' => '0', 'message' => 'Empreendimento não encontrado ou sem permissão.']);
}

$qtdAnuncios = (int) BaseModel::getVar("SELECT COUNT(*) FROM {$tables['IMOVEIS']} WHERE id_empreendimento = {$idEmpreendimento}");
if ($qtdAnuncios > 0) {
    respondJson(422, ['status' => '0', 'message' => 'Você precisa deletar os anúncios vinculados a este empreendimento antes de excluir o empreendimento.']);
}

$imagens = BaseModel::getResults("SELECT id, arquivo FROM {$tables['EMPREENDIMENTOS_IMG']} WHERE id_galeria = {$idEmpreendimento}");
$aPrefix = ['tb-', 'sm-', 'md-', 'lg-'];

if (!empty($imagens)) {
    foreach ($imagens as $img) {
        $arquivo = trim((string) ($img->arquivo ?? ''));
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

// BaseModel::deleteWhere($tables['EMPREENDIMENTOS_IMG'], ['id_galeria' => $idEmpreendimento]);
// BaseModel::deleteWhere($tables['EMPREENDIMENTOS_VIDEOS'], ['id_empreendimento' => $idEmpreendimento]);
BaseModel::deleteWhere($tables['EMPREENDIMENTOS'], ['id' => $idEmpreendimento]);

respondJson(200, [
    'status'   => '1',
    'message'  => 'Empreendimento excluído com sucesso!',
    'redirect' => route('dashboard-meus-empreendimentos'),
]);
