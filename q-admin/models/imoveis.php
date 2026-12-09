<?php 

require_once APP . 'Mailers/Class/ImovelAlteracaoMailer.php';

$__TABLE__ 	 	 = 'IMOVEIS';
$__TABLE__IMG    = 'IMOVEIS_IMG';
$__TABLE__CHILD  = 'IMOVEIS_PLANTAS';


# HEADERS
$_header['titulo'] 	= 'Plantas';
$_header['icon'] 	= 'building-o';


if (!function_exists('getImoveisConstrutorasOptions')) {
	function getImoveisConstrutorasOptions($selected = ''): string {
		global $db, $tables;

		$selected = (string) $selected;
		$construtoras = $db->get_results("SELECT
				CAST(c.id AS CHAR) AS option_value,
				COALESCE(NULLIF(c.nome_fantasia, ''), c.razao_social) AS nome,
				0 AS origem,
				c.id AS ordem_id
			FROM {$tables['CONSTRUTORAS']} c
			WHERE c.status = 1
			UNION ALL
			SELECT
				CONCAT('cco:', cco.id) AS option_value,
				cco.nome,
				1 AS origem,
				cco.id AS ordem_id
			FROM {$tables['CORRETORES_CONSTRUTORAS']} cco
			WHERE cco.status = 1
			ORDER BY nome ASC, origem ASC, ordem_id ASC") ?: [];

		$options = [];
		foreach ($construtoras as $construtora) {
			$valor = (string) ($construtora->option_value ?? '');
			$nome = trim((string) ($construtora->nome ?? ''));
			if ($valor === '' || $nome === '') {
				continue;
			}

			if ((int) ($construtora->origem ?? 0) === 1) {
				$nome .= ' (Corretor)';
			}

			$options[] = '<option value="' . e($valor) . '" ' . ($valor === $selected ? 'selected="selected"' : '') . '>' . e($nome) . '</option>';
		}

		return implode("\n", $options);
	}
}



$HTTP_UPLOADS_IMG = HTTP_UPLOADS_IMOVEIS;
$ROOT_UPLOADS_IMG = ROOT_UPLOADS_IMOVEIS;


if (!function_exists('normalizarValorAlteracaoImovel')) {
	function normalizarValorAlteracaoImovel(string $campo, $valor) {
		if ($valor === null) {
			return null;
		}

		if (is_bool($valor)) {
			return $valor ? '1' : '0';
		}

		if ($campo === 'preco') {
			$valorLimpo = preg_replace('/[^\d,.-]/', '', (string) $valor);
			if ($valorLimpo === '') {
				return null;
			}

			$valorNormalizado = normalize_br_float($valorLimpo);
			if ($valorNormalizado === '' || $valorNormalizado === null) {
				return null;
			}

			return $valorNormalizado;
		}

		if (in_array($campo, ['id_empreendimento', 'carac_quartos', 'carac_suites', 'carac_banheiros', 'carac_garagens', 'cobertura'], true)) {
			$valor = (string) (int) $valor;
			return $valor === '0' ? '0' : $valor;
		}

		$valor = trim((string) $valor);
		$valor = preg_replace('/\s+/u', ' ', $valor);

		return $valor === '' ? null : $valor;
	}
}

if (!function_exists('getImovelNotificacaoAlteracao')) {
	function getImovelNotificacaoAlteracao(int $idImovel): array {
		global $db, $tables;

		$idImovel = (int) $idImovel;
		if ($idImovel <= 0) {
			return ['email' => '', 'nome' => '', 'titulo' => ''];
		}

		$qNotificacao = $db->get_row("SELECT
			c.razao_social,
			c.nome_fantasia,
			c.nome_responsavel,
			c.email AS construtora_email,
			cco.nome AS corretor_construtora_nome,
			upc.nome AS construtora_portal_nome,
			upc.email AS construtora_portal_email,
			upa.nome AS corretor_portal_nome,
			upa.email AS corretor_portal_email,
			i.titulo
		FROM {$tables['IMOVEIS']} i
		INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
		LEFT JOIN {$tables['CONSTRUTORAS']} c ON c.id = e.id_construtora
		LEFT JOIN {$tables['CORRETORES_CONSTRUTORAS']} cco ON cco.id = e.id_construtora_corretor
		LEFT JOIN {$tables['USUARIOS_ANUNCIANTE_PERFIL']} uap ON uap.id_construtora = c.id
		LEFT JOIN {$tables['USUARIOS_PORTAL']} upc ON upc.id = uap.id_usuario
		LEFT JOIN {$tables['ANUNCIANTE_CONTAS_USUARIOS']} acu ON acu.id_conta = cco.id_conta AND acu.status = 1
		LEFT JOIN {$tables['USUARIOS_PORTAL']} upa ON upa.id = acu.id_usuario
		WHERE i.id = '{$idImovel}'
		ORDER BY CASE WHEN e.id_construtora_corretor IS NOT NULL AND acu.papel = 'titular' THEN 0 ELSE 1 END ASC,
			CASE WHEN e.id_construtora_corretor IS NOT NULL THEN acu.id ELSE uap.id END ASC
		LIMIT 1");

		if (!$qNotificacao) {
			return ['email' => '', 'nome' => '', 'titulo' => ''];
		}

		$email = trim((string) ($qNotificacao->corretor_portal_email ?? ''));
		if ($email === '') {
			$email = trim((string) ($qNotificacao->construtora_portal_email ?? ''));
		}
		if ($email === '') {
			$email = trim((string) ($qNotificacao->construtora_email ?? ''));
		}

		$nome = trim((string) ($qNotificacao->corretor_portal_nome ?? ''));
		if ($nome === '') {
			$nome = trim((string) ($qNotificacao->construtora_portal_nome ?? ''));
		}
		if ($nome === '') {
			$nome = trim((string) ($qNotificacao->corretor_construtora_nome ?? ''));
		}
		if ($nome === '') {
			$nome = trim((string) ($qNotificacao->nome_responsavel ?? $qNotificacao->nome_fantasia ?? $qNotificacao->razao_social ?? ''));
		}
		$titulo = trim((string) ($qNotificacao->titulo ?? ''));

		return [
			'email'  => $email,
			'nome'   => $nome,
			'titulo' => $titulo,
		];
	}
}

if (!function_exists('filtrarAlteracoesPendentesImovel')) {
	function filtrarAlteracoesPendentesImovel(array $camposAlteradosPendentes, array $camposSelecionados = []): array {
		$camposSelecionados = array_values(array_unique(array_filter(array_map(static function ($campo) {
			return trim((string) $campo);
		}, $camposSelecionados), static function ($campo) {
			return $campo !== '';
		})));

		if (empty($camposSelecionados)) {
			return [$camposAlteradosPendentes, []];
		}

		$camposProcessar = [];
		$camposRestantes = $camposAlteradosPendentes;

		foreach ($camposAlteradosPendentes as $campo => $valores) {
			if (in_array((string) $campo, $camposSelecionados, true)) {
				$camposProcessar[$campo] = $valores;
				unset($camposRestantes[$campo]);
			}
		}

		return [$camposProcessar, $camposRestantes];
	}
}

$qImagemCapaPendente 	  = null;
$qImagensPendentesPlantas = [];

if (!function_exists('limparVariantesImagemImovel')) {
	function limparVariantesImagemImovel(?string $arquivo): void {
		$arquivo = trim((string) $arquivo);
		if ($arquivo === '') {
			return;
		}

		$baseNome = pathinfo($arquivo, PATHINFO_FILENAME);
		$arquivosEsperados = array_filter([$arquivo, altera_ext_webp($arquivo)]);

		foreach (['tb-', 'sm-', 'md-', 'lg-'] as $prefixo) {
			foreach ($arquivosEsperados as $arquivoEsperado) {
				$arquivoPath = ROOT_UPLOADS_IMOVEIS . $prefixo . $arquivoEsperado;
				if (is_file($arquivoPath)) {
					@unlink($arquivoPath);
				}
			}

			foreach (glob(ROOT_UPLOADS_IMOVEIS . $prefixo . $baseNome . '.*') ?: [] as $arquivoPath) {
				if (is_file($arquivoPath)) {
					@unlink($arquivoPath);
				}
			}
		}
	}
}

if (!function_exists('aplicarPendenciaImagemImovel')) {
	function aplicarPendenciaImagemImovel(int $idImovel, object $pendencia, int $idUsuarioAprovador): bool {
		global $db, $tables, $__TABLE__, $__TABLE__CHILD;

		$tipoImagem = trim((string) ($pendencia->tipo_imagem ?? ''));
		$acao = trim((string) ($pendencia->acao ?? ''));
		$arquivoAtual = trim((string) ($pendencia->arquivo_atual ?? ''));
		$arquivoNovo  = trim((string) ($pendencia->arquivo_novo ?? ''));

		$dadosExtra = json_decode((string) ($pendencia->dados_extra ?? ''), true);
		if (!is_array($dadosExtra)) {
			$dadosExtra = [];
		}

		$legendaPendencia = trim((string) ($pendencia->legenda ?? ''));
		if ($legendaPendencia === '') {
			$legendaPendencia = trim((string) ($dadosExtra['titulo_novo'] ?? ''));
		}

		if ($tipoImagem === 'capa') {
			if ($acao === 'excluir' || $arquivoNovo === '') {
				$update = $db->update($tables[$__TABLE__], ['imagem_capa' => null], ['id' => $idImovel]);
				if ($update === false) {
					return false;
				}

				if ($arquivoAtual !== '') {
					limparVariantesImagemImovel($arquivoAtual);
				}
			} else {
				$update = $db->update($tables[$__TABLE__], ['imagem_capa' => $arquivoNovo], ['id' => $idImovel]);
				if ($update === false) {
					return false;
				}

				if ($arquivoAtual !== '' && $arquivoAtual !== $arquivoNovo) {
					limparVariantesImagemImovel($arquivoAtual);
				}
			}

			return true;
		}

		if ($tipoImagem === 'planta') {
			$campo = trim((string) ($dadosExtra['campo'] ?? ''));

			if ($campo === 'titulo' && !empty($pendencia->id_imovel_planta)) {
				$tituloNovo = trim((string) ($dadosExtra['titulo_novo'] ?? ''));
				$update = $db->update($tables[$__TABLE__CHILD], ['titulo' => $tituloNovo], [
					'id' => (int) $pendencia->id_imovel_planta,
					'id_imovel' => $idImovel,
				]);

				return $update !== false;
			}

			if ($campo === 'ordem') {
				$ordenacao = $dadosExtra['ordenacao_solicitada'] ?? [];
				if (is_array($ordenacao) && !empty($ordenacao)) {
					foreach ($ordenacao as $indice => $idImagemAtual) {
						$updateOrdem = $db->update($tables[$__TABLE__CHILD], [
							'ordem' => str_pad((string) $indice, 3, '0', STR_PAD_LEFT),
						], [
							'id' => (int) $idImagemAtual,
							'id_imovel' => $idImovel,
						]);

						if ($updateOrdem === false) {
							return false;
						}
					}

					return true;
				}
			}

			if ($arquivoNovo !== '') {
				$ordemPendencia = trim((string) ($dadosExtra['ordem'] ?? ''));
				if ($ordemPendencia === '') {
					$ordemBase = (int) $db->get_var("SELECT COUNT(*) FROM {$tables[$__TABLE__CHILD]} WHERE id_imovel = '{$idImovel}'");
					$ordemPendencia = str_pad((string) ($ordemBase + 1), 3, '0', STR_PAD_LEFT);
				}

				$insert = $db->insert($tables[$__TABLE__CHILD], [
					'id_imovel' => $idImovel,
					'imagem'    => $arquivoNovo,
					'titulo'    => $legendaPendencia,
					'status'    => 1,
					'ordem'     => $ordemPendencia,
				]);

				return (bool) $insert;
			}
		}

		return false;
	}
}


# CLEAN FILTER
if ($_GET['limpar']) header("Location: ".pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_BASENAME));

# FOR LIST
$WHERE_LIST = "";


# FILTERS
if (!$_GET['del'] && !$_GET['id'] && $_GET != NULL)
{
	// Sanitize inputs and build WHERE clause
	$filters = [
		'titulo' 	     	=> [
			'operator' => 'RAW',
			'clause'   => "(i.titulo LIKE '%{value}%' OR i.id = '{value}')"
		],
		'status' 		 	=> ['field' => 'i.status', 'operator' => '='],
		'id_empreendimento' => ['field' => 'i.id_empreendimento', 'operator' => '='],
		'categoria' 	 	=> [
			'operator' => 'RAW',
			'clause'   => "i.id_empreendimento IN (SELECT id FROM {$tables['EMPREENDIMENTOS']} WHERE categoria LIKE '%{value}%')"
		]
	];

    $WHERE_LIST = buildWhereClause($filters, $_GET);

	$idConstrutoraFiltro = trim((string) ($_GET['id_construtora'] ?? ''));
	if (preg_match('/^cco:(\d+)$/', $idConstrutoraFiltro, $matches)) {
		$idConstrutoraCorretor = (int) $matches[1];
		$WHERE_LIST .= " AND i.id_empreendimento IN (SELECT id FROM {$tables['EMPREENDIMENTOS']} WHERE id_construtora_corretor = '{$idConstrutoraCorretor}')";
	} elseif (ctype_digit($idConstrutoraFiltro)) {
		$idConstrutora = (int) $idConstrutoraFiltro;
		$WHERE_LIST .= " AND i.id_empreendimento IN (SELECT id FROM {$tables['EMPREENDIMENTOS']} WHERE id_construtora = '{$idConstrutora}')";
	}
}


$count = $db->get_var("SELECT COUNT(i.id) FROM {$tables[$__TABLE__]} i WHERE 1=1 {$WHERE_LIST}");




$WIDTH_IMG_FACHADA  = 580;
$HEIGHT_IMG_FACHADA = 830;



# SET ID
if ($_POST['id']) {
	$id = $_POST['id'];
} else {
	$id = $_REQUEST['id'];
}

$id = $db->sanitize($id);
$idClonar = !$id ? (int) ($_GET['clonar'] ?? 0) : 0;


# ATIVAR IMÓVEL

if ($id && !empty($_GET['ativar_planta'])) {

	$db->update($tables[$__TABLE__], [
		'status'       => '1',
		'liberado_por' => (int) $idUser,
		'liberado_em'  => date('Y-m-d H:i:s'),
	], ['id' => $id]);

	// Enviar e-mail de notificação para a construtora informando que o anúncio foi publicado
	$destinatario = getImovelNotificacaoAlteracao((int) $id);

	if (!empty($destinatario['email'])) {
		$nome   = trim((string) $destinatario['nome']) !== '' ? $destinatario['nome'] : 'Anunciante';
		$titulo = trim((string) $destinatario['titulo']) !== '' ? $destinatario['titulo'] : 'seu anúncio';

		$assunto = TITLE_SHORT . ' - Seu anúncio foi publicado!';
		$mensagem = '
			<h3>Anúncio publicado!</h3>
			<br>
			<p>Olá, <strong>' . e($nome) . '</strong>.</p>
			<p>Seu anúncio <strong>' . e($titulo) . '</strong> foi analisado e aprovado pela nossa equipe.</p>
			<p>Ele já está publicado e visível no portal <strong>Direto na Planta</strong>.</p>
			<br>
			<p>Acesse o painel do cliente para acompanhar o desempenho do seu anúncio.</p>
			<br>
			<p>Atenciosamente,<br>Equipe Direto na Planta</p>
		';

		SendMailCliente($destinatario['email'], $assunto, $mensagem);
	}

	$redirectUrl = HTTP_GESTOR . 'form/' . SELF_PAG . '?id=' . $id;
	if (!empty($_GET['tab'])) {
		$redirectUrl .= '&tab=' . urlencode((string) $_GET['tab']);
	}
	$redirectUrl .= '&ativado=1';

	header('Location: ' . $redirectUrl);
	exit;
}





if ($_POST && isset($_POST['submit']))
{
	$idEmpreendimentoPost = (int) ($_POST['id_empreendimento'] ?? 0);
	if ($idEmpreendimentoPost <= 0) {
		$idEmpreendimentoPost = (int) ($_POST['id_empreendimento_tradicional']
			?? $_POST['id_empreendimento_corretor']
			?? 0);
	}
	$_POST['id_empreendimento'] = $idEmpreendimentoPost;

	# VALIDATION

	require APP_CLASS . "Class.validacao.php";

	$rules[] = "required,titulo,Título";
	// $rules[] = "required,permalink,Permalink";
	$rules[] = "required,id_empreendimento,Empreendimento";

	// $rules[] = "required,status,Status";


	$errors = validateFields($_POST, $rules);


	// -------------------------------------------------------------------------
	// REGRA DE CONSISTÊNCIA: toda suíte conta como quarto
	// -------------------------------------------------------------------------
	$caracQuartos   = max(0, (int) ($_POST['carac_quartos'] ?? 0));
	$caracSuites    = max(0, (int) ($_POST['carac_suites'] ?? 0));
	$caracBanheiros = max(0, (int) ($_POST['carac_banheiros'] ?? 0));
	$caracGaragens  = max(0, (int) ($_POST['carac_garagens'] ?? 0));
	$cobertura      = (string) ($_POST['cobertura'] ?? '0') === '1' ? 1 : 0;

	if ($caracSuites > 0 && $caracQuartos < $caracSuites) {
		$caracQuartos = $caracSuites;
	}

	// Atualiza $_POST para que funções downstream (permalink, SEO) usem o valor corrigido
	$_POST['carac_quartos'] = $caracQuartos;

	// -------------------------------------------------------------------------
	// TÍTULO AUTO-GERADO: se menor que o mínimo, gerar via helper
	// -------------------------------------------------------------------------
	$titulo = trim(strip_tags((string) ($_POST['titulo'] ?? '')));
	$tituloMinCaracteres = (int) ($_param['anuncio-titulo-min-caracteres'] ?? 25);

	if (mb_strlen($titulo) < $tituloMinCaracteres) {
		$tituloAuto = createImovelTitulo([
			'id_empreendimento' => (int) ($_POST['id_empreendimento'] ?? 0),
			'carac_quartos'     => $caracQuartos,
			'formato_planta'    => $_POST['formato_planta'] ?? 'simples',
		]);

		if (!empty($tituloAuto)) {
			$titulo = $tituloAuto;
		}
	}


	# CREATE PERMALINK
	$permalink = createImovelPermalink($_POST, $id ?: null);


	# CREATE META DESCRIPTION SEO
	$seo_description = !empty(trim((string) ($_POST['seo_description'] ?? '')))
		? trim((string) $_POST['seo_description'])
		: createImovelDescriptionSEO($_POST);

	# CREATE SEO TITLE
	$seo_title = !empty(trim((string) ($_POST['seo_title'] ?? '')))
		? trim((string) $_POST['seo_title'])
		: createImovelTitleSEO($_POST, (int) $id);

	$imagemCapaId = 0;
	if (!empty($_POST['imagem_capa_id']) && is_numeric($_POST['imagem_capa_id'])) {
		$imagemCapaId = (int) $_POST['imagem_capa_id'];
	}

	$idEmpreendimentoSelecionado = (int) ($_POST['id_empreendimento'] ?? 0);
	if ($imagemCapaId > 0 && $idEmpreendimentoSelecionado > 0) {
		$imagemCapaValida = (int) $db->get_var("
			SELECT id
			FROM {$tables['EMPREENDIMENTOS_IMG']}
			WHERE id = '{$imagemCapaId}'
			  AND id_galeria = '{$idEmpreendimentoSelecionado}'
			  AND ativo = 1
			LIMIT 1
		");

		if ($imagemCapaValida <= 0) {
			$imagemCapaId = 0;
		}
	}

	$imovelAtual = null;
	if ($id) {
		$imovelAtual = $db->get_row("SELECT status, liberado_por, liberado_em FROM {$tables[$__TABLE__]} WHERE id='{$id}' LIMIT 1");
	}





	# PREPARE DATA

	$array_data = [
		'titulo'				=> $titulo,
		'permalink' 			=> $permalink,
		'status' 				=> $_POST['status'] ?? '0',
		'destaque' 			=> !empty($_POST['destaque']) ? 1 : 0,
		'id_empreendimento' 	=> $_POST['id_empreendimento'],
		'imagem_capa' 			=> $imagemCapaId > 0 ? $imagemCapaId : null,
		'preco' 				=> normalize_br_float($_POST['preco']),

		'planta_tipo'			=> $_POST['planta_tipo'],
		'formato_planta'		=> $_POST['formato_planta'] ?? 'simples',
		'carac_metragem' 		=> $_POST['carac_metragem'],
		'carac_quartos' 		=> $caracQuartos,
		'carac_suites' 		    => $caracSuites,
		'carac_banheiros' 	    => $caracBanheiros,
		'carac_garagens' 		=> $caracGaragens,
		'cobertura'				=> $cobertura,
		'reajuste_mensal' 		=> $_POST['reajuste_mensal'],
		'seo_title' 			=> $seo_title,
		'seo_description' 		=> $seo_description,
	];

	$novoStatus  = (int) ($_POST['status'] ?? 0);
	$statusAtual = (int) ($imovelAtual->status ?? 0);
	if ($novoStatus === 1 && (!$imovelAtual || $statusAtual !== 1 || empty($imovelAtual->liberado_por) || empty($imovelAtual->liberado_em))) {
		$array_data['liberado_por'] = (int) $idUser;
		$array_data['liberado_em']  = date('Y-m-d H:i:s');
	}







	# INSERT OR UPDATE

	switch($_POST['action'])
	{

		case 'adicionar':

			if (empty($errors))
			{
				$insert = $db->insert($tables[$__TABLE__], $array_data);


				if($insert) {
					$alertSuccess 	= true;
					$alertMessage 	= 'Registro salvo com sucesso!';
					$id 			= $db->lastInserId();
				} else {
					$alertFail 		= true;
					$alertMessage 	= 'Não foi possível salvar o registro!';
				}
			}
			
		break;





		case 'alterar':
			
			if (empty($errors))
			{
				$update = $db->update($tables[$__TABLE__], $array_data, ['id'=>$id]);

				$alertSuccess 	= true;
				$alertMessage 	= 'Registro salvo com sucesso!';
			}

		break;
	}

}








# DELETAR ITEM
$_GET["del_item_1"] = $db->sanitize($_GET["del_item_1"]);


# DELETE ITEM 1 
if( is_numeric($_GET["del_item_1"]) )
{
	deleteImg($_GET["del_item_1"], $__TABLE__CHILD, "imagem");

	$db->query("DELETE FROM {$tables[$__TABLE__CHILD]} WHERE id='{$_GET["del_item_1"]}'");
	
	$alertSuccess = true;
	$alertMessage = 'Registro excluído com sucesso!';
}




# DELETE IMGS
if( $_GET["del_img"] == 1 && isset($_GET["field"]) )
{
	$field = antiSQL($_GET["field"]);

	deleteImg($id, $__TABLE__, $field);

	$db->update($tables[$__TABLE__], [$field => NULL], ['id'=>$id]);

	$alertSuccess = true;
	$alertMessage = 'Imagem excluída com sucesso!';
}


# DELETE FILES
if( $_GET["del_file"] == 1 && isset($_GET["field"]) )
{
	$field = antiSQL($_GET["field"]);

	deleteFile($id, $__TABLE__, $field, ROOT_ARQUIVOS);

	$db->update($tables[$__TABLE__], [$field => NULL], ['id'=>$id]);

	$alertSuccess = true;
	$alertMessage = 'Arquivo excluído com sucesso!';
}





# DELETE REG
if($_REQUEST && isset($_REQUEST['delete']))
{

	# DELETE FILES PLANTAS
	$queryPlantas = $db->get_results("SELECT id, imagem FROM {$tables[$__TABLE__CHILD]} WHERE id_imovel={$id}");

	foreach ($queryPlantas AS $rs)
	{
		deleteImg($rs->id, $__TABLE__CHILD, "imagem", ROOT_UPLOADS_IMOVEIS);
	}

	# IMAGES GALLERY
	$query = $db->get_results("SELECT id, arquivo FROM {$tables[$__TABLE__IMG]} WHERE id_galeria={$id}");
	
	# DELETING IMG GALLERY
	foreach ($query AS $rs)
	{
		@unlink($ROOT_UPLOADS_IMG.'tb-'.$rs->arquivo);
		@unlink($ROOT_UPLOADS_IMG.'md-'.$rs->arquivo);
		@unlink($ROOT_UPLOADS_IMG.'lg-'.$rs->arquivo);
	}


	$db->query("DELETE FROM {$tables[$__TABLE__]} WHERE id='{$id}'");

	# REDIRECT
	header("Location: ".HTTP_GESTOR."list/".SELF_PAG."?del=ok");
	exit;
}




# DELETE VIDEO
if ( $_GET["del_video"]=="1" )
{
	$db->update($tables[$__TABLE__], ['video'=> null], ['id'=>$id]);

	$_GET["del_video"] = 0;

	$alertSuccess = true;
	$alertMessage = 'Vídeo excluído com sucesso!';
}






# APROVAR / REJEITAR IMAGENS PENDENTES
if ($id && !empty($_REQUEST['aprovar_imagem_pendente'])) {
	$idPendenciaImagem = (int) ($_REQUEST['id_pendencia_imagem'] ?? 0);

	$qPendenciaImagem = $db->get_row("SELECT * FROM {$tables['IMOVEIS_IMAGENS_PENDENTES']} WHERE id = '{$idPendenciaImagem}' AND id_imovel = '{$id}' AND status_aprovacao = 2 LIMIT 1");

	if (!$qPendenciaImagem) {
		$alertFail = true;
		$alertMessage = 'Não há imagem pendente válida para aprovar.';
	} else {
		if (aplicarPendenciaImagemImovel((int) $id, $qPendenciaImagem, (int) $idUser)) {
			$db->update($tables['IMOVEIS_IMAGENS_PENDENTES'], [
				'status_aprovacao' => 1,
				'id_usuario_aprovador' => (int) $idUser,
				'aprovado_em' => date('Y-m-d H:i:s'),
			], ['id' => $idPendenciaImagem]);

			$alertSuccess = true;
			$alertMessage = 'Imagem pendente aprovada com sucesso!';
		} else {
			$alertFail = true;
			$alertMessage = 'Não foi possível aprovar a imagem pendente.';
		}
	}
}

if ($id && !empty($_REQUEST['rejeitar_imagem_pendente'])) {
	$idPendenciaImagem = (int) ($_REQUEST['id_pendencia_imagem'] ?? 0);
	$motivoRejeicaoImagem = trim((string) ($_REQUEST['motivo_rejeicao'] ?? ''));

	if ($motivoRejeicaoImagem === '') {
		$alertFail = true;
		$alertMessage = 'Informe o motivo da rejeição da imagem.';
	} else {
		$qPendenciaImagem = $db->get_row("SELECT * FROM {$tables['IMOVEIS_IMAGENS_PENDENTES']} WHERE id = '{$idPendenciaImagem}' AND id_imovel = '{$id}' AND status_aprovacao = 2 LIMIT 1");

		if (!$qPendenciaImagem) {
			$alertFail = true;
			$alertMessage = 'Não há imagem pendente válida para rejeitar.';
		} else {
			$updatePendencia = $db->update($tables['IMOVEIS_IMAGENS_PENDENTES'], [
				'status_aprovacao' => 0,
				'motivo_rejeicao' => $motivoRejeicaoImagem,
				'id_usuario_aprovador' => (int) $idUser,
				'rejeitado_em' => date('Y-m-d H:i:s'),
			], ['id' => $idPendenciaImagem]);

			if ($updatePendencia === false) {
				$alertFail = true;
				$alertMessage = 'Não foi possível rejeitar a imagem pendente.';
			} else {
				$alertSuccess = true;
				$alertMessage = 'Imagem pendente rejeitada com sucesso!';
			}
		}
	}
}



# APLICAR / REJEITAR ALTERAÇÕES PENDENTES
if ($id && !empty($_GET['aplicar_alteracoes'])) {
	$qAlteracao = $db->get_row("SELECT
		i.*, 
		c.razao_social AS construtora_razao_social,
		c.nome_fantasia AS construtora_nome_fantasia,
		c.nome_responsavel AS construtora_nome_responsavel,
		c.email AS construtora_email,
		up.nome AS portal_nome,
		up.email AS portal_email
	FROM {$tables[$__TABLE__]} i
	LEFT JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
	LEFT JOIN {$tables['CONSTRUTORAS']} c ON c.id = e.id_construtora
	LEFT JOIN {$tables['USUARIOS_ANUNCIANTE_PERFIL']} uap ON uap.id_construtora = c.id
	LEFT JOIN {$tables['USUARIOS_PORTAL']} up ON up.id = uap.id_usuario
	WHERE i.id = '{$id}'
	LIMIT 1");

	if (!$qAlteracao || empty($qAlteracao->campos_alterados)) {
		$alertFail = true;
		$alertMessage = 'Não há alterações pendentes para aplicar.';
	} else {
		$camposAlteradosPendentes = json_decode((string) $qAlteracao->campos_alterados, true);
		if (!is_array($camposAlteradosPendentes) || empty($camposAlteradosPendentes)) {
			$alertFail = true;
			$alertMessage = 'Não foi possível ler as alterações pendentes.';
		} else {
			$camposSelecionados = array_values(array_filter(array_map('trim', (array) ($_REQUEST['campos_alterados_selecionados'] ?? []))));
			[$camposAplicar, $camposRestantes] = filtrarAlteracoesPendentesImovel($camposAlteradosPendentes, $camposSelecionados);

			if (empty($camposAplicar)) {
				$alertFail = true;
				$alertMessage = 'Selecione ao menos um campo para aplicar.';
			} else {
				$dadosAplicar = [];
				foreach ($camposAplicar as $campo => $valores) {
					$dadosAplicar[$campo] = normalizarValorAlteracaoImovel((string) $campo, $valores['novo'] ?? null);
				}

				$dadosBaseAplicados = array_merge((array) $qAlteracao, $dadosAplicar);

				// Regra de consistência: toda suíte conta como quarto (corrigir antes de gerar permalink/SEO)
				$caracQuartosAplicar = max(0, (int) ($dadosBaseAplicados['carac_quartos'] ?? 0));
				$caracSuitesAplicar  = max(0, (int) ($dadosBaseAplicados['carac_suites'] ?? 0));
				if ($caracSuitesAplicar > 0 && $caracQuartosAplicar < $caracSuitesAplicar) {
					$dadosBaseAplicados['carac_quartos'] = $caracSuitesAplicar;
					$dadosAplicar['carac_quartos'] = $caracSuitesAplicar;
				}

				$dadosAplicar['permalink'] = createImovelPermalink($dadosBaseAplicados, (int) $id);
				$dadosAplicar['seo_title'] = createImovelTitleSEO($dadosBaseAplicados, (int) $id);
				$dadosAplicar['seo_description'] = createImovelDescriptionSEO($dadosBaseAplicados);
				$dadosAplicar['campos_alterados'] = !empty($camposRestantes) ? json_encode($camposRestantes, JSON_UNESCAPED_UNICODE) : null;
				$dadosAplicar['campos_alterados_em'] = !empty($camposRestantes) ? ($qAlteracao->campos_alterados_em ?? date('Y-m-d H:i:s')) : null;

				$update = $db->update($tables[$__TABLE__], $dadosAplicar, ['id' => $id]);

				if ($update === false) {
					$alertFail = true;
					$alertMessage = 'Não foi possível aplicar as alterações pendentes.';
				} else {
					$destinatario = getImovelNotificacaoAlteracao((int) $id);
					$notificado = false;
					if (!empty($destinatario['email'])) {
						$notificado = \App\Mailers\ImovelAlteracaoMailer::sendAlteracoesAplicadas(
							(string) ($destinatario['nome'] ?? ''),
							(string) $destinatario['email'],
							(string) ($destinatario['titulo'] ?? ''),
							$camposAplicar
						);
					}

					$pendenciasRestantes = count($camposRestantes ?? []);
					if ($notificado) {
						$alertSuccess = true;
						$alertMessage = $pendenciasRestantes > 0
							? 'Alterações aplicadas com sucesso e cliente notificado por e-mail. ' . $pendenciasRestantes . ' alteração(ões) permanecem pendentes.'
							: 'Alterações aplicadas com sucesso e cliente notificado por e-mail.';
					} else {
						$alertFail = true;
						$alertMessage = $pendenciasRestantes > 0
							? 'Alterações aplicadas, mas não foi possível enviar o e-mail ao cliente. ' . $pendenciasRestantes . ' alteração(ões) permaneceram pendentes.'
							: 'Alterações aplicadas, mas não foi possível enviar o e-mail ao cliente.';
					}
				}
			}
		}
	}
}

if ($id && !empty($_REQUEST['rejeitar_alteracoes'])) {
	$motivoRejeicao = trim((string) ($_REQUEST['motivo_rejeicao'] ?? ''));

	if ($motivoRejeicao === '') {
		$alertFail = true;
		$alertMessage = 'Informe o motivo da rejeição.';
	} else {
		$qAlteracao = $db->get_row("SELECT
			i.*, 
			c.razao_social AS construtora_razao_social,
			c.nome_fantasia AS construtora_nome_fantasia,
			c.nome_responsavel AS construtora_nome_responsavel,
			c.email AS construtora_email,
			up.nome AS portal_nome,
			up.email AS portal_email
		FROM {$tables[$__TABLE__]} i
		LEFT JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
		LEFT JOIN {$tables['CONSTRUTORAS']} c ON c.id = e.id_construtora
		LEFT JOIN {$tables['USUARIOS_ANUNCIANTE_PERFIL']} uap ON uap.id_construtora = c.id
		LEFT JOIN {$tables['USUARIOS_PORTAL']} up ON up.id = uap.id_usuario
		WHERE i.id = '{$id}'
		LIMIT 1");

		if (!$qAlteracao || empty($qAlteracao->campos_alterados)) {
			$alertFail = true;
			$alertMessage = 'Não há alterações pendentes para rejeitar.';
		} else {
			$camposAlteradosPendentes = json_decode((string) $qAlteracao->campos_alterados, true);
			if (!is_array($camposAlteradosPendentes) || empty($camposAlteradosPendentes)) {
				$alertFail = true;
				$alertMessage = 'Não foi possível ler as alterações pendentes.';
			} else {
				$camposSelecionados = array_values(array_filter(array_map('trim', (array) ($_REQUEST['campos_alterados_selecionados'] ?? []))));
				[$camposRejeitar, $camposRestantes] = filtrarAlteracoesPendentesImovel($camposAlteradosPendentes, $camposSelecionados);

				if (empty($camposRejeitar)) {
					$alertFail = true;
					$alertMessage = 'Selecione ao menos um campo para rejeitar.';
				} else {
					$update = $db->update($tables[$__TABLE__], [
						'campos_alterados'    => !empty($camposRestantes) ? json_encode($camposRestantes, JSON_UNESCAPED_UNICODE) : null,
						'campos_alterados_em' => !empty($camposRestantes) ? ($qAlteracao->campos_alterados_em ?? date('Y-m-d H:i:s')) : null,
					], ['id' => $id]);

					if ($update === false) {
						$alertFail = true;
						$alertMessage = 'Não foi possível rejeitar as alterações pendentes.';
					} else {
						$destinatario = getImovelNotificacaoAlteracao((int) $id);
						$notificado = false;
						if (!empty($destinatario['email'])) {
							$notificado = \App\Mailers\ImovelAlteracaoMailer::sendAlteracoesRejeitadas(
								(string) ($destinatario['nome'] ?? ''),
								(string) $destinatario['email'],
								(string) ($destinatario['titulo'] ?? ''),
								$camposRejeitar,
								$motivoRejeicao
							);
						}

						$pendenciasRestantes = count($camposRestantes ?? []);
						if ($notificado) {
							$alertSuccess = true;
							$alertMessage = $pendenciasRestantes > 0
								? 'Alterações rejeitadas com sucesso e cliente notificado por e-mail. ' . $pendenciasRestantes . ' alteração(ões) permanecem pendentes.'
								: 'Alterações rejeitadas e cliente notificado por e-mail.';
						} else {
							$alertFail = true;
							$alertMessage = $pendenciasRestantes > 0
								? 'Alterações rejeitadas, mas não foi possível enviar o e-mail ao cliente. ' . $pendenciasRestantes . ' alteração(ões) permaneceram pendentes.'
								: 'Alterações rejeitadas, mas não foi possível enviar o e-mail ao cliente.';
						}
					}
				}
			}
		}
	}
}





if ($id || $idClonar) {
	$idConsulta = $id ?: $idClonar;
	$q = $db->get_row("
		SELECT i.*, u.nome_completo AS liberado_por_nome
		FROM {$tables[$__TABLE__]} i
		LEFT JOIN {$tables['USUARIOS']} u ON u.id = i.liberado_por
		WHERE i.id='{$idConsulta}'
	");

	if (!$q) {
		header('Location: ' . HTTP_GESTOR . 'list/' . SELF_PAG);
		exit;
	}

	$qVinculoEmpreendimento = $db->get_row("
		SELECT
			e.id_construtora,
			e.id_construtora_corretor,
			cco.id_conta
		FROM {$tables['EMPREENDIMENTOS']} e
		LEFT JOIN {$tables['CORRETORES_CONSTRUTORAS']} cco ON cco.id = e.id_construtora_corretor
		WHERE e.id = '{$q->id_empreendimento}'
		LIMIT 1");

	$q->id_construtora = (int) ($qVinculoEmpreendimento->id_construtora ?? 0);
	$q->id_construtora_corretor = (int) ($qVinculoEmpreendimento->id_construtora_corretor ?? 0);
	$q->id_conta_corretor = (int) ($qVinculoEmpreendimento->id_conta ?? 0);

	$idEmpreendimentoGaleria = (int) ($q->id_empreendimento ?? 0);
	$qEmpImagens = [];
	if ($idEmpreendimentoGaleria > 0) {
		$qEmpImagens = $db->get_results("
			SELECT id, arquivo, legenda
			FROM {$tables['EMPREENDIMENTOS_IMG']}
			WHERE id_galeria = '{$idEmpreendimentoGaleria}'
			  AND ativo = 1
			ORDER BY ordem ASC, id ASC
		") ?: [];
	}

	if ($id) {
		$qItens = $db->get_results("SELECT * FROM {$tables[$__TABLE__CHILD]} WHERE id_imovel='{$id}' ORDER BY ordem ASC");
		$qImagensPendentes = $db->get_results("SELECT * FROM {$tables['IMOVEIS_IMAGENS_PENDENTES']} WHERE id_imovel = '{$id}' AND status_aprovacao = 2 ORDER BY criado DESC") ?: [];
	} else {
		$q->id = 0;
		$q->permalink = '';
		$q->seo_title = '';
		$q->seo_description = '';
		$q->criado = null;
		$q->liberado_por = null;
		$q->liberado_por_nome = '';
		$q->liberado_em = null;
		$q->campos_alterados = null;
		$q->campos_alterados_em = null;
		$qItens = [];
		$qImagensPendentes = [];
	}

	$qImagemCapaPendente = null;
	$qImagensPendentesPlantas = [];
	foreach ($qImagensPendentes as $pendenciaImagem) {
		$pendenciaImagem->dados_extra_array = [];
		$arquivoPreview = trim((string) ($pendenciaImagem->arquivo_novo ?? ''));
		if ($arquivoPreview === '') {
			$arquivoPreview = trim((string) ($pendenciaImagem->arquivo_atual ?? ''));
		}
		$pendenciaImagem->preview_arquivo = $arquivoPreview;
		$pendenciaImagem->preview_url = $arquivoPreview !== '' ? HTTP_UPLOADS_IMOVEIS . 'tb-' . $arquivoPreview : '';
		$pendenciaImagem->badge_label = (string) ucfirst((string) ($pendenciaImagem->acao ?? 'Pendente'));

		if (!empty($pendenciaImagem->dados_extra)) {
			$dadosExtra = json_decode((string) $pendenciaImagem->dados_extra, true);
			if (is_array($dadosExtra)) {
				$pendenciaImagem->dados_extra_array = $dadosExtra;
			}
		}

		if ((string) ($pendenciaImagem->tipo_imagem ?? '') === 'capa' && $qImagemCapaPendente === null) {
			$qImagemCapaPendente = $pendenciaImagem;
		}

		if ((string) ($pendenciaImagem->tipo_imagem ?? '') === 'planta') {
			$qImagensPendentesPlantas[] = $pendenciaImagem;
		}
	}
	$imagensPendentesCount = count($qImagensPendentes ?? []);
	
	// if (empty($alertSuccess) && empty($alertFail) && !empty($q->campos_alterados)) {
	// 	$camposAlteradosPendentes = json_decode((string) $q->campos_alterados, true);
	// 	if (is_array($camposAlteradosPendentes) && !empty($camposAlteradosPendentes)) {
	// 		$alertFail = true;
	// 		$alertMessage = 'Alterações pendentes.';
	// 	}
	// }


	$camposAlteradosPendentes = !empty($q->campos_alterados) ? json_decode((string) $q->campos_alterados, true) : [];
	if (!is_array($camposAlteradosPendentes)) {
		$camposAlteradosPendentes = [];
	}
	$camposAlteradosCount = count($camposAlteradosPendentes ?? []);
}

if (!isset($qEmpImagens)) {
	$qEmpImagens = [];
	$idEmpreendimentoGaleria = (int) ($_POST['id_empreendimento'] ?? 0);
	if ($idEmpreendimentoGaleria > 0) {
		$qEmpImagens = $db->get_results("
			SELECT id, arquivo, legenda
			FROM {$tables['EMPREENDIMENTOS_IMG']}
			WHERE id_galeria = '{$idEmpreendimentoGaleria}'
			  AND ativo = 1
			ORDER BY ordem ASC, id ASC
		") ?: [];
	}
}

if (!empty($_GET['ativado'])) {
	$alertSuccess = true;
	$alertMessage = 'Ativado com sucesso e notificação enviada ao cliente!';
}


if($_GET['del']=='ok') {
	$alertSuccess = true;
	$alertMessage = 'Registro excluído com sucesso!';
}


$qEmpImagens 	= $qEmpImagens ?? [];
$imagemCapaId 	= 0;

if (isset($q) && is_object($q) && isset($q->imagem_capa)) {
	$imagemCapaId = (int) $q->imagem_capa;
} elseif (!empty($_POST['imagem_capa_id']) && is_numeric($_POST['imagem_capa_id'])) {
	$imagemCapaId = (int) $_POST['imagem_capa_id'];
}

$qEstatisticasImovel = (object) [
	'cards_exibidos_total' => 0,
	'pagina_imovel_total' => 0,
	'cliques_total' => 0,
	'propostas_total' => 0,
	'perguntas_total' => 0,
	'simulacoes_total' => 0,
	'leads_whatsapp_total' => 0,
];

if (!empty($q) && !empty($q->id)) {
	$idImovelStats = (int) $q->id;

	// cards_exibidos_total usa COUNT direto de IMOVEIS_EVENTOS (fonte confiável),
	// os demais campos vêm de IMOVEIS_METRICAS
	$qEstatisticasImovelDb = $db->get_row("SELECT
		(SELECT COUNT(*)
		 FROM {$tables['IMOVEIS_EVENTOS']}
		 WHERE id_imovel = '{$idImovelStats}'
		   AND tipo_evento = 'card_exibido'
		) AS cards_exibidos_total,
		COALESCE(pagina_imovel_total, 0) AS pagina_imovel_total,
		COALESCE(cliques_total, 0) AS cliques_total,
		COALESCE(propostas_total, 0) AS propostas_total,
		COALESCE(perguntas_total, 0) AS perguntas_total,
		COALESCE(simulacoes_total, 0) AS simulacoes_total,
		COALESCE(leads_whatsapp_total, 0) AS leads_whatsapp_total
		FROM {$tables['IMOVEIS_METRICAS']}
		WHERE id_imovel = '{$idImovelStats}'
		LIMIT 1");

	if ($qEstatisticasImovelDb) {
		$qEstatisticasImovel = $qEstatisticasImovelDb;
	}
}

$ctrEstatisticas = ((int) ($qEstatisticasImovel->cards_exibidos_total ?? 0) > 0)
	? ((int) ($qEstatisticasImovel->pagina_imovel_total ?? 0) / (int) ($qEstatisticasImovel->cards_exibidos_total ?? 0)) * 100
	: 0;

// Dados para gráfico de exibições de cards por mês/ano
$dadosGraficoCardsMensal = [
	'labels'    => [],
	'data'      => [],
	'totalMax'  => 0,
];

if (!empty($q) && !empty($q->id)) {
	$idImovelEventos = (int) $q->id;
	$qEventosMensais = $db->get_results("
		SELECT
			DATE_FORMAT(criado, '%Y-%m') AS mes_ano,
			COUNT(*) AS total
		FROM {$tables['IMOVEIS_EVENTOS']}
		WHERE id_imovel = '{$idImovelEventos}'
		  AND tipo_evento = 'card_exibido'
		GROUP BY mes_ano
		ORDER BY mes_ano ASC
		LIMIT 24
	") ?: [];

	$totalMaximo = 0;
	foreach ($qEventosMensais as $evento) {
		[$ano, $mes] = explode('-', $evento->mes_ano);
		$nomeMes = get_mes(str_pad($mes, 2, '0', STR_PAD_LEFT));
		$dadosGraficoCardsMensal['labels'][] = trim($nomeMes . '/' . $ano);
		$dadosGraficoCardsMensal['data'][] = (int) $evento->total;
		if ((int) $evento->total > $totalMaximo) {
			$totalMaximo = (int) $evento->total;
		}
	}
	$dadosGraficoCardsMensal['totalMax'] = $totalMaximo;
}

$qCorretores = $db->get_results("
	SELECT id, nome, razao_social
	FROM {$tables['ANUNCIANTE_CONTAS']}
	WHERE tipo_conta = 'corretor'
	  AND status = 1
	ORDER BY nome ASC, razao_social ASC") ?: [];