<?php

header('Content-Type: application/json; charset=UTF-8');

require __DIR__ . '/../../config.php';
require APP_CONTROLLERS . 'CadastroClienteController.php';

use App\Controllers\CadastroClienteController;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(404);
    echo json_encode(['status' => '0', 'message' => 'Route invalid.']);
    exit;
}

$response = CadastroClienteController::resendActivation($_POST['u'] ?? '');

echo json_encode($response);
