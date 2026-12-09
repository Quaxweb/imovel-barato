<?php

namespace App\Mailers;

class PerfilClienteMailer {

    public static function sendProfileUpdated(string $nome, string $email): bool {
        $assunto  = 'Seus dados foram alterados - ' . TITLE_SHORT;
        $dataHora = date('d/m/Y \à\s H:i');

        $mensagem = '
            <h3>Dados do cadastro alterados</h3>
            <br>
            <p>Olá, <strong>' . e($nome) . '</strong>.</p>
            <p>Informamos que os dados do seu cadastro foram atualizados em <strong>' . $dataHora . '</strong>.</p>
            <br>
            <p><strong>Se você não realizou essa alteração</strong>, recomendamos que troque sua senha imediatamente acessando a opção <em><strong>"Esqueci minha senha"</strong></em> na página de login.</p>
            <br>
            <p>Caso precise de ajuda, entre em contato com nosso suporte.</p>
        ';

        return (bool) SendMailCliente($email, $assunto, $mensagem, false);
    }
}

