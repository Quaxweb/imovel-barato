<?php

$__TABLE__ = 'CONTRATOS';


# HEADERS
$_header['titulo'] 	= 'Contrato Modelo';
$_header['icon'] 	= 'file-text-o';


# CLEAN FILTER
if (!empty($_GET['limpar'])) {
	header("Location: " . pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_BASENAME));
	exit;
}


# FOR LIST
$count = $db->get_var("SELECT COUNT(id) FROM {$tables[$__TABLE__]}");


# SET ID
if (!empty($_POST['id'])) {
	$id = $_POST['id'];
} else {
	$id = $_REQUEST['id'] ?? null;
}

$id = $db->sanitize($id);


if ($_POST && isset($_POST['submit'])) {
	# VALIDATION
	require APP_CLASS . "Class.validacao.php";

	$rules[] = "required,titulo,Título";
	$rules[] = "required,conteudo,Conteúdo";

	$errors = validateFields($_POST, $rules);

	# PREPARE DATA
	$array_data = [
		'titulo'   => trim((string) ($_POST['titulo'] ?? '')),
		'conteudo' => (string) ($_POST['conteudo'] ?? ''),
		'status'   => (int) ($_POST['status'] ?? 0),
	];

	switch ($_POST['action']) {
		case 'adicionar':
			if (empty($errors)) {
				$insert = $db->insert($tables[$__TABLE__], $array_data);

				if ($insert) {
					$idNovo = (int) $db->lastInserId();

					if ((int) $array_data['status'] === 1) {
						$db->query("UPDATE {$tables[$__TABLE__]} SET status = 0 WHERE id <> '{$idNovo}' AND status = 1");
					}

					$alertSuccess = true;
					$alertMessage = 'Registro salvo com sucesso!';
					$id = $idNovo;
				} else {
					$alertFail = true;
					$alertMessage = 'Não foi possível salvar o registro!';
				}
			}
		break;

		case 'alterar':
			if (empty($errors)) {
				$insert = $db->insert($tables[$__TABLE__], $array_data);

				if ($insert) {
					$idNovo = (int) $db->lastInserId();

					if ((int) $array_data['status'] === 1) {
						$db->query("UPDATE {$tables[$__TABLE__]} SET status = 0 WHERE id <> '{$idNovo}' AND status = 1");
					}

					$alertSuccess = true;
					$alertMessage = 'Nova versão salva com sucesso!';
					$id = $idNovo;
				} else {
					$alertFail = true;
					$alertMessage = 'Não foi possível salvar a nova versão!';
				}
			}
		break;
	}
}


# DELETE REG
if (!empty($_REQUEST) && isset($_REQUEST['delete'])) {
	$arquivado = false;
	$statusAtual = 0;

	if ($id) {
		$qVersaoAtual = $db->get_row("SELECT id, status FROM {$tables[$__TABLE__]} WHERE id = '{$id}' LIMIT 1");
		$statusAtual = (int) ($qVersaoAtual->status ?? 0);

		if ($statusAtual === 1) {
			$qOutraVersao = $db->get_row("SELECT id FROM {$tables[$__TABLE__]} WHERE id <> '{$id}' ORDER BY id DESC LIMIT 1");

			if ($qOutraVersao) {
				$arquivado = $db->update($tables[$__TABLE__], ['status' => 0], ['id' => $id]);
				if ($arquivado !== false) {
					$db->update($tables[$__TABLE__], ['status' => 1], ['id' => (int) $qOutraVersao->id]);
				}
			} else {
				$arquivado = false;
			}
		} else {
			$arquivado = $db->update($tables[$__TABLE__], ['status' => 0], ['id' => $id]);
		}
	}

	if ($arquivado !== false) {
		$alertSuccess = true;
		$alertMessage = 'Versão arquivada com sucesso!';
	} else {
		$alertFail = true;
		$alertMessage = $statusAtual === 1 ? 'Não foi possível arquivar a única versão ativa.' : 'Não foi possível arquivar a versão!';
	}
}


if ($id) {
	$q = $db->get_row("SELECT * FROM {$tables[$__TABLE__]} WHERE id='{$id}'");
}


if (!empty($_GET['del']) && $_GET['del'] == 'ok') {
	$alertSuccess = true;
	$alertMessage = 'Registro excluído com sucesso!';
}