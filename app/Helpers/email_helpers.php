<?php

/**
 * Valida um endereço de e-mail utilizando filter_var nativo do PHP.
 * Retorna o e-mail sanitizado ou false se inválido.
 */
function validarEmail($email) {
	$email = trim($email);
	if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
		return $email;
	}
	return false;
}

function SendMailAdm($assunto, $mensagem, $reply=NULL, $debug=false, $emailAlternativo=NULL, $arquivo_anexo=NULL, $emailAdicional=NULL) {
	
	if( !SEND_EMAIL ) return true;

	require_once APP . "Lib/phpmailer/class.phpmailer.php";
	require_once APP . "Lib/phpmailer/class.smtp.php";
	
	$mail = new PHPMailer();

	$mail->IsSMTP();
	$mail->SMTPAuth 	= true;

	if( $debug ) $mail->SMTPDebug = 2;
	
	$mail->Port 		= PORT_EMAIL;
	$mail->Host 		= HOST_EMAIL;
	$mail->Username 	= USER_EMAIL;
	$mail->Password 	= PASS_EMAIL;
	$mail->SetFrom(USER_EMAIL, TITLE_SHORT);

	# Ajusta SMTPSecure automaticamente conforme a porta
	if (PORT_EMAIL == 465) {
		$mail->SMTPSecure = 'ssl';
	} elseif (PORT_EMAIL == 587) {
		$mail->SMTPSecure = 'tls';
	}
	

	if( !is_null($reply) ){
		$mail->addReplyTo($reply);
	}

	if( is_null($emailAlternativo) )
	{

		if( defined('EMAIL_CONTATO') && !empty(EMAIL_CONTATO) ) {
			$emails = explode(',', EMAIL_CONTATO ?? '');
		} else {
			return false; // Se EMAIL_CONTATO não estiver definido ou estiver vazio, não há para onde enviar o e-mail
		}

		$emails = explode(',', EMAIL_CONTATO ?? '');

		foreach ($emails as $k => $email)
		{
			$email = validarEmail($email);
			if ($email) {
				$mail->AddAddress($email);
			}
		}
	}else{
		$emails = explode(',', $emailAlternativo);

		foreach ($emails as $k => $email)
		{
			$email = validarEmail($email);
			if ($email) {
				$mail->AddAddress($email);
			}
		}
	}

	// EMAIL ADICIONAL
	if( !is_null($emailAdicional) ){
		$mail->AddAddress($emailAdicional);
	}

	// COPIA TEMP
	//$mail->AddBCC("quax@quax.com.br");

	$mail->IsHTML(true);
	$mail->CharSet = 'utf-8';

	$mail->Subject = $assunto;

	$mail->Body = getEmailTemplate($assunto, $mensagem);


	// Anexo
	if( $arquivo_anexo ) $mail->AddAttachment($arquivo_anexo);


	$enviado = $mail->Send();

	$mail->ClearAllRecipients();
	$mail->ClearAttachments();

	return $enviado;
}

function SendMailCliente($email, $assunto, $mensagem, $debug=false, $replyEmail=NULL, $replyName=NULL) {

	if( !SEND_EMAIL ) return true;

	if( !validarEmail($email) ) return false;

	require_once APP . "Lib/phpmailer/class.phpmailer.php";
	require_once APP . "Lib/phpmailer/class.smtp.php";

	$mail = new PHPMailer();
	
	$mail->IsSMTP();
	$mail->SMTPAuth = true;
	
	$mail->Port 	= PORT_EMAIL;
	$mail->Host 	= HOST_EMAIL;
	$mail->Username = USER_EMAIL;
	$mail->Password = PASS_EMAIL;
	$mail->SetFrom(USER_EMAIL, TITLE_SHORT);

	# Ajusta SMTPSecure automaticamente conforme a porta
	if (PORT_EMAIL == 465) {
		$mail->SMTPSecure = 'ssl';
	} elseif (PORT_EMAIL == 587) {
		$mail->SMTPSecure = 'tls';
	}

	if( $debug ) $mail->SMTPDebug = 2;

	if( !is_null($replyEmail) ){
		$mail->addReplyTo($replyEmail, $replyName ?? 'Cliente');
	}

	$mail->AddAddress($email);
	// $mail->AddAddress('williannw@gmail.com'); // TESTE - REMOVER DEPOIS

	$mail->IsHTML(true);
	$mail->CharSet = 'utf-8';

	$mail->Subject = $assunto;

	$mail->Body = getEmailTemplate($assunto, $mensagem);

	$enviado = $mail->Send();

	$mail->ClearAllRecipients();
	$mail->ClearAttachments();

	return $enviado;
}



function getEmailTemplate($assunto, $mensagem) {
	global $_param;

	
	$body = '
	<!DOCTYPE html>
	<html lang="pt-BR">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<meta http-equiv="X-UA-Compatible" content="IE=edge">
		<title>'.$assunto.'</title>
		<style type="text/css">
			body { margin: 0; padding: 0; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
			table { border-collapse: collapse; mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
			td { word-break: break-word; }
			img { border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; -ms-interpolation-mode: bicubic; }
			@media only screen and (max-width: 620px) {
				.email-card,
				.email-footer { width: 100% !important; }
				.content-padding { padding: 20px !important; }
				.card-header { padding: 24px 20px !important; }
				.card-footer { padding: 24px 20px !important; }
			}
		</style>
	</head>
	<body style="margin: 0; padding: 0; width: 100%; font-family: Trebuchet MS, Verdana, Arial, sans-serif; background-color: #eeeeee;">

		<!-- Wrapper -->
		<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" bgcolor="#eeeeee" style="background-color: #eeeeee;">

			<!-- Faixa primária: contém a parte superior do cartão (logo) -->
			<tr>
				<td align="center" bgcolor="'.PRIMARY_COLOR.'" style="background-color: '.PRIMARY_COLOR.'; padding: 40px 20px 0;">
					<!-- Metade superior do cartão (dentro da faixa primária) -->
					<table role="presentation" class="email-card" cellspacing="0" cellpadding="0" border="0" align="center" width="600" bgcolor="#ffffff" style="background-color: #ffffff; border-radius: 14px 14px 0 0; overflow: hidden;">

						<!-- Header / Logo -->
						<tr>
							<td class="card-header" bgcolor="#ffffff" style="background-color: #ffffff; padding: 40px 30px 30px; text-align: center;">
								<img src="'.$_param['logo-email'].'" alt="'.TITLE_SHORT.'" width="220" style="max-width: 220px; height: auto; display: block; margin: 0 auto;">
							</td>
						</tr>

						<!-- Linha primária -->
						<tr>
							<td bgcolor="#ffffff" style="background-color: #ffffff; padding: 0 30px;">
								<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
									<tr>
										<td bgcolor="'.PRIMARY_COLOR.'" height="2" style="background-color: '.PRIMARY_COLOR.'; height: 2px; font-size: 0; line-height: 0;">&nbsp;</td>
									</tr>
								</table>
							</td>
						</tr>

					</table>
				</td>
			</tr>

			<!-- Fundo cinza: contém a parte inferior do cartão (conteúdo) -->
			<tr>
				<td align="center" bgcolor="#eeeeee" style="background-color: #eeeeee; padding: 0 20px 40px;">
					<!-- Metade inferior do cartão (sobre o fundo cinza) -->
					<table role="presentation" class="email-card" cellspacing="0" cellpadding="0" border="0" align="center" width="600" bgcolor="#ffffff" style="background-color: #ffffff; border-radius: 0 0 14px 14px; overflow: hidden;">

						<!-- Content -->
						<tr>
							<td class="content-padding" bgcolor="#ffffff" style="background-color: #ffffff; padding: 30px; color: #333333; font-size: 15px; line-height: 1.8;">
								'.$mensagem.'
							</td>
						</tr>

						<!-- Divider -->
						<tr>
							<td bgcolor="#ffffff" style="background-color: #ffffff; padding: 0 30px;">
								<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
									<tr>
										<td style="border-top: 2px solid #e9ecef; font-size: 0; line-height: 0;" height="1">&nbsp;</td>
									</tr>
								</table>
							</td>
						</tr>

						<!-- Footer Signature -->
						<tr>
							<td class="card-footer" bgcolor="#ffffff" style="background-color: #ffffff; padding: 30px;">
								<p style="margin: 0 0 10px 0; font-size: 14px; color: #495057; font-weight: 600;">
									Atenciosamente,
								</p>
								<p style="margin: 0; font-size: 16px; color: '.PRIMARY_COLOR.'; font-weight: bold;">
									Equipe '.TITLE_SHORT.'
								</p>
							</td>
						</tr>

						<!-- Footer Info -->
						<tr>
							<td bgcolor="'.PRIMARY_COLOR.'" style="background-color: '.PRIMARY_COLOR.'; color: #ffffff; padding: 25px 40px; text-align: center;">
								<p style="margin: 0 0 10px 0; font-size: 13px; line-height: 1.6; color: #ffffff;">
									<strong>'.TITLE_SHORT.'</strong>
								</p>
								<p style="margin: 0; font-size: 12px; line-height: 1.6; color: #ffffff; opacity: 0.8;">
									Este e-mail foi enviado automaticamente pelo nosso sistema.<br>
									Para mais informações, entre em contato conosco.
								</p>
							</td>
						</tr>

					</table>

					<!-- Footer Text -->
					<table role="presentation" class="email-footer" cellspacing="0" cellpadding="0" border="0" align="center" width="600" style="margin-top: 20px;">
						<tr>
							<td style="text-align: center; font-size: 11px; color: #999999; line-height: 1.5; padding: 0 10px;">
								<p style="margin: 0; color: #999999;">
									&copy; '.date('Y').' '.TITLE_SHORT.'. Todos os direitos reservados.
								</p>
							</td>
						</tr>
					</table>

				</td>
			</tr>

		</table>

	</body>
	</html>';
	
	return $body;
}