<?php

namespace App\Mailers;

class ConstrutoraMailer {

    public static function sendWelcomePassword(string $nome, string $email, string $resetUrl): bool {
        $assunto = 'Bem-vindo(a)! Crie sua senha - ' . TITLE_SHORT;

        $mensagem = '
            <h2><span style="color:' . PRIMARY_COLOR . ';">'.$nome.'</span>, você fez a escolha certa!</h2>
            <h3>Bem-vindo(a) à melhor plataforma de anúncios de imóveis na planta!</h3>
            <p>Você acaba de dar um grande passo para o seu negócio.</p>
        
            <p>Muito obrigado por escolher o <strong>' . TITLE_SHORT . '</strong> e iniciar essa jornada conosco. Esperamos que você tenha ótimos resultados.</p>
            
            <p><strong>Pronto para o seu primeiro acesso?</strong></p>
            <p>É só clicar no botão abaixo e criar sua senha.</p>
            <p style="margin:25px 0;">
                <a href="' . e($resetUrl) . '" style="background:' . PRIMARY_COLOR . ';color:#fff;padding:12px 20px;text-decoration:none;border-radius:4px; width:100%; box-sizing:border-box; text-align:center; font-size: 1.6em; font-weight:bold;display:inline-block;">CRIAR MINHA SENHA</a>
            </p>
            <p>Sucesso e boas vendas!</p>

            <p>Se seu link estiver <strong>"EXPIRADO"</strong>, siga as instruções abaixo:</p>
            <ol style="padding-left:20px;line-height:1.6;">
                <li>Acesse <a href="' . HTTP . '/entrar">' . HTTP . '/entrar</a></li>
                <li>Em seguida, clique em <strong>"Esqueci a minha senha"</strong> e insira seu e-mail de cadastro, depois clique em <strong>"Enviar"</strong>.</li>
                <li>Você receberá um e-mail com um link para definir sua senha de acesso. Recomendamos usar um bloco de notas para anotar a senha na hora de acessar.</li>
                <li>Entre novamente em <strong>diretonaplanta.com.br/entrar</strong> e, em seguida, insira seu e-mail e a senha escolhida.</li>
            </ol>
            <p>Fique atento: o código para a criação da nova senha é temporário e dura apenas <strong>5 minutos</strong>. Se não houver definição da senha dentro do prazo estabelecido, será necessário refazer os passos e criar um novo link.</p>
        ';

        return (bool) SendMailCliente($email, $assunto, $mensagem, false);
    }

    public static function sendContractAcceptanceLink(
        string $nome,
        string $email,
        string $numeroContrato,
        array $planoInfo,
        string $aceiteUrl,
        string $diaVencimento,
        string $proximaData
    ): bool {
        $numeroContrato = trim($numeroContrato);
        if ($numeroContrato === '') {
            $numeroContrato = '-';
        }

        $nome = trim($nome);
        if ($nome === '') {
            $nome = 'Cliente';
        }

        $diaVencimento = trim($diaVencimento);
        if ($diaVencimento === '') {
            $diaVencimento = '-';
        }

        $proximaData = trim($proximaData);
        if ($proximaData === '') {
            $proximaData = '-';
        }

        $planoContratado = trim((string) ($planoInfo['plano_contratado'] ?? ''));
        if ($planoContratado === '') {
            $planoContratado = '-';
        }

        $condicaoComercial = trim((string) ($planoInfo['condicao_comercial'] ?? ''));
        $periodoPromocional = trim((string) ($planoInfo['periodo_gratuito'] ?? ''));
        $semPrazoPromocional = !empty($planoInfo['is_promocional']) && $periodoPromocional === '';
        $empreendimentos = trim((string) ($planoInfo['empreendimentos_cadastrados'] ?? ''));
        if ($empreendimentos === '') {
            $empreendimentos = '0';
        }

        $destaques = trim((string) ($planoInfo['destaques_contratados'] ?? ''));
        if ($destaques === '' || $destaques === '-') {
            $destaques = '0';
        }

        $destaquesBonificados = max(0, (int) ($planoInfo['destaques_bonificados'] ?? 0));
        $empreendimentosAdicionais = max(0, (int) ($planoInfo['empreendimentos_adicionais'] ?? 0));

        $valorPlano = trim((string) ($planoInfo['valor_plano'] ?? ''));
        if ($valorPlano === '') {
            $valorPlano = '0,00';
        }

        $valorTotalDestaques = trim((string) ($planoInfo['valor_total_destaques'] ?? '0,00'));
        if ($valorTotalDestaques === '') {
            $valorTotalDestaques = '0,00';
        }

        $valorTotalEmpreendimentosAdicionais = trim((string) ($planoInfo['valor_total_empreendimentos_adicionais'] ?? '0,00'));
        if ($valorTotalEmpreendimentosAdicionais === '') {
            $valorTotalEmpreendimentosAdicionais = '0,00';
        }

        $valorMensal = trim((string) ($planoInfo['valor_mensal_texto'] ?? ''));
        if ($valorMensal === '') {
            $valorMensalBase = trim((string) ($planoInfo['valor_mensal'] ?? ''));
            $valorMensal = $valorMensalBase !== '' ? 'R$ ' . $valorMensalBase : '';
        }
        if ($valorMensal === '') {
            $valorMensal = 'R$ 0,00';
        }

        $destaquesTexto = $destaques;
        // if ($destaquesBonificados > 0) {
        //     $destaquesTexto .= ' (' . $destaquesBonificados . ' bonificadas)';
        // }

        $assunto = 'Seu contrato está pronto! Nº ' . $numeroContrato . ' - ' . TITLE_SHORT;
        $blocoVencimento = $semPrazoPromocional
            ? ''
            : '<p><strong>VENCIMENTO:</strong><br>Todo dia ' . e($diaVencimento) . ' do mês (Seu primeiro pagamento será ' . e($proximaData) . ').</p>';

        $mensagem = '
            <h2>Seu contrato está pronto!</h2>
            <h3>Revise os dados antes de prosseguir:</h3>

            <div style="font-size:15px;line-height:1.7;color:#333;">
                <p><strong style="color:' . PRIMARY_COLOR . ';">PLANO CONTRATADO:</strong><br>' . e($planoContratado) . '</p>
                ' . ($condicaoComercial !== '' ? '<p style="margin-top:4px;"><strong style="color:' . PRIMARY_COLOR . ';">' . e($condicaoComercial) . '</strong></p>' : '') . '

                <p><strong style="color:' . PRIMARY_COLOR . ';">DETALHES DO PLANO:</strong><br>
                Valor do plano: R$ ' . e($valorPlano) . ' <br>
                ' . e($empreendimentos) . ' empreendimentos cadastrados <br>
                ' . ($empreendimentosAdicionais > 0 ? e((string) $empreendimentosAdicionais) . ' empreendimentos adicionais - R$ ' . e($valorTotalEmpreendimentosAdicionais) . ' <br>' : '') . '
                ' . e($destaquesTexto) . ' Plantas destaques contratadas - R$ ' . e($valorTotalDestaques) . ' <br>
                ' . ($destaquesBonificados > 0 ? e((string) $destaquesBonificados) . ' Plantas destaques bonificadas <br>' : '') . '
                </p>

                <p><strong style="color:' . PRIMARY_COLOR . ';">INVESTIMENTO MENSAL:</strong><br>' . e($valorMensal) . '</p>

                    ' . $blocoVencimento . '

                <p><strong style="color:' . PRIMARY_COLOR . ';">CANCELAMENTO:</strong><br>O cancelamento não ocorre automaticamente. Para cancelar, é necessário solicitar cancelamento para o e-mail <a href="mailto:cancelamento@diretonaplanta.com.br">cancelamento@diretonaplanta.com.br</a>.</p>

                <p style="margin:28px 0;">
                    <a href="' . e($aceiteUrl) . '" style="background:' . PRIMARY_COLOR . ';color:#fff;padding:14px 22px;text-decoration:none;border-radius:4px;width:100%;box-sizing:border-box;text-align:center;font-size:1.25em;font-weight:bold;display:inline-block;">ACEITAR CONTRATO</a>
                </p>
            </div>
        ';

        return (bool) SendMailCliente($email, $assunto, $mensagem, false);
    }

    public static function sendMonthlyInvoicePaymentLink(
        string $email,
        string $empresa,
        string $vencimento,
        string $periodoInicio,
        string $periodoFim,
        string $identificador,
        string $linkPagamento
    ): bool {
        $email = trim($email);
        if ($email === '') {
            return false;
        }
        $empresa = trim($empresa);
        if ($empresa === '') {
            $empresa = TITLE_SHORT;
        }

        $vencimento = trim($vencimento);
        if ($vencimento === '') {
            $vencimento = '-';
        }

        $periodoInicio = trim($periodoInicio);
        if ($periodoInicio === '') {
            $periodoInicio = '-';
        }

        $periodoFim = trim($periodoFim);
        if ($periodoFim === '') {
            $periodoFim = '-';
        }

        $identificador = trim($identificador);
        if ($identificador === '') {
            $identificador = '-';
        }

        $linkPagamento = trim($linkPagamento);
        if ($linkPagamento === '') {
            return false;
        }

        $assunto = 'Sua mensalidade está disponível';

        $mensagem = '
            <h2>Sua mensalidade está disponível</h2>

            <div style="font-size:15px;line-height:1.7;color:#333;">
                <p><strong>Empresa:</strong> ' . e($empresa) . '</p>
                <p><strong>Vencimento:</strong> ' . e($vencimento) . '</p>
                <p><strong>Período de exibição:</strong> ' . e($periodoInicio) . ' até ' . e($periodoFim) . '</p>
                <p><strong>ID da Fatura:</strong> ' . e($identificador) . '</p>

                <p><strong>Formas de pagamento</strong><br>Pix e Boleto</p>

                <p style="margin:28px 0;">
                    <a href="' . e($linkPagamento) . '" style="background:' . PRIMARY_COLOR . ';color:#fff;padding:14px 22px;text-decoration:none;border-radius:4px;width:100%;box-sizing:border-box;text-align:center;font-size:1.15em;font-weight:bold;display:inline-block;">EFETUAR PAGAMENTO</a>
                </p>

                <p><strong>Obs 1:</strong> Em caso de erro no pagamento via boleto, aguarde alguns minutos e tente novamente.</p>
                <p><strong>Obs 2:</strong> Se você já pagou, desconsidere este email.</p>
            </div>
        ';

        return (bool) SendMailCliente($email, $assunto, $mensagem, false);
    }

    public static function sendMonthlyInvoiceDueReminder(
        string $email,
        string $empresa,
        string $vencimento,
        string $identificador,
        string $linkPagamento = ''
    ): bool {
        $email = trim($email);
        if ($email === '') {
            return false;
        }

        $empresa = trim($empresa);
        if ($empresa === '') {
            $empresa = TITLE_SHORT;
        }

        $vencimento = trim($vencimento);
        if ($vencimento === '') {
            $vencimento = '-';
        }

        $identificador = trim($identificador);
        if ($identificador === '') {
            $identificador = '-';
        }

        $linkPagamento = trim($linkPagamento);

        $assunto = 'Fatura vencida - Regularize seu pagamento';

        $linkHtml = '';
        if ($linkPagamento !== '') {
            $linkHtml = '
                <p style="margin:18px 0 6px 0;">Clique no link para visualizar a fatura:</p>
                <p style="margin:0 0 18px 0;word-break:break-all;">
                    <a href="' . e($linkPagamento) . '" style="color:' . PRIMARY_COLOR . ';">' . e($linkPagamento) . '</a>
                </p>';
        }

        $mensagem = '
            <h2>Fatura vencida</h2>

            <div style="font-size:15px;line-height:1.7;color:#333;">
                <p>Olá <strong>' . e($empresa) . '</strong>,</p>
                <p>Identificamos que sua fatura está vencida. Pedimos que regularize o pagamento o quanto antes.</p>
                <p><strong>Vencimento:</strong> ' . e($vencimento) . '</p>
                <p><strong>ID da Fatura:</strong> ' . e($identificador) . '</p>

                <p><strong>Formas de pagamento</strong><br>Pix e Boleto</p>

                ' . $linkHtml . '

                <br><p><strong>Observação:</strong> Se você já realizou o pagamento, desconsidere este email.</p>
            </div>
        ';

        return (bool) SendMailCliente($email, $assunto, $mensagem, false);
    }

    public static function sendMonthlyInvoicePaid(
        string $email,
        string $vencimento,
        string $dataPagamento,
        string $valorPago,
        string $periodoInicio,
        string $periodoFim,
        string $identificador,
        string $linkPagamento
    ): bool {
        $email = trim($email);
        if ($email === '') {
            return false;
        }

        $vencimento = trim($vencimento);
        if ($vencimento === '') {
            $vencimento = '-';
        }

        $dataPagamento = trim($dataPagamento);
        if ($dataPagamento === '') {
            $dataPagamento = '-';
        }

        $valorPago = trim($valorPago);
        if ($valorPago === '') {
            $valorPago = 'R$ 0,00';
        }

        $periodoInicio = trim($periodoInicio);
        if ($periodoInicio === '') {
            $periodoInicio = '-';
        }

        $periodoFim = trim($periodoFim);
        if ($periodoFim === '') {
            $periodoFim = '-';
        }

        $identificador = trim($identificador);
        if ($identificador === '') {
            $identificador = '-';
        }

        $linkPagamento = trim($linkPagamento);
        if ($linkPagamento === '') {
            return false;
        }

        $assunto = 'Pagamento recebido';

        $mensagem = '
            <h2>Seu pagamento foi recebido!</h2>

            <div style="font-size:15px;line-height:1.7;color:#333;">
                <p><strong>Vencimento:</strong> ' . e($vencimento) . '</p>
                <p><strong>Data de pagamento:</strong> ' . e($dataPagamento) . '</p>
                <p><strong>Valor pago:</strong> ' . e($valorPago) . '</p>
                <p><strong>Exibição relativa ao período:</strong> ' . e($periodoInicio) . ' até ' . e($periodoFim) . '</p>
                <p><strong>ID da Fatura:</strong> ' . e($identificador) . '</p>

                <p style="margin:28px 0;">
                    <a href="' . e($linkPagamento) . '" style="background:' . PRIMARY_COLOR . ';color:#fff;padding:14px 22px;text-decoration:none;border-radius:4px;width:100%;box-sizing:border-box;text-align:center;font-size:1.15em;font-weight:bold;display:inline-block;">VER NOTA FISCAL</a>
                </p>
            </div>
        ';

        return (bool) SendMailCliente($email, $assunto, $mensagem, false);
    }
}