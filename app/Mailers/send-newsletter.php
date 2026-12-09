<?php
require __DIR__ . '/../config.php';
require APP_CLASS . 'InputOutputSanitizer.php';

foreach($_POST as $key => $value)
{
	if( !is_array($value) ) $_POST[$key] = Sanitizer::inputSanitizer($value, 'string');
}


$msg_ok    = "Mensagem enviada com sucesso!";
$msg_erro  = "Ops! Ocorreu um erro. Por favor tente novamente!";
$msg_todos = "Preencha todos os campos!";

# campos obrigatórios

$aFieldsRequired = [
	'nome-newsletter',
	'telefone-newsletter',
	'email-newsletter',
	'cidade-newsletter',
	'option3-newsletter',
];

if ( $_POST )
{
	$allFieldsFilled = true;
	foreach ( $aFieldsRequired as $field ) {
		if ( empty($_POST[$field]) ) {
			$allFieldsFilled = false;
			break;
		}
	}

	if ( $allFieldsFilled )
	{
		$array_insert = [
			'titulo' 	=> $_POST['nome-newsletter'],
			'telefone' 	=> $_POST['telefone-newsletter'],
			'email' 	=> $_POST['email-newsletter'],
			'cidade' 	=> $_POST['cidade-newsletter'],
			'valor' 	=> $_POST['option3-newsletter'],
		];

		$insert = $db->insert($tables['NEWSLETTER'], $array_insert);


		// E-MAIL PARA O ADMINISTRADOR

		$assunto  = "Newsletter - " . $_POST['nome-newsletter'];
		$mensagem = '<h3>Newsletter</h3>
					<br>
					<strong>Nome</strong>: '.$_POST["nome-newsletter"].'<br><br>
					<strong>Telefone</strong>: '.$_POST["telefone-newsletter"].'<br><br>
					<strong>E-mail</strong>: '.$_POST["email-newsletter"].'<br><br>
					<strong>Cidade</strong>: '.$_POST["cidade-newsletter"].'<br><br>
					<strong>Valor</strong>: '.$_POST["option3-newsletter"].'<br><br>
					';

		$enviado = SendMailAdm($assunto, $mensagem, null, false, EMAIL_NEWSLETTER ?? null);

		/* ==================================================================== */

		if ($insert) {
			echo json_encode(['status'=>'1', 'message'=>$msg_ok]);
		} else {
			echo json_encode(['status'=>'0', 'message'=>$msg_erro]);
		}
	} else {
		echo json_encode(['status'=>'0', 'message'=>$msg_todos]);
	}
}