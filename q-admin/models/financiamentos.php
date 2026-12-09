<?php

$__TABLE__ = 'FINANCIAMENTOS';

# HEADERS
$_header['titulo'] = 'Financiamentos - Leads';
$_header['icon']   = 'line-chart';

$WHERE_LIST = '';

# FOR LIST
$count = (int) $db->get_var("SELECT COUNT(id) FROM {$tables[$__TABLE__]} {$WHERE_LIST}");

# SET ID
if (!empty($_POST['id'])) {
    $id = $_POST['id'];
} else {
    $id = $_REQUEST['id'] ?? null;
}

$id = $db->sanitize($id);

# DELETE REG
if ($_REQUEST && isset($_REQUEST['delete'])) {
    $db->query("DELETE FROM {$tables[$__TABLE__]} WHERE id='{$id}'");

    # REDIRECT
    header('Location: ' . HTTP_GESTOR . 'list/' . SELF_PAG . '?del=ok');
    exit;
}

if (!empty($id)) {
    $q = $db->get_row("SELECT * FROM {$tables[$__TABLE__]} WHERE id='{$id}'");
}

if (!empty($_GET['del']) && $_GET['del'] === 'ok') {
    $alertSuccess = true;
    $alertMessage = 'Registro excluido com sucesso!';
}
