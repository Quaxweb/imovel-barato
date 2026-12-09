<?php

$__TABLE__ = 'CORRETORES_CONSTRUTORAS';

$_header['titulo'] = 'Construtoras de Corretores';
$_header['icon'] = 'building-o';

$id = !empty($_POST['id']) ? $_POST['id'] : ($_REQUEST['id'] ?? 0);
$id = (int) $db->sanitize($id);
$idConta = (int) $db->sanitize($_POST['id_conta'] ?? ($_REQUEST['id_conta'] ?? 0));

$q = $id > 0
    ? $db->get_row("SELECT * FROM {$tables[$__TABLE__]} WHERE id = '{$id}' LIMIT 1")
    : null;

if ($q && $idConta <= 0) {
    $idConta = (int) ($q->id_conta ?? 0);
}

if ($_POST && isset($_POST['submit'])) {
    $nome = trim(strip_tags((string) ($_POST['nome'] ?? '')));
    $descricao = trim(strip_tags((string) ($_POST['descricao'] ?? '')));
    $permalinkBase = trim((string) clean_string($nome));
    $errors = [];

    if ($idConta <= 0) {
        $errors[] = 'Conta do corretor não informada.';
    }
    if ($nome === '') {
        $errors[] = 'Nome da construtora é obrigatório.';
    }
    if ($permalinkBase === '') {
        $errors[] = 'Não foi possível gerar o permalink a partir do nome informado.';
    }
    if (mb_strlen($nome) > 160) {
        $errors[] = 'Nome deve ter no máximo 160 caracteres.';
    }
    if (mb_strlen($descricao) > 5000) {
        $errors[] = 'Descrição deve ter no máximo 5000 caracteres.';
    }

    $permalink = mb_substr($permalinkBase, 0, 180);
    $sufixo = 2;
    $condicaoEdicao = $id > 0 ? " AND id <> '{$id}'" : '';

    while (
        empty($errors)
        && (
            (int) $db->get_var("SELECT COUNT(*) FROM {$tables['CONSTRUTORAS']} WHERE permalink = '" . $db->escape($permalink) . "'") > 0
            || (int) $db->get_var("SELECT COUNT(*) FROM {$tables[$__TABLE__]} WHERE permalink = '" . $db->escape($permalink) . "'{$condicaoEdicao}") > 0
        )
    ) {
        $sufixoTexto = '-' . $sufixo;
        $tamanhoBase = max(1, 180 - mb_strlen($sufixoTexto));
        $permalink = mb_substr($permalinkBase, 0, $tamanhoBase) . $sufixoTexto;
        $sufixo++;
    }

    if (empty($errors)) {
        $dados = [
            'nome' => $nome,
            'permalink' => $permalink,
            'descricao' => $descricao,
            'status' => (int) ($_POST['status'] ?? 0),
        ];

        if ($id > 0) {
            $salvo = $db->update($tables[$__TABLE__], $dados, ['id' => $id]);
        } else {
            $salvo = $db->insert($tables[$__TABLE__], array_merge([
                'id_conta' => $idConta,
                'status' => 1,
            ], $dados));
            if ($salvo) {
                $id = (int) $db->lastInsertId();
            }
        }

        if ($salvo === false) {
            $alertFail = true;
            $alertMessage = 'Não foi possível salvar a construtora.';
        } else {
            upload_save_img_basic('logotipo', 'logo-corretor-construtora-' . $id, 400, 400, 'fit', 90, $id, $__TABLE__);
            $_GET['del_img'] = 0;
            $alertSuccess = true;
            $alertMessage = 'Construtora salva com sucesso.';
        }
    } else {
        $alertFail = true;
        $alertMessage = implode('<br>', $errors);
    }
}

if ($id > 0 && !empty($_GET['del_img']) && ($_GET['field'] ?? '') === 'logotipo') {
    deleteImg($id, $__TABLE__, 'logotipo');
    $db->update($tables[$__TABLE__], ['logotipo' => null], ['id' => $id]);
    $alertSuccess = true;
    $alertMessage = 'Imagem excluída com sucesso.';
}

if ($id > 0) {
    $q = $db->get_row("SELECT * FROM {$tables[$__TABLE__]} WHERE id = '{$id}' LIMIT 1");
    if ($q) {
        $idConta = (int) ($q->id_conta ?? $idConta);
    }
}

$permalinkAtual = $q->permalink ?? ($permalink ?? clean_string($_POST['nome'] ?? ''));
