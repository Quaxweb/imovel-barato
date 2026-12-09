<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require __DIR__ . '/../../config.php';
require APP_CLASS . 'Class.loginUsuario.php';
require APP_CLASS . 'Class.anuncianteContext.php';
require_once APP_MODELS . 'BaseModel.php';
require_once APP_MODELS . 'AnuncianteConta.php';
require_once APP_MODELS . 'CorretorConstrutora.php';

use App\Models\AnuncianteConta;
use App\Models\BaseModel;
use App\Models\CorretorConstrutora;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function respondJson(int $statusCode, array $payload): void {
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function deleteCorretorConstrutoraLogoFiles(string $arquivoLogo): void {
    $arquivoLogo = trim($arquivoLogo);
    if ($arquivoLogo === '') {
        return;
    }

    $baseName = pathinfo($arquivoLogo, PATHINFO_FILENAME);
    if ($baseName === '') {
        return;
    }

    $extensoes = array_unique([
        pathinfo($arquivoLogo, PATHINFO_EXTENSION),
        'webp',
        'jpg',
        'jpeg',
        'png',
        'gif',
        'svg',
    ]);

    foreach ($extensoes as $extensao) {
        $extensao = trim((string) $extensao);
        if ($extensao !== '') {
            @unlink(ROOT_UPLOADS_IMG . $baseName . '.' . $extensao);
        }
    }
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
$csrfSession = (string) ($_SESSION['csrf_corretor_construtora'] ?? '');
if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida. Atualize a página e tente novamente.']);
}

$action = trim((string) ($_POST['action'] ?? 'adicionar'));
if (!in_array($action, ['adicionar', 'editar', 'remover_logotipo'], true)) {
    respondJson(422, ['status' => '0', 'message' => 'Ação inválida.']);
}

$anuncianteContext = new AnuncianteContext($idUsuario);
$contaCorretor = $anuncianteContext->getContaCorretor();
if (!$contaCorretor) {
    respondJson(403, ['status' => '0', 'message' => 'Apenas contas do tipo Corretor podem cadastrar construtoras auxiliares.']);
}

if ($action === 'remover_logotipo') {
    $idConstrutora = (int) ($_POST['id'] ?? 0);
    $construtora = BaseModel::find(CorretorConstrutora::getTable())
        ->select('id, id_conta, logotipo')
        ->where('id', $idConstrutora)
        ->where('id_conta', (int) $contaCorretor->id)
        ->where('status', 1)
        ->first();

    if (!$construtora) {
        respondJson(404, ['status' => '0', 'message' => 'Construtora não encontrada.']);
    }

    deleteCorretorConstrutoraLogoFiles((string) ($construtora->logotipo ?? ''));

    if (BaseModel::update(CorretorConstrutora::getTable(), ['logotipo' => null], $idConstrutora) === false) {
        respondJson(500, ['status' => '0', 'message' => 'Não foi possível remover a logo.']);
    }

    respondJson(200, ['status' => '1', 'message' => 'Logo removida com sucesso.']);
}

$nome = trim(strip_tags((string) ($_POST['nome'] ?? '')));
$descricao = trim(strip_tags((string) ($_POST['descricao'] ?? '')));
$permalink = clean_string($nome);
$idConstrutora = (int) ($_POST['id'] ?? 0);
$construtoraAtual = null;
$errors = [];

if ($action === 'editar') {
    $construtoraAtual = BaseModel::find(CorretorConstrutora::getTable())
        ->select('id, id_conta, nome, permalink, logotipo, descricao, status')
        ->where('id', $idConstrutora)
        ->where('id_conta', (int) $contaCorretor->id)
        ->where('status', 1)
        ->first();

    if (!$construtoraAtual) {
        respondJson(404, ['status' => '0', 'message' => 'Construtora não encontrada.']);
    }
}

if ($nome === '') {
    $errors[] = 'Nome da construtora é obrigatório.';
}
if ($permalink === '') {
    $errors[] = 'Permalink é obrigatório.';
}
if (mb_strlen($nome) > 160) {
    $errors[] = 'Nome deve ter no máximo 160 caracteres.';
}
if (mb_strlen($permalink) > 180) {
    $errors[] = 'Permalink deve ter no máximo 180 caracteres.';
}
if (mb_strlen($descricao) > 5000) {
    $errors[] = 'Descrição deve ter no máximo 5000 caracteres.';
}

$arquivoLogo = $_FILES['logotipo'] ?? null;
if (is_array($arquivoLogo) && !empty($arquivoLogo['name'])) {
    $extensaoLogo = strtolower(pathinfo((string) $arquivoLogo['name'], PATHINFO_EXTENSION));
    if (!in_array($extensaoLogo, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true)) {
        $errors[] = 'O logotipo deve estar em JPG, PNG, GIF, WEBP ou SVG.';
    }
}

if (!empty($errors)) {
    respondJson(422, ['status' => '0', 'message' => implode('<br>', $errors)]);
}

$idConta = (int) $contaCorretor->id;
$limiteConstrutoras = (int) ($contaCorretor->qtd_construtoras ?? 0);

BaseModel::query('START TRANSACTION');

$permalinkBase = mb_substr($permalink, 0, 180);
$permalinkCandidato = $permalinkBase;
$sufixo = 2;

if ($action === 'adicionar') {
    $uso = AnuncianteConta::getUsage($idConta);
    if ($limiteConstrutoras <= 0 || (int) ($uso['construtoras'] ?? 0) >= $limiteConstrutoras) {
        BaseModel::query('ROLLBACK');
        respondJson(422, ['status' => '0', 'message' => 'A conta de Corretor já atingiu o limite de construtoras do plano.']);
    }
}

$permalinkEscaped = BaseModel::escape($permalinkCandidato);
$condicaoEdicao = $action === 'editar' ? " AND id <> {$idConstrutora}" : '';

while (
    (int) BaseModel::getVar(
        "SELECT COUNT(*) FROM {$tables['CONSTRUTORAS']} WHERE permalink = '{$permalinkEscaped}'"
    ) > 0
    || (int) BaseModel::getVar(
        "SELECT COUNT(*) FROM " . CorretorConstrutora::getTable() . " WHERE permalink = '{$permalinkEscaped}'{$condicaoEdicao}"
    ) > 0
) {
    $sufixoTexto = '-' . $sufixo;
    $tamanhoBase = max(1, 180 - mb_strlen($sufixoTexto));
    $permalinkCandidato = mb_substr($permalinkBase, 0, $tamanhoBase) . $sufixoTexto;
    $permalinkEscaped = BaseModel::escape($permalinkCandidato);
    $sufixo++;
}

$permalink = $permalinkCandidato;

$dadosConstrutora = [
    'nome' => $nome,
    'permalink' => $permalink,
    'descricao' => $descricao,
];

if ($action === 'adicionar') {
    $insert = BaseModel::insert(CorretorConstrutora::getTable(), array_merge([
        'id_conta' => $idConta,
        'status' => 1,
    ], $dadosConstrutora));

    if ($insert === false) {
        BaseModel::query('ROLLBACK');
        respondJson(500, ['status' => '0', 'message' => 'Não foi possível cadastrar a construtora.']);
    }

    $idConstrutora = (int) BaseModel::lastInsertId();
    if ($idConstrutora <= 0) {
        BaseModel::query('ROLLBACK');
        respondJson(500, ['status' => '0', 'message' => 'Não foi possível identificar a construtora criada.']);
    }
} else {
    $updated = BaseModel::update(CorretorConstrutora::getTable(), $dadosConstrutora, $idConstrutora);
    if ($updated === false) {
        BaseModel::query('ROLLBACK');
        respondJson(500, ['status' => '0', 'message' => 'Não foi possível atualizar a construtora.']);
    }
}

// Libera o lock do cadastro antes de o helper de upload usar a conexão legada.
BaseModel::query('COMMIT');

if (is_array($arquivoLogo) && !empty($arquivoLogo['name'])) {
    $logoSalva = upload_save_img_basic(
        'logotipo',
        'logo-corretor-construtora-' . $idConstrutora,
        400,
        400,
        'fit',
        90,
        $idConstrutora,
        'CORRETORES_CONSTRUTORAS'
    );

    if (!$logoSalva) {
        if ($action === 'adicionar') {
            BaseModel::delete(CorretorConstrutora::getTable(), $idConstrutora);
        }
        respondJson(422, ['status' => '0', 'message' => 'Não foi possível salvar o logotipo enviado.']);
    }
}

respondJson(200, [
    'status' => '1',
    'message' => $action === 'editar' ? 'Construtora atualizada com sucesso.' : 'Construtora cadastrada com sucesso.',
    'id_construtora' => $idConstrutora,
    'permalink' => $permalink,
    'redirect' => route('dashboard-minhas-construtoras'),
]);