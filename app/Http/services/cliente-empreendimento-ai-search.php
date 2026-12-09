<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require __DIR__ . '/../../config.php';
require APP_CLASS . 'Class.loginUsuario.php';
require APP_CLASS . 'Class.anuncianteContext.php';
require_once APP_MODELS . 'BaseModel.php';

use App\Models\BaseModel;

global $_param;



if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function respondJson(int $statusCode, array $payload): void {
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function cleanAiField($value, int $maxLen = 500): string {
    $text = trim(strip_tags((string) $value));
    if ($text === '') {
        return '';
    }

    if (function_exists('mb_substr')) {
        $text = mb_substr($text, 0, $maxLen, 'UTF-8');
    } else {
        $text = substr($text, 0, $maxLen);
    }

    return trim($text);
}

function cleanPromptInput($value, int $maxLen = 160): string {
    $text = trim(strip_tags((string) $value));
    if ($text === '') {
        return '';
    }

    // Compacta espaços para evitar payload desnecessariamente grande.
    $text = preg_replace('/\s+/u', ' ', $text) ?: '';

    if (function_exists('mb_substr')) {
        $text = mb_substr($text, 0, $maxLen, 'UTF-8');
    } else {
        $text = substr($text, 0, $maxLen);
    }

    return trim($text);
}

function normalizeEstadoSigla($value): string {
    $estado = strtoupper(trim((string) $value));
    if (strlen($estado) === 2 && preg_match('/^[A-Z]{2}$/', $estado)) {
        return strtolower($estado);
    }

    return '';
}

function decodeAiJsonContent(string $content): ?array {
    $raw = trim($content);
    if ($raw === '') {
        return null;
    }

    $raw = preg_replace('/^```(?:json)?\s*/i', '', $raw);
    $raw = preg_replace('/\s*```$/', '', (string) $raw);

    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        return $decoded;
    }

    if (preg_match('/\{.*\}/s', $raw, $m)) {
        $decoded = json_decode($m[0], true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }

    return null;
}

function executeGeminiGenerateContent(string $apiKey, string $model, array $body): array {
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . urlencode($model) . ':generateContent?key=' . urlencode($apiKey);

    $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return ['httpCode' => 0, 'responseRaw' => '', 'curlError' => 'Falha ao serializar JSON'];
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 45,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => $json,
    ]);

    $responseRaw = curl_exec($ch);
    $httpCode    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError   = curl_error($ch);
    curl_close($ch);

    return [
        'httpCode'    => $httpCode,
        'responseRaw' => (string) ($responseRaw ?: ''),
        'curlError'   => (string) $curlError,
    ];
}

function parseGeminiErrorMessage(string $responseRaw): string {
    if ($responseRaw === '') {
        return '';
    }

    $data = json_decode($responseRaw, true);
    if (is_array($data) && isset($data['error']['message'])) {
        return trim((string) $data['error']['message']);
    }

    return '';
}

function normalizeGeminiFriendlyErrorMessage(string $message): string {
    $normalized = strtolower(trim($message));

    if (
        $normalized !== '' && (
            strpos($normalized, 'currently experiencing high demand') !== false ||
            strpos($normalized, 'spikes in demand') !== false ||
            strpos($normalized, 'high demand') !== false
        )
    ) {
        return 'Indisponível no momento. Tente mais tarde.';
    }

    return $message;
}

function extractRetryAfterSeconds(string $message): float {
    if ($message === '') {
        return 0.0;
    }

    if (preg_match('/([0-9]+(?:\.[0-9]+)?)\s*s/i', $message, $m)) {
        $seconds = (float) $m[1];
        if ($seconds < 0.5) $seconds = 0.5;
        if ($seconds > 10.0) $seconds = 10.0;
        return $seconds;
    }

    return 0.0;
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
$csrfSession = (string) ($_SESSION['csrf_empreendimento'] ?? '');
if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida. Atualize a página e tente novamente.']);
}

$anuncianteContext = new AnuncianteContext($idUsuario);
$idConstrutora = $anuncianteContext->getConstrutoraAtivaId((int) ($_POST['id_construtora'] ?? 0));
$idConstrutoraCorretor = (int) ($_POST['id_construtora_corretor'] ?? 0);
$nomeConstrutora = '';

if ($idConstrutoraCorretor > 0 && $anuncianteContext->isCorretor()) {
    $contaCorretor = $anuncianteContext->getContaCorretor();
    $construtoraCorretor = BaseModel::find($tables['CORRETORES_CONSTRUTORAS'])
        ->select('nome')
        ->where('id', $idConstrutoraCorretor)
        ->where('id_conta', (int) ($contaCorretor->id ?? 0))
        ->where('status', 1)
        ->first();

    if ($construtoraCorretor) {
        $nomeConstrutora = trim((string) ($construtoraCorretor->nome ?? ''));
    } else {
        $idConstrutoraCorretor = 0;
    }
}

if ($idConstrutora <= 0 && $idConstrutoraCorretor <= 0) {
    respondJson(403, ['status' => '0', 'message' => 'Você não possui permissão para usar este recurso.']);
}

$titulo = cleanPromptInput($_POST['titulo'] ?? '', 160);
if ($titulo === '' || mb_strlen($titulo) < 3) {
    respondJson(422, ['status' => '0', 'message' => 'Informe um nome válido do empreendimento.']);
}


$geminiApiKey = trim((string) ($_param['gemini-api-key'] ?? ''));

if ($geminiApiKey === '') {
    respondJson(500, ['status' => '0', 'message' => 'Chave da IA não configurada.']);
}

// Buscar nome da construtora tradicional para enriquecer o prompt
if ($idConstrutora > 0) {
    $qConst = BaseModel::getRow("
        SELECT nome_fantasia, razao_social
        FROM {$tables['CONSTRUTORAS']}
        WHERE id = " . (int) $idConstrutora . "
        LIMIT 1
    ");

    if ($qConst) {
        $nomeConstrutora = trim((string) ($qConst->nome_fantasia ?? ''));
        if ($nomeConstrutora === '') {
            $nomeConstrutora = trim((string) ($qConst->razao_social ?? ''));
        }
    }
}

// Também aceitar nome enviado via POST (opcional, para contexto extra do frontend)
$nomeConstrutoraPOST = cleanPromptInput($_POST['nome_construtora'] ?? '', 120);
if ($nomeConstrutoraPOST !== '') {
    $nomeConstrutora = $nomeConstrutoraPOST;
}

$construtoraMencao = $nomeConstrutora !== '' ? "da construtora \"{$nomeConstrutora}\"" : '';

$geminiModel = 'gemini-2.5-flash';

$promptSistema = 'Você é um pesquisador imobiliário do Brasil. Use Google Search para buscar informações reais e atuais sobre o empreendimento. Retorne apenas JSON válido, sem markdown e sem texto extra. Não invente dados.';

$promptUsuario = <<<PROMPT
Pesquise o empreendimento imobiliário "{$titulo}" {$construtoraMencao} e retorne somente este JSON:
{"incorporacao":"","descricao":"","cep":"","estado":"","cidade":"","bairro":"","endereco":"","numero":"","observacoes":""}
Regras: estado em UF (SC, SP...), cep com 8 dígitos, string vazia se não souber.
PROMPT;

$body = [
    'systemInstruction' => [
        'parts' => [['text' => $promptSistema]],
    ],
    'contents' => [
        [
            'role'  => 'user',
            'parts' => [['text' => $promptUsuario]],
        ],
    ],
    'tools' => [
        ['googleSearch' => (object)[]],
    ],
    'generationConfig' => [
        'temperature'     => 0.1,
        'maxOutputTokens' => 1500,
    ],
];

$exec        = executeGeminiGenerateContent($geminiApiKey, $geminiModel, $body);
$responseRaw = (string) ($exec['responseRaw'] ?? '');
$httpCode    = (int) ($exec['httpCode'] ?? 0);
$curlError   = (string) ($exec['curlError'] ?? '');

if ($curlError !== '') {
    respondJson(500, ['status' => '0', 'message' => 'Falha ao consultar IA. Tente novamente.']);
}

if ($httpCode === 429) {
    $rateLimitMessage  = parseGeminiErrorMessage($responseRaw);
    $retryAfterSeconds = extractRetryAfterSeconds($rateLimitMessage);

    if ($retryAfterSeconds > 0) {
        usleep((int) round($retryAfterSeconds * 1000000));
    }

    // Segunda tentativa após aguardar o rate limit
    $exec        = executeGeminiGenerateContent($geminiApiKey, $geminiModel, $body);
    $responseRaw = (string) ($exec['responseRaw'] ?? '');
    $httpCode    = (int) ($exec['httpCode'] ?? 0);
    $curlError   = (string) ($exec['curlError'] ?? '');
}

$responseData = json_decode((string) $responseRaw, true);

if (!is_array($responseData) || $httpCode >= 400) {
    $apiMessage = '';
    if (isset($responseData['error']['message'])) {
        $apiMessage = trim((string) $responseData['error']['message']);
    }

    if ($apiMessage === '') {
        $apiMessage = parseGeminiErrorMessage($responseRaw);
    }

    $apiMessage = normalizeGeminiFriendlyErrorMessage($apiMessage);

    if ($httpCode === 429) {
        respondJson(429, [
            'status'  => '0',
            'message' => 'A IA está com alto volume de uso. Tente novamente em alguns segundos.',
            'details' => $apiMessage,
        ]);
    }

    respondJson(502, [
        'status'  => '0',
        'message' => $apiMessage !== '' ? $apiMessage : 'A IA não respondeu no formato esperado.',
    ]);
}

// Verifica se o Gemini bloqueou o conteúdo
if (empty($responseData['candidates'])) {
    $blockReason = (string) ($responseData['promptFeedback']['blockReason'] ?? '');
    $msg = $blockReason !== '' ? "Conteúdo bloqueado: {$blockReason}" : 'A IA não retornou resultados.';
    respondJson(502, ['status' => '0', 'message' => $msg]);
}

// Gemini retorna: candidates[0].content.parts[0].text
$content = (string) ($responseData['candidates'][0]['content']['parts'][0]['text'] ?? '');
$ai = decodeAiJsonContent($content);

if (!is_array($ai)) {
    respondJson(502, ['status' => '0', 'message' => 'Não foi possível interpretar a resposta da IA.']);
}

// Incorporação: só preenche se o valor retornado for numérico
$incorporacaoRaw = cleanAiField($ai['incorporacao'] ?? '', 180);
$incorporacao = '';
$incorporacaoNumeros = preg_replace('/\D/', '', $incorporacaoRaw);
if ($incorporacaoNumeros !== '') {
    $incorporacao = $incorporacaoNumeros;
}

// Observações sem limite de corte (vem completa)
$observacoes = cleanAiField($ai['observacoes'] ?? '', 8000);

// Descrição = texto conceitual + observações (que traz dados técnicos relevantes)
$descricaoBase = cleanAiField($ai['descricao'] ?? '', 3000);
if ($observacoes !== '') {
    $descricao = $descricaoBase !== '' ? $descricaoBase . "\n\n" . $observacoes : $observacoes;
} else {
    $descricao = $descricaoBase;
}

$cep        = cleanAiField($ai['cep'] ?? '', 9);
$cidade     = cleanAiField($ai['cidade'] ?? '', 120);
$bairro     = cleanAiField($ai['bairro'] ?? '', 120);
$endereco   = cleanAiField($ai['endereco'] ?? '', 180);
$numero     = cleanAiField($ai['numero'] ?? '', 30);
$estado     = normalizeEstadoSigla($ai['estado'] ?? '');

if ($cep !== '') {
    $cep = preg_replace('/\D/', '', $cep);
    if (strlen($cep) === 8) {
        $cep = substr($cep, 0, 5) . '-' . substr($cep, 5);
    } else {
        $cep = '';
    }
}

$preenchidos = 0;
foreach ([$incorporacao, $descricao, $cep, $estado, $cidade, $bairro, $endereco, $numero] as $v) {
    if (trim((string) $v) !== '') {
        $preenchidos++;
    }
}

if ($preenchidos === 0) {
    respondJson(200, [
        'status'    => '0',
        'message'   => 'Não encontrei informações confiáveis para preencher automaticamente.',
    ]);
}

respondJson(200, [
    'status' => '1',
    'data' => [
        'incorporacao' => $incorporacao,
        'descricao' => $descricao,
        'cep'       => $cep,
        'estado'    => $estado,
        'cidade'    => $cidade,
        'bairro'    => $bairro,
        'endereco'  => $endereco,
        'numero'    => $numero,
    ],
]);
