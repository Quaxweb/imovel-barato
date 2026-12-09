<?php
require __DIR__ . '/../config.php';
require APP_CLASS . 'InputOutputSanitizer.php';

// -------------------------------------------------------------------------
// INICIA SESSÃO (necessário para validação CSRF)
// -------------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// -------------------------------------------------------------------------
// VALIDAÇÃO DE MÉTODO HTTP
// -------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => '0', 'message' => 'Método inválido.']);
    exit;
}

// -------------------------------------------------------------------------
// VALIDAÇÃO CSRF
// -------------------------------------------------------------------------
$csrfToken   = trim((string) ($_POST['csrf_token'] ?? ''));
$csrfSession = (string) ($_SESSION['csrf_anuncie_contato'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    echo json_encode(['status' => '0', 'message' => 'Sessão inválida. Atualize a página e tente novamente.']);
    exit;
}

foreach($_POST as $key => $value)
{
	if( !is_array($value) ) $_POST[$key] = Sanitizer::inputSanitizer($value, 'string');
}


$msg_ok    = "Em instantes nosso time entrará em contato com você.";
$msg_erro  = "Ops! Ocorreu um erro. Por favor tente novamente!";
$msg_todos = "Preencha todos os campos!";


$camposObrigatorios = ['construtora', 'nome', 'email', 'telefone', 'cidade'];

foreach ($camposObrigatorios as $campo) {
	if (trim((string) ($_POST[$campo] ?? '')) === '') {
		echo json_encode(['status'=>'0', 'message'=>$msg_todos]);
		exit;
	}
}

if (!telefoneValido($_POST['telefone'] ?? '')) {
	echo json_encode(['status'=>'0', 'message'=>'Informe um telefone/WhatsApp válido com DDD.']);
	exit;
}

if ( $_POST )
{
	
	# SAVE LEAD

	$array_insert = [
		'titulo' 		=> $_POST['nome'],
		'telefone' 		=> $_POST['telefone'],
		'email' 		=> $_POST['email'],
		'plano' 		=> $_POST['plano'],
		'construtora' 	=> $_POST['construtora'],
		'cidade' 		=> $_POST['cidade'],
		'origem' 		=> 'anuncie',
	];

	$db->hide_errors();
	$insert = @$db->insert($tables['LEADS'], $array_insert);
	$db->show_errors();


	// Check if insert failed
	if ($insert === false) {
		echo json_encode(['status'=>'0', 'message'=>'Erro ao salvar os dados. Por favor, tente novamente.']);
		exit;
	}


	/* ==================================================================== */
	// Resposta enviada ANTES dos e-mails para não bloquear o cliente
	// caso o SMTP esteja lento/indisponível (ex: localhost sem servidor SMTP)
	/* ==================================================================== */

	echo json_encode(['status'=>'1', 'title'=>'Recebemos seus dados!', 'message'=>$msg_ok]);

	// Flush para enviar a resposta ao navegador antes de processar os e-mails
	if (function_exists('fastcgi_finish_request')) {
		fastcgi_finish_request();
	} else {
		ignore_user_abort(true);
		if (ob_get_level()) ob_end_flush();
		flush();
	}


	# SEND TO ADM

	$assunto  = "Anuncie - " . $_POST['nome'];
	
	$campos = [
		'Construtora' 	=> $_POST["construtora"],
		'Nome' 			=> $_POST["nome"],
		'E-mail' 		=> $_POST["email"],
		'Telefone' 		=> $_POST["telefone"],
		'Cidade' 		=> $_POST["cidade"],
		'Plano' 		=> $_POST["plano"]
	];

	$mensagem = '<h3>Anuncie - ' . $_POST['nome'] . '</h3><br>';
	
	foreach ($campos as $label => $valor) {
		if (!empty($valor)) {
			$mensagem .= '<strong>'.$label.':</strong> '.$valor.'<br><br>';
		}
	}

	$enviado = SendMailAdm($assunto, $mensagem, $_POST["email"], null, EMAIL_ANUNCIE ?? null);




	$emilReplyTo = 'anuncie@diretonaplanta.com.br';

	# SEND TO CLIENTE

	$contatoEmail = $_POST["email"];

	$assunto = 'Gere mais Leads com o ' . TITLE_SHORT;

	$msgCliente  = '<p>Olá <strong>'.$_POST["nome"].'</strong>, tudo bem?</p>';
	$msgCliente .= '<p>Aqui é a equipe do portal <strong>'.TITLE_SHORT.'</strong>.</p>';
	$msgCliente .= '<p>Vim aqui citar <strong>4 TOP</strong> motivos pra você anunciar seus imóveis conosco:</p>';
	$msgCliente .= '<ul>';
	
	$msgCliente .= '<li>Conecte-se com um público qualificado;</li>';
	$msgCliente .= '<li>Amplie a visibilidade dos seus empreendimentos;</li>';
	$msgCliente .= '<li>Apresentação profissional dos empreendimentos;</li>';
	$msgCliente .= '<li>Potencial de geração de leads;</li>';

	$msgCliente .= '</ul>';
	$msgCliente .= '<p>Por favor me diga <strong>qual o melhor horário para te retornar</strong>.</p>';
	$msgCliente .= '<p>Abraços e boas vendas!</p>';
	$msgCliente .= '<p>anuncie@diretonaplanta.com.br</p>';

	SendMailCliente($contatoEmail, $assunto, $msgCliente, false, $emilReplyTo);
	
}