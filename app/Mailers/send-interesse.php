<?php

require __DIR__ . '/../config.php';
require APP_CLASS . 'InputOutputSanitizer.php';
require APP_CLASS . 'Class.loginUsuario.php';

global $db, $tables;

header('Content-Type: application/json; charset=UTF-8');

function respondJson(int $statusCode, array $payload): void {
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

foreach ($_POST as $key => $value) {
    if (!is_array($value)) {
        $_POST[$key] = Sanitizer::inputSanitizer($value, 'string');
    }
}

$title_msg = 'Mensagem enviada!';
$msg_ok    = 'Em breve, o anunciante entrará em contato com você. Caso prefira, você também pode tentar outro canal.';
$msg_erro  = 'Ops! Ocorreu um erro. Por favor tente novamente!';
$msg_todos = 'Preencha todos os campos!';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST)) {
    respondJson(200, ['status' => '0', 'message' => $msg_todos]);
}


# Validação dos campos obrigatórios

$camposObrigatorios = ['nome', 'telefone', 'email', 'imovel', 'id_imovel'];
foreach ($camposObrigatorios as $campo) {
    if (trim((string) ($_POST[$campo] ?? '')) === '') {
        respondJson(200, ['status' => '0', 'message' => $msg_todos]);
    }
}

if (!telefoneValido($_POST['telefone'] ?? '')) {
    respondJson(200, ['status' => '0', 'message' => 'Informe um telefone/WhatsApp válido com DDD.']);
}

$idImovel         = (int) ($_POST['id_imovel'] ?? 0);
$contatoNome      = trim((string) ($_POST['nome'] ?? ''));
$contatoEmail     = trim((string) ($_POST['email'] ?? ''));
$contatoTelefone  = trim((string) ($_POST['telefone'] ?? ''));
$contatoMensagem  = trim((string) ($_POST['mensagem'] ?? ''));
$contatoImovel    = trim((string) ($_POST['imovel'] ?? ''));
$contatoOrigem    = trim((string) ($_POST['origem'] ?? 'mensagem'));
$pageUrl          = trim((string) ($_POST['page_url'] ?? ''));

$anuncianteEmail = '';
$anuncianteNome  = '';
$idConstrutora   = 0;
$idConta         = 0;
$idConstrutoraCorretor = 0;
$idUsuario       = 0;
$anuncioTitulo   = $contatoImovel;
$anuncioPreco    = null;

if ($idImovel > 0) {
    $anuncianteRow = $db->get_row("
        SELECT
            c.id AS id_construtora,
            cco.id AS id_construtora_corretor,
            cco.id_conta AS id_conta,
            CASE WHEN cco.id IS NOT NULL THEN up.email ELSE c.email END AS email,
            CASE WHEN cco.id IS NOT NULL THEN up.email ELSE c.email_propostas END AS email_propostas,
            CASE WHEN cco.id IS NOT NULL THEN COALESCE(NULLIF(ac.nome_fantasia, ''), up.nome, cco.nome) ELSE c.nome_fantasia END AS anunciante_nome,
            i.titulo AS anuncio_titulo,
            i.preco AS anuncio_preco
		FROM {$tables['IMOVEIS']} AS i
		LEFT JOIN {$tables['EMPREENDIMENTOS']} AS e ON e.id = i.id_empreendimento
		LEFT JOIN {$tables['CONSTRUTORAS']} AS c ON c.id = e.id_construtora
        LEFT JOIN {$tables['CORRETORES_CONSTRUTORAS']} AS cco ON cco.id = e.id_construtora_corretor AND cco.status = 1
        LEFT JOIN {$tables['ANUNCIANTE_CONTAS']} AS ac ON ac.id = cco.id_conta
        LEFT JOIN {$tables['ANUNCIANTE_CONTAS_USUARIOS']} AS acu ON acu.id_conta = cco.id_conta AND acu.status = 1
        LEFT JOIN {$tables['USUARIOS_PORTAL']} AS up ON up.id = acu.id_usuario
		WHERE i.id = {$idImovel}
		LIMIT 1");

    if ($anuncianteRow) {
        $idConstrutora   = (int) ($anuncianteRow->id_construtora ?? 0);
        $idConta         = (int) ($anuncianteRow->id_conta ?? 0);
        $idConstrutoraCorretor = (int) ($anuncianteRow->id_construtora_corretor ?? 0);
        $anuncianteEmail = trim((string) ($anuncianteRow->email ?? ''));
        $anuncianteNome  = trim((string) ($anuncianteRow->anunciante_nome ?? ''));
        $anuncioTitulo   = trim((string) ($anuncianteRow->anuncio_titulo ?? $anuncioTitulo));
        $anuncioPreco    = $anuncianteRow->anuncio_preco ?? null;

        // Usa e-mail de propostas se disponível
        $emailPropostas = trim((string) ($anuncianteRow->email_propostas ?? ''));
        if ($emailPropostas !== '') {
            $anuncianteEmail = $emailPropostas;
        }
    }
}

if ($idImovel > 0 && !empty($tables['USUARIOS_PORTAL_CONTATADOS'])) {
    $clienteLogin = new LoginUsuario();

    if ($clienteLogin->usuarioLogado()) {
        $idUsuario = (int) ($_SESSION[$clienteLogin->prefixoChaves . 'id'] ?? 0);
    }

    if ($idUsuario > 0) {
        $arrayInsert = [
            'id_usuario' => $idUsuario,
            'id_imovel'  => $idImovel,
            'nome'       => $contatoNome,
            'email'      => $contatoEmail,
            'telefone'   => $contatoTelefone,
            'mensagem'   => $contatoMensagem,
            'origem'     => $contatoOrigem,
        ];

        $db->hide_errors();
        $insertContato = @$db->insert($tables['USUARIOS_PORTAL_CONTATADOS'], $arrayInsert);
        $db->show_errors();

        if ($insertContato === false) {
            respondJson(200, ['status' => '0', 'message' => 'Erro ao salvar contato. Por favor, tente novamente.']);
        }
    }
}

if (($idConstrutora > 0 || $idConta > 0) && !empty($tables['CONSTRUTORAS_LEADS'])) {
    $arrayInsertLead = [
        'id_imovel'      => $idImovel,
        'titulo'         => $contatoNome,
        'telefone'       => $contatoTelefone,
        'email'          => $contatoEmail,
        'anuncio'        => $anuncioTitulo,
        'preco'          => $anuncioPreco !== null && $anuncioPreco !== '' ? (float) $anuncioPreco : null,
        'mensagem'       => $contatoMensagem,
        'origem'         => $contatoOrigem !== 'mensagem' ? $contatoOrigem : 'form-interesse-imovel',
        'page_url'       => $pageUrl,
    ];

    if ($idConstrutora > 0) {
        $arrayInsertLead['id_construtora'] = $idConstrutora;
    }

    if ($idConta > 0) {
        $arrayInsertLead['id_conta'] = $idConta;
    }

    if ($idConstrutoraCorretor > 0) {
        $arrayInsertLead['id_construtora_corretor'] = $idConstrutoraCorretor;
    }

    $db->hide_errors();
    $insertLead = @$db->insert($tables['CONSTRUTORAS_LEADS'], $arrayInsertLead);
    $db->show_errors();

    if ($insertLead === false) {
        respondJson(200, ['status' => '0', 'message' => 'Erro ao salvar lead. Por favor, tente novamente.']);
    }
}

$assunto = 'LEAD - Mensagem - Ref: ' . $idImovel . ' - ' . $contatoNome;

if ($contatoOrigem === 'whatsapp') {
    $title_msg = 'Conversa iniciada no WhatsApp!';
    $msg_ok    = ' ';
    $assunto   = 'LEAD - WhatsApp - Ref: ' . $idImovel . ' - ' . $contatoNome;
}

$campos = [
    'Nome'      => $contatoNome,
    'E-mail'    => $contatoEmail,
    'Telefone'  => $contatoTelefone,
    'Imóvel'    => $contatoImovel . ' - Ref.: ' . $idImovel,
    'Origem'    => $contatoOrigem !== 'mensagem' ? 'WhatsApp' : 'Formulário de Interesse no Imóvel',
];

if ($contatoMensagem !== '') {
    $campos['Mensagem'] = $contatoMensagem;
}

if ($pageUrl !== '') {
    $campos['Link da página'] = $pageUrl;
}

$mensagemAdm = '<h3>Você recebeu mais um lead</h3><br>';

foreach ($campos as $label => $valor) {
    if (!empty($valor)) {
        if ($label === 'Link da página') {
            $mensagemAdm .= '<strong>'.$label.':</strong> <a href="'.$valor.'">'.$valor.'</a><br>';
        } else {
            $mensagemAdm .= '<strong>'.$label.':</strong> '.$valor.'<br>';
        }
    }
}

$enviado = SendMailAdm($assunto, $mensagemAdm, $contatoEmail, false, EMAIL_TENHO_INTERESSE ?? null);



if (!empty($anuncianteEmail)) {
    $saudacao = !empty($anuncianteNome) ? 'Olá, <strong>' . $anuncianteNome . '</strong>!' : 'Olá!';

    $msgAnunciante  = '<h3>' . $saudacao . '</h3>';
    $msgAnunciante .= '<p>Você tem um novo interessado no seu anúncio <strong>' . $contatoImovel . ' - Ref: ' . $idImovel . '</strong>.</p>';
    $msgAnunciante .= '<p>Entre em contato o quanto antes para aumentar suas chances de fechar negócio:</p>';
    // $msgAnunciante .= '<br>';
    $msgAnunciante .= '<h3>Dados do contato</h3>';
    $msgAnunciante .= '<strong>Nome:</strong> ' . $contatoNome . '<br>';
    $msgAnunciante .= '<strong>E-mail:</strong> ' . $contatoEmail . '<br>';
    $msgAnunciante .= '<strong>Telefone:</strong> ' . $contatoTelefone . '<br>';

    if ($contatoMensagem !== '') {
        $msgAnunciante .= '<strong>Mensagem:</strong> ' . $contatoMensagem . '<br>';
    }

    if ($pageUrl !== '') {
        $msgAnunciante .= '<br><a href="' . $pageUrl . '" style="background:' . PRIMARY_COLOR . ';color:#fff;padding: 8px 20px;text-decoration:none;border-radius:4px; width:100%; box-sizing:border-box; text-align:center; font-size: 1.6em; font-weight:bold;display:inline-block;">Acessar Anúncio</a><br>';
    }

    $msgAnunciante .= '<br><p>Responda diretamente pelo e-mail ou telefone do interessado. Boa sorte!</p>';

    SendMailCliente($anuncianteEmail, $assunto, $msgAnunciante, false, $contatoEmail, $contatoNome);
}


if ($enviado) {
    respondJson(200, ['status' => '1', 'title' => $title_msg, 'message' => $msg_ok]);
}

respondJson(200, ['status' => '0', 'message' => $msg_erro]);