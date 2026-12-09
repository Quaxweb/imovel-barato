<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require __DIR__ . '/../../config.php';
require APP_CLASS . 'Class.loginUsuario.php';
require APP_CLASS . 'Class.anuncianteContext.php';
require_once APP_MODELS . 'BaseModel.php';
require APP_MODELS . 'AnuncianteConta.php';

use App\Models\AnuncianteConta;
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
$csrfSession = (string) ($_SESSION['csrf_corretor'] ?? '');
if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida. Atualize a página e tente novamente.']);
}

$anuncianteContext = new AnuncianteContext($idUsuario);
$contaCorretor = $anuncianteContext->getContaCorretor();
if (!$contaCorretor) {
    respondJson(403, ['status' => '0', 'message' => 'Apenas contas do tipo Corretor podem cadastrar construtoras neste fluxo.']);
}

$nomeFantasia = trim(strip_tags((string) ($_POST['nome_fantasia'] ?? '')));
$razaoSocial = trim(strip_tags((string) ($_POST['razao_social'] ?? '')));
$nomeResponsavel = trim(strip_tags((string) ($_POST['nome_responsavel'] ?? '')));
$celular = trim(strip_tags((string) ($_POST['celular'] ?? '')));
$endereco = trim(strip_tags((string) ($_POST['endereco'] ?? '')));
$numero = trim(strip_tags((string) ($_POST['numero'] ?? '')));
$bairro = trim(strip_tags((string) ($_POST['bairro'] ?? '')));
$cidade = max(0, (int) ($_POST['cidade'] ?? 0));
$uf = strtoupper(substr(trim(strip_tags((string) ($_POST['uf'] ?? ''))), 0, 2));
$cep = trim(strip_tags((string) ($_POST['cep'] ?? '')));
$site = trim(strip_tags((string) ($_POST['site'] ?? '')));
$descricao = trim(strip_tags((string) ($_POST['descricao'] ?? '')));

$errors = [];
if ($nomeFantasia === '') {
    $errors[] = 'Nome fantasia é obrigatório.';
}
if ($razaoSocial === '') {
    $razaoSocial = $nomeFantasia;
}
if ($nomeResponsavel === '') {
    $nomeResponsavel = trim((string) ($contaCorretor->nome ?? $clienteLogin->getNome()));
}
if ($uf === '') {
    $uf = 'SC';
}
if (mb_strlen($nomeFantasia) > 80) {
    $errors[] = 'Nome fantasia deve ter no máximo 80 caracteres.';
}
if (mb_strlen($razaoSocial) > 80) {
    $errors[] = 'Razão social deve ter no máximo 80 caracteres.';
}

if (!empty($errors)) {
    respondJson(422, ['status' => '0', 'message' => implode('<br>', $errors)]);
}

$idConta = (int) $contaCorretor->id;
$planoId = (int) ($contaCorretor->id_plano ?? 0);
$limiteConstrutoras = max(0, (int) ($contaCorretor->qtd_construtoras ?? 0));

BaseModel::query('START TRANSACTION');

BaseModel::getRow("SELECT id FROM {$tables['ANUNCIANTE_CONTAS']} WHERE id = {$idConta} AND status = 1 FOR UPDATE");
$uso = AnuncianteConta::getUsage($idConta);
if ($limiteConstrutoras <= 0 || (int) ($uso['construtoras'] ?? 0) >= $limiteConstrutoras) {
    BaseModel::query('ROLLBACK');
    respondJson(422, ['status' => '0', 'message' => 'A sua conta já atingiu o limite de '.$limiteConstrutoras.' construtoras.']);
}

$permalink = clean_string($nomeFantasia);
if ($permalink === '') {
    $permalink = 'construtora';
}

$permalinkEscaped = BaseModel::escape($permalink);
$permalinkExistente = (int) BaseModel::getVar("SELECT COUNT(*) FROM {$tables['CONSTRUTORAS']} WHERE permalink = '{$permalinkEscaped}'")
    + (int) BaseModel::getVar("SELECT COUNT(*) FROM {$tables['CORRETORES_CONSTRUTORAS']} WHERE permalink = '{$permalinkEscaped}'");
if ($permalinkExistente > 0) {
    $permalink .= '-' . time();
}

$emailPortal = trim((string) $clienteLogin->getEmail());
$dadosConstrutora = [
    'razao_social' => $razaoSocial,
    'nome_fantasia' => $nomeFantasia,
    'permalink' => $permalink,
    'nome_responsavel' => $nomeResponsavel,
    'cargo' => 'Corretor',
    'email' => $emailPortal,
    'email_cobranca' => $emailPortal,
    'email_propostas' => $emailPortal,
    'status' => 1,
    'celular' => $celular,
    'id_plano' => $planoId,
    'qtd_anuncios_destaques' => 0,
    'dia_vencimento' => 10,
    'endereco' => $endereco,
    'numero' => $numero,
    'bairro' => $bairro,
    'cidade' => $cidade,
    'uf' => $uf,
    'cep' => $cep,
    'site' => $site,
    'descricao' => $descricao,
];

$insertConstrutora = BaseModel::insert($tables['CONSTRUTORAS'], $dadosConstrutora);
if ($insertConstrutora === false) {
    BaseModel::query('ROLLBACK');
    respondJson(500, ['status' => '0', 'message' => 'Não foi possível cadastrar a construtora.']);
}

$idConstrutora = BaseModel::lastInsertId();
if ($idConstrutora <= 0) {
    BaseModel::query('ROLLBACK');
    respondJson(500, ['status' => '0', 'message' => 'Não foi possível identificar a construtora criada.']);
}

$insertVinculo = BaseModel::insert($tables['ANUNCIANTE_CONTAS_CONSTRUTORAS'], [
    'id_conta' => $idConta,
    'id_construtora' => $idConstrutora,
    'status' => 1,
]);

if ($insertVinculo === false) {
    BaseModel::query('ROLLBACK');
    respondJson(500, ['status' => '0', 'message' => 'Não foi possível vincular a construtora à conta.']);
}

BaseModel::query('COMMIT');

respondJson(200, [
    'status' => '1',
    'message' => 'Construtora cadastrada com sucesso.',
    'id_construtora' => $idConstrutora,
    'redirect' => route('dashboard-meus-empreendimentos', ['id_construtora' => $idConstrutora]),
]);
