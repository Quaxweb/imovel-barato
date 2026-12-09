<?php

namespace App\Mailers;

class SenhaClienteMailer {

    public static function sendResetPassword(string $nome, string $email, string $resetUrl): bool {
        $assunto = TITLE_SHORT . ' - Redefinição de senha';

        $mensagem = '
            <h3>Solicitação de redefinição de senha</h3>
            <p>Olá, <strong>' . e($nome) . '</strong>.</p>
            <p>Recebemos uma solicitação para redefinir a senha da sua conta.</p>
            <p style="margin:25px 0;">
                <a href="' . $resetUrl . '" style="background:' . PRIMARY_COLOR . ';color:#fff;padding:12px 20px;text-decoration:none;border-radius:4px;font-weight:bold;display:inline-block;">Redefinir senha</a>
            </p>
            <p>Este link expira em algumas horas por segurança.</p>
            <br>
            <p>Se você não solicitou essa alteração, ignore este e-mail.</p>
        ';

        return (bool) SendMailCliente($email, $assunto, $mensagem, false);
    }
}