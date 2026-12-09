<?php
require APP . 'Class/Class.imagem.php';
require_once APP . 'Mailers/Class/EmpreendimentoAlteracaoMailer.php';


$__TABLE__ 	  	 = 'EMPREENDIMENTOS';
$__TABLE__IMG    = 'EMPREENDIMENTOS_IMG';
$__TABLE__PARENT = 'CONSTRUTORAS';

$__PAGE_PARENT__  = 'construtoras.php';
$_header['icon']  = 'building-o';



$HTTP_UPLOADS_IMG = HTTP_UPLOADS_IMOVEIS;
$ROOT_UPLOADS_IMG = ROOT_UPLOADS_IMOVEIS;



// SETANDO ID
if ($_POST['id']) {
	$id = $_POST['id'];
} else {
	$id = $_REQUEST['id'];
}

$id 	= $db->sanitize($id);
$id_pai = $db->sanitize($_REQUEST['id_pai']);
$tipo_pai = ($_REQUEST['tipo_pai'] ?? '') === 'corretor' ? 'corretor' : 'construtora';
$idContaCorretorPai = (int) $db->sanitize($_REQUEST['id_conta'] ?? 0);

if ($tipo_pai === 'corretor' && $_POST && isset($_POST['id_construtora_corretor'])) {
	$id_pai = (int) $db->sanitize($_POST['id_construtora_corretor']);
}

if ((int) $id > 0) {
	$empreendimentoPaiAtual = $db->get_row("SELECT id_construtora, id_construtora_corretor FROM {$tables[$__TABLE__]} WHERE id = '" . (int) $id . "' LIMIT 1");
	if ($empreendimentoPaiAtual && (int) ($empreendimentoPaiAtual->id_construtora_corretor ?? 0) > 0) {
		$tipo_pai = 'corretor';
		$id_pai = (int) $empreendimentoPaiAtual->id_construtora_corretor;
		$idContaCorretorPai = (int) $db->get_var("SELECT id_conta FROM {$tables['CORRETORES_CONSTRUTORAS']} WHERE id = '" . (int) $id_pai . "' LIMIT 1");
	} elseif ($empreendimentoPaiAtual && (int) ($empreendimentoPaiAtual->id_construtora ?? 0) > 0) {
		$tipo_pai = 'construtora';
		$id_pai = (int) $empreendimentoPaiAtual->id_construtora;
	}
}

if ($tipo_pai === 'corretor' && $idContaCorretorPai <= 0 && (int) $id_pai > 0) {
	$idContaCorretorPai = (int) $db->get_var("SELECT id_conta FROM {$tables['CORRETORES_CONSTRUTORAS']} WHERE id = '" . (int) $id_pai . "' LIMIT 1");
}

$qConstrutorasCorretor = [];
if ($tipo_pai === 'corretor' && $idContaCorretorPai > 0) {
	$qConstrutorasCorretor = $db->get_results("SELECT id, nome, logotipo
		FROM {$tables['CORRETORES_CONSTRUTORAS']}
		WHERE id_conta = '" . (int) $idContaCorretorPai . "'
		  AND status = 1
		ORDER BY nome ASC, id ASC") ?: [];
}



if ($id && !empty($_GET['ativar_empreendimento'])) {
	$db->update($tables[$__TABLE__], [
		'status'       => '1',
		'liberado_por' => (int) $idUser,
		'liberado_em'  => date('Y-m-d H:i:s'),
	], ['id' => $id]);

	$redirectUrl = HTTP_GESTOR . 'form/' . SELF_PAG . '?id=' . $id . '&id_pai=' . $id_pai . '&ativado=1';
	if (!empty($_GET['tab'])) {
		$redirectUrl .= '&tab=' . urlencode((string) $_GET['tab']);
	}

	header('Location: ' . $redirectUrl);
	exit;
}





if($_POST && isset($_POST['submit']))
{

	# VALIDATION

	require APP_CLASS . "Class.validacao.php";

	$_POST['id_pai'] = $id_pai;

	$rules[] = "required,id_pai,ID Construtora";
	$rules[] = "required,titulo,Título";
	$rules[] = "required,permalink,Permalink";
	$rules[] = "required,categoria,Categoria";
	$rules[] = "required,estado,Estado";
	$rules[] = "required,cidade,Cidade";
	$rules[] = "required,bairro,Bairro";
	$rules[] = "required,endereco,Endereço";
	$rules[] = "required,latitude,Latitude";
	$rules[] = "required,longitude,Longitude";
	$rules[] = "required,incorporacao,Incorporação";

	$errors = validateFields($_POST, $rules);





	# PREPARE DATA

	$array_data = [
		'titulo' 			=> $_POST['titulo'],
		'permalink' 		=> $_POST['permalink'],
		'categoria' 		=> implode(",", $_POST['categoria'] ?? ''),
		'status' 			=> $_POST['status'] ?? '0',
		'para_investidor' 	=> $_POST['para_investidor'] ?? '0',
		'incorporacao' 		=> $_POST['incorporacao'],
		'cep' 				=> $_POST['cep'],
		'estado' 			=> $_POST['estado'],
		'cidade' 			=> $_POST['cidade'],
		'endereco' 			=> $_POST['endereco'],
		'numero' 			=> $_POST['numero'],
		'bairro' 			=> $_POST['bairro'],
		'complemento' 		=> $_POST['complemento'],

		'latitude' 			=> $_POST['latitude'],
		'longitude' 		=> $_POST['longitude'],
		
		'texto_1' 			=> $_POST['texto_1'],

		'estagio_obra' 		=> $_POST['estagio_obra'],
		'data_entrega' 		=> formatDate($_POST['data_entrega'], 'reverse'),
		'data_lancamento'	=> formatDate($_POST['data_lancamento'],'reverse'),
		
		// 'seo_description' 	=> $_POST['seo_description'],

		'caracteristicas_imovel' => implode(",", $_POST['caracteristicas_imovel'] ?? [] ),
	];





	# SEARCH FIELDS

	$_POST['cidade'] = get_cidade_nome($_POST['cidade']);

	$array_data += generateSearchFields($_POST);

	$empreendimentoAtual = null;
	if ($id) {
		$empreendimentoAtual = $db->get_row("SELECT status, liberado_por, liberado_em FROM {$tables[$__TABLE__]} WHERE id='{$id}' LIMIT 1");
	}

	$novoStatus = (int) ($_POST['status'] ?? 0);
	$statusAtual = (int) ($empreendimentoAtual->status ?? 0);
	if ($novoStatus === 1 && (!$empreendimentoAtual || $statusAtual !== 1 || empty($empreendimentoAtual->liberado_por) || empty($empreendimentoAtual->liberado_em))) {
		$array_data['liberado_por'] = (int) $idUser;
		$array_data['liberado_em']  = date('Y-m-d H:i:s');
	}




	

	# INSERT OR UPDATE

	switch($_POST['action'])
	{
		case 'adicionar':

			if (empty($errors))
			{
				if ($tipo_pai === 'corretor') {
					$idPaiValido = (int) $db->get_var("SELECT id FROM {$tables['CORRETORES_CONSTRUTORAS']} WHERE id = '" . (int) $id_pai . "' AND id_conta = '" . (int) $idContaCorretorPai . "' AND status = 1 LIMIT 1");
					if ($idPaiValido <= 0) {
						$errors[] = 'Construtora do corretor não encontrada.';
					} else {
						unset($array_data['id_construtora']);
						$array_data['id_construtora_corretor'] = $id_pai;
					}
				} else {
					$idPaiValido = (int) $db->get_var("SELECT id FROM {$tables['CONSTRUTORAS']} WHERE id = '" . (int) $id_pai . "' LIMIT 1");
					if ($idPaiValido <= 0) {
						$errors[] = 'Construtora não encontrada.';
					} else {
						$array_data['id_construtora'] = $id_pai;
						unset($array_data['id_construtora_corretor']);
					}
				}
			}

			if (empty($errors)) {
				$insert = $db->insert($tables[$__TABLE__], $array_data);


				if($insert)
				{
					$alertSuccess = true;
					$alertMessage = 'Registro salvo com sucesso!';
					$id 		  = $db->lastInserId();
				} else {
					$alertFail 	  = true;
					$alertMessage = 'Não foi possível salvar o registro!';
				}
			}

		break;




		case 'alterar':

			if (empty($errors))
			{
				$update = $db->update($tables[$__TABLE__], $array_data, ['id'=>$id]);
				// $db->debug();

				$alertSuccess = true;
				$alertMessage = 'Registro salvo com sucesso!';
			}

		break;
	}
	
}










# DELETE IMG
if( $_GET["del_img"] == "1" && isset($_GET["field"]) )
{
	$field = antiSQL($_GET["field"]);

	deleteImg($id, $__TABLE__, $field);

	$db->update($tables[$__TABLE__], [$field => NULL], ['id'=>$id]);
	
	$alertSuccess = true;
	$alertMessage = 'Imagem excluída com sucesso!';
}




# DELETE REG
if ($_REQUEST && isset($_REQUEST['delete']))
{
	# VERIFICAR SE HÁ IMÓVEIS VINCULADOS
	$totalImoveis = (int) $db->get_var("SELECT COUNT(*) FROM {$tables['IMOVEIS']} WHERE id_empreendimento = {$id}");

	if ($totalImoveis > 0) {
		$alertFail    = true;
		$alertMessage = "Não é possível excluir este empreendimento. Existe {$totalImoveis} imóveis vinculados a ele. Exclua os imóveis primeiro.";
	} else {
		# DELETAR IMAGENS DA GALERIA
		$query = $db->get_results("SELECT id, arquivo FROM {$tables[$__TABLE__IMG]} WHERE id_galeria={$id}");

		foreach ($query AS $rs)
		{
			@unlink($ROOT_UPLOADS_IMG.'sm-'.$rs->arquivo);
			@unlink($ROOT_UPLOADS_IMG.'tb-'.$rs->arquivo);
			@unlink($ROOT_UPLOADS_IMG.'md-'.$rs->arquivo);
			@unlink($ROOT_UPLOADS_IMG.'lg-'.$rs->arquivo);
		}

		# FK JÁ DELETA EM CASCATA, ENTÃO SÓ DELETA O REGISTRO PRINCIPAL
		// $db->query("DELETE FROM {$tables[$__TABLE__IMG]} WHERE id_galeria={$id}");
		$db->query("DELETE FROM {$tables[$__TABLE__]} WHERE id='{$id}'");

		# REDIRECT
		if ($tipo_pai === 'corretor' && $idContaCorretorPai > 0) {
			header("Location: " . HTTP_GESTOR . "form/anunciante-contas.php?id=" . $idContaCorretorPai . "&del=ok&tab=3");
		} else {
			header("Location: " . HTTP_GESTOR . "form/" . $__PAGE_PARENT__ . "?id=" . $_GET["id_pai"] . "&del=ok&tab=" . $_GET["tab"]);
		}
		exit;
	}
}




if (!function_exists('filtrarAlteracoesPendentesEmpreendimento')) {
	function filtrarAlteracoesPendentesEmpreendimento(array $camposAlteradosPendentes, array $camposSelecionados = []): array {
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

if (!function_exists('getEmpreendimentoNotificacaoAlteracao')) {
	function getEmpreendimentoNotificacaoAlteracao(int $idEmpreendimento): array {
		global $db, $tables;

		$idEmpreendimento = (int) $idEmpreendimento;
		if ($idEmpreendimento <= 0) {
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
			e.titulo
		FROM {$tables['EMPREENDIMENTOS']} e
		LEFT JOIN {$tables['CONSTRUTORAS']} c ON c.id = e.id_construtora
		LEFT JOIN {$tables['CORRETORES_CONSTRUTORAS']} cco ON cco.id = e.id_construtora_corretor
		LEFT JOIN {$tables['USUARIOS_ANUNCIANTE_PERFIL']} uap ON uap.id_construtora = c.id
		LEFT JOIN {$tables['USUARIOS_PORTAL']} upc ON upc.id = uap.id_usuario
		LEFT JOIN {$tables['ANUNCIANTE_CONTAS_USUARIOS']} acu ON acu.id_conta = cco.id_conta AND acu.status = 1
		LEFT JOIN {$tables['USUARIOS_PORTAL']} upa ON upa.id = acu.id_usuario
		WHERE e.id = '{$idEmpreendimento}'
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
			'email' => $email,
			'nome' => $nome,
			'titulo' => $titulo,
		];
	}
}







if ($id && !empty($_GET['aplicar_alteracoes'])) {
	$qAlteracao = $db->get_row("SELECT
		e.*
	FROM {$tables[$__TABLE__]} e
	WHERE e.id = '{$id}'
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
			$camposAlteradosPendentes = decode_empreendimento_campos_alterados($camposAlteradosPendentes);
			$camposSelecionados = array_values(array_filter(array_map('trim', (array) ($_REQUEST['campos_alterados_selecionados'] ?? []))));
			[$camposAplicar, $camposRestantes] = filtrarAlteracoesPendentesEmpreendimento($camposAlteradosPendentes, $camposSelecionados);

			if (empty($camposAplicar)) {
				$alertFail = true;
				$alertMessage = 'Selecione ao menos um campo para aplicar.';
			} else {
				$dadosAplicar = [];
				foreach ($camposAplicar as $campo => $valores) {
					$dadosAplicar[$campo] = $valores['novo'] ?? null;
				}

				if (isset($dadosAplicar['titulo'])) {

					$dadosAplicar['permalink'] = clean_string($dadosAplicar['titulo']);
				}

				if (isset($dadosAplicar['texto_1'])) {
					$textoModeracao = apply_empreendimento_texto_moderation((string) ($dadosAplicar['texto_1'] ?? ''));
					$dadosAplicar['texto_moderacao_aplicadas'] = implode(', ', (array) ($textoModeracao['applied'] ?? []));
				}

				$dadosAplicar['campos_alterados'] = !empty($camposRestantes) ? json_encode($camposRestantes, JSON_UNESCAPED_UNICODE) : null;
				$dadosAplicar['campos_alterados_em'] = !empty($camposRestantes) ? ($qAlteracao->campos_alterados_em ?? date('Y-m-d H:i:s')) : null;

				$update = $db->update($tables[$__TABLE__], $dadosAplicar, ['id' => $id]);

				if ($update === false) {
					$alertFail = true;
					$alertMessage = 'Não foi possível aplicar as alterações pendentes.';
				} else {
					$destinatario = getEmpreendimentoNotificacaoAlteracao((int) $id);
					$notificado = false;
					if (!empty($destinatario['email'])) {
						$notificado = \App\Mailers\EmpreendimentoAlteracaoMailer::sendAlteracoesAplicadas(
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
			e.*
		FROM {$tables[$__TABLE__]} e
		WHERE e.id = '{$id}'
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
				$camposAlteradosPendentes = decode_empreendimento_campos_alterados($camposAlteradosPendentes);
				$camposSelecionados = array_values(array_filter(array_map('trim', (array) ($_REQUEST['campos_alterados_selecionados'] ?? []))));
				[$camposRejeitar, $camposRestantes] = filtrarAlteracoesPendentesEmpreendimento($camposAlteradosPendentes, $camposSelecionados);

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
						$destinatario = getEmpreendimentoNotificacaoAlteracao((int) $id);
						$notificado = false;
						if (!empty($destinatario['email'])) {
							$notificado = \App\Mailers\EmpreendimentoAlteracaoMailer::sendAlteracoesRejeitadas(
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















# GET INF
if($id){
	$q = $db->get_row("
		SELECT e.*, u.nome_completo AS liberado_por_nome, cco.id_conta AS id_conta_corretor
		FROM {$tables[$__TABLE__]} e
		LEFT JOIN {$tables['USUARIOS']} u ON u.id = e.liberado_por
		LEFT JOIN {$tables['CORRETORES_CONSTRUTORAS']} cco ON cco.id = e.id_construtora_corretor
		WHERE e.id='{$id}'
	");
}

$titulo_pai = '';

if ((int) $id > 0) {
	$titulo_pai = $db->get_var("SELECT COALESCE(cco.nome, c.nome_fantasia)
		FROM {$tables[$__TABLE__]} AS e
		LEFT JOIN {$tables[$__TABLE__PARENT]} AS c ON c.id = e.id_construtora
		LEFT JOIN {$tables['CORRETORES_CONSTRUTORAS']} AS cco ON cco.id = e.id_construtora_corretor
		WHERE e.id = '" . (int) $id . "'
		LIMIT 1");
}

if (empty($titulo_pai) && (int) $id_pai > 0) {
	if ($tipo_pai === 'corretor') {
		$titulo_pai = $db->get_var("SELECT nome FROM {$tables['CORRETORES_CONSTRUTORAS']} WHERE id='" . (int) $id_pai . "'");
		$idContaCorretorPai = (int) $db->get_var("SELECT id_conta FROM {$tables['CORRETORES_CONSTRUTORAS']} WHERE id='" . (int) $id_pai . "' LIMIT 1");
	} else {
		$titulo_pai = $db->get_var("SELECT nome_fantasia FROM {$tables[$__TABLE__PARENT]} WHERE id='" . (int) $id_pai . "'");
	}
}



if (!empty($_GET['ativado'])) {
	$alertSuccess = true;
	$alertMessage = 'Ativado com sucesso';
}


if($_GET['del']=='ok'){
	$alertSuccess = true;
	$alertMessage = 'Registro excluído com sucesso!';
}