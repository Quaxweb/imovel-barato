<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require __DIR__ . '/../../config.php';
require APP_CLASS . 'Class.loginUsuario.php';
require APP_CLASS . 'Class.anuncianteContext.php';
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
    respondJson(403, ['status' => '0', 'message' => 'Você não possui permissão para gerenciar este anúncio.']);
}

$anuncio = BaseModel::find(Imovel::getTable() . ' AS i')
    ->select('i.id, i.id_empreendimento, i.status, e.id_construtora')
    ->join(Empreendimento::getTable() . ' AS e', 'e.id = i.id_empreendimento', 'INNER')
    ->where('i.id', $idAnuncio)
    ->where('e.id_construtora', $idConstrutora)
    ->first();

if (!$anuncio) {
    respondJson(404, ['status' => '0', 'message' => 'Anúncio não encontrado ou sem permissão.']);
}

$anuncioPublicado = (int) ($anuncio->status ?? 0) === 1;

$idEmpreendimentoPost = (int) ($_POST['id_empreendimento'] ?? 0);

if ($idEmpreendimentoPost > 0 && (int) ($anuncio->id_empreendimento ?? 0) > 0 && $idEmpreendimentoPost !== (int) $anuncio->id_empreendimento) {
    respondJson(422, ['status' => '0', 'message' => 'O empreendimento selecionado não corresponde ao anúncio. Atualize a página e tente novamente.']);
}

$temAtualizacaoTitulo = array_key_exists('titulo', $_POST);
$temAtualizacaoOrdem  = isset($_POST['imagens_ordem']) && is_array($_POST['imagens_ordem']);

if (!$temAtualizacaoTitulo && !$temAtualizacaoOrdem) {
    respondJson(422, ['status' => '0', 'message' => 'Nenhuma atualização informada.']);
}

$imagemId = (int) ($_POST['image_id'] ?? 0);

if ($temAtualizacaoTitulo) {
    if ($imagemId <= 0) {
        respondJson(422, ['status' => '0', 'message' => 'ID da imagem inválido.']);
    }

    $imagem = BaseModel::find($tables['IMOVEIS_PLANTAS'])
        ->select('id, id_imovel, titulo')
        ->where('id', $imagemId)
        ->where('id_imovel', $idAnuncio)
        ->first();

    if (!$imagem) {
        respondJson(404, ['status' => '0', 'message' => 'Imagem não encontrada.']);
    }

    $titulo = trim(strip_tags((string) ($_POST['titulo'] ?? '')));

    if ($anuncioPublicado) {
        $pendenciaId = Imovel::registrarPendenciaImagem([
            'id_imovel' => $idAnuncio,
            'id_imovel_planta' => $imagemId,
            'tipo_imagem' => 'planta',
            'acao' => 'substituir',
            'arquivo_atual' => (string) ($imagem->imagem ?? ''),
            'id_usuario_solicitante' => $idUsuario,
            'dados_extra' => [
                'campo' => 'titulo',
                'titulo_anterior' => (string) ($imagem->titulo ?? ''),
                'titulo_novo' => $titulo,
            ],
        ]);

        if (!$pendenciaId) {
            respondJson(500, ['status' => '0', 'message' => 'Não foi possível registrar a legenda para aprovação.']);
        }

        respondJson(200, [
            'status'  => '1',
            'message' => 'Legenda enviada para aprovação.',
        ]);
    }

    $updateTitulo = BaseModel::updateWhere($tables['IMOVEIS_PLANTAS'], [
        'titulo' => $titulo,
    ], [
        'id' => $imagemId,
    ]);

    if ($updateTitulo === false) {
        respondJson(500, ['status' => '0', 'message' => 'Não foi possível alterar a legenda da imagem.']);
    }

    respondJson(200, [
        'status'  => '1',
        'message' => 'Legenda atualizada com sucesso!',
    ]);
}

$ordenacao = $_POST['imagens_ordem'] ?? [];
if (!is_array($ordenacao)) {
    $ordenacao = [];
}

$ordenacao = array_values(array_filter(array_map('intval', $ordenacao), function ($value) {
    return $value > 0;
}));

if (empty($ordenacao)) {
    respondJson(422, ['status' => '0', 'message' => 'Nenhuma ordenação informada.']);
}

$imagensAtuais = BaseModel::getResults("SELECT id FROM {$tables['IMOVEIS_PLANTAS']} WHERE id_imovel = '" . (int) $idAnuncio . "' AND status = 1 ORDER BY ordem ASC, id ASC") ?: [];
$idsAtuais = array_map(function ($row) {
    return (int) ($row->id ?? 0);
}, $imagensAtuais);
$idsAtuais = array_values(array_filter($idsAtuais));

if (count($ordenacao ?? []) !== count($idsAtuais ?? []) || array_diff($ordenacao, $idsAtuais)) {
    respondJson(422, ['status' => '0', 'message' => 'A ordenação enviada não corresponde às imagens do anúncio.']);
}

if ($anuncioPublicado) {
    $pendenciaId = Imovel::registrarPendenciaImagem([
        'id_imovel' => $idAnuncio,
        'tipo_imagem' => 'planta',
        'acao' => 'substituir',
        'id_usuario_solicitante' => $idUsuario,
        'dados_extra' => [
            'campo' => 'ordem',
            'ordenacao_solicitada' => $ordenacao,
            'ordenacao_atual' => $idsAtuais,
        ],
    ]);

    if (!$pendenciaId) {
        respondJson(500, ['status' => '0', 'message' => 'Não foi possível registrar a ordenação para aprovação.']);
    }

    respondJson(200, [
        'status'  => '1',
        'message' => 'Ordenação enviada para aprovação.',
    ]);
}

foreach ($ordenacao as $indice => $idImagemAtual) {
    $updateOrdem = BaseModel::updateWhere($tables['IMOVEIS_PLANTAS'], [
        'ordem' => str_pad((string) $indice, 3, '0', STR_PAD_LEFT),
    ], [
        'id' => (int) $idImagemAtual,
        'id_imovel' => $idAnuncio,
    ]);

    if ($updateOrdem === false) {
        respondJson(500, ['status' => '0', 'message' => 'Não foi possível salvar a ordenação das imagens.']);
    }
}

respondJson(200, [
    'status'  => '1',
    'message' => 'Ordenação salva com sucesso!',
]);
