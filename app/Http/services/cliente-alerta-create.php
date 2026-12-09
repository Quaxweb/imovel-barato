<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require __DIR__ . '/../../config.php';
require APP_CLASS . 'Class.loginUsuario.php';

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

$csrfToken   = trim((string) ($_POST['csrf_token'] ?? ''));
$csrfSession = (string) ($_SESSION['csrf_cliente_alerta'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida.']);
}

$clienteLogin = new LoginUsuario();

if (!$clienteLogin->usuarioLogado()) {
    respondJson(401, ['status' => '0', 'require_login' => '1', 'message' => 'É necessário fazer login.']);
}

$idUsuario = (int) ($_SESSION[$clienteLogin->prefixoChaves . 'id'] ?? 0);

if ($idUsuario <= 0) {
    respondJson(401, ['status' => '0', 'require_login' => '1', 'message' => 'Sessão inválida.']);
}

$estado = strtolower(trim((string) ($_POST['estado'] ?? '')));
$cidade = clean_string((string) ($_POST['cidade'] ?? ''));
$bairro = clean_string((string) ($_POST['bairro'] ?? ''));
$rua    = clean_string((string) ($_POST['rua'] ?? ''));

if ($estado === '' && $cidade === '' && $bairro === '' && $rua === '') {
    respondJson(422, ['status' => '0', 'message' => 'Não é possível criar um alerta sem definir uma localização.']);
}

$precoMin     = max(0, (int) ($_POST['preco_min'] ?? 0));
$precoMax     = max(0, (int) ($_POST['preco_max'] ?? 0));
$quartosMin   = max(0, (int) ($_POST['quartos_min'] ?? 0));
$banheirosMin = max(0, (int) ($_POST['banheiros_min'] ?? 0));
$garagensMin  = max(0, (int) ($_POST['garagens_min'] ?? 0));
$caracteristicas = preg_replace('/[^0-9\-]/', '', trim((string) ($_POST['caracteristicas'] ?? '')));

if ($precoMax > 0 && $precoMax < $precoMin) {
    respondJson(422, ['status' => '0', 'message' => 'O valor máximo deve ser maior que o valor mínimo.']);
}

$nomeAlerta = trim((string) ($_POST['nome_alerta'] ?? ''));

if ($nomeAlerta === '') {
    $partesNome = array_filter([$rua, $bairro, $cidade, strtoupper($estado)], static function ($item) {
        return trim((string) $item) !== '';
    });

    $nomeAlerta = !empty($partesNome)
        ? implode(' - ', $partesNome)
        : 'Alerta de imóveis';
}

$nomeAlerta = mb_substr($nomeAlerta, 0, 190, 'UTF-8');

$estadoEsc = $db->escape($estado);
$cidadeEsc = $db->escape($cidade);
$bairroEsc = $db->escape($bairro);
$ruaEsc    = $db->escape($rua);
$nomeEsc   = $db->escape($nomeAlerta);

$sqlAlertaExistente = "
    SELECT id
    FROM {$tables['USUARIOS_PORTAL_ALERTAS']}
    WHERE id_usuario = '{$idUsuario}'
      AND estado = '{$estadoEsc}'
      AND cidade = '{$cidadeEsc}'
      AND bairro = '{$bairroEsc}'
      AND rua = '{$ruaEsc}'
      AND preco_min = '{$precoMin}'
      AND preco_max = '{$precoMax}'
      AND quartos_min = '{$quartosMin}'
      AND banheiros_min = '{$banheirosMin}'
      AND garagens_min = '{$garagensMin}'
      AND caracteristicas = '{$db->escape($caracteristicas)}'
    LIMIT 1
";

$idExistente = (int) $db->get_var($sqlAlertaExistente);

if ($idExistente > 0) {
    respondJson(200, [
        'status'    => '1',
        'alerta_id' => $idExistente,
        'message'   => 'Você já possui um alerta ativo para essa busca.'
    ]);
}

$array_data = [
    'id_usuario'    => $idUsuario,
    'nome_alerta'   => $nomeAlerta,
    'estado'        => $estado,
    'cidade'        => $cidade,
    'bairro'        => $bairro,
    'rua'           => $rua,
    'preco_min'     => $precoMin,
    'preco_max'     => $precoMax,
    'quartos_min'   => $quartosMin,
    'banheiros_min' => $banheirosMin,
    'garagens_min'    => $garagensMin,
    'caracteristicas' => $caracteristicas,
    'ativo'           => 1
];

$db->insert($tables['USUARIOS_PORTAL_ALERTAS'], $array_data);

$idNovoAlerta = (int) $db->lastInsertId();

if ($idNovoAlerta <= 0) {
    respondJson(500, ['status' => '0', 'message' => 'Não foi possível criar o alerta no momento.']);
}

respondJson(200, [
    'status'    => '1',
    'alerta_id' => $idNovoAlerta,
    'message'   => 'Alerta criado com sucesso.'
]);
