<?php

require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => '0', 'message' => 'Método inválido. Use POST.']);
    exit;
}

$idConta = (int) ($_POST['id_conta'] ?? 0);
$emailDestino = trim((string) ($_POST['email'] ?? ''));

if ($idConta <= 0) {
    echo json_encode(['status' => '0', 'message' => 'Conta Corretor inválida.']);
    exit;
}

if ($emailDestino === '' || !filter_var($emailDestino, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => '0', 'message' => 'E-mail de destino inválido.']);
    exit;
}

global $db, $tables;

$conta = $db->get_row("SELECT id, nome, nome_fantasia, razao_social FROM {$tables['ANUNCIANTE_CONTAS']} WHERE id = '{$idConta}' AND tipo_conta = 'corretor' LIMIT 1");
if (!$conta) {
    echo json_encode(['status' => '0', 'message' => 'Conta Corretor não encontrada.']);
    exit;
}

$nomeConta = trim((string) ($conta->nome_fantasia ?: $conta->razao_social ?: 'Corretor'));
$assunto = 'Teste de envio - ' . TITLE_SHORT;
$mensagem = '<h2 style="color:' . PRIMARY_COLOR . ';">Teste de Envio de E-mail</h2>'
    . '<p>Este é um e-mail de teste enviado pelo painel administrativo do <strong>' . TITLE_SHORT . '</strong>.</p>'
    . '<p><strong>Conta:</strong> ' . e($nomeConta) . ' (ID: ' . $idConta . ')</p>'
    . '<p><strong>Data/Hora:</strong> ' . date('d/m/Y H:i:s') . '</p>'
    . '<p>Se você recebeu este e-mail, o envio está funcionando corretamente.</p>';

$enviado = SendMailCliente($emailDestino, $assunto, $mensagem, false);

echo json_encode([
    'status' => $enviado ? '1' : '0',
    'message' => $enviado
        ? 'E-mail de teste enviado com sucesso para <strong>' . e($emailDestino) . '</strong>.'
        : 'Falha ao enviar o e-mail de teste.',
], JSON_UNESCAPED_UNICODE);
exit;
