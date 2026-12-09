<?php
require __DIR__ . '/../config.php';
require APP_CLASS . 'InputOutputSanitizer.php';

foreach($_POST as $key => $value)
{
	if( !is_array($value) ) $_POST[$key] = Sanitizer::inputSanitizer($value, 'string');
}


$msg_ok    = "Recebemos sua denúncia com sucesso. Obrigado por ajudar a manter os anúncios seguros e confiáveis.";
$msg_erro  = "Ops! Ocorreu um erro. Por favor tente novamente!";
$msg_todos = "Preencha o campo!";


if ( $_POST )
{
	if (!telefoneValido($_POST['telefone'] ?? '')) {
		echo json_encode(['status'=>'0', 'message'=>'Informe um telefone/WhatsApp válido com DDD.']);
		exit;
	}

	if ( $_POST["nome"] != "" 
		 && $_POST["imovel"] != "" 
		 && $_POST["id_imovel"] != "" 
		 && $_POST["denuncia_motivo"] != ""
		 && $_POST["denuncia_descricao"] != ""
		)
	{

	
		# SEND TO ADM

		$assunto  = "Denúncia - Ref: " . $_POST["id_imovel"];
		
		$pageUrl = trim((string) ($_POST['page_url'] ?? ''));

		$campos = [
            'Nome' 		=> $_POST["nome"],
            'E-mail' 	=> $_POST["email"],
            'Telefone' 	=> $_POST["telefone"],
            'Imóvel' 	=> $_POST["imovel"],
			'ID Imóvel' => $_POST["id_imovel"],
			'Denúncia' 	=> $_POST["denuncia_motivo"],
			'Descrição' => $_POST["denuncia_descricao"]
		];

		if( $pageUrl != '' ) $campos['Link da página'] = $pageUrl;

        $mensagemAdm = '<h3>Denúncia</h3><br>';

		foreach ($campos as $label => $valor) {
            if (!empty($valor)) {
                if ($label === 'Link da página') {
                    $mensagemAdm .= '<strong>'.$label.':</strong> <a href="'.$valor.'">'.$valor.'</a><br>';
                } else {
                    $mensagemAdm .= '<strong>'.$label.':</strong> '.$valor.'<br>';
                }
            }
        }

		$enviado = SendMailAdm($assunto, $mensagemAdm, $_POST["email"], false, EMAIL_DENUNCIA ?? null);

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