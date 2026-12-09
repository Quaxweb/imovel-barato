<?php 

$__TABLE__ 	 	 = 'GALERIAS';
$__TABLE__IMG    = 'GALERIAS_IMG';


# HEADERS
$_header['titulo'] 	= 'Galerias';
$_header['icon'] 	= 'picture-o';



# FOR LIST
$count = $db->get_var("SELECT COUNT(id) FROM ".$tables[$__TABLE__]);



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

	$rules[] = "required,titulo_pt,Título";
	$rules[] = "required,status,Status";

	$errors = validateFields($_POST, $rules);

	# PREPARE DATA

	$array_data = [
		'status' 		=> $_POST['status'],
		'estado'		=> $_POST['estado'],
        'cidade' 		=> $_POST['cidade'],
	];


	$translatableFields = [
		'titulo', 
		'descricao', 
	];

	# ADD FIELDS WITH LANG
	addTranslatableFields($array_data, $translatableFields, $_POST);

	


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
	# IMAGENS DA GALERIA
	$query = $db->get_results("SELECT id, arquivo FROM ".$tables[$__TABLE__IMG]." WHERE id_galeria={$id}");
	
	# DELETANDO ARQUIVO
	foreach ($query AS $rs)
	{
		@unlink(ROOT_UPLOADS_IMG.'lg-'.$rs->arquivo);
		@unlink(ROOT_UPLOADS_IMG.'md-'.$rs->arquivo);
		@unlink(ROOT_UPLOADS_IMG.'tb-'.$rs->arquivo);
	}

	$db->query("DELETE FROM ".$tables[$__TABLE__]." WHERE id='{$id}'");

	# REDIRECT
	header("Location: ".HTTP_GESTOR."list/".SELF_PAG."?del=ok");
	exit;
}


if($_GET['del']=='ok') {
	$alertSuccess = true;
	$alertMessage = 'Registro excluído com sucesso!';
}