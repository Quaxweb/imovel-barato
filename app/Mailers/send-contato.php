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


if ( $_POST )
{
	if (!telefoneValido($_POST['telefone'] ?? '')) {
		echo json_encode(['status'=>'0', 'message'=>'Informe um telefone/WhatsApp válido com DDD.']);
		exit;
	}

	if ( $_POST["nome"] != "" && 
		 $_POST["telefone"] != "" && 
		 $_POST["email"] != "" && 
		 $_POST["mensagem"] != "" &&
		 $_POST["setor"] != ""
		)
	{


		# SAVE LEAD

		$array_insert = [
			'titulo' 		=> $_POST['nome'],
			'telefone' 		=> $_POST['telefone'],
			'email' 		=> $_POST['email'],
			'setor' 		=> $_POST['setor'],
			'mensagem' 		=> $_POST['mensagem'],
			'origem' 		=> 'fale_conosco',
		];

		$insert = $db->insert($tables['LEADS'], $array_insert);



		# SEND TO ADM

		$assunto  = "Fale Conosco - " . $_POST['nome'];
		
		$campos = [
            'Nome' 		=> $_POST["nome"],
            'E-mail' 	=> $_POST["email"],
            'Telefone' 	=> $_POST["telefone"],
            'Setor' 	=> $_POST["setor"],
            'Mensagem' 	=> $_POST["mensagem"]
        ];

        $mensagem = '<h3>Fale Conosco</h3><br>';
        
        foreach ($campos as $label => $valor) {
            if (!empty($valor)) {
                $mensagem .= '<strong>'.$label.':</strong> '.$valor.'<br><br>';
            }
        }

		$enviado = SendMailAdm($assunto, $mensagem, $_POST["email"], null, EMAIL_CONTATO ?? null);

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