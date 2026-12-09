<?php
/*
CPANEL (Cron Job) - executar 1x por dia:

curl -s -o /dev/null "https://diretonaplanta.com.br/app/Cron/disparar-alertas-imoveis.php?token=664bfcebbf3bd3e6c78978004f6695a136cae77dc93fb4e0cf37f3747854386c"

*/

require_once __DIR__ . '/../config.php';

if (!function_exists('cron_alertas_imoveis_token')) {
    header('Content-Type: text/plain; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    echo "[ERRO] Helper de token do cron nao encontrado." . PHP_EOL;
    exit;
}

$outputMode = strtolower(trim((string) ($_GET['mode'] ?? 'text')));
if ($outputMode !== 'json') {
    $outputMode = 'text';
}

$isCli = (PHP_SAPI === 'cli');

if (!$isCli) {
    if ($outputMode === 'json') {
        header('Content-Type: application/json; charset=UTF-8');
    } else {
        header('Content-Type: text/plain; charset=UTF-8');
    }

    header('X-Content-Type-Options: nosniff');
}

$agora = date('Y-m-d H:i:s');
$cronLogs = [];
$cronLogPersistido = false;


function cronAlertasOut(string $message): void {
    global $outputMode, $cronLogs;

    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message;
    $cronLogs[] = $line;

    if ($outputMode === 'text') {
        echo $line . PHP_EOL;
    }
}

function cronAlertasPersistirLogArquivo(): void {
    global $cronLogs, $cronLogPersistido;

    if ($cronLogPersistido) {
        return;
    }

    $cronLogPersistido = true;

    $dirLog = defined('APP_LOGS') ? rtrim((string) APP_LOGS, '/\\') : '';
    if ($dirLog === '') {
        return;
    }

    if (!is_dir($dirLog)) {
        @mkdir($dirLog, 0775, true);
    }

    if (!is_dir($dirLog) || !is_writable($dirLog)) {
        return;
    }

    $arquivoLog = $dirLog . DIRECTORY_SEPARATOR . 'cron-alertas-imoveis-' . date('Y-m-d') . '.log';
    $header = str_repeat('-', 72) . PHP_EOL;
    $header .= '[' . date('Y-m-d H:i:s') . '] Inicio da execucao' . PHP_EOL;

    $linhas = empty($cronLogs)
        ? ['[' . date('Y-m-d H:i:s') . '] Sem mensagens de processamento.']
        : $cronLogs;

    $conteudo = $header . implode(PHP_EOL, $linhas) . PHP_EOL;
    $conteudo .= '[' . date('Y-m-d H:i:s') . '] Fim da execucao' . PHP_EOL . PHP_EOL;

    @file_put_contents($arquivoLog, $conteudo, FILE_APPEND);
}

function cronAlertasRespond(int $statusCode, array $payload): void {
    global $outputMode;

    cronAlertasPersistirLogArquivo();

    if ($outputMode === 'json') {
        http_response_code($statusCode);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    exit;
}

function cronAlertasNormalizarListaIds(string $listaIds): array {
    $listaIds = trim($listaIds);
    if ($listaIds === '') {
        return [];
    }

    $partes = preg_split('/[^0-9]+/', $listaIds, -1, PREG_SPLIT_NO_EMPTY);
    if (empty($partes)) {
        return [];
    }

    $ids = [];
    foreach ($partes as $parte) {
        $id = (int) $parte;
        if ($id > 0) {
            $ids[] = $id;
        }
    }

    $ids = array_values(array_unique($ids));
    sort($ids, SORT_NUMERIC);

    return $ids;
}

function cronAlertasMontarNomeAlerta(object $alerta): string {
    $nome = trim((string) ($alerta->nome_alerta ?? ''));
    if ($nome !== '') {
        return $nome;
    }

    $partes = [];

    $rua = trim((string) ($alerta->rua ?? ''));
    $bairro = trim((string) ($alerta->bairro ?? ''));
    $cidade = trim((string) ($alerta->cidade ?? ''));
    $estado = strtoupper(trim((string) ($alerta->estado ?? '')));

    if ($rua !== '') {
        $partes[] = str_replace('-', ' ', $rua);
    }

    if ($bairro !== '') {
        $partes[] = str_replace('-', ' ', $bairro);
    }

    if ($cidade !== '') {
        $partes[] = str_replace('-', ' ', $cidade);
    }

    if ($estado !== '') {
        $partes[] = $estado;
    }

    if (!empty($partes)) {
        return mb_convert_case(implode(' - ', $partes), MB_CASE_TITLE, 'UTF-8');
    }

    return 'Alerta de imoveis';
}

function cronAlertasMontarUrlImoveis(object $alerta): string {
    $pathParams = [];

    $estado = strtolower(trim((string) ($alerta->estado ?? '')));
    $cidade = trim((string) ($alerta->cidade ?? ''));
    $bairro = trim((string) ($alerta->bairro ?? ''));
    $rua = trim((string) ($alerta->rua ?? ''));

    if ($estado !== '') {
        $pathParams['estado'] = $estado;
    }

    if ($cidade !== '') {
        $pathParams['cidade'] = $cidade;
    }

    if ($rua === '' && $bairro !== '') {
        $pathParams['bairro'] = $bairro;
    }

    $getParams = [];

    if ($rua !== '') {
        $getParams['rua'] = $rua;
    }

    $precoMin = (int) ($alerta->preco_min ?? 0);
    $precoMax = (int) ($alerta->preco_max ?? 0);
    $quartosMin = (int) ($alerta->quartos_min ?? 0);
    $banheirosMin = (int) ($alerta->banheiros_min ?? 0);
    $garagensMin = (int) ($alerta->garagens_min ?? 0);
    $caracteristicas = trim((string) ($alerta->caracteristicas ?? ''));

    if ($precoMin > 0) {
        $getParams['preco-min'] = $precoMin;
    }

    if ($precoMax > 0) {
        $getParams['preco-max'] = $precoMax;
    }

    if ($quartosMin > 0) {
        $getParams['quartos'] = $quartosMin;
    }

    if ($banheirosMin > 0) {
        $getParams['banheiros'] = $banheirosMin;
    }

    if ($garagensMin > 0) {
        $getParams['garagens'] = $garagensMin;
    }

    if ($caracteristicas !== '') {
        $getParams['carac'] = $caracteristicas;
    }

    $getParams['ordem'] = 'relevantes';

    $urlBase = '';

    try {
        if (function_exists('safe_route')) {
            $urlBase = (string) safe_route('imoveis', $pathParams);
        }
    } catch (\Throwable $e) {
        $urlBase = '';
    }

    if ($urlBase === '') {
        $urlBase = rtrim((string) HTTP, '/') . '/imoveis-na-planta';

        if (!empty($pathParams)) {
            $urlBase .= '/' . implode('/', array_map('rawurlencode', array_values($pathParams)));
        }
    }

    if (!empty($getParams)) {
        $urlBase .= '?' . http_build_query($getParams);
    }

    return $urlBase;
}

function cronAlertasBuscarAlertasAtivos(): array {
    global $db, $tables;

    $sql = "
        SELECT
            ca.id,
            ca.id_usuario,
            ca.nome_alerta,
            ca.estado,
            ca.cidade,
            ca.bairro,
            ca.rua,
            ca.preco_min,
            ca.preco_max,
            ca.quartos_min,
            ca.banheiros_min,
            ca.garagens_min,
            ca.caracteristicas,
            ca.imoveis_notificados,
            ca.ultima_qtd_imoveis_notificada,
            ca.ultimo_envio_notificacao_em,
            up.nome AS nome_usuario,
            up.email,
            up.status AS status_usuario
        FROM {$tables['USUARIOS_PORTAL_ALERTAS']} ca
        INNER JOIN {$tables['USUARIOS_PORTAL']} up ON up.id = ca.id_usuario
        WHERE ca.ativo = 1
          AND up.status = 1
          AND IFNULL(up.email, '') <> ''
        ORDER BY ca.id ASC
    ";

    return $db->get_results($sql) ?: [];
}

function cronAlertasBuscarIdsImoveis(object $alerta): array {
    global $db, $tables;

    $where = ["i.status = 1"];

    $estado = strtolower(trim((string) ($alerta->estado ?? '')));
    $cidade = clean_string((string) ($alerta->cidade ?? ''));
    $bairro = clean_string((string) ($alerta->bairro ?? ''));
    $rua = clean_string((string) ($alerta->rua ?? ''));

    if ($estado !== '') {
        $where[] = "e.estado = '" . $db->escape($estado) . "'";
    }

    if ($cidade !== '') {
        $where[] = "e.busca_cidade = '" . $db->escape($cidade) . "'";
    }

    if ($bairro !== '') {
        if ($cidade !== '' && $estado !== '') {
            $buscaBairro = $cidade . '_' . $bairro . '_' . $estado;
            $where[] = "e.busca_bairro = '" . $db->escape($buscaBairro) . "'";
        } else {
            $where[] = "e.busca_bairro LIKE '%" . $db->escape($bairro) . "%'";
        }
    }

    if ($rua !== '') {
        $where[] = "e.busca_endereco LIKE '%" . $db->escape($rua) . "%'";
    }

    $precoMin = (int) ($alerta->preco_min ?? 0);
    $precoMax = (int) ($alerta->preco_max ?? 0);
    $quartosMin = (int) ($alerta->quartos_min ?? 0);
    $banheirosMin = (int) ($alerta->banheiros_min ?? 0);
    $garagensMin = (int) ($alerta->garagens_min ?? 0);

    if ($precoMin > 0) {
        $where[] = "i.preco >= {$precoMin}";
    }

    if ($precoMax > 0) {
        $where[] = "i.preco <= {$precoMax}";
    }

    if ($quartosMin > 0) {
        if ($quartosMin >= 4) {
            $where[] = "i.carac_quartos >= {$quartosMin}";
        } else {
            $where[] = "i.carac_quartos = {$quartosMin}";
        }
    }

    if ($banheirosMin > 0) {
        if ($banheirosMin >= 4) {
            $where[] = "i.carac_banheiros >= {$banheirosMin}";
        } else {
            $where[] = "i.carac_banheiros = {$banheirosMin}";
        }
    }

    if ($garagensMin > 0) {
        if ($garagensMin >= 4) {
            $where[] = "i.carac_garagens >= {$garagensMin}";
        } else {
            $where[] = "i.carac_garagens = {$garagensMin}";
        }
    }

    $caracteristicas = trim((string) ($alerta->caracteristicas ?? ''));
    if ($caracteristicas !== '') {
        $caracArray = preg_split('/[-,]+/', $caracteristicas, -1, PREG_SPLIT_NO_EMPTY);
        $caracArray = array_filter(array_map('intval', $caracArray), static function ($id) {
            return $id > 0;
        });

        if (!empty($caracArray)) {
            $caracConditions = [];
            foreach ($caracArray as $carac) {
                $caracConditions[] = "FIND_IN_SET('{$carac}', e.caracteristicas_imovel) > 0";
            }

            $where[] = '(' . implode(' OR ', $caracConditions) . ')';
        }
    }

    $whereClause = implode(' AND ', $where);

    $sql = "
        SELECT DISTINCT i.id
        FROM {$tables['IMOVEIS']} i
        LEFT JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
        WHERE {$whereClause}
        ORDER BY i.id ASC
    ";

    $rows = $db->get_results($sql) ?: [];

    $ids = [];
    foreach ($rows as $row) {
        $id = (int) ($row->id ?? 0);
        if ($id > 0) {
            $ids[] = $id;
        }
    }

    $ids = array_values(array_unique($ids));
    sort($ids, SORT_NUMERIC);

    return $ids;
}

function cronAlertasEnviarEmailNovidades(object $alerta, array $idsNovos, int $totalImoveis, string $urlImoveis): bool {
    $email = strtolower(trim((string) ($alerta->email ?? '')));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $nomeUsuario = trim((string) ($alerta->nome_usuario ?? 'Cliente'));
    if ($nomeUsuario === '') {
        $nomeUsuario = 'Cliente';
    }

    $nomeAlerta  = cronAlertasMontarNomeAlerta($alerta);
    $totalNovos  = count($idsNovos ?? []);
    $pluralNovos = $totalNovos > 1 ? 's' : '';
    $pluralImovel= $totalNovos > 1 ? 'is' : 'l';

    $assunto = TITLE_SHORT . ' - Novos imóveis no seu alerta';

    $mensagem = '
        <h3>Tem novidade no seu alerta de imóveis</h3>
        <p>Olá, <strong>' . $nomeUsuario . '</strong>.</p>
        <p>Encontramos <strong>' . $totalNovos . ' novo' . $pluralNovos . ' imóve' . $pluralImovel . '</strong> para o alerta <strong>' . $nomeAlerta . '</strong>.</p>
        <p>Agora sua busca possui <strong>' . $totalImoveis . ' imóve' . $pluralImovel . '</strong> no total.</p>
        <p style="margin: 24px 0;">
            <a href="' . $urlImoveis . '" target="_blank" rel="noopener" style="display:inline-block;padding:12px 18px;background:#ff2c50;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:700;">Ver imóveis do alerta</a>
        </p>
    ';

    return (bool) SendMailCliente($email, $assunto, $mensagem, false);
}

function cronAlertasAtualizarEstadoNotificado(int $idAlerta, array $idsNotificadosAtualizados, int $totalImoveis, string $agoraExecucao): bool {
    global $db, $tables;

    $idsNotificadosAtualizados = array_values(array_unique(array_map('intval', $idsNotificadosAtualizados)));
    $idsNotificadosAtualizados = array_filter($idsNotificadosAtualizados, static function ($id) {
        return $id > 0;
    });
    sort($idsNotificadosAtualizados, SORT_NUMERIC);

    $dadosUpdate = [
        'imoveis_notificados' => implode(',', $idsNotificadosAtualizados),
        'ultima_qtd_imoveis_notificada' => $totalImoveis,
        'ultimo_envio_notificacao_em' => $agoraExecucao,
    ];

    $update = $db->update($tables['USUARIOS_PORTAL_ALERTAS'], $dadosUpdate, [
        'id' => $idAlerta,
    ]);

    return $update !== false;
}

function executarCronAlertasImoveis(string $agoraExecucao): array {
    $alertas = cronAlertasBuscarAlertasAtivos();

    if (empty($alertas)) {
        cronAlertasOut('Nenhum alerta ativo encontrado para processamento.');

        return [
            'total_alertas_lidos' => 0,
            'total_alertas_com_novidades' => 0,
            'total_alertas_sem_novidades' => 0,
            'total_emails_enviados' => 0,
            'total_erros_envio' => 0,
            'total_falhas_persistencia' => 0,
            'total_imoveis_novos_notificados' => 0,
            'possui_processamento' => false,
        ];
    }

    $totalAlertasLidos = 0;
    $totalAlertasComNovidades = 0;
    $totalAlertasSemNovidades = 0;
    $totalEmailsEnviados = 0;
    $totalErrosEnvio = 0;
    $totalFalhasPersistencia = 0;
    $totalImoveisNovosNotificados = 0;

    foreach ($alertas as $alerta) {
        $idAlerta = (int) ($alerta->id ?? 0);
        $idUsuario = (int) ($alerta->id_usuario ?? 0);

        if ($idAlerta <= 0 || $idUsuario <= 0) {
            continue;
        }

        $email = strtolower(trim((string) ($alerta->email ?? '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            cronAlertasOut("Alerta #{$idAlerta}: e-mail invalido para usuario #{$idUsuario}.");
            continue;
        }

        $totalAlertasLidos++;

        $idsImoveisAtuais   = cronAlertasBuscarIdsImoveis($alerta);
        $totalImoveisAtuais = count($idsImoveisAtuais ?? []);

        if ($totalImoveisAtuais <= 0) {
            $totalAlertasSemNovidades++;
            cronAlertasOut("Alerta #{$idAlerta}: sem imoveis correspondentes no momento.");
            continue;
        }

        $idsNotificados = cronAlertasNormalizarListaIds((string) ($alerta->imoveis_notificados ?? ''));
        $idsNovos = array_values(array_diff($idsImoveisAtuais, $idsNotificados));

        if (empty($idsNovos)) {
            $totalAlertasSemNovidades++;
            cronAlertasOut("Alerta #{$idAlerta}: sem novidades. Total atual: {$totalImoveisAtuais}.");
            continue;
        }

        $totalAlertasComNovidades++;

        $urlImoveis = cronAlertasMontarUrlImoveis($alerta);
        $enviado    = cronAlertasEnviarEmailNovidades($alerta, $idsNovos, $totalImoveisAtuais, $urlImoveis);

        if (!$enviado) {
            $totalErrosEnvio++;
            cronAlertasOut("Alerta #{$idAlerta}: erro ao enviar e-mail para {$email}.");
            continue;
        }

        $idsNotificadosAtualizados = array_values(array_unique(array_merge($idsNotificados, $idsNovos)));
        sort($idsNotificadosAtualizados, SORT_NUMERIC);

        $persistiu = cronAlertasAtualizarEstadoNotificado(
            $idAlerta,
            $idsNotificadosAtualizados,
            $totalImoveisAtuais,
            $agoraExecucao
        );

        if (!$persistiu) {
            $totalFalhasPersistencia++;
            cronAlertasOut("Alerta #{$idAlerta}: e-mail enviado, mas falhou ao salvar estado notificado.");
            continue;
        }

        $totalEmailsEnviados++;
        $totalImoveisNovosNotificados += count($idsNovos ?? []);

        cronAlertasOut(
            "Alerta #{$idAlerta}: e-mail enviado para {$email}. Novos: " . count($idsNovos ?? []) . ", total atual: {$totalImoveisAtuais}."
        );
    }

    cronAlertasOut(
        "Finalizado. Alertas lidos: {$totalAlertasLidos}. Com novidades: {$totalAlertasComNovidades}. " .
        "Sem novidades: {$totalAlertasSemNovidades}. E-mails enviados: {$totalEmailsEnviados}."
    );

    return [
        'total_alertas_lidos' => $totalAlertasLidos,
        'total_alertas_com_novidades' => $totalAlertasComNovidades,
        'total_alertas_sem_novidades' => $totalAlertasSemNovidades,
        'total_emails_enviados' => $totalEmailsEnviados,
        'total_erros_envio' => $totalErrosEnvio,
        'total_falhas_persistencia' => $totalFalhasPersistencia,
        'total_imoveis_novos_notificados' => $totalImoveisNovosNotificados,
        'possui_processamento' => true,
    ];
}

if (!$isCli) {
    $tokenRecebido = trim((string) ($_GET['token'] ?? ''));
    $tokenEsperado = cron_alertas_imoveis_token();

    if ($tokenRecebido === '' || !hash_equals($tokenEsperado, $tokenRecebido)) {
        cronAlertasOut('Acesso negado. Token invalido.');
        cronAlertasRespond(403, [
            'status' => '0',
            'message' => 'Token invalido.',
            'lines' => $cronLogs,
        ]);
    }
}

$resultado = executarCronAlertasImoveis($agora);

if ($outputMode === 'json') {
    cronAlertasRespond(200, [
        'status' => '1',
        'message' => 'Rotina executada com sucesso.',
        'stats' => $resultado,
        'lines' => $cronLogs,
    ]);
}

if ($resultado['possui_processamento']) {
    cronAlertasPersistirLogArquivo();
}
