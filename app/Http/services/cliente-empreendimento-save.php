<?php

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__    . '/../../config.php';
require_once APP_CLASS  . 'Class.loginUsuario.php';
require_once APP_CLASS  . 'Class.anuncianteContext.php';
require_once APP_CLASS  . 'Class.imagem.php';
require_once APP_MODELS . 'BaseModel.php';
require_once APP_MODELS . 'Empreendimento.php';
require_once APP_MODELS . 'CorretorConstrutora.php';

use App\Models\BaseModel;
use App\Models\CorretorConstrutora;
use App\Models\Empreendimento;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function respondJson(int $statusCode, array $payload): void {
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

function parseDateBrToDb(?string $dateValue): ?string {
    $dateValue = trim((string) $dateValue);

    if ($dateValue === '') {
        return null;
    }

    $date = DateTime::createFromFormat('!d/m/Y', $dateValue);
    $errors = DateTime::getLastErrors();

    if ($date === false || !empty($errors['warning_count']) || !empty($errors['error_count'])) {
        return null;
    }

    if ($date->format('d/m/Y') !== $dateValue) {
        return null;
    }

    return $date->format('Y-m-d');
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
$csrfSession = (string) ($_SESSION['csrf_empreendimento'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    respondJson(403, ['status' => '0', 'message' => 'Sessão inválida. Atualize a página e tente novamente.']);
}

// -------------------------------------------------------------------------
// VERIFICAR CONTEXTO DO ANUNCIANTE E OBTER ID DA CONSTRUTORA
// -------------------------------------------------------------------------
$anuncianteContext = new AnuncianteContext($idUsuario);
$contaCorretor = $anuncianteContext->getContaCorretor();
$idConstrutora = 0;
$idConstrutoraCorretor = 0;

if ($contaCorretor) {
    $idConstrutoraCorretor = (int) ($_POST['id_construtora_corretor'] ?? 0);
    $construtoraCorretor = $idConstrutoraCorretor > 0
        ? BaseModel::find(CorretorConstrutora::getTable())
            ->where('id', $idConstrutoraCorretor)
            ->where('id_conta', (int) $contaCorretor->id)
            ->where('status', 1)
            ->first()
        : null;

    if (!$construtoraCorretor) {
        respondJson(403, ['status' => '0', 'message' => 'Selecione uma construtora cadastrada na sua conta.']);
    }
} else {
    $idConstrutoraSolicitada = (int) ($_POST['id_construtora'] ?? 0);
    $idConstrutora = $anuncianteContext->getConstrutoraAtivaId($idConstrutoraSolicitada);

    if ($idConstrutora <= 0) {
        respondJson(403, ['status' => '0', 'message' => 'Você não possui permissão para gerenciar empreendimentos.']);
    }
}

// -------------------------------------------------------------------------
// DADOS DO FORMULÁRIO
// -------------------------------------------------------------------------
$action = trim((string) ($_POST['action'] ?? ''));
$idEmp  = (int) ($_POST['id'] ?? 0);

if (!in_array($action, ['adicionar', 'editar'], true)) {
    respondJson(422, ['status' => '0', 'message' => 'Ação inválida.']);
}

if ($action === 'adicionar'
    && $anuncianteContext->isCorretor()
    && !$anuncianteContext->podeCadastrarEmpreendimento()) {
    respondJson(422, [
        'status' => '0',
        'message' => 'A conta de Corretor já atingiu o limite de empreendimentos do plano.',
    ]);
}

// Sanitizar valores
$titulo       = trim(strip_tags((string) ($_POST['titulo'] ?? '')));
$incorporacao = trim(strip_tags((string) ($_POST['incorporacao'] ?? '')));
$cep          = trim(strip_tags((string) ($_POST['cep'] ?? '')));
$estado       = trim(strip_tags((string) ($_POST['estado'] ?? '')));
$cidade       = trim(strip_tags((string) ($_POST['cidade'] ?? '')));
$bairro       = trim(strip_tags((string) ($_POST['bairro'] ?? '')));
$endereco     = trim(strip_tags((string) ($_POST['endereco'] ?? '')));
$numero       = trim(strip_tags((string) ($_POST['numero'] ?? '')));
$latitude     = trim((string) ($_POST['latitude'] ?? ''));
$longitude    = trim((string) ($_POST['longitude'] ?? ''));
$texto1       = strip_tags((string) ($_POST['texto_1'] ?? ''));

$estagioObra    = trim(strip_tags((string) ($_POST['estagio_obra'] ?? '')));
$dataEntrega    = trim(strip_tags((string) ($_POST['data_entrega'] ?? '')));
$dataLancamento = trim(strip_tags((string) ($_POST['data_lancamento'] ?? '')));
$paraInvestidor = !empty($_POST['para_investidor']) ? 1 : 0;

$categorias            = $_POST['categoria'] ?? [];
$caracteristicasImovel = $_POST['caracteristicas_imovel'] ?? [];

// Garantir que são arrays
if (!is_array($categorias))           $categorias = [];
if (!is_array($caracteristicasImovel)) $caracteristicasImovel = [];

// Filtrar para apenas inteiros
$categorias            = array_filter(array_map('intval', $categorias));
$caracteristicasImovel = array_filter(array_map('intval', $caracteristicasImovel));

// -------------------------------------------------------------------------
// VALIDAÇÃO (campos obrigatórios da aba Geral)
// -------------------------------------------------------------------------
$errors = [];

if ($titulo === '')       $errors[] = 'Título do empreendimento é obrigatório.';
if ($incorporacao === '') $errors[] = 'Registro de incorporação é obrigatório.';
if (empty($categorias))   $errors[] = 'Selecione pelo menos um tipo de imóvel.';
if ($cep === '')          $errors[] = 'CEP é obrigatório.';
if ($estado === '')       $errors[] = 'Estado é obrigatório.';
if ($cidade === '')       $errors[] = 'Cidade é obrigatória.';
if ($bairro === '')       $errors[] = 'Bairro é obrigatório.';
if ($endereco === '')     $errors[] = 'Endereço é obrigatório.';
if ($estagioObra === '')  $errors[] = 'Estágio da obra é obrigatório.';
if ($dataEntrega === '')  $errors[] = 'Previsão de entrega é obrigatória.';
if ($estagioObra === '1'  && $dataLancamento === '') $errors[] = 'Data de lançamento é obrigatória.';

if (mb_strlen($texto1) > 3000) {
    $errors[] = 'A descrição deve ter no máximo 3000 caracteres.';
}

$texto1ModeracaoResult = apply_empreendimento_texto_moderation($texto1);
$texto1ModeracoesAplicadas = implode(', ', (array) ($texto1ModeracaoResult['applied'] ?? []));

// Validar edição: empreendimento pertence à construtora autorizada
if ($action === 'editar') {
    if ($idEmp <= 0) {
        $errors[] = 'ID do empreendimento inválido.';
    } else {
        $empExistente = BaseModel::find(Empreendimento::getTable())
            ->select('id, id_construtora, id_construtora_corretor, status, titulo, permalink, incorporacao, texto_1, texto_moderacao_aplicadas, campos_alterados, campos_alterados_em')
            ->where('id', $idEmp)
            ->first();

        $empreendimentoAutorizado = $empExistente;

        if ($empreendimentoAutorizado && $contaCorretor) {
            $empreendimentoAutorizado = (bool) BaseModel::find(CorretorConstrutora::getTable())
                ->where('id', (int) ($empExistente->id_construtora_corretor ?? 0))
                ->where('id_conta', (int) $contaCorretor->id)
                ->where('status', 1)
                ->first();
        } elseif ($empreendimentoAutorizado) {
            $empreendimentoAutorizado = (int) ($empExistente->id_construtora ?? 0) === $idConstrutora;
        }

        if (!$empreendimentoAutorizado) {
            respondJson(403, ['status' => '0', 'message' => 'Empreendimento não encontrado ou sem permissão.']);
        }
    }
}

if (!empty($errors)) {
    respondJson(422, ['status' => '0', 'message' => implode('<br>', $errors)]);
}

$dataEntregaDb = parseDateBrToDb($dataEntrega);
if ($dataEntregaDb === null) {
    respondJson(422, ['status' => '0', 'message' => 'Previsão de entrega inválida.']);
}

if ($estagioObra === '1') {
    $dataLancamentoDb = parseDateBrToDb($dataLancamento);
    if ($dataLancamentoDb === null) {
        respondJson(422, ['status' => '0', 'message' => 'Data de lançamento inválida.']);
    }
} else {
    $dataLancamento     = '';
    $dataLancamentoDb   = null;
}



// -------------------------------------------------------------------------
// GERAR PERMALINK
// -------------------------------------------------------------------------
$permalink = clean_string($titulo);

// Se novo, garantir permalink único
if ($action === 'adicionar') {
    $exists = (int) BaseModel::getVar("SELECT COUNT(*) FROM {$tables['EMPREENDIMENTOS']} WHERE permalink = '" . BaseModel::escape($permalink) . "'");
    if ($exists > 0) {
        $permalink .= '-' . time();
    }
}


// -------------------------------------------------------------------------
// NOME DA CIDADE (para campos de busca)
// -------------------------------------------------------------------------
$cidadeNome = get_cidade_nome((int) $cidade);

$empStatusAtual = (int) ($empExistente->status ?? 0);
$preservarCamposPublicados = $action === 'editar' && $empStatusAtual === 1;
$camposAlteradosPendentes  = [];
$houveNovasAlteracoesPendentes = false;

if ($preservarCamposPublicados) {
    $camposAlteradosPendentes = json_decode((string) ($empExistente->campos_alterados ?? ''), true);
    if (!is_array($camposAlteradosPendentes)) {
        $camposAlteradosPendentes = [];
    }

    $camposBaseAtuais = [
        'titulo'       => (string) ($empExistente->titulo ?? ''),
        'incorporacao' => (string) ($empExistente->incorporacao ?? ''),
        'texto_1'      => (string) ($empExistente->texto_1 ?? ''),
    ];

    $camposNovos = [
        'titulo'       => $titulo,
        'incorporacao' => $incorporacao,
        'texto_1'      => $texto1,
    ];

    foreach ($camposNovos as $campo => $valorNovo) {
        $valorAtual = $camposBaseAtuais[$campo] ?? null;

        if ($valorNovo !== $valorAtual) {
            $camposAlteradosPendentes[$campo] = [
                'anterior' => encode_empreendimento_pendencia_valor($valorAtual),
                'novo'     => encode_empreendimento_pendencia_valor($valorNovo),
            ];
            $houveNovasAlteracoesPendentes = true;
        }
    }
}

// -------------------------------------------------------------------------
// PREPARAR DADOS
// -------------------------------------------------------------------------
$arrayData = [
    'id_construtora'       => $contaCorretor ? null : $idConstrutora,
    'id_construtora_corretor' => $contaCorretor ? $idConstrutoraCorretor : null,
    'titulo'                 => $preservarCamposPublicados ? (string) ($empExistente->titulo ?? $titulo) : $titulo,
    'incorporacao'           => $preservarCamposPublicados ? (string) ($empExistente->incorporacao ?? $incorporacao) : $incorporacao,
    'permalink'              => $preservarCamposPublicados ? (string) ($empExistente->permalink ?? $permalink) : $permalink,
    'categoria'              => implode(',', $categorias),
    'estado'                 => $estado,
    'cidade'                 => $cidade,
    'bairro'                 => $bairro,
    'endereco'               => $endereco,
    'numero'                 => $numero,
    'cep'                    => $cep,
    'latitude'               => $latitude,
    'longitude'              => $longitude,
    'texto_1'                => $preservarCamposPublicados ? (string) ($empExistente->texto_1 ?? $texto1) : $texto1,
    'texto_moderacao_aplicadas' => $preservarCamposPublicados ? (string) ($empExistente->texto_moderacao_aplicadas ?? '') : $texto1ModeracoesAplicadas,
    'estagio_obra'           => $estagioObra,
    'data_entrega'           => $dataEntregaDb,
    'entregue_em'            => $estagioObra === '3' ? date('Y-m-d') : null,
    'data_lancamento'        => $dataLancamentoDb,
    'para_investidor'        => $paraInvestidor,
    'caracteristicas_imovel' => implode(',', $caracteristicasImovel),
];

if ($preservarCamposPublicados) {
    if (!empty($camposAlteradosPendentes)) {
        $arrayData['campos_alterados'] = json_encode($camposAlteradosPendentes, JSON_UNESCAPED_UNICODE);
        $arrayData['campos_alterados_em'] = $houveNovasAlteracoesPendentes
            ? date('Y-m-d H:i:s')
            : ($empExistente->campos_alterados_em ?? date('Y-m-d H:i:s'));
    } else {
        $arrayData['campos_alterados'] = null;
        $arrayData['campos_alterados_em'] = null;
    }
} else {
    $arrayData['campos_alterados'] = null;
    $arrayData['campos_alterados_em'] = null;
}

// Campos de busca
$searchData = generateSearchFields([
    'cidade'   => $cidadeNome,
    'bairro'   => $bairro,
    'estado'   => $estado,
    'endereco' => $endereco,
]);
$arrayData = array_merge($arrayData, $searchData);

// -------------------------------------------------------------------------
// INSERT OU UPDATE
// -------------------------------------------------------------------------
$transacaoCotaCorretor = false;

if ($action === 'adicionar' && $anuncianteContext->isCorretor()) {
    $cotasCorretor = $anuncianteContext->getCotas();
    $idContaCorretor = (int) ($cotasCorretor['conta']->id ?? 0);
    $limiteEmpreendimentos = (int) ($cotasCorretor['limites']['empreendimentos'] ?? 0);

    BaseModel::query('START TRANSACTION');
    BaseModel::getRow("SELECT id FROM {$tables['ANUNCIANTE_CONTAS']} WHERE id = {$idContaCorretor} AND status = 1 FOR UPDATE");
    $usoEmpreendimentos = (int) (($anuncianteContext->getCotas()['uso']['empreendimentos'] ?? 0));

    if ($limiteEmpreendimentos <= 0 || $usoEmpreendimentos >= $limiteEmpreendimentos) {
        BaseModel::query('ROLLBACK');
        respondJson(422, ['status' => '0', 'message' => 'A conta de Corretor já atingiu o limite de empreendimentos do plano.']);
    }

    $transacaoCotaCorretor = true;
}

if ($action === 'adicionar') {
    $arrayData['status']         = 2;

    $insert = BaseModel::insert($tables['EMPREENDIMENTOS'], $arrayData);

    if (!$insert) {
        if ($transacaoCotaCorretor) {
            BaseModel::query('ROLLBACK');
        }

        respondJson(500, ['status' => '0', 'message' => 'Erro ao salvar o empreendimento.']);
    }

    $idEmp = BaseModel::lastInsertId();

    if ($transacaoCotaCorretor) {
        BaseModel::query('COMMIT');
    }
} else {
    $update = BaseModel::updateWhere($tables['EMPREENDIMENTOS'], $arrayData, ['id' => $idEmp]);

    if ($update === false) {
        respondJson(500, ['status' => '0', 'message' => 'Erro ao atualizar o empreendimento.']);
    }
}

// -------------------------------------------------------------------------
// PROCESSAR IMAGENS
// -------------------------------------------------------------------------

// Imagens existentes que devem permanecer (modo edição)
$imagensExistentes = $_POST['imagens_existentes'] ?? [];
if (!is_array($imagensExistentes)) $imagensExistentes = [];
$imagensExistentes = array_map(function ($v) {
    return trim(strip_tags((string) $v));
}, $imagensExistentes);

// Se editando, remover imagens que não estão mais na lista
if ($action === 'editar' && $idEmp > 0) {
    $imagensAtuais = BaseModel::getResults("SELECT id, arquivo FROM {$tables['EMPREENDIMENTOS_IMG']} WHERE id_galeria = '" . (int) $idEmp . "'");


    $aPrefix = ['tb-', 'sm-', 'md-', 'lg-'];

    if ($imagensAtuais) {
        foreach ($imagensAtuais as $imgAtual) {
            if (!in_array($imgAtual->arquivo, $imagensExistentes, true)) {

                // Remover arquivos físicos
                foreach ($aPrefix as $k => $v)
			    {
			    	if( file_exists( ROOT_UPLOADS_IMOVEIS.$v.$imgAtual->arquivo ) )
			    	{
						if( $ext != "webp" )
						{
							$arquivo_webp = altera_ext_webp($imgAtual->arquivo);
							@unlink(ROOT_UPLOADS_IMOVEIS.$v.$arquivo_webp);
						}

						@unlink(ROOT_UPLOADS_IMOVEIS.$v.$imgAtual->arquivo);
			    	}
			    }

                
                // @unlink(ROOT_UPLOADS_IMOVEIS . 'lg-' . $imgAtual->arquivo);
                // @unlink(ROOT_UPLOADS_IMOVEIS . 'md-' . $imgAtual->arquivo);
                // @unlink(ROOT_UPLOADS_IMOVEIS . 'tb-' . $imgAtual->arquivo);
                // @unlink(ROOT_UPLOADS_IMOVEIS . 'sm-' . $imgAtual->arquivo);

                BaseModel::deleteWhere($tables['EMPREENDIMENTOS_IMG'], ['id' => (int) $imgAtual->id]);
            }
        }
    }

    // Atualizar ordem das imagens existentes
    foreach ($imagensExistentes as $ordem => $arquivo) {
        BaseModel::updateWhere(
            $tables['EMPREENDIMENTOS_IMG'],
            ['ordem' => str_pad($ordem, 3, "0", STR_PAD_LEFT)],
            ['id_galeria' => (int) $idEmp, 'arquivo' => $arquivo]
        );
    }
}

// Processar upload de novas imagens
$ordemInicial = count($imagensExistentes ?? []);

if (!empty($_FILES['imagens']['name'][0])) {
    $totalFiles = count($_FILES['imagens']['name'] ?? []);
    $maxImages  = MAX_IMGS_UPLOAD_USER;
    $totalAtual = count($imagensExistentes ?? []);

    for ($i = 0; $i < $totalFiles && ($totalAtual + $i) < $maxImages; $i++) {
        if ($_FILES['imagens']['error'][$i] !== UPLOAD_ERR_OK) continue;

        $tmpName  = $_FILES['imagens']['tmp_name'][$i];
        $origName = $_FILES['imagens']['name'][$i];

        // Validar tipo
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($tmpName);
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

        # GET EXTENSÃO
        $extensao = pathinfo($origName, PATHINFO_EXTENSION);
        $extensao = strtolower($extensao);
        if ($extensao == 'jpeg') $extensao = "jpg";

        if (!in_array($mimeType, $allowedMimes, true)) continue;

        $fileSuffix   = bin2hex(random_bytes(3));
        $fileNewName  = $permalink . '-' . $idEmp . '-' . $fileSuffix;



        # TAMANHO DAS IMAGENS

        $TAM   = 1200;

        $wTbSM = 180;
        $hTbSM = 132;

        $wTb   = 415;
        $hTb   = 305;

        $wMd   = 670;
        $hMd   = 380;

        list($width, $height) = getimagesize($tmpName);

        if($height > $width) {
			$new_width	= $TAM;
			$new_height = ($TAM * $height)/$width;
		} else {
			$new_height	= ($height / $width) * $TAM;
			$new_width	= $TAM;
		}



        // Imagem grande
        $image = new Image($tmpName);
        $image->setPathToTempFiles(TEMP);
        $image->resize($new_width, $new_height, 'fit', 'c', 'c', 80, 'webp');
        $image->save(ROOT_UPLOADS_IMOVEIS . 'lg-' . $fileNewName, '', 'webp');

        # SAVE JPG / PNG FOR OLD BROWSER
		if( $extensao != "webp" ){
			$image->resize($new_width, $new_height, 'fit', 'c', 't', 80, $extensao);
			$image->save(ROOT_UPLOADS_IMOVEIS.'lg-'.$fileNewName, '', $extensao); 
		}


        # MEDIUM 
		if( isset($wMd) && isset($hMd) )
		{
			$imgMed = new Image($tmpName);
			$imgMed->setPathToTempFiles(TEMP);
			$imgMed->resize($wMd, $hMd, 'crop', 'c', 'c', 80, 'webp');
			$imgMed->save(ROOT_UPLOADS_IMOVEIS.'md-'.$fileNewName, '', 'webp');

			# SAVE JPG / PNG FOR OLD BROWSER
			if( $extensao != "webp" ){
				$imgMed->resize($wMd, $hMd, 'crop', 'c', 'c', 80, $extensao);
				$imgMed->save(ROOT_UPLOADS_IMOVEIS.'md-'.$fileNewName, '', $extensao); 
			}
		}



        # Thumbnail
        $imageTb = new Image($tmpName);
        $imageTb->setPathToTempFiles(TEMP);
        $imageTb->resize($wTb, $hTb, 'crop', 'c', 'c', 80, 'webp');
        $imageTb->save(ROOT_UPLOADS_IMOVEIS.'tb-'.$fileNewName, '', 'webp');

        # SAVE JPG / PNG FOR OLD BROWSER
		if( $extensao != "webp" ){
			$imageTb->resize($wTb, $hTb, "crop", "c", "c", 80, $extensao);
			$imageTb->save(ROOT_UPLOADS_IMOVEIS.'tb-'.$fileNewName, '', $extensao);
		}



        # THUMBNAIL SMALL
        $imgSm = new Image($tmpName);
        $imgSm->setPathToTempFiles(TEMP);
        $imgSm->resize($wTbSM, $hTbSM, 'crop', 'c', 'c', 80, 'webp');
        $imgSm->save(ROOT_UPLOADS_IMOVEIS.'sm-'.$fileNewName, '', 'webp');

        # SAVE JPG / PNG FOR OLD BROWSER
        if( $extensao != "webp" ){
            $imgSm->resize($wTbSM, $hTbSM, 'crop', 'c', 'c', 80, $extensao);
            $imgSm->save(ROOT_UPLOADS_IMOVEIS.'sm-'.$fileNewName, '', $extensao); 
        }





        $fileNameFinal = $fileNewName . '.' . $extensao;

        BaseModel::insert($tables['EMPREENDIMENTOS_IMG'], [
            'id_galeria' => (int) $idEmp,
            'arquivo'    => $fileNameFinal,
            'legenda'    => '',
            'categoria'  => 'geral',
            'ativo'      => 1,
            'ordem'      => str_pad($ordemInicial + $i, 3, "0", STR_PAD_LEFT),
        ]);
    }
}

// -------------------------------------------------------------------------
// RESPOSTA
// -------------------------------------------------------------------------
$message   = $action === 'adicionar' ? 'Empreendimento cadastrado com sucesso!' : 'Empreendimento atualizado com sucesso!';
$urlEditar = route('dashboard-meus-empreendimentos-cadastro', ['action' => 'editar', 'id_emp' => $idEmp]);

if ($action === 'adicionar') {
    $urlEditar .= '?tab=midia&novo=1';
}

respondJson(200, [
    'status'   => '1',
    'message'  => $message,
    'redirect' => $urlEditar,
]);
