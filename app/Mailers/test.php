<?php
/**
 * TESTE DE ENVIO DE E-MAIL
 * 
 * O servidor recomenda Secure SSL/TLS Settings com SMTP Port: 465
 * Atualmente estamos usando porta 587.
 * 
 * Para porta 465  -> SMTPSecure = 'ssl'
 * Para porta 587  -> SMTPSecure = 'tls'
 * 
 * Descomente apenas UM dos blocos abaixo para testar.
 */

require __DIR__ . '/../config.php';

require_once APP . 'Lib/phpmailer/class.phpmailer.php';
require_once APP . 'Lib/phpmailer/class.smtp.php';

?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8">
<title>Teste de E-mail - <?=EMPRESA?></title>
<style>
    body { font-family: Arial, Helvetica, sans-serif; background: #f4f4f4; margin: 0; padding: 20px; }
    .header { background: <?=PRIMARY_COLOR?>; color: #fff; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; max-width: 800px; margin: 0 auto; }
    .header h1 { margin: 0; font-size: 22px; }
    .header p { margin: 5px 0 0; opacity: 0.9; font-size: 13px; }
    .debug-box { background: #1e1e1e; color: #d4d4d4; padding: 15px; max-width: 800px; margin: 0 auto; font-family: 'Courier New', monospace; font-size: 12px; line-height: 1.5; overflow-x: auto; white-space: pre-wrap; word-break: break-all; }
    .debug-box strong { color: #569cd6; }
</style>
</head>
<body>

<div class="header">
    <h1>&#9993; Teste de Envio de E-mail</h1>
    <p><?=EMPRESA?> &mdash; <?=HTTP?></p>
</div>

<?php

$debug = isset($_GET['debug']) && $_GET['debug'] == 1;

if ($debug) {
    echo '<div class="debug-box"><strong># Debug SMTP</strong><br>';
}

$mail = new PHPMailer();
$mail->IsSMTP();
$mail->SMTPAuth  = true;
$mail->SMTPDebug = $debug ? 2 : 0;

// ============================================================
// Opcao 1: Config atual (porta 587 com TLS)
// ============================================================
// $mail->Port       = 587;
// $mail->Host       = HOST_EMAIL;
// $mail->SMTPSecure = 'tls';
// $mail->Username   = USER_EMAIL;
// $mail->Password   = PASS_EMAIL;
// $mail->SetFrom(USER_EMAIL, EMPRESA);

// ============================================================
// Opcao 2: Recomendada pelo servidor (porta 465 com SSL)
// ============================================================
// $mail->Port       = 465;
// $mail->Host       = HOST_EMAIL;
// $mail->SMTPSecure = 'ssl';
// $mail->Username   = USER_EMAIL;
// $mail->Password   = PASS_EMAIL;
// $mail->SetFrom(USER_EMAIL, EMPRESA);

// ============================================================
// Opcao 3: Usando as constantes do config.php (automático)
// Detecta automaticamente SMTPSecure baseado na porta
// ============================================================
$mail->Port     = PORT_EMAIL;
$mail->Host     = HOST_EMAIL;
$mail->Username = USER_EMAIL;
$mail->Password = PASS_EMAIL;
$mail->SetFrom(USER_EMAIL, EMPRESA);

# Ajusta SMTPSecure automaticamente conforme a porta
if (PORT_EMAIL == 465) {
    $mail->SMTPSecure = 'ssl';
} elseif (PORT_EMAIL == 587) {
    $mail->SMTPSecure = 'tls';
}

$para = EMAIL_CONTATO;

$mail->AddAddress($para);
$mail->IsHTML(true);
$mail->CharSet = 'utf-8';
$mail->Subject = 'TESTE DE E-MAIL - ' . EMPRESA . ' - Porta ' . PORT_EMAIL;

$mail->Body = '
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, Helvetica, sans-serif; margin: 0; padding: 0; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f4f4f4; padding: 30px 10px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <tr>
                        <td style="background-color: ' . PRIMARY_COLOR . '; padding: 30px; text-align: center;">
                            <h1 style="color: #ffffff; margin: 0; font-size: 24px;">&#9989; Teste de Envio de E-mail</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 20px;">
                            <p style="font-size: 16px; color: #333;">Este e-mail foi enviado com sucesso pelo sistema da <strong>' . EMPRESA . '</strong>.</p>
                            <table width="100%" cellpadding="4" cellspacing="0" style="background-color: #f9f9f9; border-radius: 6px; margin: 10px 0;">
                                <tr>
                                    <td style="font-size: 13px; color: #666; width: 120px; font-weight: bold; padding: 3px 8px;">Data/hora:</td>
                                    <td style="font-size: 13px; color: #333; padding: 3px 8px;">' . date('d/m/Y H:i:s') . '</td>
                                </tr>
                                <tr>
                                    <td style="font-size: 13px; color: #666; width: 120px; font-weight: bold; padding: 3px 8px;">Empresa:</td>
                                    <td style="font-size: 13px; color: #333; padding: 3px 8px;">' . EMPRESA . '</td>
                                </tr>
                                <tr>
                                    <td style="font-size: 13px; color: #666; width: 120px; font-weight: bold; padding: 3px 8px;">Site:</td>
                                    <td style="font-size: 13px; color: #333; padding: 3px 8px;"><a href="' . HTTP . '" style="color: ' . PRIMARY_COLOR . ';">' . HTTP . '</a></td>
                                </tr>
                                <tr>
                                    <td style="font-size: 13px; color: #666; width: 120px; font-weight: bold; padding: 3px 8px;">Servidor SMTP:</td>
                                    <td style="font-size: 13px; color: #333; padding: 3px 8px;">' . HOST_EMAIL . '</td>
                                </tr>
                                <tr>
                                    <td style="font-size: 13px; color: #666; width: 120px; font-weight: bold; padding: 3px 8px;">Porta:</td>
                                    <td style="font-size: 13px; color: #333; padding: 3px 8px;">' . PORT_EMAIL . '</td>
                                </tr>
                                <tr>
                                    <td style="font-size: 13px; color: #666; width: 120px; font-weight: bold; padding: 3px 8px;">Usuário:</td>
                                    <td style="font-size: 13px; color: #333; padding: 3px 8px;">' . USER_EMAIL . '</td>
                                </tr>
                            </table>
                            <p style="font-size: 13px; color: #999; text-align: center; margin-top: 10px;">Este e-mail foi gerado automaticamente pelo sistema de teste.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color: #f0f0f0; padding: 15px; text-align: center; font-size: 12px; color: #999;">
                            &copy; ' . date('Y') . ' ' . EMPRESA . ' - Todos os direitos reservados.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';

$enviado = $mail->Send();

if ($debug) {
    echo '</div>';
}

if (!$debug) {
    echo '<div style="background:#fff; border:1px solid #ddd; border-radius:8px; padding:15px 20px; margin:20px auto; max-width:800px; font-family:Arial,sans-serif;">';
    echo '  <table width="100%" cellpadding="3" cellspacing="0" style="font-size:13px;">';
    echo '    <tr><td style="color:#666;width:100px;font-weight:bold;">Empresa:</td><td style="color:#333;">' . EMPRESA . '</td></tr>';
    echo '    <tr><td style="color:#666;width:100px;font-weight:bold;">Site:</td><td style="color:#333;">' . HTTP . '</td></tr>';
    echo '    <tr><td style="color:#666;font-weight:bold;">SMTP:</td><td style="color:#333;">' . HOST_EMAIL . ':' . PORT_EMAIL . '</td></tr>';
    echo '    <tr><td style="color:#666;font-weight:bold;">Usuário:</td><td style="color:#333;">' . USER_EMAIL . '</td></tr>';
    echo '    <tr><td style="color:#666;font-weight:bold;">Destino:</td><td style="color:#333;">' . $para . '</td></tr>';
    echo '  </table>';
    echo '  <div style="margin-top:10px; font-size:12px; color:#999;">';
    echo '    <a href="?debug=1" style="color:' . PRIMARY_COLOR . ';">&#128269; Ver debug completo</a>';
    echo '  </div>';
    echo '</div>';
}

if ($enviado) {
    echo '<div style="background:#d4edda; border:2px solid #28a745; border-radius:8px; padding:25px; margin:20px auto; max-width:600px; text-align:center; font-family:Arial,sans-serif;">';
    echo '  <div style="font-size:48px; margin-bottom:10px;">&#9989;</div>';
    echo '  <h2 style="color:#155724; margin:0 0 5px 0;">E-MAIL ENVIADO COM SUCESSO!</h2>';
    echo '  <p style="color:#155724; font-size:14px;">O e-mail de teste foi enviado para <strong>' . $para . '</strong>.</p>';
    echo '</div>';
} else {
    echo '<div style="background:#f8d7da; border:2px solid #dc3545; border-radius:8px; padding:25px; margin:20px auto; max-width:600px; text-align:center; font-family:Arial,sans-serif;">';
    echo '  <div style="font-size:48px; margin-bottom:10px;">&#10060;</div>';
    echo '  <h2 style="color:#721c24; margin:0 0 5px 0;">FALHA AO ENVIAR E-MAIL</h2>';
    echo '  <p style="color:#721c24; font-size:14px;">' . ($debug ? 'Verifique o debug acima para mais detalhes do erro.' : 'Verifique as configurações de SMTP no painel administrativo.') . '</p>';
    echo '</div>';
}

echo '<div style="max-width:800px; margin:10px auto; font-family:Arial,sans-serif;">';
echo '<hr style="border:1px solid #ddd;">';
echo '<p style="font-size:12px; color:#999; text-align:center;">';
echo '  <strong>Empresa:</strong> ' . EMPRESA . ' &nbsp;|&nbsp; ';
echo '  <strong>Host:</strong> ' . HOST_EMAIL . ' &nbsp;|&nbsp; ';
echo '  <strong>Porta:</strong> ' . PORT_EMAIL . ' &nbsp;|&nbsp; ';
echo '  <strong>Usuário:</strong> ' . USER_EMAIL;
echo '</p>';
echo '</div>';

echo '</body></html>';