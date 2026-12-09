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

function executeGroqChatCompletion(string $groqApiKey, array $body): array {
    $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return ['httpCode' => 0, 'responseRaw' => '', 'curlError' => 'Falha ao serializar JSON'];
    }

    $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $groqApiKey,
        ],
        CURLOPT_POSTFIELDS => $json,
    ]);

    $responseRaw = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    return [
        'httpCode' => $httpCode,
        'responseRaw' => (string) ($responseRaw ?: ''),
        'curlError' => (string) $curlError,
    ];
}

function parseGroqErrorMessage(string $responseRaw): string {
    if ($responseRaw === '') {
        return '';
    }

    $data = json_decode($responseRaw, true);
    if (is_array($data) && isset($data['error']['message'])) {
        return trim((string) $data['error']['message']);
    }

    return '';
}

function extractRetryAfterSeconds(string $message): float {
    if ($message === '') {
        return 0.0;
    }

    if (preg_match('/try\s+again\s+in\s+([0-9]+(?:\.[0-9]+)?)s/i', $message, $m)) {
        $seconds = (float) $m[1];
        if ($seconds < 0.2) {
            $seconds = 0.2;
        }
        if ($seconds > 8.0) {
            $seconds = 8.0;
        }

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

global $_param;
$groqApiKey = trim((string) ($_param['groq-api-key'] ?? ''));

if ($groqApiKey === '') {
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

$compoundModel = 'groq/compound-mini';

$promptSistema = 'Você é um pesquisador imobiliário do Brasil. Use web search e retorne apenas JSON válido, sem markdown e sem texto extra. Não invente dados.';

$promptUsuario = <<<PROMPT
Empreendimento: {$titulo} {$construtoraMencao}.
Retorne somente JSON com as chaves:
incorporacao, descricao, cep, estado, cidade, bairro, endereco, numero, observacoes.
Regras:
- estado em UF (SC, SP...)
- cep com 8 dígitos
- se não souber, retornar string vazia
PROMPT;

$body = [
    'model' => $compoundModel,
    'temperature' => 0.1,
    'max_tokens' => 380,
    'messages' => [
        ['role' => 'system', 'content' => $promptSistema],
        ['role' => 'user', 'content' => $promptUsuario],
    ],
    'compound_custom' => [
        'tools' => [
            'enabled_tools' => ['web_search'],
        ],
    ],
    'search_settings' => [
        'country' => 'brazil',
    ],
];

$exec = executeGroqChatCompletion($groqApiKey, $body);
$responseRaw = (string) ($exec['responseRaw'] ?? '');
$httpCode = (int) ($exec['httpCode'] ?? 0);
$curlError = (string) ($exec['curlError'] ?? '');

if ($httpCode === 413) {
    // Fallback com prompt mais enxuto para evitar rejeição por payload grande.
    $bodyFallback = [
        'model' => $compoundModel,
        'temperature' => 0.1,
        'max_tokens' => 240,
        'messages' => [
            [
                'role' => 'system',
                'content' => 'Pesquisador imobiliário brasileiro. Retorne apenas JSON válido. Não invente dados.',
            ],
            [
                'role' => 'user',
                'content' => "Empreendimento: {$titulo}. Construtora: {$nomeConstrutora}. Retorne JSON com: incorporacao, descricao, cep, estado, cidade, bairro, endereco, numero, observacoes.",
            ],
        ],
        'compound_custom' => [
            'tools' => [
                'enabled_tools' => ['web_search'],
            ],
        ],
        'search_settings' => [
            'country' => 'brazil',
        ],
    ];

    $exec = executeGroqChatCompletion($groqApiKey, $bodyFallback);
    $responseRaw = (string) ($exec['responseRaw'] ?? '');
    $httpCode = (int) ($exec['httpCode'] ?? 0);
    $curlError = (string) ($exec['curlError'] ?? '');
}

if ($httpCode === 429) {
    $rateLimitMessage = parseGroqErrorMessage($responseRaw);
    $retryAfterSeconds = extractRetryAfterSeconds($rateLimitMessage);

    if ($retryAfterSeconds > 0) {
        usleep((int) round($retryAfterSeconds * 1000000));
    }

    // Segunda tentativa com payload menor para reduzir consumo de tokens por minuto.
    $bodyRateLimitFallback = [
        'model' => $compoundModel,
        'temperature' => 0.1,
        'max_tokens' => 180,
        'messages' => [
            [
                'role' => 'system',
                'content' => 'Especialista em mercado imobiliário brasileiro. Retorne apenas JSON válido. Não invente dados.',
            ],
            [
                'role' => 'user',
                'content' => "Empreendimento: {$titulo}. Construtora: {$nomeConstrutora}. Preencha JSON: incorporacao, descricao, cep, estado, cidade, bairro, endereco, numero, observacoes.",
            ],
        ],
        'compound_custom' => [
            'tools' => [
                'enabled_tools' => ['web_search'],
            ],
        ],
        'search_settings' => [
            'country' => 'brazil',
        ],
    ];

    $exec = executeGroqChatCompletion($groqApiKey, $bodyRateLimitFallback);
    $responseRaw = (string) ($exec['responseRaw'] ?? '');
    $httpCode = (int) ($exec['httpCode'] ?? 0);
    $curlError = (string) ($exec['curlError'] ?? '');
}

if ($curlError !== '') {
    respondJson(500, ['status' => '0', 'message' => 'Falha ao consultar IA. Tente novamente.']);
}

$responseData = json_decode((string) $responseRaw, true);
if (!is_array($responseData) || $httpCode >= 400) {
    $apiMessage = '';
    if (isset($responseData['error']['message'])) {
        $apiMessage = trim((string) $responseData['error']['message']);
    }

    if ($httpCode === 429) {
        $retryAfterSeconds = extractRetryAfterSeconds($apiMessage);
        $friendlyMessage = 'A IA está com alto volume de uso neste momento. Tente novamente em alguns segundos.';

        if ($retryAfterSeconds > 0) {
            $friendlyMessage = 'A IA está com alto volume de uso. Aguarde cerca de ' . number_format($retryAfterSeconds, 1, ',', '.') . 's e tente novamente.';
            header('Retry-After: ' . (string) max(1, (int) ceil($retryAfterSeconds)));
        }

        respondJson(429, [
            'status' => '0',
            'message' => $friendlyMessage,
            'details' => $apiMessage,
        ]);
    }

    respondJson(502, [
        'status' => '0',
        'message' => $apiMessage !== '' ? $apiMessage : 'A IA não respondeu no formato esperado.',
    ]);
}

$content = (string) ($responseData['choices'][0]['message']['content'] ?? '');
$ai = decodeAiJsonContent($content);

if (!is_array($ai)) {
    respondJson(502, ['status' => '0', 'message' => 'Não foi possível interpretar a resposta da IA.']);
}

$descricao = cleanAiField($ai['descricao'] ?? '', 3000);
$incorporacao = cleanAiField($ai['incorporacao'] ?? '', 180);
$cep = cleanAiField($ai['cep'] ?? '', 9);
$cidade = cleanAiField($ai['cidade'] ?? '', 120);
$bairro = cleanAiField($ai['bairro'] ?? '', 120);
$endereco = cleanAiField($ai['endereco'] ?? '', 180);
$numero = cleanAiField($ai['numero'] ?? '', 30);
$estado = normalizeEstadoSigla($ai['estado'] ?? '');
$observacoes = cleanAiField($ai['observacoes'] ?? '', 300);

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
        'status' => '0',
        'message' => 'Não encontrei informações confiáveis para preencher automaticamente.',
    ]);
}

respondJson(200, [
    'status' => '1',
    'message' => 'Sugestões encontradas. Confira os dados antes de salvar.',
    'data' => [
        'incorporacao' => $incorporacao,
        'descricao' => $descricao,
        'cep' => $cep,
        'estado' => $estado,
        'cidade' => $cidade,
        'bairro' => $bairro,
        'endereco' => $endereco,
        'numero' => $numero,
        'observacoes' => $observacoes,
    ],
]);
