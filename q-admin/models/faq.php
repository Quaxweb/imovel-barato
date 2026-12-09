<?php

$__TABLE__ = 'FAQS';

if (!function_exists('getFaqCategoriasOptions')) {
    function getFaqCategoriasOptions($sel = null, $type = null) {
        $options = [
            1 => 'Sobre financiamento',
            2 => 'Sobre investimento',
            3 => 'Sobre Santa Catarina',
        ];

        if ($type === 'option') {
            $html = '';
            foreach ($options as $value => $label) {
                $selected = ((string) $sel === (string) $value) ? ' selected' : '';
                $html .= '<option value="' . e($value) . '"' . $selected . '>' . e($label) . '</option>';
            }
            return $html;
        }

        return $options;
    }
}

if (!function_exists('getFaqCategoriaLabel')) {
    function getFaqCategoriaLabel($categoria) {
        $options = getFaqCategoriasOptions();
        $categoria = (int) $categoria;
        return $options[$categoria] ?? '-';
    }
}

# HEADERS
$_header['titulo'] = 'Faq';
$_header['icon']   = 'question-circle';

# FOR LIST
$WHERE_LIST = '';

if (!empty($_GET['limpar'])) {
    header('Location: ' . pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_BASENAME));
    exit;
}

if (empty($_GET['del']) && empty($_GET['id']) && !empty($_GET)) {
    $filters = [
        'categoria' => ['field' => 'categoria', 'operator' => '='],
    ];

    $WHERE_LIST = buildWhereClause($filters, $_GET);
}

$count = (int) $db->get_var("SELECT COUNT(id) FROM {$tables[$__TABLE__]} WHERE 1=1 {$WHERE_LIST}");

# SET ID
if (!empty($_POST['id'])) {
    $id = $_POST['id'];
} else {
    $id = $_REQUEST['id'] ?? null;
}

$id = $db->sanitize($id);

if ($_POST && isset($_POST['submit'])) {

    require APP_CLASS . 'Class.validacao.php';

    $rules[] = 'required,titulo,Titulo';
    $rules[] = 'required,resposta,Resposta';
    $rules[] = 'required,categoria,Categoria';

    $errors = validateFields($_POST, $rules);

    $array_data = [
        'titulo'     => $_POST['titulo'],
        'resposta'   => $_POST['resposta'],
        'categoria'  => (int) ($_POST['categoria'] ?? 0),
        'status'     => (int) ($_POST['status'] ?? 0),
    ];

    switch ($_POST['action']) {
        case 'adicionar':
            if (empty($errors)) {
                $insert = $db->insert($tables[$__TABLE__], $array_data);

                if ($insert) {
                    $alertSuccess = true;
                    $alertMessage = 'Registro salvo com sucesso!';
                    $id = $db->lastInserId();
                } else {
                    $alertFail      = true;
                    $alertMessage   = 'Nao foi possivel salvar o registro!';
                }
            }
        break;

        case 'alterar':
            if (empty($errors)) {
                $db->update($tables[$__TABLE__], $array_data, ['id' => $id]);
                $alertSuccess = true;
                $alertMessage = 'Registro salvo com sucesso!';
            }
        break;
    }
}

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
