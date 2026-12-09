<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/../../config.php';
require_once APP_CLASS . 'Class.loginUsuario.php';
require_once APP_CLASS . 'Class.anuncianteContext.php';
require_once APP_CLASS . 'Class.imagem.php';
require_once APP_MODELS . 'BaseModel.php';
require_once APP_MODELS . 'Empreendimento.php';
require_once APP_MODELS . 'Imovel.php';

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

function normalizeAuditValue(string $campo, $value): ?string {
    if ($value === null) {
        return null;
    }

    if (is_bool($value)) {
        return $value ? '1' : '0';
    }

    if (in_array($campo, ['preco', 'carac_metragem'], true)) {
        $valorLimpo = preg_replace('/[^\d,.-]/', '', (string) $value);
        if ($valorLimpo === '') {
            return null;
        }

        $valorNormalizado = normalize_br_float($valorLimpo);
        if ($valorNormalizado === '' || $valorNormalizado === null) {
            return null;
        }

        return number_format((float) $valorNormalizado, 2, '.', '');
    }

    if (in_array($campo, ['id_empreendimento', 'carac_quartos', 'carac_suites', 'carac_banheiros', 'carac_garagens', 'cobertura'], true)) {
        $value = (string) (int) $value;
        return $value === '0' ? '0' : $value;
    }

    $value = trim((string) $value);
    $value = preg_replace('/\s+/u', ' ', $value);

    return $value === '' ? null : $value;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondJson(405, ['status' => '0', 'message' => 'Método inválido.']);
}

// -------------------------------------------------------------------------
// AUTENTICAÇÃO
// -------------------------------------------------------------------------
$clienteLogin = new LoginUsuario();
if (!$clienteLogin->usuarioLogado()) {
    respondJson(401, ['status' => '0', 'message' => 'Você não está autenticado.']);
}

$prefix    = $clienteLogin->prefixoChaves;
$idUsuario = (int) ($_SESSION[$prefix . 'id'] ?? 0);

if ($idUsuario <= 0) {
    respondJson(401, ['status' => '0', 'message' => 'Dados de sessão inválidos.']);
}

// -------------------------------------------------------------------------
// CSRF
// -------------------------------------------------------------------------
$csrfToken   = trim((string) ($_POST['csrf_token'] ?? ''));
$csrfSession = (string) ($_SESSION['csrf_anuncio'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida. Atualize a página e tente novamente.']);
}

// -------------------------------------------------------------------------
// VERIFICAR CONTEXTO DO ANUNCIANTE E OBTER ID DA CONSTRUTORA
// -------------------------------------------------------------------------
$anuncianteContext = new AnuncianteContext($idUsuario);
$contaCorretor = $anuncianteContext->getContaCorretor();
$idConstrutora = 0;

if (!$contaCorretor) {
    $idConstrutoraSolicitada = (int) ($_POST['id_construtora'] ?? 0);
    $idConstrutora = $anuncianteContext->getConstrutoraAtivaId($idConstrutoraSolicitada);

    if ($idConstrutora <= 0) {
        respondJson(403, ['status' => '0', 'message' => 'Você não possui permissão para gerenciar anúncios.']);
    }
}

// -------------------------------------------------------------------------
// DADOS DO FORMULÁRIO
// -------------------------------------------------------------------------
$action    = trim((string) ($_POST['action'] ?? ''));
$idAnuncio = (int) ($_POST['id'] ?? 0);

if (!in_array($action, ['adicionar', 'editar'], true)) {
    respondJson(422, ['status' => '0', 'message' => 'Ação inválida.']);
}

// Sanitizar valores
$titulo           = trim(strip_tags((string) ($_POST['titulo'] ?? '')));
$idEmpreendimento = (int) ($_POST['id_empreendimento'] ?? 0);
$plantaTipo       = trim(strip_tags((string) ($_POST['planta_tipo'] ?? '')));
$formatoPlanta    = trim(strip_tags((string) ($_POST['formato_planta'] ?? '')));
$preco            = trim(strip_tags((string) ($_POST['preco'] ?? '')));
$caracMetragem    = trim(strip_tags((string) ($_POST['carac_metragem'] ?? '')));
$caracQuartos     = trim(strip_tags((string) ($_POST['carac_quartos'] ?? '')));
$caracSuites      = trim(strip_tags((string) ($_POST['carac_suites'] ?? '')));
$caracBanheiros   = trim(strip_tags((string) ($_POST['carac_banheiros'] ?? '')));
$caracGaragens    = trim(strip_tags((string) ($_POST['carac_garagens'] ?? '')));
$cobertura        = (string) ($_POST['cobertura'] ?? '0') === '1' ? 1 : 0;
$reajusteMensal   = trim(strip_tags((string) ($_POST['reajuste_mensal'] ?? '')));

// Regra de consistencia: toda suite conta como quarto.
$caracQuartos = max(0, (int) $caracQuartos);
$caracSuites  = max(0, (int) $caracSuites);

if ($caracSuites > 0 && $caracQuartos < $caracSuites) {
    $caracQuartos = $caracSuites;
}

$caracBanheiros = max(0, (int) $caracBanheiros);
$caracGaragens  = max(0, (int) $caracGaragens);

// -------------------------------------------------------------------------
// VALIDAÇÃO
// -------------------------------------------------------------------------
$errors = [];

if ($titulo === '')           $errors[] = 'Título do anúncio é obrigatório.';
if ($idEmpreendimento <= 0)   $errors[] = 'Selecione um empreendimento.';
if ($preco === '')            $errors[] = 'Valor é obrigatório.';
if ($plantaTipo === '')       $errors[] = 'Planta / Tipo é obrigatório.';

$legacyFormatos = [
    'planta_tipo'    => 'simples',
    'duplex_triplex' => 'triplex',
];

if (isset($legacyFormatos[$formatoPlanta])) {
    $formatoPlanta = $legacyFormatos[$formatoPlanta];
}

if (!in_array($formatoPlanta, ['simples', 'duplex', 'triplex'], true)) {
    $errors[] = 'Formato da planta é obrigatório.';
}
if ($caracMetragem === '')    $errors[] = 'Metragem é obrigatória.';

// Validar que o empreendimento pertence à construtora
if ($idEmpreendimento > 0) {
    $empValido = BaseModel::find(Empreendimento::getTable() . ' AS e')
        ->where('e.id', $idEmpreendimento);

    if ($contaCorretor) {
        $empValido->whereRaw("(
            EXISTS (
                SELECT 1
                FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                WHERE acc.id_conta = " . (int) $contaCorretor->id . "
                  AND acc.id_construtora = e.id_construtora
                  AND acc.status = 1
            )
            OR EXISTS (
                SELECT 1
                FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco
                WHERE cco.id = e.id_construtora_corretor
                  AND cco.id_conta = " . (int) $contaCorretor->id . "
                  AND cco.status = 1
            )
        )");
    } else {
        $empValido->where('e.id_construtora', $idConstrutora);
    }

    $empValido = $empValido->first();

    if (!$empValido) {
        $errors[] = 'Empreendimento não encontrado ou sem permissão.';
    }
}

// Validar edição: anúncio pertence a um empreendimento da construtora
if ($action === 'editar') {
    if ($idAnuncio <= 0) {
        $errors[] = 'ID do anúncio inválido.';
    } else {
        $anuncioExistente = BaseModel::find(Imovel::getTable() . ' AS i')
            ->select('i.id')
            ->join(Empreendimento::getTable() . ' AS e', 'e.id = i.id_empreendimento', 'INNER')
            ->where('i.id', $idAnuncio);

        if ($contaCorretor) {
            $anuncioExistente->whereRaw("(
                EXISTS (
                    SELECT 1
                    FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} AS acc
                    WHERE acc.id_conta = " . (int) $contaCorretor->id . "
                      AND acc.id_construtora = e.id_construtora
                      AND acc.status = 1
                )
                OR EXISTS (
                    SELECT 1
                    FROM {$tables['CORRETORES_CONSTRUTORAS']} AS cco
                    WHERE cco.id = e.id_construtora_corretor
                      AND cco.id_conta = " . (int) $contaCorretor->id . "
                      AND cco.status = 1
                )
            )");
        } else {
            $anuncioExistente->where('e.id_construtora', $idConstrutora);
        }

        $anuncioExistente = $anuncioExistente->first();

        if (!$anuncioExistente) {
            respondJson(403, ['status' => '0', 'message' => 'Anúncio não encontrado ou sem permissão.']);
        }
    }
}

if (!empty($errors)) {
    respondJson(422, ['status' => '0', 'message' => implode('<br>', $errors)]);
}

$tituloMinCaracteres = (int) ($_param['anuncio-titulo-min-caracteres'] ?? 25);

if (mb_strlen($titulo) < $tituloMinCaracteres) {
    $tituloAuto = createImovelTitulo([
        'id_empreendimento' => $idEmpreendimento,
        'carac_quartos'     => $caracQuartos,
    ]);

    if (!empty($tituloAuto)) {
        $titulo = $tituloAuto;
    }
}

// -------------------------------------------------------------------------
// NORMALIZAR PREÇO
// -------------------------------------------------------------------------
$precoNormalizado = '';

if ($preco !== '') {
    // Remove "R$" e espaços, depois normaliza formato BR → float
    $precoLimpo = preg_replace('/[^\d.,]/', '', $preco);
    $precoNormalizado = normalize_br_float($precoLimpo);
}

// -------------------------------------------------------------------------
// GERAR PERMALINK E SEO
// -------------------------------------------------------------------------
$dataPermalink = [
    'id_empreendimento' => $idEmpreendimento,
    'carac_quartos'     => $caracQuartos,
    'carac_metragem'    => $caracMetragem,
    'formato_planta'    => $formatoPlanta,
    'cobertura'         => $cobertura,
];

$permalink = createImovelPermalink($dataPermalink, $idAnuncio ?: null);

# SEO

$seoTitle = createImovelTitleSEO([
    'id_empreendimento' => $idEmpreendimento,
    'carac_quartos'     => $caracQuartos,
    'formato_planta'    => $formatoPlanta,
    'cobertura'         => $cobertura,
], $idAnuncio);

$dataSeo = [
    'id_empreendimento' => $idEmpreendimento,
    'carac_quartos'     => $caracQuartos,
    'carac_metragem'    => $caracMetragem,
    'carac_banheiros'   => $caracBanheiros,
    'formato_planta'    => $formatoPlanta,
    'cobertura'         => $cobertura,
];
$seoDescription = createImovelDescriptionSEO($dataSeo);

// -------------------------------------------------------------------------
// PREPARAR DADOS
// -------------------------------------------------------------------------

$anuncioAtual       = null;
$anuncioPublicado   = false;
$camposAlteradosPendentes = [];

if ($action === 'editar' && $idAnuncio > 0) {
    $anuncioAtual = BaseModel::find(Imovel::getTable() . ' AS i')
        ->select('i.id, i.id_empreendimento, i.titulo, i.planta_tipo, i.formato_planta, i.preco, i.carac_metragem, i.carac_quartos, i.carac_suites, i.carac_banheiros, i.carac_garagens, i.imagem_capa, i.status, i.seo_title, i.seo_description, i.campos_alterados')
        ->join(Empreendimento::getTable() . ' AS e', 'e.id = i.id_empreendimento', 'INNER')
        ->where('i.id', $idAnuncio)
        ->where('e.id_construtora', $idConstrutora)
        ->first();

    $anuncioPublicado = (int) ($anuncioAtual->status ?? 0) === 1;

    if ($anuncioAtual && !empty($anuncioAtual->campos_alterados)) {
        $camposAlteradosPendentes = json_decode((string) $anuncioAtual->campos_alterados, true);
        if (!is_array($camposAlteradosPendentes)) {
            $camposAlteradosPendentes = [];
        }
    }
}

// -------------------------------------------------------------------------
// PROCESSAR IMAGEM DE CAPA (seleção da galeria do empreendimento)
// -------------------------------------------------------------------------

$imagemCapaId = (int) ($_POST['imagem_capa_id'] ?? 0);

if ($imagemCapaId > 0) {
    $imagemCapaValida = (int) BaseModel::getVar("
        SELECT id FROM {$tables['EMPREENDIMENTOS_IMG']}
        WHERE id = '" . $imagemCapaId . "'
          AND id_galeria = '" . $idEmpreendimento . "'
          AND ativo = 1
        LIMIT 1
    ");

    // Se a imagem não for válida, apenas reseta (campo opcional)
    if (!$imagemCapaValida) {
        $imagemCapaId = 0;
    }
}

// Validar reajuste mensal
$reajusteMensalOpcoes = array_keys($aReajusteValorImovel);

if ($reajusteMensal !== '' && !in_array($reajusteMensal, $reajusteMensalOpcoes, true)) {
    $reajusteMensal = '';
}

$arrayData = [
    'titulo'            => $titulo,
    'permalink'         => $permalink,
    'id_empreendimento' => $idEmpreendimento,
    'planta_tipo'       => $plantaTipo,
    'formato_planta'    => $formatoPlanta,
    'preco'             => $precoNormalizado,
    'reajuste_mensal'   => $reajusteMensal !== '' ? $reajusteMensal : null,
    'carac_metragem'    => $caracMetragem,
    'carac_quartos'     => $caracQuartos,
    'carac_suites'      => $caracSuites,
    'carac_banheiros'   => $caracBanheiros,
    'carac_garagens'    => $caracGaragens,
    'cobertura'         => $cobertura,
    'seo_title'         => $seoTitle,
    'seo_description'   => $seoDescription,
    'imagem_capa'       => $imagemCapaId > 0 ? $imagemCapaId : null,
];

$precisaLimparPendencias = false;

if ($action === 'editar' && $anuncioAtual) {
    $camposMonitorados = [
        'titulo'            => $titulo,
        'id_empreendimento' => $idEmpreendimento,
        'planta_tipo'       => $plantaTipo,
    ];

    $camposAlteradosPendentesOriginais = $camposAlteradosPendentes;
    $camposMonitoradosChaves  = array_keys($camposMonitorados);
    $camposAlteradosPendentes = array_intersect_key($camposAlteradosPendentes, array_flip($camposMonitoradosChaves));

    $camposAlterados = $camposAlteradosPendentes;

    foreach ($camposMonitorados as $campo => $valorNovo) {
        $valorAntigo = normalizeAuditValue($campo, $anuncioAtual->{$campo} ?? null);
        $valorNovoNormalizado = normalizeAuditValue($campo, $valorNovo);

        if ($valorAntigo !== $valorNovoNormalizado) {
            $camposAlterados[$campo] = [
                'anterior' => $valorAntigo,
                'novo'     => $valorNovoNormalizado,
            ];
        }
    }

    $precisaLimparPendencias = $camposAlteradosPendentes !== $camposAlteradosPendentesOriginais;
}

// -------------------------------------------------------------------------
// INSERT OU UPDATE
// -------------------------------------------------------------------------

if ($action === 'adicionar') {
    $arrayData['status'] = 2; // Aguardando aprovação
    $arrayData['campos_alterados']      = null;
    $arrayData['campos_alterados_em']   = null;

    // Transação: INSERT + UPDATE seo_title
    $db->query('START TRANSACTION');

    $insert = BaseModel::insert($tables['IMOVEIS'], $arrayData);

    if (!$insert) {
        $db->query('ROLLBACK');
        respondJson(500, ['status' => '0', 'message' => 'Erro ao salvar o anúncio.']);
    }

    $idAnuncio = BaseModel::lastInsertId();

    // Atualizar seo_title com o ID do anúncio recém-criado
    $seoTitleComId = createImovelTitleSEO([
        'id_empreendimento' => $idEmpreendimento,
        'carac_quartos'     => $caracQuartos,
        'formato_planta'    => $formatoPlanta,
    ], (int) $idAnuncio);

    $updateSeo = BaseModel::updateWhere($tables['IMOVEIS'], [
        'seo_title' => $seoTitleComId,
    ], ['id' => (int) $idAnuncio]);

    if ($updateSeo === false) {
        $db->query('ROLLBACK');
        respondJson(500, ['status' => '0', 'message' => 'Erro ao salvar os dados SEO do anúncio.']);
    }

    $db->query('COMMIT');

} else {
    // Transação: UPDATE pendências + UPDATE dados diretos + INSERT reajuste
    $db->query('START TRANSACTION');

    // Pendências de campos monitorados (apenas para anúncios publicados)
    if (!empty($camposAlterados) || !empty($precisaLimparPendencias)) {
        $update = BaseModel::updateWhere($tables['IMOVEIS'], [
            'campos_alterados'    => !empty($camposAlterados) ? json_encode($camposAlterados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'campos_alterados_em' => !empty($camposAlterados) ? date('Y-m-d H:i:s') : null,
        ], ['id' => $idAnuncio]);

        if ($update === false) {
            $db->query('ROLLBACK');
            respondJson(500, ['status' => '0', 'message' => 'Erro ao registrar as alterações pendentes.']);
        }
    }

    // Campos não-monitorados: salvos diretamente em toda edição
    $dadosDiretos = $arrayData;
    unset($dadosDiretos['titulo'], $dadosDiretos['permalink'], $dadosDiretos['id_empreendimento'], $dadosDiretos['planta_tipo']);

    $updateDireto = BaseModel::updateWhere($tables['IMOVEIS'], $dadosDiretos, ['id' => $idAnuncio]);

    if ($updateDireto === false) {
        $db->query('ROLLBACK');
        respondJson(500, ['status' => '0', 'message' => 'Erro ao salvar os dados do anúncio.']);
    }

    // Registrar reajuste manual se o preço foi alterado
    $precoAntigo = (float) ($anuncioAtual->preco ?? 0);
    $precoNovo   = (float) $precoNormalizado;

    if ($precoAntigo > 0 && $precoNovo > 0 && $precoAntigo !== $precoNovo) {
        $percentualManual = round((($precoNovo - $precoAntigo) / $precoAntigo) * 100, 4);

        $insertReajuste = BaseModel::insert($tables['REAJUSTES_APLICADOS'], [
            'id_imovel'        => $idAnuncio,
            'valor_anterior'   => $precoAntigo,
            'valor_reajustado' => $precoNovo,
            'percentual'       => $percentualManual,
            'indice'           => 'MANUAL',
        ]);

        if (!$insertReajuste) {
            $db->query('ROLLBACK');
            respondJson(500, ['status' => '0', 'message' => 'Erro ao registrar o reajuste de preço.']);
        }
    }

    $db->query('COMMIT');
}

// -------------------------------------------------------------------------
// PROCESSAR IMAGENS
// -------------------------------------------------------------------------

if ($formatoPlanta === 'simples') {
    $maxImagensPlantas = 1;
} elseif ($formatoPlanta === 'duplex') {
    $maxImagensPlantas = 2;
} else {
    $maxImagensPlantas = 3;
}

// Imagens existentes que devem permanecer (modo edição)
$imagensExistentes = $_POST['imagens_existentes'] ?? [];
if (!is_array($imagensExistentes)) $imagensExistentes = [];
$imagensExistentes = array_map(function ($v) {
    return trim(strip_tags((string) $v));
}, $imagensExistentes);

if (count($imagensExistentes ?? []) > $maxImagensPlantas) {
    $imagensExistentes = array_slice($imagensExistentes, 0, $maxImagensPlantas);
}

// Se editando, remover imagens que não estão mais na lista
if ($action === 'editar' && $idAnuncio > 0) {
    $imagensAtuais = BaseModel::getResults("SELECT id, imagem FROM {$tables['IMOVEIS_PLANTAS']} WHERE id_imovel = '" . (int) $idAnuncio . "'");

    $aPrefix = ['tb-', 'sm-', 'md-', 'lg-'];

    if ($imagensAtuais) {
        foreach ($imagensAtuais as $imgAtual) {
            if (!in_array($imgAtual->imagem, $imagensExistentes, true)) {
                // Remover arquivos físicos
                $ext = pathinfo($imgAtual->imagem, PATHINFO_EXTENSION);

                foreach ($aPrefix as $v) {
                    if (file_exists(ROOT_UPLOADS_IMOVEIS . $v . $imgAtual->imagem)) {
                        if ($ext !== 'webp') {
                            $arquivo_webp = altera_ext_webp($imgAtual->imagem);
                            @unlink(ROOT_UPLOADS_IMOVEIS . $v . $arquivo_webp);
                        }
                        @unlink(ROOT_UPLOADS_IMOVEIS . $v . $imgAtual->imagem);
                    }
                }

                BaseModel::deleteWhere($tables['IMOVEIS_PLANTAS'], ['id' => (int) $imgAtual->id]);
            }
        }
    }

    // Atualizar ordem das imagens existentes
    foreach ($imagensExistentes as $ordem => $imagem) {
        BaseModel::updateWhere(
            $tables['IMOVEIS_PLANTAS'],
            ['ordem' => (int) $ordem],
            ['id_imovel' => (int) $idAnuncio, 'imagem' => $imagem]
        );
    }
}

// Processar upload de novas imagens
$ordemInicial = count($imagensExistentes ?? []);
$imagensLegendas = $_POST['imagens_legendas'] ?? [];
if (!is_array($imagensLegendas)) {
    $imagensLegendas = [];
}

if (!empty($_FILES['imagens']['name'][0])) {
    $totalFiles = count($_FILES['imagens']['name'] ?? []);
    $totalAtual = count($imagensExistentes ?? []);

    if (($totalAtual + $totalFiles) > $maxImagensPlantas) {
        $totalFiles = max(0, $maxImagensPlantas - $totalAtual);
    }

    for ($i = 0; $i < $totalFiles && ($totalAtual + $i) < $maxImagensPlantas; $i++) {
        if ($_FILES['imagens']['error'][$i] !== UPLOAD_ERR_OK) continue;

        $tmpName  = $_FILES['imagens']['tmp_name'][$i];
        $origName = $_FILES['imagens']['name'][$i];

        // Validar tipo
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($tmpName);
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

        $extensao = pathinfo($origName, PATHINFO_EXTENSION);
        $extensao = strtolower($extensao);
        if ($extensao === 'jpeg') $extensao = 'jpg';

        if (!in_array($mimeType, $allowedMimes, true)) continue;

        $fileSuffix   = bin2hex(random_bytes(3));
        $fileNewName  = $permalink . '-' . $idAnuncio . '-' . $fileSuffix;

        // Tamanhos das imagens
        $wTb = 600;
        $hTb = 400;


        // Imagem grande
        $image = new Image($tmpName);
        $image->setPathToTempFiles(TEMP);
        $image->resize(1600, 1000, 'fit', 'c', 'c', 75, 'webp');
        $image->save(ROOT_UPLOADS_IMOVEIS . 'lg-' . $fileNewName, '', 'webp');

        if ($extensao !== 'webp') {
            $image->resize(1600, 1000, 'fit', 'c', 'c', 75, $extensao);
            $image->save(ROOT_UPLOADS_IMOVEIS . 'lg-' . $fileNewName, '', $extensao);
        }


        // Thumbnail
        $imageTb = new Image($tmpName);
        $imageTb->setPathToTempFiles(TEMP);
        $imageTb->resize($wTb, $hTb, 'fit', 'c', 'c', 75, 'webp');
        $imageTb->save(ROOT_UPLOADS_IMOVEIS . 'tb-' . $fileNewName, '', 'webp');

        if ($extensao !== 'webp') {
            $imageTb->resize($wTb, $hTb, 'fit', 'c', 'c', 75, $extensao);
            $imageTb->save(ROOT_UPLOADS_IMOVEIS . 'tb-' . $fileNewName, '', $extensao);
        }

      

        $fileNameFinal = $fileNewName . '.' . $extensao;
        $ordemPlanta   = str_pad($ordemInicial + $i, 3, '0', STR_PAD_LEFT);
        $legendaPlanta = trim(strip_tags((string) ($imagensLegendas[$i] ?? '')));

        if ($anuncioPublicado) {
            // Anúncio publicado: registrar pendência para aprovação
            Imovel::registrarPendenciaImagem([
                'id_imovel'              => (int) $idAnuncio,
                'tipo_imagem'            => 'planta',
                'acao'                   => 'adicionar',
                'arquivo_novo'           => $fileNameFinal,
                'legenda'                => $legendaPlanta,
                'id_usuario_solicitante' => $idUsuario,
                'dados_extra'            => [
                    'formato_planta'   => $formatoPlanta,
                    'arquivo_original' => $origName,
                    'mime_type'        => $mimeType,
                    'ordem'            => $ordemPlanta,
                    'titulo_novo'      => $legendaPlanta,
                ],
            ]);
        } else {
            // Anúncio não publicado: inserir diretamente
            BaseModel::insert($tables['IMOVEIS_PLANTAS'], [
                'id_imovel' => (int) $idAnuncio,
                'imagem'    => $fileNameFinal,
                'titulo'    => $legendaPlanta,
                'status'    => 1,
                'ordem'     => $ordemPlanta,
            ]);
        }
    }
}

// -------------------------------------------------------------------------
// RESPOSTA
// -------------------------------------------------------------------------
$message = $action === 'adicionar'
    ? 'Anúncio cadastrado com sucesso! Aguardando publicação.'
    : (!empty($camposAlterados)
        ? 'Alterações salvas e enviadas para aprovação. Em breve você será notificado.'
        : 'Sua planta foi alterada com sucesso.');

$urlEditar = route('dashboard-meus-anuncios-cadastro', ['action' => 'editar', 'id_anuncio' => $idAnuncio]);

respondJson(200, [
    'status'   => '1',
    'message'  => $message,
    'redirect' => $urlEditar,
]);
