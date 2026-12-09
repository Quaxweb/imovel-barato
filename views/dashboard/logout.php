<?php

if (!class_exists('LoginUsuario', false)) {
    require_once APP_CLASS . 'Class.loginUsuario.php';
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$token        = trim((string) ($_GET['token'] ?? ''));
$tokenSession = (string) ($_SESSION['csrf_cliente_logout'] ?? '');

$tokenValido = $token !== '' && $tokenSession !== '' && hash_equals($tokenSession, $token);

if ($tokenValido) {
    $clienteLogin = new LoginUsuario();
    $clienteLogin->logout();
    unset($_SESSION['csrf_cliente_logout']);
}

header('Location: ' . route('index'));
exit;

