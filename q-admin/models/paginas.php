<?php 

$__TABLE__ 	 	 = 'PAGINAS';
$sqlGeradoHtml  = null;


# HEADERS
$_header['titulo'] 	= 'Páginas';
$_header['icon'] 	= 'file-o';



# FOR LIST
$count = $db->get_var("SELECT COUNT(id) FROM ".$tables[$__TABLE__]);




# SET ID
if ($_POST['id']) {
	$id = $_POST['id'];
} else {
	$id = $_REQUEST['id'];
}

$id = $db->sanitize($id);






if($_POST && isset($_POST['submit']))
{
	$controllerName = null;

	# VALIDATION

	require APP_CLASS . "Class.validacao.php";

	$rules[] = "required,titulo,Título";
	$rules[] = "required,permalink,Permalink";
	$rules[] = "required,alias,Alias";

	$errors = validateFields($_POST, $rules);


	if( $_POST['controller'] ){
		$controllerName = nameController($_POST['controller']);
	}




	# PREPARE DATA

	$array_data = [
		'titulo' 		=> $_POST['titulo'],
		'permalink' 	=> $_POST['permalink'],
		'arquivo' 		=> $_POST['arquivo'],
		'alias' 		=> $_POST['alias'],
		'controller' 	=> $controllerName,
		'description' 	=> $_POST['description'],
		'autor' 		=> $idUser
	];



	switch($_POST['action'])
	{

		case 'adicionar':
		
			if (empty($errors))
			{
				
				$insert = $db->insert($tables[$__TABLE__], $array_data);
				
				//$db->debug();

				if($insert) {
					$alertSuccess = true;
					$alertMessage = 'Registro salvo com sucesso!';
					$id   		  = $db->lastInserId();

					$insertFields = [];
					$insertValues = [];
					foreach ($array_data as $field => $value) {
						$insertFields[] = $field;

						if ($value === null) {
							$insertValues[] = 'NULL';
						} else {
							$insertValues[] = "'" . $db->escape((string) $value) . "'";
						}
					}

					$sqlInsert = "INSERT INTO {$tables[$__TABLE__]} (`" . implode('`, `', $insertFields) . "`) VALUES (" . implode(', ', $insertValues) . ");";
					$sqlGeradoHtml = $sqlInsert;
				} else {
					$alertFail 	  = true;
					$alertMessage = 'Não foi possível salvar o registro!';
				}
			}

		break;

		case 'alterar':
		
			if (empty($errors))
			{
				
				$db->update($tables[$__TABLE__], $array_data, ['id'=>$_POST['id']]);

				$alertSuccess = true;
				$alertMessage = 'Registro salvo com sucesso!';
			}

		break;
	}



	if( $id && $controllerName )
	{
		# CREATE CONTROLLER FILE
		$check = createControllerFile($controllerName);

		if( $check ){

			if( $check == 'file_exists' )
			{
				$alertMessage.= " Já existe um arquivo Controller com esse nome.";
			}else{
				$alertMessage.= " Controller criado com sucesso.";	
			}
			
		}else{
			$alertMessage.= " Erro: Falha na criação do arquivo.";
		}
	}

}




# DELETE REG
if ($_REQUEST && isset($_REQUEST['delete']))
{
	deleteController($id);

	$db->query("DELETE FROM {$tables[$__TABLE__]} WHERE id='{$id}'");

	# REDIRECT
	header("Location: " . HTTP_GESTOR."list/" . SELF_PAG."?del=ok");
	exit;
}


if($id) $q = $db->get_row("SELECT * FROM {$tables[$__TABLE__]} WHERE id='{$id}'");


if($_GET['del']=='ok') {
	$alertSuccess = true;
	$alertMessage = 'Registro excluído com sucesso!';
}