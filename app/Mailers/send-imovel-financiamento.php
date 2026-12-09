<?php
require __DIR__ . '/../config.php';
require APP_CLASS . 'InputOutputSanitizer.php';

global $db, $tables;

foreach($_POST as $key => $value)
{
	if( is_array($value) ) continue;
	if( $key === 'dados_adicionais' ) continue;

	$_POST[$key] = Sanitizer::inputSanitizer($value, 'string');
}


$msg_ok    = "Em breve, o anunciante entrará em contato com você com informações sobre o financiamento.";
$msg_erro  = "Ops! Ocorreu um erro. Por favor tente novamente!";
$msg_todos = "Preencha todos os campos!";


if ( $_POST )
{
	if ( $_POST["nome"] != "" 
		 && $_POST["email"] != "" 
		 && $_POST["telefone"] != ""  
		 && $_POST["imovel"] != "" 
		 && $_POST["id_imovel"] != "" 
		)
	{
		if (!telefoneValido($_POST['telefone'] ?? '')) {
			echo json_encode(['status'=>'0', 'message'=>'Informe um telefone/WhatsApp válido com DDD.']);
			exit;
		}

		$dadosAdicionaisRaw = html_entity_decode((string) ($_POST['dados_adicionais'] ?? ''), ENT_QUOTES, 'UTF-8');
		$dadosAdicionais = json_decode($dadosAdicionaisRaw, true);

		if (!is_array($dadosAdicionais)) {
			$dadosAdicionais = [];
		}

		$idImovel 		 = (int) ($_POST['id_imovel'] ?? 0);
		$contatoNome 	 = trim((string) ($_POST['nome'] ?? ''));
		$contatoEmail 	 = trim((string) ($_POST['email'] ?? ''));
		$contatoTelefone = trim((string) ($_POST['telefone'] ?? ''));
		$contatoImovel 	 = trim((string) ($_POST['imovel'] ?? ''));
		$pageUrl 		 = trim((string) ($_POST['page_url'] ?? ''));
		$anuncianteEmail = '';
		$anuncianteNome  = '';
		$idConstrutora   = 0;
		$idConta         = 0;
		$idConstrutoraCorretor = 0;
		$anuncioTitulo   = $contatoImovel;
		$anuncioReferencia = $idImovel > 0 ? (string) $idImovel : '';
		$anuncioPreco    = null;

		if ($idImovel > 0) {
			$anuncianteRow = $db->get_row("
				SELECT c.id AS id_construtora, cco.id AS id_construtora_corretor, cco.id_conta AS id_conta,
					CASE WHEN cco.id IS NOT NULL THEN up.email ELSE c.email END AS email,
					CASE WHEN cco.id IS NOT NULL THEN up.email ELSE c.email_propostas END AS email_propostas,
					CASE WHEN cco.id IS NOT NULL THEN COALESCE(NULLIF(ac.nome_fantasia, ''), up.nome, cco.nome) ELSE c.nome_fantasia END AS anunciante_nome,
					i.titulo AS anuncio_titulo, i.referencia AS anuncio_referencia, i.preco AS anuncio_preco
				FROM {$tables['IMOVEIS']} AS i
				LEFT JOIN {$tables['EMPREENDIMENTOS']} AS e ON e.id = i.id_empreendimento
				LEFT JOIN {$tables['CONSTRUTORAS']} AS c ON c.id = e.id_construtora
				LEFT JOIN {$tables['CORRETORES_CONSTRUTORAS']} AS cco ON cco.id = e.id_construtora_corretor AND cco.status = 1
				LEFT JOIN {$tables['ANUNCIANTE_CONTAS']} AS ac ON ac.id = cco.id_conta
				LEFT JOIN {$tables['ANUNCIANTE_CONTAS_USUARIOS']} AS acu ON acu.id_conta = cco.id_conta AND acu.status = 1
				LEFT JOIN {$tables['USUARIOS_PORTAL']} AS up ON up.id = acu.id_usuario
				WHERE i.id = $idImovel
				LIMIT 1
			");

			if ($anuncianteRow) {
				$idConstrutora   = (int) ($anuncianteRow->id_construtora ?? 0);
				$idConta         = (int) ($anuncianteRow->id_conta ?? 0);
				$idConstrutoraCorretor = (int) ($anuncianteRow->id_construtora_corretor ?? 0);
				$anuncianteEmail = trim((string) ($anuncianteRow->email ?? ''));
				$anuncianteNome  = trim((string) ($anuncianteRow->anunciante_nome ?? ''));
				$anuncioTitulo   = trim((string) ($anuncianteRow->anuncio_titulo ?? $anuncioTitulo));
				$anuncioPreco    = $anuncianteRow->anuncio_preco ?? null;

				// Usa e-mail de propostas se disponível
				$emailPropostas = trim((string) ($anuncianteRow->email_propostas ?? ''));
				if ($emailPropostas !== '') {
					$anuncianteEmail = $emailPropostas;
				}
			}
		}

		$valorImovel 	= trim((string) ($dadosAdicionais['valorImovel'] ?? $_POST['valorImovel'] ?? $_POST['valor_imovel'] ?? ''));
		$valorEntrada 	= trim((string) ($dadosAdicionais['valorEntrada'] ?? $_POST['valorEntrada'] ?? $_POST['valor_entrada'] ?? ''));
		$valorFinanciar = trim((string) ($dadosAdicionais['valorFinanciar'] ?? $_POST['valorFinanciar'] ?? $_POST['valor_financiar'] ?? ''));
		$prazoAnos 		= trim((string) ($dadosAdicionais['prazoAnos'] ?? $_POST['prazoAnos'] ?? $_POST['prazo_anos'] ?? ''));

		$formatMoedaBr = function ($valor) {
			$valor = trim((string) $valor);
			if ($valor === '') {
				return '';
			}

			$valor = preg_replace('/[^\d,\.\-]/', '', $valor);

			if (strpos($valor, ',') !== false && strpos($valor, '.') !== false) {
				$valor = str_replace('.', '', $valor);
				$valor = str_replace(',', '.', $valor);
			} elseif (strpos($valor, ',') !== false) {
				$valor = str_replace(',', '.', $valor);
			} elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $valor)) {
				$valor = str_replace('.', '', $valor);
			}

			$numero = (float) $valor;
			if ($numero <= 0) {
				return '';
			}

			return 'R$ ' . number_format($numero, 0, ',', '.');
		};

		$valorImovelFmt 	= $formatMoedaBr($valorImovel);
		$valorEntradaFmt 	= $formatMoedaBr($valorEntrada);
		$valorFinanciarFmt 	= $formatMoedaBr($valorFinanciar);

		



	
		# SEND TO ADM
		$contatoMensagem = trim((string) ($_POST['mensagem'] ?? ''));

		if ($contatoMensagem === '') {
			$contatoMensagem = 'Solicitação de financiamento para o imóvel.';
		}

		# SAVE LEAD

		$array_insert = [
			'titulo' 		 => $contatoNome,
			'telefone' 		 => $contatoTelefone,
			'email' 		 => $contatoEmail,
			'anuncio'        => $anuncioTitulo,
			'preco'          => $anuncioPreco !== null && $anuncioPreco !== '' ? (float) $anuncioPreco : null,
			'id_imovel'      => $idImovel,
			'mensagem' 	     => $contatoMensagem,
			'origem' 		 => 'form-financiamento-imovel',
			'page_url'       => $pageUrl,
		];

		if ($idConstrutora > 0) {
			$array_insert['id_construtora'] = $idConstrutora;
		}

		if ($idConta > 0) {
			$array_insert['id_conta'] = $idConta;
		}

		if ($idConstrutoraCorretor > 0) {
			$array_insert['id_construtora_corretor'] = $idConstrutoraCorretor;
		}

		if (($idConstrutora > 0 || $idConta > 0) && !empty($tables['CONSTRUTORAS_LEADS'])) {
			$db->hide_errors();
			$insert = @$db->insert($tables['CONSTRUTORAS_LEADS'], $array_insert);
			$db->show_errors();

			if ($insert === false) {
				echo json_encode(['status'=>'0', 'message'=>'Erro ao salvar os dados. Por favor, tente novamente.']);
				exit;
			}
		}

		$assunto = "LEAD - Financiamento - Ref: " . $idImovel . " - " . $contatoNome;

		$pageUrl = trim((string) ($_POST['page_url'] ?? ''));


		$campos = [
			'Nome' 				=> $contatoNome,
			'E-mail' 			=> $contatoEmail,
			'Telefone' 			=> $contatoTelefone,
			'Imóvel' 			=> $contatoImovel,
			'Valor do Imóvel' 	=> $valorImovelFmt,
			'Valor da Entrada' 	=> $valorEntradaFmt,
			'Valor a Financiar' => $valorFinanciarFmt,
			'Prazo em Anos' 	=> $prazoAnos,
		];

		if( $pageUrl != '' ) $campos['Link da página'] = $pageUrl;


		$mensagemAdm = '<h3>Financiamento</h3><br>';

		foreach ($campos as $label => $valor) {
            if (!empty($valor)) {
                if ($label === 'Link da página') {
                    $mensagemAdm .= '<strong>'.$label.':</strong> <a href="'.$valor.'">'.$valor.'</a><br>';
                } else {
                    $mensagemAdm .= '<strong>'.$label.':</strong> '.$valor.'<br>';
                }
            }
        }

		$enviado = SendMailAdm($assunto, $mensagemAdm, $contatoEmail, false, EMAIL_FINANCIAMENTO ?? null);


		# SEND TO ANUNCIANTE

		if (!empty($anuncianteEmail)) {
			$saudacao = !empty($anuncianteNome) ? 'Olá, <strong>'.$anuncianteNome.'</strong>!' : 'Olá!';

			$msgAnunciante  = '<h3>'.$saudacao.'</h3>';
			$msgAnunciante .= '<p>Você recebeu uma nova solicitação de financiamento para o imóvel <strong>'.$contatoImovel.'</strong> - Ref: ' . $idImovel . '.</p>';
			$msgAnunciante .= '<p>Confira os dados do usuário e responda para dar andamento ao atendimento:</p>';

			$msgAnunciante .= '<h3>Dados do contato</h3>';
			$msgAnunciante .= '<strong>Nome:</strong> '.$contatoNome.'<br>';
			$msgAnunciante .= '<strong>E-mail:</strong> '.$contatoEmail.'<br>';
			$msgAnunciante .= '<strong>Telefone:</strong> '.$contatoTelefone.'<br><br>';
			if ($valorImovelFmt != '') $msgAnunciante .= '<strong>Valor do imóvel:</strong> '.$valorImovelFmt.'<br>';
			if ($valorEntradaFmt != '') $msgAnunciante .= '<strong>Valor da entrada:</strong> '.$valorEntradaFmt.'<br>';
			if ($valorFinanciarFmt != '') $msgAnunciante .= '<strong>Valor a financiar:</strong> '.$valorFinanciarFmt.'<br>';
			if ($prazoAnos != '') $msgAnunciante .= '<strong>Prazo em anos:</strong> '.$prazoAnos.'<br><br>';

			if ($pageUrl !== '') {
				$msgAnunciante .= '<a href="' . $pageUrl . '" style="background:' . PRIMARY_COLOR . ';color:#fff;padding: 8px 20px;text-decoration:none;border-radius:4px; width:100%; box-sizing:border-box; text-align:center; font-size: 1.6em; font-weight:bold;display:inline-block;">Acessar Anúncio</a><br>';
			}
			
			$msgAnunciante .= '<br>';
			$msgAnunciante .= '<p>Responda diretamente pelo e-mail ou telefone do usuário para continuar a negociação.</p>';

			SendMailCliente($anuncianteEmail, $assunto, $msgAnunciante, false, $contatoEmail);
		}

		/* ==================================================================== */

		if ($enviado) {
			echo json_encode(['status'=>'1', 'message'=>$msg_ok]);
		} else {
			echo json_encode(['status'=>'0', 'message'=>$msg_erro]);
		}
	} else {
		echo json_encode(['status'=>'0', 'message'=>$msg_todos]);
	}
}