<?php

require __DIR__ . '/../../config.php';
require APP_CLASS . 'Class.loginUsuario.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . route('index'));
    exit;
}

$csrfToken   = trim((string) ($_POST['csrf_token'] ?? ''));
$csrfSession = (string) ($_SESSION['csrf_cliente_logout'] ?? '');

if ($csrfToken === '' || $csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
    header('Location: ' . route('index'));
    exit;
}

$clienteLogin = new LoginUsuario();
$clienteLogin->logout();

unset($_SESSION['csrf_cliente_logout']);

header('Location: ' . route('index'));
exit;
