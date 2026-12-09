<?php 

$__TABLE__ 	 	 = 'BLOG';
$__TABLE__IMG    = 'BLOG_IMG';


# HEADERS
$_header['titulo'] 	= 'Blog';
$_header['icon'] 	= 'rss';


$HTTP_UPLOADS_IMG = HTTP_UPLOADS_BLOG;
$ROOT_UPLOADS_IMG = ROOT_UPLOADS_BLOG;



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

	$rules[] = "required,titulo,Título";
	$rules[] = "required,permalink,Permalink";
	$rules[] = "required,status,Status";
	$rules[] = "required,data,Data";

	$errors = validateFields($_POST, $rules);




	# PREPARE DATA

	$array_data = [
		'titulo'		=> $_POST['titulo'],
		'permalink' 	=> $_POST['permalink'],
		'status' 		=> $_POST['status'],
		'conteudo' 	 	=> $_POST['conteudo'],
		'resumo' 		=> $_POST['resumo'],
		'data' 			=> formatDate($_POST['data'],'reverse'),
		'categorias'	=> implode("-", (array) ($_POST['categorias'] ?? [])),
		'autor' 		=> $idUser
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
	# IMAGENS DA GALERIA
	$query = $db->get_results("SELECT id, arquivo FROM ".$tables[$__TABLE__IMG]." WHERE id_galeria={$id}");
	
	# DELETANDO ARQUIVO
	foreach ($query AS $rs)
	{
		@unlink($ROOT_UPLOADS_IMG.'lg-'.$rs->arquivo);
		@unlink($ROOT_UPLOADS_IMG.'tb-'.$rs->arquivo);
	}

	$db->query("DELETE FROM ".$tables[$__TABLE__]." WHERE id='{$id}'");

	# REDIRECT
	header("Location: ".HTTP_GESTOR."list/".SELF_PAG."?del=ok");
	exit;
}


if($_GET['del']=='ok') {
	$alertSuccess  = true;
	$alertMessage = 'Registro excluído com sucesso!';
}