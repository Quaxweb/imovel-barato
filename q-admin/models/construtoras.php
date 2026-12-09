<?php 

require_once APP . 'Mailers/Class/ConstrutoraMailer.php';

$__TABLE__      = 'CONSTRUTORAS';
$__TABLE__CHILD = 'EMPREENDIMENTOS';


# HEADERS
$_header['titulo']      = 'Construtoras';
$_header['icon']        = 'user-circle-o';

$tituloFormularioConstrutora = null;



# CLEAN FILTER
if ($_GET['limpar']) header("Location: ".pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_BASENAME));


# FOR LIST
$WHERE_LIST = "";


# FILTERS
if (!$_GET['del'] && !$_GET['id'] && $_GET != NULL)
{
	// Sanitize inputs and build WHERE clause
	$filters = [
		'razao_social' 	=> ['field' => 'razao_social', 'operator' => 'LIKE'],
		'nome_fantasia' => ['field' => 'nome_fantasia', 'operator' => 'LIKE'],
		'id_plano' 		=> ['field' => 'id_plano', 'operator' => '='],
		'status' 		=> ['field' => 'c.status', 'operator' => '=']
	];

	$WHERE_LIST = buildWhereClause($filters, $_GET);

	$situacaoConteudo = trim((string) ($_GET['situacao_conteudo'] ?? ''));
	if ($situacaoConteudo === 'periodo_gratuito_10_dias') {
		$WHERE_LIST .= getConstrutorasPeriodoGratuitoProximoWhere();
	} elseif ($situacaoConteudo === 'conteudo_desativado') {
		$WHERE_LIST .= getConstrutorasConteudoDesativadoWhere();
	}
}


$count = $db->get_var("SELECT COUNT(DISTINCT c.id) FROM {$tables[$__TABLE__]} c WHERE 1=1 {$WHERE_LIST}");





	# SET ID
if ($_POST['id']) {
	$id = $_POST['id'];
} else {
	$id = $_REQUEST['id'];
}

$id = $db->sanitize($id);

if (!function_exists('planoPermiteDestaques')) {
	function planoPermiteDestaques(?int $idPlano): bool {
		global $db, $tables;

		$idPlano = (int) $idPlano;
		if ($idPlano <= 0) {
			return false;
		}

		$permiteDestaques = $db->get_var("SELECT permitir_destaques FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '{$idPlano}' LIMIT 1");
		return (int) $permiteDestaques > 0;
	}
}

if (!function_exists('getQtdDestaquesAtivosConstrutora')) {
	function getQtdDestaquesAtivosConstrutora(?int $idConstrutora): int {
		global $db, $tables;

		$idConstrutora = (int) $idConstrutora;
		if ($idConstrutora <= 0) {
			return 0;
		}

		return (int) $db->get_var("
			SELECT COUNT(i.id)
			FROM {$tables['IMOVEIS']} AS i
			INNER JOIN {$tables['EMPREENDIMENTOS']} AS e ON e.id = i.id_empreendimento
			WHERE e.id_construtora = '{$idConstrutora}'
			  AND i.destaque = 1
		");
	}
}

if (!function_exists('getQtdAnunciosConstrutora')) {
	function getQtdAnunciosConstrutora(?int $idConstrutora): int {
		global $db, $tables;

		$idConstrutora = (int) $idConstrutora;
		if ($idConstrutora <= 0) {
			return 0;
		}

		return (int) $db->get_var("\n			SELECT COUNT(i.id)
			FROM {$tables['IMOVEIS']} AS i
			INNER JOIN {$tables['EMPREENDIMENTOS']} AS e ON e.id = i.id_empreendimento
			WHERE e.id_construtora = '{$idConstrutora}'
		");
	}
}

if (!function_exists('deleteEmpreendimentoGaleriaImages')) {
	function deleteEmpreendimentoGaleriaImages(int $idEmpreendimento): void {
		global $db, $tables;

		$idEmpreendimento = (int) $idEmpreendimento;
		if ($idEmpreendimento <= 0) {
			return;
		}

		$imagens = $db->get_results("SELECT id, arquivo FROM {$tables['EMPREENDIMENTOS_IMG']} WHERE id_galeria = '{$idEmpreendimento}'") ?: [];
		$prefixos = ['tb-', 'sm-', 'md-', 'lg-'];

		foreach ($imagens as $img) {
			$arquivo = trim((string) ($img->arquivo ?? ''));
			if ($arquivo === '') {
				continue;
			}

			$extensao = strtolower(pathinfo($arquivo, PATHINFO_EXTENSION));
			foreach ($prefixos as $prefixo) {
				@unlink(ROOT_UPLOADS_IMOVEIS . $prefixo . $arquivo);

				if ($extensao !== 'webp') {
					@unlink(ROOT_UPLOADS_IMOVEIS . $prefixo . altera_ext_webp($arquivo));
				}
			}

			@unlink(ROOT_UPLOADS_IMOVEIS . $arquivo);
			if ($extensao !== 'webp') {
				@unlink(ROOT_UPLOADS_IMOVEIS . altera_ext_webp($arquivo));
			}
		}

		$db->query("DELETE FROM {$tables['EMPREENDIMENTOS_IMG']} WHERE id_galeria = '{$idEmpreendimento}'");
	}
}

if (!function_exists('deleteEmpreendimentoVideos')) {
	function deleteEmpreendimentoVideos(int $idEmpreendimento): void {
		global $db, $tables;

		$idEmpreendimento = (int) $idEmpreendimento;
		if ($idEmpreendimento <= 0) {
			return;
		}

		$db->query("DELETE FROM {$tables['EMPREENDIMENTOS_VIDEOS']} WHERE id_empreendimento = '{$idEmpreendimento}'");
	}
}

if (!function_exists('getQtdPlantasEmpreendimento')) {
	function getQtdPlantasEmpreendimento(int $idEmpreendimento): int {
		global $db, $tables;

		$idEmpreendimento = (int) $idEmpreendimento;
		if ($idEmpreendimento <= 0) {
			return 0;
		}

		return (int) $db->get_var("SELECT COUNT(id) FROM {$tables['IMOVEIS']} WHERE id_empreendimento = '{$idEmpreendimento}'");
	}
}

if (!function_exists('deleteConstrutoraPortalData')) {
	function deleteConstrutoraPortalData(array $userIds): void {
		global $db, $tables;

		$userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
		if (empty($userIds)) {
			return;
		}

		$idsSql = implode(',', $userIds);

		$db->query("DELETE FROM {$tables['USUARIOS_PORTAL_FAVORITOS']} WHERE id_usuario IN ({$idsSql})");
		$db->query("DELETE FROM {$tables['USUARIOS_PORTAL_ALERTAS']} WHERE id_usuario IN ({$idsSql})");
		$db->query("DELETE FROM {$tables['USUARIOS_PORTAL_CONTATADOS']} WHERE id_usuario IN ({$idsSql})");
		$db->query("DELETE FROM {$tables['USUARIOS_PORTAL_ROLES']} WHERE id_usuario IN ({$idsSql})");
		$db->query("DELETE FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_usuario IN ({$idsSql})");
		$db->query("DELETE FROM {$tables['USUARIOS_PORTAL']} WHERE id IN ({$idsSql})");
	}
}

if (!function_exists('deleteConstrutoraEmpreendimentos')) {
	function deleteConstrutoraEmpreendimentos(int $idConstrutora): void {
		global $db, $tables;

		$idConstrutora = (int) $idConstrutora;
		if ($idConstrutora <= 0) {
			return;
		}

		$empreendimentos = $db->get_results("SELECT id FROM {$tables['EMPREENDIMENTOS']} WHERE id_construtora = '{$idConstrutora}'") ?: [];
		foreach ($empreendimentos as $empreendimento) {
			$idEmpreendimento = (int) ($empreendimento->id ?? 0);
			if ($idEmpreendimento <= 0) {
				continue;
			}

			deleteEmpreendimentoGaleriaImages($idEmpreendimento);
			$db->query("DELETE FROM {$tables['EMPREENDIMENTOS']} WHERE id = '{$idEmpreendimento}'");
		}
	}
}

# DELETAR ITEM
$_GET["del_item_3"] = $db->sanitize($_GET["del_item_3"]);


# DELETE ITEM 3
if (is_numeric($_GET["del_item_3"]))
{
	$idEmpreendimento = (int) $_GET["del_item_3"];
	$qEmpreendimentoExcluir = $db->get_row("SELECT id, titulo FROM {$tables[$__TABLE__CHILD]} WHERE id = '{$idEmpreendimento}' AND id_construtora = '{$id}' LIMIT 1");

	if (!$qEmpreendimentoExcluir) {
		$alertFail = true;
		$alertMessage = 'Empreendimento não encontrado.';
	} else {
		$qtdPlantas = getQtdPlantasEmpreendimento($idEmpreendimento);
		if ($qtdPlantas > 0) {
			$alertFail = true;
			$alertMessage = 'Não foi possível excluir o empreendimento porque existem plantas vinculadas.';
		} else {
			deleteEmpreendimentoGaleriaImages($idEmpreendimento);
			deleteEmpreendimentoVideos($idEmpreendimento);

			$deleted = $db->query("DELETE FROM {$tables[$__TABLE__CHILD]} WHERE id = '{$idEmpreendimento}' AND id_construtora = '{$id}'");

			if ($deleted !== false) {
				registrar_historico_construtora((int) $id, 'empreendimento_excluido', 'Empreendimento excluído', 'O empreendimento foi removido manualmente no cadastro da construtora.', [
					'id_empreendimento' => $idEmpreendimento,
					'titulo_empreendimento' => (string) ($qEmpreendimentoExcluir->titulo ?? ''),
				], (int) ($idUser ?? 0) ?: null);

				header("Location: ".HTTP_GESTOR."form/".SELF_PAG."?id={$id}&tab=".(int) ($_GET['tab'] ?? 2)."&del_item_3=ok");
				exit;
			}

			$alertFail = true;
			$alertMessage = 'Não foi possível excluir o empreendimento selecionado.';
		}
	}
}


if (!function_exists('syncConstrutoraPortalAccess')) {
	function syncConstrutoraPortalAccess(int $idConstrutora, array $construtoraData, ?string $senhaHash = null): bool {
		global $db, $tables;

		$idConstrutora = (int) $idConstrutora;
		if ($idConstrutora <= 0) {
			return false;
		}

		$email = strtolower(trim((string) ($construtoraData['email'] ?? '')));
		if ($email === '') {
			return false;
		}

		// Transação para garantir atomicidade na sincronização do portal
		$db->query('START TRANSACTION');

		$nomePortal = trim((string) ($construtoraData['nome_fantasia'] ?? ''));
		if ($nomePortal === '') {
			$nomePortal = trim((string) ($construtoraData['razao_social'] ?? ''));
		}
		if ($nomePortal === '') {
			$nomePortal = 'Construtora #' . $idConstrutora;
		}

		$status  = (int) ($construtoraData['status'] ?? 1);
		$emailEscaped = $db->escape($email);

		$oldPerfil = $db->get_row("SELECT id_usuario FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_construtora = '{$idConstrutora}' LIMIT 1");
		$oldUserId = $oldPerfil ? (int) ($oldPerfil->id_usuario ?? 0) : 0;
		$perfilUsuarioAtual = $oldUserId > 0 ? $db->get_row("SELECT id FROM {$tables['USUARIOS_PORTAL']} WHERE id = '{$oldUserId}' LIMIT 1") : null;

		$idUsuarioPortal = 0;

		if ($perfilUsuarioAtual && !empty($perfilUsuarioAtual->id)) {
			$idUsuarioPortal = (int) $perfilUsuarioAtual->id;
			$updateData = [
				'nome'      => $nomePortal,
				'email'     => $email,
				'status'    => $status,
			];

			if ($senhaHash !== null && $senhaHash !== '') {
				$updateData['senha'] = $senhaHash;
			}

			$resultado = $db->update($tables['USUARIOS_PORTAL'], $updateData, ['id' => $idUsuarioPortal]);
			if ($resultado === false) {
				$db->query('ROLLBACK');
				return false;
			}
		} else {
			$portal = $db->get_row("SELECT id FROM {$tables['USUARIOS_PORTAL']} WHERE email = '{$emailEscaped}' LIMIT 1");

			if ($portal && !empty($portal->id)) {
				$idUsuarioPortal = (int) $portal->id;
				$updateData = [
					'nome'      => $nomePortal,
					'status'    => $status,
				];

				if ($senhaHash !== null && $senhaHash !== '') {
					$updateData['senha'] = $senhaHash;
				}

				$resultado = $db->update($tables['USUARIOS_PORTAL'], $updateData, ['id' => $idUsuarioPortal]);
				if ($resultado === false) {
					$db->query('ROLLBACK');
					return false;
				}
			} else {
				$insertData = [
					'nome'      => $nomePortal,
					'email'     => $email,
					'senha'     => ($senhaHash !== null && $senhaHash !== '') ? $senhaHash : null,
					'status'    => $status,
				];

				$insertPortal = $db->insert($tables['USUARIOS_PORTAL'], $insertData);
				if (!$insertPortal) {
					$db->query('ROLLBACK');
					return false;
				}

				$idUsuarioPortal = (int) $db->lastInsertId();
				if ($idUsuarioPortal <= 0) {
					$db->query('ROLLBACK');
					return false;
				}
			}
		}

		$db->query("INSERT IGNORE INTO {$tables['USUARIOS_PORTAL_ROLES']} (id_usuario, role) VALUES ('{$idUsuarioPortal}', 'anunciante')");

		$db->query("DELETE FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_construtora = '{$idConstrutora}' AND id_usuario != '{$idUsuarioPortal}'");

		$perfilExistente = $db->get_row("SELECT id FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_construtora = '{$idConstrutora}' AND id_usuario = '{$idUsuarioPortal}' LIMIT 1");
		if ($perfilExistente && !empty($perfilExistente->id)) {
			$resultadoPerfil = $db->update($tables['USUARIOS_ANUNCIANTE_PERFIL'], [
				'id_usuario'   	=> $idUsuarioPortal,
				'id_construtora' => $idConstrutora,
			], ['id' => (int) $perfilExistente->id]);
			if ($resultadoPerfil === false) {
				$db->query('ROLLBACK');
				return false;
			}
		} else {
			$insertPerfil = $db->insert($tables['USUARIOS_ANUNCIANTE_PERFIL'], [
				'id_usuario'    	=> $idUsuarioPortal,
				'id_construtora' 	=> $idConstrutora,
			]);

			if (!$insertPerfil) {
				$db->query('ROLLBACK');
				return false;
			}
		}

		if ($oldUserId > 0 && $oldUserId !== $idUsuarioPortal) {
			$remainingProfiles = (int) $db->get_var("SELECT COUNT(*) FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_usuario = '{$oldUserId}'");
			if ($remainingProfiles <= 0) {
				$db->query("DELETE FROM {$tables['USUARIOS_PORTAL_ROLES']} WHERE id_usuario = '{$oldUserId}' AND role = 'anunciante'");
			}
		}

		$db->query('COMMIT');
		return true;
	}
}

if (!function_exists('construtoraPertenceContaCorretor')) {
	function construtoraPertenceContaCorretor(int $idConstrutora): bool {
		global $db, $tables;

		$idConstrutora = (int) $idConstrutora;
		if ($idConstrutora <= 0 || empty($tables['ANUNCIANTE_CONTAS_CONSTRUTORAS'])) {
			return false;
		}

		return (int) $db->get_var("SELECT COUNT(*) FROM {$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS']} WHERE id_construtora = '{$idConstrutora}' AND status = 1") > 0;
	}
}

if (!function_exists('sendConstrutoraWelcomeAccessEmail')) {
	function sendConstrutoraWelcomeAccessEmail(int $idConstrutora): bool {
		global $db, $tables;

		$idConstrutora = (int) $idConstrutora;
		if ($idConstrutora <= 0) {
			return false;
		}

		$construtora = $db->get_row("SELECT id, razao_social, nome_fantasia, email, status FROM {$tables['CONSTRUTORAS']} WHERE id = '{$idConstrutora}' AND status = 1 LIMIT 1");
		if (!$construtora || empty($construtora->email)) {
			return false;
		}

		if (!syncConstrutoraPortalAccess($idConstrutora, (array) $construtora, null)) {
			return false;
		}

		$emailPortal   = strtolower(trim((string) $construtora->email));
		$usuarioPortal = $db->get_row("SELECT id, nome, email FROM {$tables['USUARIOS_PORTAL']} WHERE email = '" . $db->escape($emailPortal) . "' LIMIT 1");
		if (!$usuarioPortal || empty($usuarioPortal->email)) {
			return false;
		}

		$resetToken = build_password_reset_token((int) $usuarioPortal->id, (string) $usuarioPortal->email, 7200);
		if ($resetToken === '') {
			return false;
		}

		$resetUrl = route('redefinir-senha') . '?token=' . urlencode($resetToken);
		return \App\Mailers\ConstrutoraMailer::sendWelcomePassword((string) $usuarioPortal->nome, (string) $usuarioPortal->email, $resetUrl);
	}
}

if (!empty($_GET['resend_welcome']) && !empty($id)) {
	if (sendConstrutoraWelcomeAccessEmail((int) $id)) {
		registrar_historico_construtora((int) $id, 'envio_email_acesso', 'E-mail de acesso enviado', 'O anunciante recebeu o link de criação de senha.', [
			'id_construtora' => (int) $id,
		]);
		$alertSuccess = true;
		$alertMessage = 'E-mail de acesso enviado com sucesso!';
	} else {
		$alertFail 	  = true;
		$alertMessage = 'Não foi possível enviar o e-mail de acesso.';
	}
}
if ($_POST && isset($_POST['submit']))
{

	# VALIDATION

	require APP_CLASS . "Class.validacao.php";

	$rules[] = "required,razao_social,Razão Social";
	$rules[] = "required,nome_fantasia,Nome Fantasia";
	// $rules[] = "required,nome,Nome Responsável";
	$rules[] = "required,cnpj,CNPJ";
	$rules[] = "required,email,E-mail";
	// $rules[] = "required,telefone_comercial,Telefone Comercial";
	$rules[] = "required,celular,Celular";
	// $rules[] = "required,ie,Inscrição Estadual";
	$rules[] = "required,endereco,Endereço";
	$rules[] = "required,bairro,Bairro";
	$rules[] = "required,cidade,Cidade";
	$rules[] = "required,uf,UF";
	$rules[] = "required,cep,Cep";

	$emailConstrutora = strtolower(trim((string) ($_POST['email'] ?? '')));
	if ($emailConstrutora !== '') {
		$idConstrutoraExistente = (int) $db->get_var("SELECT id FROM {$tables[$__TABLE__]} WHERE email = '" . $db->escape($emailConstrutora) . "' AND id != '{$id}' LIMIT 1");
		if ($idConstrutoraExistente > 0) {
			$errors[] = 'Este e-mail já existe em outra construtora.';
		}
	}

	$idPlanoSelecionado 	= !empty($_POST['id_plano']) ? (int) $_POST['id_plano'] : 0;
	$planoPermiteDestaques 	= planoPermiteDestaques($idPlanoSelecionado);
	$qtdAnunciosDestaques 	= isset($_POST['qtd_anuncios_destaques']) ? (int) $_POST['qtd_anuncios_destaques'] : 0;

	if ($qtdAnunciosDestaques < 0) {
		$qtdAnunciosDestaques = 0;
	}

	if (!$planoPermiteDestaques && $qtdAnunciosDestaques > 0) {
		$errors[] = 'O plano selecionado não permite destaques.';
	}


	if( empty($_POST['email_cobranca']) )  $_POST['email_cobranca']  = $_POST['email'];
	if( empty($_POST['email_propostas']) ) $_POST['email_propostas'] = $_POST['email'];


	if( empty($_POST['senha']) )
	{
		unset($_POST['senha']);
		unset($_POST['senha_confirm']);
	}
	else
	{
		if( $_POST['senha'] != $_POST['senha_confirm'] )
		{
			$errors[] = 'As senhas não conferem!';
		}
		else
		{
			if (strlen($_POST['senha']) < 6) {
				$errors[] = 'A senha deve ter no mínimo 6 caracteres.';
			}
		}
	}



	# DADOS DO REGISTRO ATUAL (para edição)
	$registroAtual = null;
	$planoAnterior = 0;

	if (!empty($id)) {
		$registroAtual = $db->get_row("SELECT id, id_plano, email, nome_fantasia, permalink FROM {$tables[$__TABLE__]} WHERE id = '{$id}' LIMIT 1");
		$planoAnterior = $registroAtual ? (int) ($registroAtual->id_plano ?? 0) : 0;
	}

	# PERMALINK UNIQUE
	# Só recalcula o permalink se for novo registro OU se o nome_fantasia foi alterado na edição.
	# Isso evita erro de UNIQUE ao editar um registro sem alterar o nome.

	$nome_fantasia       = $_POST['nome_fantasia'];
	$nomeFantasiaAntigo  = (!empty($id) && $registroAtual) ? (string) ($registroAtual->nome_fantasia ?? '') : '';
	$permalinkAntigo     = (!empty($id) && $registroAtual) ? (string) ($registroAtual->permalink ?? '') : '';

	if (empty($id) || $nome_fantasia !== $nomeFantasiaAntigo) {
		// Novo registro ou nome alterado: gerar novo permalink
		$novoPermalink = clean_string($nome_fantasia);
		$countPerma    = $db->get_var("SELECT COUNT(*) FROM {$tables[$__TABLE__]} WHERE permalink = '{$novoPermalink}' AND id != '{$id}'");

		if ($countPerma > 0) {
			$novoPermalink = clean_string($nome_fantasia).'-'.$countPerma;
		}
	} else {
		// Nome não alterado: mantém o permalink original (evita colisão desnecessária)
		$novoPermalink = $permalinkAntigo;
	}


	# PREPARE DATA

	$senhaHashPortal = null;

	// $planoAnterior e $registroAtual já foram consultados acima (bloco PERMALINK UNIQUE)

	$array_data = [
		'status' 			=> isset($_POST['status']) ? (int) $_POST['status'] : 0,
		'nao_desativar_apos_periodo_gratuito' => isset($_POST['nao_desativar_apos_periodo_gratuito']) ? (int) $_POST['nao_desativar_apos_periodo_gratuito'] : 0,
		'razao_social' 		=> $_POST['razao_social'],
		'nome_fantasia' 	=> $_POST['nome_fantasia'],
		'permalink' 		=> $novoPermalink,
		'id_plano' 			=> !empty($_POST['id_plano']) ? (int) $_POST['id_plano'] : NULL,
		'qtd_anuncios_destaques' => $qtdAnunciosDestaques,
		'nome_responsavel' 	=> $_POST['nome_responsavel'],
		'dia_vencimento' 	=> $_POST['dia_vencimento'] ? (int) $_POST['dia_vencimento'] : 10,
		'cnpj' 				=> only_number($_POST['cnpj']),
		'email' 			=> $_POST['email'],
		'email_cobranca' 	=> $_POST['email_cobranca'],
		'email_propostas' 	=> $_POST['email_propostas'],
		'telefone_comercial'=> $_POST['telefone_comercial'],
		'celular' 			=> $_POST['celular'],
		'ie' 				=> $_POST['ie'],
		'endereco' 			=> $_POST['endereco'],
		'numero' 			=> $_POST['numero'],
		'bairro' 			=> $_POST['bairro'],
		'complemento' 		=> $_POST['complemento'],
		'cargo' 			=> $_POST['cargo'],
		'cidade' 			=> $_POST['cidade'],
		'uf' 				=> $_POST['uf'],
		'cep' 				=> $_POST['cep'],
		'site' 				=> $_POST['site'],
		'descricao' 		=> $_POST['descricao'],
	];





	switch($_POST['action'])
	{

		case 'adicionar':

			if (empty($errors))
			{

				$senhaHashPortal = null;

				$insert = $db->insert($tables[$__TABLE__], $array_data);


				if($insert) {
					$alertSuccess 	= true;
					$alertMessage 	= 'Registro salvo com sucesso!';
					$id 			= $db->lastInserId();

					if ($id) {
						registrar_historico_construtora((int) $id, 'construtora_cadastrada', 'Construtora cadastrada', 'Novo anunciante cadastrado no painel administrativo.', [
							'nome_fantasia' => (string) ($_POST['nome_fantasia'] ?? ''),
							'id_plano' => (int) ($array_data['id_plano'] ?? 0),
						]);
					}

					if ($id && !construtoraPertenceContaCorretor((int) $id) && !syncConstrutoraPortalAccess((int) $id, $array_data, $senhaHashPortal)) {
						$alertFail 		= true;
						$alertSuccess 	= false;
						$alertMessage 	= 'Registro salvo, mas não foi possível sincronizar o usuário do portal.';
					}
				} else {
					$alertFail 		= true;
					$alertMessage 	= 'Não foi possível salvar o registro!';
				}
			}
			
		break;





		case 'alterar':
			
			if (empty($errors))
			{
				if($_POST['senha']) {
					$senhaHashPortal = password_hash($_POST['senha'],PASSWORD_DEFAULT);
				}
				
				$update = $db->update($tables[$__TABLE__], $array_data, ['id'=>$id]);

				$alertSuccess 	= true;
				$alertMessage 	= 'Registro salvo com sucesso!';

				if ($update && $id) {
					$planoAtual = (int) ($array_data['id_plano'] ?? 0);
					if ($planoAtual !== $planoAnterior) {
						$nomePlanoAnterior = $planoAnterior > 0 ? (string) $db->get_var("SELECT titulo FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '" . (int) $planoAnterior . "' LIMIT 1") : 'Sem plano';
						$nomePlanoAtual = $planoAtual > 0 ? (string) $db->get_var("SELECT titulo FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '" . (int) $planoAtual . "' LIMIT 1") : 'Sem plano';

						registrar_historico_construtora((int) $id, 'alteracao_plano', 'Alteração de plano', 'O plano de anúncio foi alterado no cadastro da construtora.', [
							'plano_anterior' => $nomePlanoAnterior,
							'plano_novo' => $nomePlanoAtual,
						]);
					}
				}

				if ($update && $id && !construtoraPertenceContaCorretor((int) $id) && !syncConstrutoraPortalAccess((int) $id, $array_data, $senhaHashPortal)) {
					$alertFail 		= true;
					$alertSuccess 	= false;
					$alertMessage 	= 'Registro salvo, mas não foi possível sincronizar o usuário do portal.';
				}
			}

		break;
	}




	# INSERT IMGS

	if( $id )
	{
		$prefix = 'construtora';

		if( !empty($_POST['nome_fantasia']) ){
			$prefix = clean_string($_POST['nome_fantasia']);

			$prefix = substr($prefix, 0, 40);
		}


		# LOGOTIPO 
		upload_save_img_basic('logotipo', 'logo-'.$prefix, 400, 400, 'fit', 90, $id, $__TABLE__);


		# DELETE IMAGE AND INSERT NEXT
		$_GET["del_img"] = 0;
	}

}







# DELETE IMG
if( $_GET["del_img"] == 1 && isset($_GET["field"]) )
{
	$field = antiSQL($_GET["field"]);

	deleteImg($id, $__TABLE__, $field);

	$db->update($tables[$__TABLE__], [$field => NULL], ['id'=>$id]);

	$alertSuccess = true;
	$alertMessage = 'Imagem excluída com sucesso!';
}

# DELETE REG
if($_REQUEST && isset($_REQUEST['delete']))
{
	$forceDelete    = !empty($_REQUEST['force']);
	$qtdAnunciosConstrutora = getQtdAnunciosConstrutora((int) $id);

	if ($qtdAnunciosConstrutora > 0 && !$forceDelete) {
		$alertFail = true;
		$alertMessage = 'Não é possível excluir esta construtora porque existem anúncios vinculados aos seus empreendimentos.';
	} else {
		// Transação para garantir atomicidade na exclusão em cascata
		$db->query('START TRANSACTION');

		// ── Exclusão forçada: remove primeiro os imóveis e suas imagens ──
		if ($forceDelete && $qtdAnunciosConstrutora > 0) {
			$imoveis = $db->get_results("
				SELECT i.id
				FROM {$tables['IMOVEIS']} i
				INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
				WHERE e.id_construtora = '{$id}'
			") ?: [];

			foreach ($imoveis as $imovel) {
				$idImovel = (int) ($imovel->id ?? 0);
				if ($idImovel <= 0) continue;

				// Remove imagens das plantas (IMOVEIS_PLANTAS — coluna: imagem)
				$plantas = $db->get_results("SELECT id, imagem FROM {$tables['IMOVEIS_PLANTAS']} WHERE id_imovel = '{$idImovel}' AND imagem IS NOT NULL AND imagem != ''") ?: [];
				foreach ($plantas as $planta) {
					$imagemPlanta = trim((string) ($planta->imagem ?? ''));
					if ($imagemPlanta !== '') {
						@unlink(ROOT_UPLOADS_IMOVEIS . $imagemPlanta);
						$extPlanta = strtolower(pathinfo($imagemPlanta, PATHINFO_EXTENSION));
						foreach (['tb-', 'sm-', 'md-', 'lg-'] as $pfx) {
							@unlink(ROOT_UPLOADS_IMOVEIS . $pfx . $imagemPlanta);
							if ($extPlanta !== 'webp') {
								@unlink(ROOT_UPLOADS_IMOVEIS . $pfx . altera_ext_webp($imagemPlanta));
							}
						}
					}
				}

				// Remove imagens da galeria do imóvel (IMOVEIS_IMG — FK: id_galeria)
				$imgsImovel = $db->get_results("SELECT id, arquivo FROM {$tables['IMOVEIS_IMG']} WHERE id_galeria = '{$idImovel}' AND arquivo IS NOT NULL AND arquivo != ''") ?: [];
				foreach ($imgsImovel as $imgImovel) {
					$arquivoImg = trim((string) ($imgImovel->arquivo ?? ''));
					if ($arquivoImg !== '') {
						@unlink(ROOT_UPLOADS_IMOVEIS . $arquivoImg);
						$extImg = strtolower(pathinfo($arquivoImg, PATHINFO_EXTENSION));
						foreach (['tb-', 'sm-', 'md-', 'lg-'] as $pfx) {
							@unlink(ROOT_UPLOADS_IMOVEIS . $pfx . $arquivoImg);
							if ($extImg !== 'webp') {
								@unlink(ROOT_UPLOADS_IMOVEIS . $pfx . altera_ext_webp($arquivoImg));
							}
						}
					}
				}

				// Remove registros do banco (ordem: filhos primeiro)
				// NOTA: IMOVEIS_PLANTAS_IMG não existe no banco; IMOVEIS_CARACTERISTICAS
				// é catálogo global (sem FK para imóvel), por isso não são incluídos.
				$db->query("DELETE FROM {$tables['IMOVEIS_PLANTAS']}      WHERE id_imovel = '{$idImovel}'");
				$db->query("DELETE FROM {$tables['IMOVEIS_IMG']}          WHERE id_galeria = '{$idImovel}'");
				$db->query("DELETE FROM {$tables['IMOVEIS_METRICAS']}     WHERE id_imovel = '{$idImovel}'");
				$db->query("DELETE FROM {$tables['IMOVEIS_EVENTOS']}      WHERE id_imovel = '{$idImovel}'");
				$db->query("DELETE FROM {$tables['USUARIOS_PORTAL_IMOVEIS_VISITADOS']} WHERE id_imovel = '{$idImovel}'");
				$db->query("DELETE FROM {$tables['IMOVEIS_IMAGENS_PENDENTES']} WHERE id_imovel = '{$idImovel}'");

				// Remove o imóvel
				$db->query("DELETE FROM {$tables['IMOVEIS']} WHERE id = '{$idImovel}'");
			}
		}

		$usuariosPortal = $db->get_results("SELECT DISTINCT id_usuario FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_construtora = '{$id}'") ?: [];
		$userIds = [];
		foreach ($usuariosPortal as $usuarioPortal) {
			$userIds[] = (int) ($usuarioPortal->id_usuario ?? 0);
		}

		deleteConstrutoraPortalData($userIds);
		deleteConstrutoraEmpreendimentos((int) $id);
		deleteImg($id, $__TABLE__, 'logotipo');

		# EXCLUIR PDFs DOS CONTRATOS
		$contratos = $db->get_results("SELECT id, arquivo_pdf FROM {$tables['CONSTRUTORAS_CONTRATOS']} WHERE id_construtora = '{$id}' AND arquivo_pdf IS NOT NULL AND arquivo_pdf != ''") ?: [];
		foreach ($contratos as $contrato) {
			@unlink(ROOT_UPLOADS_CONTRACTS . $contrato->arquivo_pdf);
		}
		$db->query("DELETE FROM {$tables['CONSTRUTORAS_CONTRATOS']} WHERE id_construtora = '{$id}'");

		$db->query("DELETE FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_construtora='{$id}'");
		$db->query("DELETE FROM {$tables['USUARIOS_PORTAL_FAVORITOS']} WHERE id_usuario IN (SELECT id_usuario FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_construtora = '{$id}')");
		$db->query("DELETE FROM {$tables['USUARIOS_PORTAL_ALERTAS']} WHERE id_usuario IN (SELECT id_usuario FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_construtora = '{$id}')");
		$db->query("DELETE FROM {$tables['USUARIOS_PORTAL_CONTATADOS']} WHERE id_usuario IN (SELECT id_usuario FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_construtora = '{$id}')");
		$db->query("DELETE FROM {$tables['USUARIOS_PORTAL_ROLES']} WHERE id_usuario IN (SELECT id_usuario FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_construtora = '{$id}')");
		$db->query("DELETE FROM {$tables['USUARIOS_PORTAL']} WHERE id IN (SELECT id_usuario FROM {$tables['USUARIOS_ANUNCIANTE_PERFIL']} WHERE id_construtora = '{$id}')");

		$db->query("DELETE FROM {$tables[$__TABLE__]} WHERE id='{$id}'");

		$db->query('COMMIT');

		header("Location: ".HTTP_GESTOR."list/".SELF_PAG."?del=ok");
		exit;
	}
}


if($id) {
	$q = $db->get_row("SELECT * FROM {$tables[$__TABLE__]} WHERE id='{$id}'");
	$qtdDestaquesAtivos = getQtdDestaquesAtivosConstrutora((int) $id);

	if (!empty($q->nome_fantasia)) {
		$nomePlanoHeader = '';

		if (!empty($q->id_plano)) {
			$nomePlanoHeader = $db->get_var("SELECT titulo FROM {$tables['PLANOS_ANUNCIOS']} WHERE id = '".(int) $q->id_plano."' LIMIT 1");
		}

		$tituloFormularioConstrutora = 'Construtora'.$separador.$q->nome_fantasia.($nomePlanoHeader ? ' &nbsp; <small>[ '.$nomePlanoHeader.' ]</small>' : '');
	} else {
		$tituloFormularioConstrutora = 'Editar Construtora';
	}

		$qItens = $db->get_results("SELECT
			e.*,
			(SELECT arquivo FROM {$tables['EMPREENDIMENTOS_IMG']} ei WHERE ei.id_galeria = e.id AND ei.ativo = 1 ORDER BY ei.ordem ASC LIMIT 1) AS thumb_arquivo
		FROM {$tables[$__TABLE__CHILD]} e
		WHERE e.id_construtora='{$id}'
		ORDER BY e.status DESC, e.criado DESC, e.id DESC") ?: [];

	$qAnuncios = $db->get_results("SELECT 
		i.id,
		i.titulo,
		i.permalink,
		i.referencia,
		i.preco,
		i.destaque,
		i.status,
		i.carac_metragem,
		i.planta_tipo,
		i.imagem_capa,
		e.titulo AS empreendimento,
		COALESCE(
			CASE WHEN i.imagem_capa > 0 THEN ei.arquivo END,
			(SELECT arquivo FROM {$tables['EMPREENDIMENTOS_IMG']} WHERE id_galeria = i.id_empreendimento AND ativo = 1 ORDER BY ordem ASC, id ASC LIMIT 1)
		) AS thumb_arquivo,
		(SELECT COUNT(*) FROM {$tables['IMOVEIS_PLANTAS']} WHERE id_imovel = i.id) AS qtd_plantas
	FROM {$tables['IMOVEIS']} AS i
	INNER JOIN {$tables[$__TABLE__CHILD]} AS e ON e.id = i.id_empreendimento
	LEFT JOIN {$tables['EMPREENDIMENTOS_IMG']} AS ei ON ei.id = i.imagem_capa
	WHERE e.id_construtora = '{$id}'
	ORDER BY i.id DESC
	") ?: [];

	$qHistorico = $db->get_results("SELECT h.id, h.id_construtora, h.id_usuario, h.evento, h.titulo, h.descricao, h.dados_extra, h.criado, u.nome_completo AS usuario_nome FROM {$tables['CONSTRUTORAS_HISTORICO']} h LEFT JOIN {$tables['USUARIOS']} u ON u.id = h.id_usuario WHERE h.id_construtora = '{$id}' ORDER BY h.criado DESC, h.id DESC") ?: [];

} else {
	$qtdDestaquesAtivos = 0;
	$qItens = [];
	$qAnuncios = [];
	$qHistorico = [];
	$tituloFormularioConstrutora = 'Nova Construtora';
}

// ================================================================
// ESTATÍSTICAS AGREGADAS — todos os imóveis da construtora
// ================================================================
$qEstatisticasConstrutora = (object) [
	'cards_exibidos_total'   => 0,
	'pagina_imovel_total'    => 0,
	'cliques_total'          => 0,
	'propostas_total'        => 0,
	'perguntas_total'        => 0,
	'simulacoes_total'       => 0,
	'leads_whatsapp_total'   => 0,
];

$dadosGraficoCardsMensalConstrutora = [
	'labels'   => [],
	'data'     => [],
	'totalMax' => 0,
];

if (!empty($id)) {
	$idConstrutoraStats = (int) $id;

	// Totais agregados de todos os imóveis da construtora
	// cards_exibidos_total usa COUNT direto de IMOVEIS_EVENTOS (fonte confiável),
	// os demais campos vêm de IMOVEIS_METRICAS
	$qStatsDb = $db->get_row("
		SELECT
			(SELECT COUNT(*)
			 FROM {$tables['IMOVEIS_EVENTOS']} ev
			 INNER JOIN {$tables['IMOVEIS']} i2 ON i2.id = ev.id_imovel
			 INNER JOIN {$tables['EMPREENDIMENTOS']} e2 ON e2.id = i2.id_empreendimento
			 WHERE e2.id_construtora = '{$idConstrutoraStats}'
			   AND ev.tipo_evento = 'card_exibido'
			) AS cards_exibidos_total,
			SUM(COALESCE(m.pagina_imovel_total, 0))    AS pagina_imovel_total,
			SUM(COALESCE(m.cliques_total, 0))          AS cliques_total,
			SUM(COALESCE(m.propostas_total, 0))        AS propostas_total,
			SUM(COALESCE(m.perguntas_total, 0))        AS perguntas_total,
			SUM(COALESCE(m.simulacoes_total, 0))       AS simulacoes_total,
			SUM(COALESCE(m.leads_whatsapp_total, 0))   AS leads_whatsapp_total
		FROM {$tables['IMOVEIS_METRICAS']} m
		INNER JOIN {$tables['IMOVEIS']} i ON i.id = m.id_imovel
		INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
		WHERE e.id_construtora = '{$idConstrutoraStats}'
	");

	if ($qStatsDb) {
		$qEstatisticasConstrutora = $qStatsDb;
	}

	// Gráfico mensal: exibições de cards por mês (todos os imóveis)
	$qEventosMensais = $db->get_results("
		SELECT
			DATE_FORMAT(ev.criado, '%Y-%m') AS mes_ano,
			COUNT(*) AS total
		FROM {$tables['IMOVEIS_EVENTOS']} ev
		INNER JOIN {$tables['IMOVEIS']} i ON i.id = ev.id_imovel
		INNER JOIN {$tables['EMPREENDIMENTOS']} e ON e.id = i.id_empreendimento
		WHERE e.id_construtora = '{$idConstrutoraStats}'
		  AND ev.tipo_evento = 'card_exibido'
		GROUP BY mes_ano
		ORDER BY mes_ano ASC
		LIMIT 24
	") ?: [];

	$totalMaximo = 0;
	foreach ($qEventosMensais as $evento) {
		[$ano, $mes] = explode('-', $evento->mes_ano);
		$nomeMes = get_mes(str_pad($mes, 2, '0', STR_PAD_LEFT));
		$dadosGraficoCardsMensalConstrutora['labels'][] = trim($nomeMes . '/' . $ano);
		$dadosGraficoCardsMensalConstrutora['data'][] = (int) $evento->total;
		if ((int) $evento->total > $totalMaximo) {
			$totalMaximo = (int) $evento->total;
		}
	}
	$dadosGraficoCardsMensalConstrutora['totalMax'] = $totalMaximo;
}

$ctrConstrutora = ((int) ($qEstatisticasConstrutora->cards_exibidos_total ?? 0) > 0)
	? ((int) ($qEstatisticasConstrutora->pagina_imovel_total ?? 0) / (int) ($qEstatisticasConstrutora->cards_exibidos_total ?? 0)) * 100
	: 0;


if($_GET['del']=='ok') {
	$alertSuccess = true;
	$alertMessage = 'Registro excluído com sucesso!';
}

if (!$_GET['del'] && !$_GET['id'] && $_GET != NULL)
{
	$destaquesFiltro = trim((string) ($_GET['destaques'] ?? ''));

	if ($destaquesFiltro === '1') {
		$WHERE_LIST .= " AND COALESCE(qtd_anuncios_destaques, 0) > 0";
	} elseif ($destaquesFiltro === '0') {
		$WHERE_LIST .= " AND COALESCE(qtd_anuncios_destaques, 0) = 0";
	}
}