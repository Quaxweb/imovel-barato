<?php
require __DIR__ . '/../config.php';
require APP_CLASS . 'InputOutputSanitizer.php';

header('Content-Type: application/json; charset=UTF-8');

foreach($_POST as $key => $value)
{
	if( !is_array($value) ) $_POST[$key] = Sanitizer::inputSanitizer($value, 'string');
}

function financiamentoToFloat($valor)
{
	$valor = trim((string) $valor);
	if ($valor === '') {
		return null;
	}

	$normalizado = preg_replace('/[^0-9,\.]/', '', $valor);
	$normalizado = str_replace('.', '', $normalizado);
	$normalizado = str_replace(',', '.', $normalizado);

	if ($normalizado === '' || !is_numeric($normalizado)) {
		return null;
	}

	return (float) $normalizado;
}


function financiamentoUsuarioLogadoId()
{
	if (!class_exists('LoginUsuario', false)) {
		require_once APP_CLASS . 'Class.loginUsuario.php';
	}

	$auth = new LoginUsuario();

	if (!$auth->usuarioLogado()) {
		return 0;
	}

	return (int) $auth->getId();
}


$msg_ok    = "Mensagem enviada com sucesso!";
$msg_erro  = "Ops! Ocorreu um erro. Por favor tente novamente!";
$msg_todos = "Preencha todos os campos!";


if ( $_POST )
{
	if ( $_POST["nome"] != "" 
		 && $_POST["email"] != "" 
		 && $_POST["telefone"] != ""  
		 && $_POST["valor_imovel"] != "" 
		 && $_POST["valor_entrada"] != "" 
		 && $_POST["quantidades_parcelas"] != "" 
		 && $_POST["cidade"] != "" 
		)
	{
		if (!telefoneValido($_POST['telefone'] ?? '')) {
			echo json_encode(['status' => '0', 'message' => 'Informe um telefone/WhatsApp válido com DDD.']);
			exit;
		}

		global $db, $tables;

		$nome 		= trim((string) $_POST['nome']);
		$email 		= trim((string) $_POST['email']);
		$telefone 	= trim((string) $_POST['telefone']);
		$valorImovel 	= financiamentoToFloat($_POST['valor_imovel'] ?? '');
		$valorEntrada 	= financiamentoToFloat($_POST['valor_entrada'] ?? '');
		$valorFgts 		= financiamentoToFloat($_POST['valor_fgts'] ?? '');
		$rendaMensal 	= financiamentoToFloat($_POST['renda_mensal'] ?? '');
		$quantidadeParcelas = (int) ($_POST['quantidades_parcelas'] ?? 0);
		$dataNascimento = formatDate($_POST['data_nascimento'] ?? '','reverse');
		$cpf 			= trim((string) ($_POST['cpf'] ?? ''));
		$cidade 		= trim((string) ($_POST['cidade'] ?? ''));

		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			echo json_encode(['status' => '0', 'message' => 'Informe um e-mail valido.']);
			exit;
		}

		if ($valorImovel === null || $valorEntrada === null || $quantidadeParcelas <= 0) {
			echo json_encode(['status' => '0', 'message' => $msg_todos]);
			exit;
		}

		$idUsuarioPortal = financiamentoUsuarioLogadoId();

		$arrayInsert = [
			'nome' 			=> $nome,
			'email' 		=> $email,
			'telefone' 		=> $telefone,
			'valor_imovel' 	=> $valorImovel,
			'valor_entrada' => $valorEntrada,
			'valor_fgts' 	=> $valorFgts,
			'quantidades_parcelas' 	=> $quantidadeParcelas,
			'data_nascimento' 		=> $dataNascimento,
			'cpf' 			=> $cpf,
			'renda_mensal' 	=> $rendaMensal,
			'cidade' 		=> $cidade,
		];

		// Só inclui id_usuario_portal se o usuário estiver logado
		// (evita FK constraint violation pois o ezSQL não lida com NULL corretamente)
		if ($idUsuarioPortal > 0) {
			$arrayInsert['id_usuario_portal'] = $idUsuarioPortal;
		}

		$salvoBanco = @$db->insert($tables['FINANCIAMENTOS'], $arrayInsert);
		
		if (!$salvoBanco) {
			echo json_encode(['status' => '0', 'message' => $msg_erro]);
			exit;
		}

	
		# SEND TO ADM

		$assunto  = "Financiamento - Lead";

		$campos = [
			'Nome' 				=> $nome,
			'E-mail' 			=> $email,
			'Telefone' 			=> $telefone,
			'Valor do Imóvel' 	=> $_POST["valor_imovel"],
			'Valor da Entrada' 	=> $_POST["valor_entrada"],
			'Valor do FGTS' 	=> $_POST["valor_fgts"],
			'Quant. de Parcelas'=> $quantidadeParcelas,
			'Data de Nascimento'=> $_POST["data_nascimento"],
			'CPF' 				=> $cpf,
			'Renda Mensal' 		=> $_POST["renda_mensal"],
			'Cidade' 			=> $cidade
        ];

		if( $pageUrl != '' ) $campos['Link da página'] = $pageUrl;


		$mensagem = '<h3>Financiamento - Lead</h3><br>';
        
        foreach ($campos as $label => $valor) {
            if (!empty($valor)) {
                $mensagem .= '<strong>'.$label.':</strong> '.$valor.'<br><br>';
            }
        }

		$enviado = SendMailAdm($assunto, $mensagem, $email, false, EMAIL_FINANCIAMENTO ?? null);

		/* ==================================================================== */

		if ($enviado) {
			echo json_encode(['status'=>'1', 'message'=>$msg_ok]);
		} else {
			echo json_encode(['status'=>'1', 'message'=>$msg_ok]);
		}
	} else {
		echo json_encode(['status'=>'0', 'message'=>$msg_todos]);
	}
}