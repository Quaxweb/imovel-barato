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

function normalizePrecoDecimal(string $value): ?string {
    $value = trim($value);
    if ($value === '') {
        return null;
    }

    $value = preg_replace('/[^\d,.-]/', '', $value);
    if ($value === '') {
        return null;
    }

    $lastComma = strrpos($value, ',');
    $lastDot = strrpos($value, '.');

    if ($lastComma !== false && $lastDot !== false) {
        if ($lastComma > $lastDot) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } else {
            $value = str_replace(',', '', $value);
        }
    } elseif ($lastComma !== false) {
        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);
    } else {
        $value = str_replace(',', '', $value);
    }

    if (!is_numeric($value)) {
        return null;
    }

    $floatValue = (float) $value;
    if ($floatValue <= 0) {
        return null;
    }

    return number_format($floatValue, 2, '.', '');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondJson(405, ['status' => '0', 'message' => 'Método inválido.']);
}

$clienteLogin = new LoginUsuario();
if (!$clienteLogin->usuarioLogado()) {
    respondJson(401, ['status' => '0', 'message' => 'Você não está autenticado.']);
}

$prefix = $clienteLogin->prefixoChaves;
$idUsuario = (int) ($_SESSION[$prefix . 'id'] ?? 0);

if ($idUsuario <= 0) {
    respondJson(401, ['status' => '0', 'message' => 'Dados de sessão inválidos.']);
}

$csrfToken = trim((string) ($_POST['csrf_token'] ?? ''));
$csrfSession = (string) ($_SESSION['csrf_anuncio'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida. Atualize a página e tente novamente.']);
}

$idAnuncio = (int) ($_POST['id_anuncio'] ?? 0);
if ($idAnuncio <= 0) {
    respondJson(422, ['status' => '0', 'message' => 'ID do anúncio inválido.']);
}

$precoRaw = trim((string) ($_POST['preco'] ?? ''));
$precoNormalizado = normalizePrecoDecimal($precoRaw);

if ($precoNormalizado === null) {
    respondJson(422, ['status' => '0', 'message' => 'Informe um preço válido.']);
}

// Reajuste mensal (índice)
$reajusteMensal = trim(strip_tags((string) ($_POST['reajuste_mensal'] ?? '')));
$aReajusteValorImovel = [
    'INCC' => 'INCC',
    'CUB'  => 'CUB',
    'IPCA' => 'IPCA',
];

if ($reajusteMensal !== '' && !array_key_exists($reajusteMensal, $aReajusteValorImovel)) {
    $reajusteMensal = '';
}

$anuncianteContext = new AnuncianteContext($idUsuario);
$idConstrutora = $anuncianteContext->getConstrutoraDoAnuncio($idAnuncio);

if ($idConstrutora <= 0) {
    respondJson(403, ['status' => '0', 'message' => 'Você não possui permissão para gerenciar anúncios.']);
}

$anuncio = BaseModel::find(Imovel::getTable() . ' AS i')
    ->select([
        'i.id',
        'i.titulo',
        'i.preco',
        'e.id_construtora',
    ])
    ->join(Empreendimento::getTable() . ' AS e', 'e.id = i.id_empreendimento', 'INNER')
    ->where('i.id', $idAnuncio)
    ->where('e.id_construtora', $idConstrutora)
    ->first();

if (!$anuncio) {
    respondJson(404, ['status' => '0', 'message' => 'Anúncio não encontrado ou sem permissão.']);
}

$precoAtual = !empty($anuncio->preco)
    ? number_format((float) $anuncio->preco, 2, '.', '')
    : '0.00';

$precoMudou = $precoAtual !== $precoNormalizado;

if (!$precoMudou && $reajusteMensal === '') {
    respondJson(200, [
        'status' => '1',
        'message' => 'Nenhuma alteração necessária.',
        'preco_atual' => $precoNormalizado,
    ]);
}

if ($precoMudou) {
    $updated = BaseModel::updateWhere($tables['IMOVEIS'], [
        'preco'           => $precoNormalizado,
        'reajuste_mensal' => $reajusteMensal !== '' ? $reajusteMensal : null,
    ], ['id' => $idAnuncio]);
} else {
    $updated = BaseModel::updateWhere($tables['IMOVEIS'], [
        'reajuste_mensal' => $reajusteMensal !== '' ? $reajusteMensal : null,
    ], ['id' => $idAnuncio]);
}

if (!$updated) {
    respondJson(500, [
        'status' => '0',
        'message' => 'Não foi possível alterar o preço do anúncio no momento.',
    ]);
}

respondJson(200, [
    'status' => '1',
    'message' => $precoMudou ? 'Preço atualizado com sucesso!' : 'Índice de reajuste atualizado!',
    'preco_atual' => $precoNormalizado,
]);