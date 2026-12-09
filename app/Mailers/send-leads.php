<?php
require __DIR__ . '/../config.php';
require APP_CLASS . 'InputOutputSanitizer.php';

foreach($_POST as $key => $value)
{
	if( !is_array($value) ) $_POST[$key] = Sanitizer::inputSanitizer($value, 'string');
}

// NAO ESTA SENDO USADO NO MOMENTO

if ( $_POST )
{
	if ( $_POST["wt-nome"] != "" && $_POST["wt-email"] != "" && $_POST["wt-telefone"] != "" && $_POST["wt-setor"] != "" )
	{

		# SAVE LEAD

		$array_insert = [
			'titulo' 		=> $_POST['wt-nome'],
			'email' 		=> $_POST['wt-email'],
			'telefone' 		=> $_POST['wt-telefone'],
			'setor' 		=> $_POST['wt-setor'],
			'origem' 		=> 'whatsapp',
		];

		$insert = $db->insert($tables['LEADS'], $array_insert);



		$setor = $_POST['wt-setor'] ?? '';

		if (isset($whatsAppBoxSetores[$setor])) {
			$EMAIL_DEST = $whatsAppBoxSetores[$setor]['email'];
			$WHATSAPP   = $whatsAppBoxSetores[$setor]['whats'];
		}else{
			$EMAIL_DEST = EMAIL_CONTATO;
			$WHATSAPP  	= CELULAR;
		}



		# SEND TO ADM

		$assunto  = "LEAD - WhatsApp - " . $_POST['wt-nome'];
		$mensagem = '<h3>Você recebeu um novo lead via WhatsApp</h3>
					<br>
					<strong>Nome</strong>: '.$_POST["wt-nome"].'<br><br>
					<strong>E-mail</strong>: '.$_POST["wt-email"].'<br><br>
					<strong>Telefone</strong>: '.$_POST["wt-telefone"].'<br><br>
					<strong>Setor</strong>: '.$_POST["wt-setor"].'<br><br>
					';

		SendMailAdm($assunto, $mensagem, $_POST["wt-email"], false, $EMAIL_DEST);



		if ($insert) {
			echo json_encode( ['status'=>'1', 'telefone'=>limpa_fone($WHATSAPP)] );
		} else {
            echo json_encode( ['status'=>'0'] );
		}
	} else {
        echo json_encode( ['status'=>'0'] );
	}
}