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
use App\Models\AnuncianteConta;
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

$anuncianteContext = new AnuncianteContext($idUsuario);

$anuncio = BaseModel::find(Imovel::getTable() . ' AS i')
    ->select([
        'i.id',
        'i.titulo',
        'i.destaque',
        'e.id_construtora',
        'c.qtd_anuncios_destaques',
        'c.id_plano',
        'p.permitir_destaques',
        'p.titulo AS plano_nome',
    ])
    ->join(Empreendimento::getTable() . ' AS e', 'e.id = i.id_empreendimento', 'INNER')
    ->join($tables['CONSTRUTORAS'] . ' AS c', 'c.id = e.id_construtora', 'INNER')
    ->join($tables['PLANOS_ANUNCIOS'] . ' AS p', 'p.id = c.id_plano', 'LEFT')
    ->where('i.id', $idAnuncio)
    ->first();

if (!$anuncio) {
    respondJson(404, ['status' => '0', 'message' => 'Anúncio não encontrado ou sem permissão.']);
}

if (!$anuncianteContext->podeAcessarConstrutora((int) ($anuncio->id_construtora ?? 0))) {
    respondJson(403, ['status' => '0', 'message' => 'Anúncio não encontrado ou sem permissão.']);
}

$destaqueAtual = (int) ($anuncio->destaque ?? 0);
$novoDestaque = $destaqueAtual === 1 ? 0 : 1;
$cotasCorretor = null;

if ($novoDestaque === 1) {
    $cotasCorretor = $anuncianteContext->isCorretor() ? $anuncianteContext->getCotas() : null;
    $planoPermiteDestaque = $cotasCorretor !== null
        ? (int) ($cotasCorretor['limites']['destaques'] ?? 0) > 0
        : (int) ($anuncio->permitir_destaques ?? 0) > 0;
    $qtdDestaquesPermitidos = $cotasCorretor !== null
        ? max(0, (int) ($cotasCorretor['limites']['destaques'] ?? 0))
        : max(0, (int) ($anuncio->qtd_anuncios_destaques ?? 0));

    if (!$planoPermiteDestaque) {
        respondJson(422, [
            'status'  => '0',
            'message' => $cotasCorretor !== null
                ? 'O plano atual não permite anúncios em destaque.'
                : 'O plano da sua construtora não permite anúncios em destaque.',
        ]);
    }

    if ($cotasCorretor !== null) {
        $idConta = (int) ($cotasCorretor['conta']->id ?? 0);
        BaseModel::query('START TRANSACTION');
        BaseModel::getRow("SELECT id FROM {$tables['ANUNCIANTE_CONTAS']} WHERE id = {$idConta} AND status = 1 FOR UPDATE");
        $qtdeDestaquesAtivos = (int) (AnuncianteConta::getUsage($idConta)['destaques'] ?? 0);
    } else {
        $qtdeDestaquesAtivos = BaseModel::find(Imovel::getTable() . ' AS i')
            ->join(Empreendimento::getTable() . ' AS e', 'e.id = i.id_empreendimento', 'INNER')
            ->where('e.id_construtora', (int) ($anuncio->id_construtora ?? 0))
            ->where('i.destaque', 1)
            ->count();
    }

    if ($qtdeDestaquesAtivos >= $qtdDestaquesPermitidos) {
        if ($cotasCorretor !== null) {
            BaseModel::query('ROLLBACK');
        }

        respondJson(422, [
            'status'  => '0',
            'message' => $cotasCorretor !== null
                ? 'Este anúncio não pode ser destacado porque a conta já atingiu o limite de destaques do plano.'
                : 'Este anúncio não pode ser destacado porque sua construtora já atingiu o limite de anúncios em destaque.',
        ]);
    }
}

$updated = BaseModel::updateWhere($tables['IMOVEIS'], ['destaque' => $novoDestaque], ['id' => $idAnuncio]);

if (!$updated) {
    if ($cotasCorretor !== null) {
        BaseModel::query('ROLLBACK');
    }

    respondJson(500, [
        'status'  => '0',
        'message' => 'Não foi possível alterar o destaque do anúncio no momento.',
    ]);
}

if ($cotasCorretor !== null) {
    BaseModel::query('COMMIT');
}

respondJson(200, [
    'status'  => '1',
    'message' => $novoDestaque === 1 ? 'Anúncio destacado com sucesso!' : 'Destaque removido com sucesso!',
    'destaque_atual' => $novoDestaque,
]);
