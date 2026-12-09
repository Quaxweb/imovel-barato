<?php

namespace App\Mailers;

class CadastroClienteMailer {

    public static function sendActivation($nome, $email, $activationUrl) {
        $assunto = TITLE_SHORT . ' - Ative seu cadastro';

        $mensagem = '
            <h3>Cadastro recebido com sucesso!</h3>
            <br>
            <p>Olá, <strong>' . e($nome) . '</strong>.</p>
            <p>Para ativar sua conta, clique no botão abaixo:</p>
            <p style="margin:25px 0;">
                <a href="' . $activationUrl . '" style="background:' . PRIMARY_COLOR . ';color:#fff;padding:12px 20px;text-decoration:none;border-radius:4px;font-weight:bold;display:inline-block;">Ativar cadastro</a>
            </p>
        ';

        return SendMailCliente($email, $assunto, $mensagem, false);
    }
}
