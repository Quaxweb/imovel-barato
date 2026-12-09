<?php

require __DIR__ . '/../config.php';
require APP_CLASS . 'InputOutputSanitizer.php';

global $db, $tables;

header('Content-Type: application/json; charset=UTF-8');

foreach ($_POST as $key => $value) {
	if (!is_array($value)) {
		$_POST[$key] = Sanitizer::inputSanitizer($value, 'string');
	}
}

$msg_ok    = "Em breve, o anunciante entrará em contato com você. Caso prefira, você também pode tentar outro canal.!";
$msg_erro  = "Ops! Ocorreu um erro. Por favor tente novamente!";
$msg_todos = "Preencha todos os campos!";

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST)) {
	echo json_encode(['status' => '0', 'message' => $msg_todos]);
	exit;
}

$camposObrigatorios = ['nome', 'telefone', 'email', 'id_construtora'];
foreach ($camposObrigatorios as $campo) {
	if (trim((string) ($_POST[$campo] ?? '')) === '') {
		echo json_encode(['status' => '0', 'message' => $msg_todos]);
		exit;
	}
}

if (!telefoneValido($_POST['telefone'] ?? '')) {
	echo json_encode(['status' => '0', 'message' => 'Informe um telefone/WhatsApp válido com DDD.']);
	exit;
}

$idConstrutora   = (int) ($_POST['id_construtora'] ?? 0);
$idContaCorretor = (int) ($_POST['id_conta_corretor'] ?? 0);
$contatoNome     = trim((string) ($_POST['nome'] ?? ''));
$contatoEmail    = trim((string) ($_POST['email'] ?? ''));
$contatoTelefone = trim((string) ($_POST['telefone'] ?? ''));
$contatoMensagem = trim((string) ($_POST['mensagem'] ?? ''));
$contatoOrigem   = trim((string) ($_POST['origem'] ?? ''));
$pageUrl         = trim((string) ($_POST['page_url'] ?? ''));

if ($contatoOrigem === '') {
	$contatoOrigem = $idContaCorretor > 0
		? 'fale-conosco-pagina-corretor'
		: 'fale-conosco-pagina-construtora';
} elseif ($idContaCorretor > 0 && $contatoOrigem === 'fale-conosco-pagina-construtora') {
	$contatoOrigem = 'fale-conosco-pagina-corretor';
}

if ($idConstrutora <= 0 && $idContaCorretor <= 0) {
	echo json_encode(['status' => '0', 'message' => 'Construtora inválida.']);
	exit;
}

if ($idContaCorretor > 0) {
	$qConstrutora = $db->get_row("
		SELECT ac.id, COALESCE(NULLIF(ac.nome_fantasia, ''), ac.nome) AS nome_fantasia, up.email
		FROM {$tables['ANUNCIANTE_CONTAS']} AS ac
		LEFT JOIN {$tables['ANUNCIANTE_CONTAS_USUARIOS']} AS acu
			ON acu.id_conta = ac.id AND acu.status = 1
		LEFT JOIN {$tables['USUARIOS_PORTAL']} AS up ON up.id = acu.id_usuario
		WHERE ac.id = {$idContaCorretor}
		  AND ac.status = 1
		  AND ac.tipo_conta = 'corretor'
		ORDER BY CASE WHEN acu.papel = 'titular' THEN 0 ELSE 1 END
		LIMIT 1
	");
} else {
	$qConstrutora = $db->get_row("SELECT id, nome_fantasia, email, email_propostas FROM {$tables['CONSTRUTORAS']} WHERE id = " . (int) $idConstrutora . " LIMIT 1");
}

if (empty($qConstrutora)) {
	echo json_encode(['status' => '0', 'message' => 'Anunciante não encontrado.']);
	exit;
}

$construtoraNome  = trim((string) ($qConstrutora->nome_fantasia ?? ''));
$construtoraEmail = trim((string) ($qConstrutora->email ?? ''));

// Usa e-mail de propostas se disponível
$emailPropostas = trim((string) ($qConstrutora->email_propostas ?? ''));
if ($idContaCorretor <= 0 && $emailPropostas !== '') {
	$construtoraEmail = $emailPropostas;
}

if ($construtoraEmail === '') {
	echo json_encode(['status' => '0', 'message' => 'O anunciante selecionado não possui e-mail cadastrado.']);
	exit;
}

$arrayInsertLead = [
	'titulo'         => $contatoNome,
	'telefone'       => $contatoTelefone,
	'email'          => $contatoEmail,
	'origem'         => $contatoOrigem,
	'mensagem'       => $contatoMensagem,
	'page_url'       => $pageUrl,
];
if ($idContaCorretor > 0) {
	$arrayInsertLead['id_conta'] = $idContaCorretor;
} else {
	$arrayInsertLead['id_construtora'] = $idConstrutora;
}

$db->hide_errors();
$insertLead = @$db->insert($tables['CONSTRUTORAS_LEADS'], $arrayInsertLead);
$db->show_errors();

if ($insertLead === false) {
	echo json_encode(['status' => '0', 'message' => $msg_erro]);
	exit;
}

$tipoAnunciante = $idContaCorretor > 0 ? 'Corretor' : 'Construtora';
$assunto = 'Fale Conosco (Página do ' . $tipoAnunciante . ')';

$campos = [
	'Nome'         => $contatoNome,
	'E-mail'       => $contatoEmail,
	'Telefone'     => $contatoTelefone,
	$tipoAnunciante => $construtoraNome,
	'Origem'       => $contatoOrigem,
];

if ($contatoMensagem !== '') {
	$campos['Mensagem'] = $contatoMensagem;
}

if ($pageUrl !== '') {
	$campos['Link da página'] = $pageUrl;
}

$mensagemAdm = '<h3>Fale Conosco (Página do ' . $tipoAnunciante . ')</h3><br>';

foreach ($campos as $label => $valor) {
	if (!empty($valor)) {
		if ($label === 'Link da página') {
			$mensagemAdm .= '<strong>'.$label.':</strong> <a href="'.$valor.'">'.$valor.'</a><br>';
		} else {
			$mensagemAdm .= '<strong>'.$label.':</strong> '.$valor.'<br>';
		}
	}
}


$enviadoAdm = SendMailAdm($assunto, $mensagemAdm, $contatoEmail, false, EMAIL_DUVIDAS ?? null);



$msgConstrutora  = '<p>Olá, <strong>' . $construtoraNome . '</strong>!</p>';
$msgConstrutora .= '<p>Você recebeu um novo contato pela sua página no portal.</p>';

$msgConstrutora .= '<h3>Dados do contato</h3>';
$msgConstrutora .= '<strong>Nome:</strong> ' . $contatoNome . '<br>';
$msgConstrutora .= '<strong>E-mail:</strong> ' . $contatoEmail . '<br>';
$msgConstrutora .= '<strong>Telefone:</strong> ' . $contatoTelefone . '<br><br>';

if ($contatoMensagem !== '') {
	$msgConstrutora .= '<strong>Mensagem:</strong> ' . $contatoMensagem . '<br><br>';
}

if ($pageUrl !== '') {
	$msgConstrutora .= '<a href="' . $pageUrl . '" style="background:' . PRIMARY_COLOR . ';color:#fff;padding:8px 20px;text-decoration:none;border-radius:4px; width:100%; box-sizing:border-box; text-align:center; font-size: 1.6em; font-weight:bold;display:inline-block;">Acessar Página</a><br>';
}

$msgConstrutora .= '<p>Responda diretamente para o interessado pelos dados acima.</p>';

$enviadoConstrutora = SendMailCliente($construtoraEmail, $assunto, $msgConstrutora, false, $contatoEmail, $contatoNome);

if ($enviadoAdm && $enviadoConstrutora) {
	echo json_encode(['status' => '1', 'message' => $msg_ok]);
	exit;
}

echo json_encode(['status' => '0', 'message' => $msg_erro]);