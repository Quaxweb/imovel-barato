<?php

$__TABLE__ 	 	 	= 'NEWSLETTER';


# HEADERS
$_header['titulo'] 	= "Newsletter";
$_header['icon'] 	= 'envelope-o';



# FOR LIST
$count = $db->get_var("SELECT COUNT(id) FROM ".$tables[$__TABLE__]);




# SET ID
if ($_POST['id']) {
	$id = $_POST['id'];
} else {
	$id = $_REQUEST['id'];
}

$id = $db->sanitize($id);





# DELETE REG
if ($_REQUEST && isset($_REQUEST['delete']))
{
	$db->query("DELETE FROM ".$tables[$__TABLE__]." WHERE id='{$id}'");

	# REDIRECT
	header("Location: ".HTTP_GESTOR."list/".SELF_PAG."?del=ok");
	exit;
}



if($_GET['del']=='ok'){
	$alertSuccess = true;
	$alertMessage = 'Registro excluído com sucesso!';
}