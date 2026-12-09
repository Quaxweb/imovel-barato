<?php

$__TABLE__ 	 	 	= 'LEADS';


# HEADERS
$_header['titulo'] 	= "Leads";
$_header['icon'] 	= 'filter';



$WHERE_LIST = "";


# CLEAN FILTER
if (isset($_GET['limpar'])) header("Location: ".pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_BASENAME));

# FILTERS
if (!isset($_GET['del']) && !isset($_GET['id']) && $_GET != NULL)
{
	$filters = [
		'origem' => ['field' => 'origem', 'operator' => '=']
	];

	$WHERE_LIST = buildWhereClause($filters, $_GET);
}


# FOR LIST
$count = $db->get_var("SELECT COUNT(id) FROM {$tables[$__TABLE__]} WHERE 1=1 {$WHERE_LIST}");




# SET ID
if ($_POST['id']) {
	$id = $_POST['id'];
} else {
	$id = $_REQUEST['id'];
}

$id = $db->sanitize($id);




if($_POST && isset($_POST['submit']))
{

	# VALIDATION

	require APP_CLASS . "Class.validacao.php";

	$rules[] = "required,titulo,Título";

	$errors = validateFields($_POST, $rules);




	# PREPARE DATA

	$array_data = [
		'titulo' 	=> $_POST['titulo'],
		'cargo' 	=> $_POST['cargo'],
		'status' 	=> $_POST['status'],
	];




	switch($_POST['action'])
	{
		case 'adicionar':
		
			if (empty($errors))
			{
				$insert = $db->insert($tables[$__TABLE__], $array_data);
				#$db->debug();

				if($insert) {
					$alertSuccess = true;
					$alertMessage = 'Registro salvo com sucesso!';
					$id  		  = $db->lastInserId();
				} else {
					$alertFail 	  = true;
					$alertMessage = 'Não foi possível salvar o registro!';
				}
			}

		break;




		case 'alterar':

			if (empty($errors))
			{
				$update = $db->update($tables[$__TABLE__], $array_data, ['id'=>$id]);

				
				$alertSuccess = true;
				$alertMessage = 'Registro salvo com sucesso!';
			}

		break;		
	}

}





# DELETE REG
if( $_REQUEST && isset($_REQUEST['delete']) )
{
	$db->query("DELETE FROM {$tables[$__TABLE__]} WHERE id='{$id}'");

	# REDIRECT
	header("Location: ".HTTP_GESTOR."list/".SELF_PAG."?del=ok");
	exit;
}


if($id){
	$q = $db->get_row("SELECT * FROM {$tables[$__TABLE__]} WHERE id='{$id}'");
}


if($_GET['del']=='ok'){
	$alertSuccess = true;
	$alertMessage = 'Registro excluído com sucesso!';
}