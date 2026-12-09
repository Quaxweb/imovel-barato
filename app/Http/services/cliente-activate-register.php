<?php

require __DIR__ . '/../../config.php';
require APP_CONTROLLERS . 'CadastroClienteController.php';

use App\Controllers\CadastroClienteController;

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(404);
    exit;
}

$result = CadastroClienteController::activateRegister($_GET['id'] ?? 0, $_GET['code'] ?? '');

header('Location: ' . $result['redirect']);
exit;
