<?php 

$__TABLE__ 	 	 = 'CLIENTES';


# HEADERS
$_header['titulo'] 	= 'Clientes';
$_header['icon'] 	= 'user-o';




# CLEAN FILTER
if ($_GET['limpar']) header("Location: ".pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_BASENAME));


# FOR LIST
$WHERE_LIST = "";


# FILTERS
if (!$_GET['del'] && !$_GET['id'] && $_GET != NULL)
{
	// Sanitize inputs and build WHERE clause
	$filters = [
		'nome' 			=> ['field' => 'nome', 'operator' => 'LIKE'],
		'email' 		=> ['field' => 'email', 'operator' => 'LIKE'],
		'status' 		=> ['field' => 'status', 'operator' => '=']
	];

	$WHERE_LIST = buildWhereClause($filters, $_GET);
}


$count = $db->get_var("SELECT COUNT(id) FROM {$tables[$__TABLE__]} WHERE 1=1 {$WHERE_LIST}");






# SET ID
if ($_POST['id']) {
	$id = $_POST['id'];
} else {
	$id = $_REQUEST['id'];
}

$id = $db->sanitize($id);






if ($_POST && isset($_POST['submit']))
{

	# VALIDATION

	require APP_CLASS . "Class.validacao.php";

	// $rules[] = "required,titulo,Título";
	// $rules[] = "required,permalink,Permalink";
	// $rules[] = "required,status,Status";
	// $rules[] = "required,data,Data";

	// $errors = validateFields($_POST, $rules);




	# PREPARE DATA

	$array_data = [
		'status' 		=> $_POST['status'],
	];





	switch($_POST['action'])
	{

		case 'adicionar':

			if (empty($errors))
			{
				$insert = $db->insert($tables[$__TABLE__], $array_data);


				if($insert) {
					$alertSuccess 	= true;
					$alertMessage 	= 'Registro salvo com sucesso!';
					$id 			= $db->lastInserId();
				} else {
					$alertFail 		= true;
					$alertMessage 	= 'Não foi possível salvar o registro!';
				}
			}
			
		break;





		case 'alterar':
			
			if (empty($errors))
			{
				$update = $db->update($tables[$__TABLE__], $array_data, ['id'=>$id]);

				$alertSuccess 	= true;
				$alertMessage 	= 'Registro salvo com sucesso!';
			}

		break;
	}
}




if($id) {
	$q = $db->get_row("SELECT * FROM ".$tables[$__TABLE__]." WHERE id='{$id}'");
}




# DELETE REG
if($_REQUEST && isset($_REQUEST['delete']))
{
	# OBTER E-MAIL DO CLIENTE PARA LIMPEZA DO PORTAL
	$emailCliente = $db->get_var("SELECT email FROM {$tables[$__TABLE__]} WHERE id = '{$id}'");

	if (!empty($emailCliente)) {
		$idUsuario = (int) $db->get_var("SELECT id FROM {$tables['USUARIOS_PORTAL']} WHERE email = '" . $db->escape($emailCliente) . "' LIMIT 1");

		if ($idUsuario > 0) {
			// FK CASCADE: roles, favoritos, alertas, contatados e visitados são deletados automaticamente
			$db->query("DELETE FROM {$tables['USUARIOS_PORTAL']} WHERE id = '{$idUsuario}'");
		}
	}

	$db->query("DELETE FROM {$tables[$__TABLE__]} WHERE id='{$id}'");

	# REDIRECT
	header("Location: ".HTTP_GESTOR."list/".SELF_PAG."?del=ok");
	exit;
}


if($_GET['del']=='ok') {
	$alertSuccess = true;
	$alertMessage = 'Registro excluído com sucesso!';
}