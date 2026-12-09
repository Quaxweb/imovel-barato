<?php

namespace App\Mailers;

class ConstrutoraFinanceiroMailer {
    public static function sendPaymentLink(
        string $nome,
        string $email,
        string $construtoraNome,
        string $referencia,
        string $valor,
        string $vencimento,
        string $linkPagamento
    ): bool {
        $nome = trim($nome);
        if ($nome === '') {
            $nome = 'Cliente';
        }

        $construtoraNome = trim($construtoraNome);
        if ($construtoraNome === '') {
            $construtoraNome = TITLE_SHORT;
        }

        $referencia = trim($referencia);
        if ($referencia === '') {
            $referencia = '-';
        }

        $valor = trim($valor);
        if ($valor === '') {
            $valor = 'R$ 0,00';
        }

        $vencimento = trim($vencimento);
        if ($vencimento === '') {
            $vencimento = '-';
        }

        $linkPagamento = trim($linkPagamento);
        if ($linkPagamento === '') {
            return false;
        }

        $assunto = 'Link de pagamento da fatura - ' . $construtoraNome;

        $mensagem = '
            <h2>Olá, ' . e($nome) . '!</h2>
            <p>Segue o link de pagamento da fatura da construtora <strong>' . e($construtoraNome) . '</strong>.</p>
            <div style="font-size:15px;line-height:1.7;color:#333;">
                <p><strong style="color:' . PRIMARY_COLOR . ';">REFERÊNCIA:</strong><br>' . e($referencia) . '</p>
                <p><strong style="color:' . PRIMARY_COLOR . ';">VALOR:</strong><br>' . e($valor) . '</p>
                <p><strong style="color:' . PRIMARY_COLOR . ';">VENCIMENTO:</strong><br>' . e($vencimento) . '</p>
                <p style="margin:28px 0;">
                    <a href="' . e($linkPagamento) . '" style="background:' . PRIMARY_COLOR . ';color:#fff;padding:14px 22px;text-decoration:none;border-radius:4px;width:100%;box-sizing:border-box;text-align:center;font-size:1.15em;font-weight:bold;display:inline-block;">ACESSAR PAGAMENTO</a>
                </p>
                <p>Se você já efetuou o pagamento, desconsidere esta mensagem.</p>
            </div>
        ';

        return (bool) SendMailCliente($email, $assunto, $mensagem, false);
    }
}
